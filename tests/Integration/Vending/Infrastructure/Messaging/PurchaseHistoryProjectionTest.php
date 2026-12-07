<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Infrastructure\Messaging;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Application\Event\EventPublisher;
use App\Tests\Support\Shared\Infrastructure\Bus\DoctrineTransportTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use App\Vending\Domain\Event\ItemWasPurchased;
use App\Vending\Infrastructure\Persistence\Dbal\DbalVendingMachineRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The purchase history is filled by the worker, from the events queued in the Doctrine transport.
 */
final class PurchaseHistoryProjectionTest extends DoctrineTransportTestCase
{
    public function testAPurchaseReachesTheHistoryOnlyWhenTheWorkerConsumesItsEvent(): void
    {
        new DbalVendingMachineRepository($this->connection())->save(VendingMachineMother::stocked());
        $commandBus = self::getContainer()->get(CommandBus::class);
        self::assertInstanceOf(CommandBus::class, $commandBus);
        $commandBus->dispatch(new InsertCoinCommand(VendingMachineMother::ID, '1'));
        $commandBus->dispatch(new PurchaseItemCommand(VendingMachineMother::ID, 'WATER'));

        $queued = $this->queuedMessages();
        self::assertCount(2, $queued);
        self::assertInstanceOf(ItemWasPurchased::class, $queued[1]);
        self::assertSame(0, $this->purchaseRowCount());

        $this->consumeEvents(2);

        self::assertSame(
            [[
                'id' => $queued[1]->eventId,
                'status' => 'COMPLETED',
                'selector' => 'WATER',
                'product_name' => 'Water',
                'price_cents' => 65,
                'inserted_coins' => '{"100": 1}',
                'change_coins' => '{"10": 1, "25": 1}',
            ]],
            $this->connection()->fetchAllAssociative(
                'SELECT id, status, selector, product_name, price_cents, inserted_coins, change_coins FROM purchases',
            ),
        );
        self::assertSame(0, $this->storedMessageCount());
    }

    public function testTheSameEventDeliveredTwiceLeavesASingleRow(): void
    {
        $event = new ItemWasPurchased(
            VendingMachineMother::ID,
            'WATER',
            'Water',
            65,
            [100 => 1],
            [25 => 1, 10 => 1],
            VendingMachineMother::occurredOn(),
        );
        $publisher = self::getContainer()->get(EventPublisher::class);
        self::assertInstanceOf(EventPublisher::class, $publisher);
        $publisher->publish($event);
        $publisher->publish($event);
        self::assertCount(2, $this->queuedMessages());

        $this->consumeEvents(2);

        self::assertSame(1, $this->purchaseRowCount());
        self::assertSame(0, $this->storedMessageCount(), 'Both deliveries were acknowledged and none went to the failed queue.');
    }

    private function consumeEvents(int $limit): void
    {
        self::assertNotNull(self::$kernel);
        $worker = new CommandTester(new Application(self::$kernel)->find('messenger:consume'));
        $worker->execute(['receivers' => ['events'], '--limit' => $limit, '--time-limit' => 5]);
        $worker->assertCommandIsSuccessful();
    }

    private function purchaseRowCount(): int
    {
        $count = $this->connection()->fetchOne('SELECT COUNT(*) FROM purchases');
        self::assertIsInt($count);

        return $count;
    }
}
