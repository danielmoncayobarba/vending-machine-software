<?php

declare(strict_types=1);

namespace App\Tests\Functional\Vending\Infrastructure\Http;

use App\Tests\Support\Vending\Infrastructure\Http\ApiTestCase;

/**
 * The three examples of the statement, end to end over HTTP.
 */
final class StatementExamplesTest extends ApiTestCase
{
    public function testExactPaymentForASodaVendsItWithoutChange(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1', '0.25', '0.25');

        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'SODA']);

        $this->assertJsonResponse(200, ['selector' => 'SODA', 'name' => 'Soda', 'change' => []]);
    }

    public function testReturnCoinGivesBackTheInsertedCoins(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.10', '0.10');

        $this->request('DELETE', "/v1/machines/{$machineId}/coins");

        $this->assertJsonResponse(200, ['coins' => ['0.10', '0.10']]);
    }

    public function testOverpaymentForAWaterVendsItAndReturnsTheChange(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'WATER']);

        $this->assertJsonResponse(200, ['selector' => 'WATER', 'name' => 'Water', 'change' => ['0.25', '0.10']]);
    }
}
