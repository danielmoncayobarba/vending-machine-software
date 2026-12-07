<?php

declare(strict_types=1);

namespace App\Tests\Functional\Vending\Infrastructure\Http;

use App\Tests\Support\Vending\Infrastructure\Http\ApiTestCase;

/**
 * The purchase history of a machine, behind the API key. Its unauthorized cases are in the
 * data provider of MaintenanceEndpointsTest.
 */
final class PurchaseHistoryEndpointTest extends ApiTestCase
{
    private const string UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';
    private const string ISO_8601_PATTERN = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/';

    public function testItListsThePurchasesAndReturnsMostRecentFirst(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');
        $this->request('POST', "/v1/machines/{$machineId}/purchases", ['selector' => 'WATER']);
        self::assertResponseStatusCodeSame(200);
        $this->givenInsertedCoins($machineId, '0.10', '0.10');
        $this->request('DELETE', "/v1/machines/{$machineId}/coins");
        self::assertResponseStatusCodeSame(200);

        $this->maintenanceRequest('GET', "/v1/machines/{$machineId}/purchases");

        self::assertResponseStatusCodeSame(200);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        $purchases = $this->responseBody()['purchases'] ?? null;
        self::assertIsArray($purchases);
        self::assertCount(2, $purchases);
        $withoutIdAndDate = [];
        foreach ($purchases as $purchase) {
            self::assertIsArray($purchase);
            self::assertSame(
                ['id', 'status', 'selector', 'name', 'price', 'inserted_coins', 'change_coins', 'occurred_on'],
                array_keys($purchase),
            );
            self::assertIsString($purchase['id']);
            self::assertMatchesRegularExpression(self::UUID_PATTERN, $purchase['id']);
            self::assertIsString($purchase['occurred_on']);
            self::assertMatchesRegularExpression(self::ISO_8601_PATTERN, $purchase['occurred_on']);
            $withoutIdAndDate[] = array_diff_key($purchase, ['id' => true, 'occurred_on' => true]);
        }
        self::assertSame(
            [
                [
                    'status' => 'RETURNED',
                    'selector' => null,
                    'name' => null,
                    'price' => null,
                    'inserted_coins' => ['0.10', '0.10'],
                    'change_coins' => ['0.10', '0.10'],
                ],
                [
                    'status' => 'COMPLETED',
                    'selector' => 'WATER',
                    'name' => 'Water',
                    'price' => '0.65',
                    'inserted_coins' => ['1.00'],
                    'change_coins' => ['0.25', '0.10'],
                ],
            ],
            $withoutIdAndDate,
        );
    }

    public function testAMachineWithoutActivityHasNoPurchases(): void
    {
        $machineId = $this->givenStockedMachine();

        $this->maintenanceRequest('GET', "/v1/machines/{$machineId}/purchases");

        $this->assertJsonResponse(200, ['purchases' => []]);
    }

    public function testAnIdThatIsNotAUuidIsABadRequest(): void
    {
        $this->maintenanceRequest('GET', '/v1/machines/not-a-uuid/purchases');

        $this->assertProblem(400, 'invalid_uuid');
    }
}
