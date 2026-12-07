<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Application;

use App\Tests\Support\Vending\Application\ApplicationBusTestCase;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsCommand;
use App\Vending\Application\Query\GetPurchases\GetPurchasesQuery;
use App\Vending\Application\Query\GetPurchases\PurchaseResponse;
use App\Vending\Domain\Exception\InsufficientFunds;

/**
 * The events of the commands reach the history subscribers (sync:// in the test environment,
 * so they run as soon as the command publishes them).
 */
final class PurchaseHistoryThroughBusesTest extends ApplicationBusTestCase
{
    public function testAPurchaseLeavesOneCompletedEntry(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '1');

        $this->commandBus->dispatch(new PurchaseItemCommand($machineId, 'WATER'));

        $purchases = $this->purchases($machineId);
        self::assertCount(1, $purchases);
        self::assertSame(
            ['COMPLETED', 'WATER', 'Water', '0.65', ['1.00'], ['0.25', '0.10']],
            [
                $purchases[0]->status,
                $purchases[0]->selector,
                $purchases[0]->name,
                $purchases[0]->price,
                $purchases[0]->insertedCoins,
                $purchases[0]->changeCoins,
            ],
        );
    }

    public function testReturningTheCoinsLeavesOneReturnedEntry(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.10', '0.25');

        $this->commandBus->dispatch(new ReturnCoinsCommand($machineId));

        $purchases = $this->purchases($machineId);
        self::assertCount(1, $purchases);
        self::assertSame(
            ['RETURNED', null, null, null, ['0.25', '0.10'], ['0.25', '0.10']],
            [
                $purchases[0]->status,
                $purchases[0]->selector,
                $purchases[0]->name,
                $purchases[0]->price,
                $purchases[0]->insertedCoins,
                $purchases[0]->changeCoins,
            ],
        );
    }

    public function testInsertingACoinLeavesNoEntry(): void
    {
        $machineId = $this->givenStockedMachine();

        $this->givenInsertedCoins($machineId, '0.25');

        self::assertSame([], $this->purchases($machineId));
    }

    public function testAFailedPurchaseLeavesNoEntry(): void
    {
        $machineId = $this->givenStockedMachine();
        $this->givenInsertedCoins($machineId, '0.25');

        try {
            $this->commandBus->dispatch(new PurchaseItemCommand($machineId, 'WATER'));
            self::fail('The purchase should have failed.');
        } catch (InsufficientFunds) {
        }

        self::assertSame([], $this->purchases($machineId));
    }

    public function testReturningWithoutCoinsLeavesNoEntry(): void
    {
        $machineId = $this->givenStockedMachine();

        $this->commandBus->dispatch(new ReturnCoinsCommand($machineId));

        self::assertSame([], $this->purchases($machineId));
    }

    /**
     * @return list<PurchaseResponse>
     */
    private function purchases(string $machineId): array
    {
        return $this->queryBus->ask(new GetPurchasesQuery($machineId))->purchases;
    }
}
