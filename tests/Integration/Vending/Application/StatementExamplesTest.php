<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Application;

use App\Tests\Support\Vending\Application\ApplicationBusTestCase;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use App\Vending\Application\Command\PurchaseItem\PurchaseResult;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsCommand;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsResult;

final class StatementExamplesTest extends ApplicationBusTestCase
{
    public function testExactPaymentForASodaVendsItWithoutChange(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1', '0.25', '0.25');

        $result = $this->commandBus->dispatch(new PurchaseItemCommand($machineId, 'SODA'));

        self::assertEquals(new PurchaseResult('SODA', 'Soda', []), $result);
        self::assertSame(9, $this->quantityOf($machineId, 'SODA'));
        self::assertSame('0.00', $this->insertedCoins($machineId)->balance);
        self::assertSame([], $this->insertedCoins($machineId)->coins);
    }

    public function testReturnCoinGivesBackTheInsertedCoins(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.10', '0.10');

        $result = $this->commandBus->dispatch(new ReturnCoinsCommand($machineId));

        self::assertEquals(new ReturnCoinsResult(['0.10', '0.10']), $result);
        self::assertSame('0.00', $this->insertedCoins($machineId)->balance);
        self::assertSame([], $this->insertedCoins($machineId)->coins);
    }

    public function testOverpaymentForAWaterVendsItAndReturnsTheChange(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        $result = $this->commandBus->dispatch(new PurchaseItemCommand($machineId, 'WATER'));

        self::assertEquals(new PurchaseResult('WATER', 'Water', ['0.25', '0.10']), $result);
        self::assertSame(9, $this->quantityOf($machineId, 'WATER'));
        self::assertSame('0.00', $this->insertedCoins($machineId)->balance);
    }
}
