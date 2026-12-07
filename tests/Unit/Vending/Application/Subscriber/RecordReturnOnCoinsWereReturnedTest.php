<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Subscriber;

use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Application\ReadModel\PurchaseStatus;
use App\Vending\Application\Subscriber\RecordReturnOnCoinsWereReturned;
use App\Vending\Domain\Event\CoinsWereReturned;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryPurchaseHistory;
use PHPUnit\Framework\TestCase;

final class RecordReturnOnCoinsWereReturnedTest extends TestCase
{
    private InMemoryPurchaseHistory $history;
    private RecordReturnOnCoinsWereReturned $subscriber;

    protected function setUp(): void
    {
        $this->history = new InMemoryPurchaseHistory();
        $this->subscriber = new RecordReturnOnCoinsWereReturned($this->history);
    }

    public function testItRecordsAReturnWhoseCoinsWentInAndCameOut(): void
    {
        $event = self::event();

        ($this->subscriber)($event);

        self::assertEquals(
            [new PurchaseRecord(
                $event->eventId,
                VendingMachineMother::ID,
                PurchaseStatus::Returned,
                null,
                null,
                null,
                [10 => 2, 25 => 1],
                [10 => 2, 25 => 1],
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

    private static function event(): CoinsWereReturned
    {
        return new CoinsWereReturned(VendingMachineMother::ID, [10 => 2, 25 => 1], VendingMachineMother::occurredOn());
    }
}
