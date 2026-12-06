<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Application;

use App\Tests\Support\Vending\Application\ApplicationBusTestCase;
use App\Vending\Application\Command\CreateMachine\CreateMachineCommand;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Command\InsertCoin\InsertCoinResult;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use App\Vending\Application\Command\PurchaseItem\PurchaseResult;
use App\Vending\Application\Query\GetInsertedCoins\GetInsertedCoinsQuery;
use App\Vending\Application\Query\GetInsertedCoins\InsertedCoinsResponse;
use App\Vending\Application\Query\GetItems\GetItemsQuery;
use App\Vending\Application\Query\GetItems\ItemResponse;
use App\Vending\Application\Query\GetItems\ItemsResponse;
use App\Vending\Domain\Exception\CoinNotAccepted;
use App\Vending\Domain\Exception\InsufficientFunds;
use App\Vending\Domain\Exception\MachineAlreadyExists;
use App\Vending\Domain\Exception\MachineNotFound;

final class VendingMachineThroughBusesTest extends ApplicationBusTestCase
{
    public function testAServicedMachineListsItsItemsInOrderWithPriceAndQuantity(): void
    {
        $machineId = $this->givenStockedMachine(quantity: 5);

        $items = $this->queryBus->ask(new GetItemsQuery($machineId));

        self::assertEquals(new ItemsResponse([
            new ItemResponse('WATER', 'Water', '0.65', 5),
            new ItemResponse('JUICE', 'Juice', '1.00', 5),
            new ItemResponse('SODA', 'Soda', '1.50', 5),
        ]), $items);
    }

    public function testInsertingCoinsReturnsTheAccumulatedBalanceThatTheQueryReflects(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.25');

        $result = $this->commandBus->dispatch(new InsertCoinCommand($machineId, '1'));

        self::assertEquals(new InsertCoinResult('1.25'), $result);
        self::assertEquals(new InsertedCoinsResponse('1.25', ['1.00', '0.25']), $this->insertedCoins($machineId));
    }

    public function testANewMachineHasNoInsertedCoins(): void
    {
        $machineId = $this->givenStockedMachine();

        self::assertEquals(new InsertedCoinsResponse('0.00', []), $this->insertedCoins($machineId));
    }

    public function testACommandOnAnUnknownMachineFailsWithMachineNotFound(): void
    {
        $this->expectException(MachineNotFound::class);

        $this->commandBus->dispatch(new InsertCoinCommand($this->newMachineId(), '1'));
    }

    public function testAQueryOnAnUnknownMachineFailsWithMachineNotFound(): void
    {
        $this->expectException(MachineNotFound::class);

        $this->queryBus->ask(new GetItemsQuery($this->newMachineId()));
    }

    public function testAnUnknownCoinIsRejectedAndLeavesTheBalanceUntouched(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.25');

        try {
            $this->commandBus->dispatch(new InsertCoinCommand($machineId, '0.50'));
            self::fail('A coin that is not accepted must be rejected.');
        } catch (CoinNotAccepted) {
        }

        self::assertEquals(new InsertedCoinsResponse('0.25', ['0.25']), $this->insertedCoins($machineId));
    }

    public function testCreatingAMachineTwiceFailsWithMachineAlreadyExists(): void
    {
        $machineId = $this->newMachineId();
        $this->commandBus->dispatch(new CreateMachineCommand($machineId));

        $this->expectException(MachineAlreadyExists::class);

        $this->commandBus->dispatch(new CreateMachineCommand($machineId));
    }

    public function testAPurchaseWithoutEnoughMoneyFailsWithInsufficientFundsAndKeepsTheState(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        try {
            $this->commandBus->dispatch(new PurchaseItemCommand($machineId, 'SODA'));
            self::fail('A purchase without enough money must be rejected.');
        } catch (InsufficientFunds) {
        }

        self::assertEquals(new InsertedCoinsResponse('1.00', ['1.00']), $this->insertedCoins($machineId));
        self::assertSame(10, $this->quantityOf($machineId, 'SODA'));
    }

    public function testAFailedPurchaseCanBeCompletedByInsertingMoreCoins(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        try {
            $this->commandBus->dispatch(new PurchaseItemCommand($machineId, 'SODA'));
            self::fail('A purchase without enough money must be rejected.');
        } catch (InsufficientFunds) {
        }
        $this->givenInsertedCoins($machineId, '0.25', '0.25', '0.10');

        $result = $this->commandBus->dispatch(new PurchaseItemCommand($machineId, 'SODA'));

        self::assertEquals(new PurchaseResult('SODA', 'Soda', ['0.10']), $result);
        self::assertSame(9, $this->quantityOf($machineId, 'SODA'));
        self::assertEquals(new InsertedCoinsResponse('0.00', []), $this->queryBus->ask(new GetInsertedCoinsQuery($machineId)));
    }
}
