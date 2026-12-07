<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Subscriber;

use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Application\ReadModel\PurchaseStatus;
use App\Vending\Application\Subscriber\RecordPurchaseOnItemWasPurchased;
use App\Vending\Domain\Event\ItemWasPurchased;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryPurchaseHistory;
use PHPUnit\Framework\TestCase;

final class RecordPurchaseOnItemWasPurchasedTest extends TestCase
{
    private InMemoryPurchaseHistory $history;
    private RecordPurchaseOnItemWasPurchased $subscriber;

    protected function setUp(): void
    {
        $this->history = new InMemoryPurchaseHistory();
        $this->subscriber = new RecordPurchaseOnItemWasPurchased($this->history);
    }

    public function testItRecordsACompletedPurchaseWithTheFieldsOfTheEvent(): void
    {
        $event = self::event();

        ($this->subscriber)($event);

        self::assertEquals(
            [new PurchaseRecord(
                $event->eventId,
                VendingMachineMother::ID,
                PurchaseStatus::Completed,
                'WATER',
                'Water',
                65,
                [100 => 1],
                [25 => 1, 10 => 1],
                $event->occurredOn,
            )],
            $this->history->ofMachine(MachineId::fromString(VendingMachineMother::ID), 10),
        );
    }

    public function testTheSameEventDeliveredTwiceIsRecordedOnce(): void
    {
        $event = self::event();

        ($this->subscriber)($event);
        ($this->subscriber)($event);

        self::assertCount(1, $this->history->ofMachine(MachineId::fromString(VendingMachineMother::ID), 10));
    }

    private static function event(): ItemWasPurchased
    {
        return new ItemWasPurchased(
            VendingMachineMother::ID,
            'WATER',
            'Water',
            65,
            [100 => 1],
            [25 => 1, 10 => 1],
            VendingMachineMother::occurredOn(),
        );
    }
}
