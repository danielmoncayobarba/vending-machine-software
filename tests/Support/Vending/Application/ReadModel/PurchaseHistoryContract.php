<?php

declare(strict_types=1);

namespace App\Tests\Support\Vending\Application\ReadModel;

use App\Shared\Domain\ValueObject\EventId;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\ReadModel\PurchaseHistory;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Application\ReadModel\PurchaseStatus;
use App\Vending\Domain\ValueObject\MachineId;

/**
 * What every PurchaseHistory must do, whatever its storage. A trait rather than a base class
 * so each implementation's test keeps its own parent.
 *
 * @phpstan-require-extends \PHPUnit\Framework\TestCase
 */
trait PurchaseHistoryContract
{
    abstract protected function history(): PurchaseHistory;

    public function testAMachineWithoutEntriesHasAnEmptyHistory(): void
    {
        self::assertSame([], $this->history()->ofMachine(MachineId::generate(), 10));
    }

    public function testACompletedPurchaseComesBackWithEveryField(): void
    {
        $record = new PurchaseRecord(
            EventId::generate()->value(),
            VendingMachineMother::ID,
            PurchaseStatus::Completed,
            'WATER',
            'Café con leche ñ',
            65,
            [100 => 1],
            [10 => 1, 25 => 1],
            new \DateTimeImmutable('2026-12-07 10:15:30.123456', new \DateTimeZone('UTC')),
        );

        $this->history()->record($record);

        self::assertEquals([$record], $this->history()->ofMachine(self::machineId(), 10));
    }

    public function testAReturnComesBackWithItsEmptyFields(): void
    {
        $record = self::returned('2026-12-07 10:15:30', [10 => 2, 5 => 1]);

        $this->history()->record($record);

        self::assertEquals([$record], $this->history()->ofMachine(self::machineId(), 10));
    }

    public function testTheMostRecentEntriesComeFirst(): void
    {
        $oldest = self::returned('2026-12-07 10:00:00');
        $newest = self::returned('2026-12-07 10:00:00.000002');
        $middle = self::returned('2026-12-07 10:00:00.000001');
        foreach ([$oldest, $newest, $middle] as $record) {
            $this->history()->record($record);
        }

        self::assertEquals([$newest, $middle, $oldest], $this->history()->ofMachine(self::machineId(), 10));
    }

    public function testEntriesOfTheSameInstantFollowTheirIdNewestFirst(): void
    {
        $first = self::returned('2026-12-07 10:00:00');
        $second = self::returned('2026-12-07 10:00:00');
        $this->history()->record($second);
        $this->history()->record($first);

        self::assertEquals([$second, $first], $this->history()->ofMachine(self::machineId(), 10));
    }

    public function testItListsAtMostTheLimitKeepingTheMostRecent(): void
    {
        $records = [];
        foreach (['10:00:01', '10:00:02', '10:00:03'] as $time) {
            $records[] = $record = self::returned('2026-12-07 '.$time);
            $this->history()->record($record);
        }

        self::assertEquals([$records[2], $records[1]], $this->history()->ofMachine(self::machineId(), 2));
    }

    public function testRecordingTheSameIdTwiceKeepsASingleEntry(): void
    {
        $record = self::returned('2026-12-07 10:00:00');

        $this->history()->record($record);
        $this->history()->record($record);

        self::assertEquals([$record], $this->history()->ofMachine(self::machineId(), 10));
    }

    public function testAnEntryWithAnIdAlreadyRecordedIsDiscarded(): void
    {
        $first = self::returned('2026-12-07 10:00:00', [25 => 1]);
        $sameId = new PurchaseRecord($first->id, $first->machineId, PurchaseStatus::Returned, null, null, null, [5 => 1], [5 => 1], $first->occurredOn);

        $this->history()->record($first);
        $this->history()->record($sameId);

        self::assertEquals([$first], $this->history()->ofMachine(self::machineId(), 10));
    }

    public function testDifferentMachinesAreKeptApart(): void
    {
        $other = MachineId::generate();
        $mine = self::returned('2026-12-07 10:00:00');
        $theirs = new PurchaseRecord(
            EventId::generate()->value(),
            $other->value(),
            PurchaseStatus::Returned,
            null,
            null,
            null,
            [5 => 1],
            [5 => 1],
            new \DateTimeImmutable('2026-12-07 10:00:01', new \DateTimeZone('UTC')),
        );
        $this->history()->record($mine);
        $this->history()->record($theirs);

        self::assertEquals([$mine], $this->history()->ofMachine(self::machineId(), 10));
        self::assertEquals([$theirs], $this->history()->ofMachine($other, 10));
    }

    protected static function machineId(): MachineId
    {
        return MachineId::fromString(VendingMachineMother::ID);
    }

    /**
     * @param array<int, int> $coins
     */
    protected static function returned(string $occurredOn, array $coins = [25 => 1]): PurchaseRecord
    {
        return new PurchaseRecord(
            EventId::generate()->value(),
            VendingMachineMother::ID,
            PurchaseStatus::Returned,
            null,
            null,
            null,
            $coins,
            $coins,
            new \DateTimeImmutable($occurredOn, new \DateTimeZone('UTC')),
        );
    }
}
