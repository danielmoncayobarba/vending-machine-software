<?php

declare(strict_types=1);

namespace App\Tests\Functional\Vending\Infrastructure\Http;

use App\Tests\Support\Vending\Infrastructure\Http\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Inserting coins, returning them, buying and the two reads. None of them needs the API key,
 * so their requests here are sent without one.
 */
final class CustomerEndpointsTest extends ApiTestCase
{
    private const string UNKNOWN_MACHINE_ID = '0193a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a5b';

    public function testInsertingACoinAnswersTheBalance(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        $this->request('POST', "/v1/machines/{$machineId}/coins", ['coin' => '0.25']);

        $this->assertJsonResponse(200, ['balance' => '1.25']);
    }

    public function testTheInsertedCoinsCanBeReadBack(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.25', '1');

        $this->request('GET', "/v1/machines/{$machineId}/coins");

        $this->assertJsonResponse(200, ['balance' => '1.25', 'coins' => ['1.00', '0.25']]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function coinsNotAccepted(): iterable
    {
        yield 'a coin the machine does not take' => ['0.50'];
        yield 'not an amount at all' => ['abc'];
    }

    #[DataProvider('coinsNotAccepted')]
    public function testACoinTheMachineDoesNotTakeIsUnprocessable(string $coin): void
    {
        $machineId = $this->givenStockedMachine();

        $this->request('POST', "/v1/machines/{$machineId}/coins", ['coin' => $coin]);

        $this->assertProblem(422, 'coin_not_accepted');
    }

    public function testReturningTheCoinsEmptiesTheBalance(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.25', '1');

        $this->request('DELETE', "/v1/machines/{$machineId}/coins");
        $this->assertJsonResponse(200, ['coins' => ['1.00', '0.25']]);

        $this->request('GET', "/v1/machines/{$machineId}/coins");
        $this->assertJsonResponse(200, ['balance' => '0.00', 'coins' => []]);
    }

    public function testReturningWithNothingInsertedGivesBackNothing(): void
    {
        $machineId = $this->givenStockedMachine();

        $this->request('DELETE', "/v1/machines/{$machineId}/coins");

        $this->assertJsonResponse(200, ['coins' => []]);
    }

    public function testAPurchaseTakesOneUnitAndTheInsertedMoney(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'JUICE']);
        $this->assertJsonResponse(200, ['selector' => 'JUICE', 'name' => 'Juice', 'change' => []]);

        $this->request('GET', "/v1/machines/{$machineId}/items");
        $this->assertJsonResponse(200, ['items' => [
            ['selector' => 'WATER', 'name' => 'Water', 'price' => '0.65', 'quantity' => 10],
            ['selector' => 'JUICE', 'name' => 'Juice', 'price' => '1.00', 'quantity' => 9],
            ['selector' => 'SODA', 'name' => 'Soda', 'price' => '1.50', 'quantity' => 10],
        ]]);

        $this->request('GET', "/v1/machines/{$machineId}/coins");
        $this->assertJsonResponse(200, ['balance' => '0.00', 'coins' => []]);
    }

    public function testBuyingAnUnknownItemIsNotFound(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'COFFEE']);

        $this->assertProblem(404, 'item_not_found');
    }

    public function testBuyingWithoutEnoughMoneyIsAConflictThatChangesNothing(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'SODA']);
        $this->assertProblem(409, 'insufficient_funds');

        $this->request('GET', "/v1/machines/{$machineId}/coins");
        $this->assertJsonResponse(200, ['balance' => '1.00', 'coins' => ['1.00']]);

        $this->request('GET', "/v1/machines/{$machineId}/items");
        $this->assertJsonResponse(200, ['items' => [
            ['selector' => 'WATER', 'name' => 'Water', 'price' => '0.65', 'quantity' => 10],
            ['selector' => 'JUICE', 'name' => 'Juice', 'price' => '1.00', 'quantity' => 10],
            ['selector' => 'SODA', 'name' => 'Soda', 'price' => '1.50', 'quantity' => 10],
        ]]);
    }

    public function testBuyingASoldOutItemIsAConflict(): void
    {
        $machineId = $this->givenStockedMachine(quantity: 0);
        $this->givenInsertedCoins($machineId, '1');

        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'WATER']);

        $this->assertProblem(409, 'item_sold_out');
    }

    public function testBuyingWhenTheChangeCannotBeGivenIsAConflict(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->maintenanceRequest('PUT', "/v1/machines/{$machineId}/stock", ['change' => [], 'items' => []]);
        $this->givenInsertedCoins($machineId, '1');

        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'WATER']);

        $this->assertProblem(409, 'change_not_available');
    }

    /**
     * @param array<mixed>|null $body
     */
    #[DataProvider('requestsToAnUnknownMachine')]
    public function testAnUnknownMachineIsNotFound(string $method, string $uri, ?array $body): void
    {
        $this->maintenanceRequest($method, $uri, $body);

        $this->assertProblem(404, 'machine_not_found', \sprintf('There is no machine with id "%s".', self::UNKNOWN_MACHINE_ID));
    }

    /**
     * @return iterable<string, array{string, string, array<mixed>|null}>
     */
    public static function requestsToAnUnknownMachine(): iterable
    {
        $machine = '/v1/machines/'.self::UNKNOWN_MACHINE_ID;

        yield 'insert coin' => ['POST', $machine.'/coins', ['coin' => '1']];
        yield 'return coins' => ['DELETE', $machine.'/coins', null];
        yield 'purchase' => ['POST', $machine.'/purchases', ['selector' => 'WATER']];
        yield 'list items' => ['GET', $machine.'/items', null];
        yield 'read inserted coins' => ['GET', $machine.'/coins', null];
        yield 'add item' => ['POST', $machine.'/items', ['selector' => 'WATER', 'name' => 'Water', 'price' => '0.65', 'quantity' => 1]];
        yield 'service' => ['PUT', $machine.'/stock', ['change' => [], 'items' => []]];
    }
}
