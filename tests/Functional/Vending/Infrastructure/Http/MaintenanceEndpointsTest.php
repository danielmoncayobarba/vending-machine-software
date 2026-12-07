<?php

declare(strict_types=1);

namespace App\Tests\Functional\Vending\Infrastructure\Http;

use App\Tests\Support\Vending\Infrastructure\Http\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Creating machines, adding items and the SERVICE action, all behind the API key.
 */
final class MaintenanceEndpointsTest extends ApiTestCase
{
    private const string MACHINE_ID = '0193a1b2-c3d4-7e5f-8a9b-0c1d2e3f4a5b';

    public function testItCreatesAMachineWithTheGivenId(): void
    {
        $this->maintenanceRequest('POST', '/v1/machines', ['id' => self::MACHINE_ID]);

        $this->assertJsonResponse(201, ['id' => self::MACHINE_ID]);

        $this->request('GET', '/v1/machines/'.self::MACHINE_ID.'/items');
        $this->assertJsonResponse(200, ['items' => []]);
    }

    public function testItCreatesAMachineWithAGeneratedIdWhenNoneIsGiven(): void
    {
        $this->maintenanceRequest('POST', '/v1/machines');

        self::assertResponseStatusCodeSame(201);
        $id = $this->responseBody()['id'] ?? null;
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);

        $this->request('GET', "/v1/machines/{$id}/coins");
        $this->assertJsonResponse(200, ['balance' => '0.00', 'coins' => []]);
    }

    public function testCreatingAMachineTwiceIsAConflict(): void
    {
        $this->maintenanceRequest('POST', '/v1/machines', ['id' => self::MACHINE_ID]);

        $this->maintenanceRequest('POST', '/v1/machines', ['id' => self::MACHINE_ID]);

        $this->assertProblem(409, 'machine_already_exists');
    }

    public function testItAddsAnItemThatIsListedAfterwards(): void
    {
        $machineId = $this->givenMachine();

        $this->maintenanceRequest('POST', "/v1/machines/{$machineId}/items", [
            'selector' => 'WATER',
            'name' => 'Water',
            'price' => '0.65',
            'quantity' => 10,
        ]);

        $this->assertEmptyResponse(201);

        $this->request('GET', "/v1/machines/{$machineId}/items");
        $this->assertJsonResponse(200, ['items' => [
            ['selector' => 'WATER', 'name' => 'Water', 'price' => '0.65', 'quantity' => 10],
        ]]);
    }

    public function testAddingAnItemWithAnExistingSelectorIsAConflict(): void
    {
        $machineId = $this->givenStockedMachine();

        $this->maintenanceRequest('POST', "/v1/machines/{$machineId}/items", [
            'selector' => 'WATER',
            'name' => 'Sparkling water',
            'price' => '0.80',
            'quantity' => 5,
        ]);

        $this->assertProblem(409, 'item_already_exists');
    }

    public function testServiceSetsTheListedQuantitiesAndLeavesEverythingElseAlone(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.25');

        $this->maintenanceRequest('PUT', "/v1/machines/{$machineId}/stock", [
            'change' => [['coin' => '0.10', 'count' => 5]],
            'items' => [['selector' => 'WATER', 'quantity' => 3]],
        ]);

        $this->assertEmptyResponse(204);

        $this->request('GET', "/v1/machines/{$machineId}/items");
        $this->assertJsonResponse(200, ['items' => [
            ['selector' => 'WATER', 'name' => 'Water', 'price' => '0.65', 'quantity' => 3],
            ['selector' => 'JUICE', 'name' => 'Juice', 'price' => '1.00', 'quantity' => 10],
            ['selector' => 'SODA', 'name' => 'Soda', 'price' => '1.50', 'quantity' => 10],
        ]]);

        $this->request('GET', "/v1/machines/{$machineId}/coins");
        $this->assertJsonResponse(200, ['balance' => '0.25', 'coins' => ['0.25']]);
    }

    public function testServiceReplacesTheWholeChangeBox(): void
    {
        $machineId = $this->givenStockedMachine();

        $this->maintenanceRequest('PUT', "/v1/machines/{$machineId}/stock", [
            'change' => [['coin' => '0.25', 'count' => 1], ['coin' => '0.10', 'count' => 1]],
            'items' => [],
        ]);
        self::assertResponseStatusCodeSame(204);

        // The new box holds exactly the change of one Water paid with 1...
        $this->givenInsertedCoins($machineId, '1');
        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'WATER']);
        $this->assertJsonResponse(200, ['selector' => 'WATER', 'name' => 'Water', 'change' => ['0.25', '0.10']]);

        // ...and none of the coins the machine had before the service is left for a second one.
        $this->givenInsertedCoins($machineId, '1');
        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'WATER']);
        $this->assertProblem(409, 'change_not_available');
    }

    public function testServicingAnUnknownItemIsNotFound(): void
    {
        $machineId = $this->givenStockedMachine();

        $this->maintenanceRequest('PUT', "/v1/machines/{$machineId}/stock", [
            'change' => [],
            'items' => [['selector' => 'COFFEE', 'quantity' => 3]],
        ]);

        $this->assertProblem(404, 'item_not_found');
    }

    /**
     * @param array<mixed>|null $body
     */
    #[DataProvider('maintenanceRequestsWithoutAValidKey')]
    public function testMaintenanceRequiresTheApiKey(string $method, string $uri, ?array $body, ?string $apiKey): void
    {
        $this->request($method, $uri, $body, $apiKey);

        $this->assertProblem(401, 'unauthorized');
        self::assertResponseHeaderSame('WWW-Authenticate', 'ApiKey');
    }

    /**
     * @return iterable<string, array{string, string, array<mixed>|null, string|null}>
     */
    public static function maintenanceRequestsWithoutAValidKey(): iterable
    {
        $endpoints = [
            'create machine' => ['POST', '/v1/machines', ['id' => self::MACHINE_ID]],
            'add item' => ['POST', '/v1/machines/'.self::MACHINE_ID.'/items', ['selector' => 'WATER', 'name' => 'Water', 'price' => '0.65', 'quantity' => 1]],
            'service' => ['PUT', '/v1/machines/'.self::MACHINE_ID.'/stock', ['change' => [], 'items' => []]],
            'purchase history' => ['GET', '/v1/machines/'.self::MACHINE_ID.'/purchases', null],
        ];

        foreach ($endpoints as $name => [$method, $uri, $body]) {
            yield $name.' without key' => [$method, $uri, $body, null];
            yield $name.' with a wrong key' => [$method, $uri, $body, 'wrong-key'];
        }
    }

    public function testTheMissingKeyIsReportedBeforeAMalformedBody(): void
    {
        $this->request('POST', '/v1/machines', '{not json');

        $this->assertProblem(401, 'unauthorized');
    }
}
