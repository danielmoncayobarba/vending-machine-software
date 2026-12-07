<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Application;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Tests\Support\Shared\Application\InterferingClock;
use App\Tests\Support\Shared\Infrastructure\Bus\DoctrineTransportTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Command\InsertCoin\InsertCoinResult;
use App\Vending\Domain\Event\CoinWasInserted;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Persistence\Dbal\DbalVendingMachineRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\NativeClock;

/**
 * Another process, with a connection of its own, inserts a quarter into the machine while
 * the command is between loading the machine and saving it, so the command loses a real
 * optimistic locking race against MySQL.
 */
final class RetryOnConflictTest extends DoctrineTransportTestCase
{
    private ?Connection $otherConnection = null;

    protected function setUp(): void
    {
        parent::setUp();
        new DbalVendingMachineRepository($this->connection())->save(VendingMachineMother::stocked());
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        $this->otherConnection?->close();
        $this->otherConnection = null;
        parent::tearDown();
    }

    public function testACommandThatLosesTheRaceIsRetriedOnTheFreshStateAndQueuesItsEventOnce(): void
    {
        $clock = $this->otherProcessInsertsAQuarter(times: 1);

        $result = $this->commandBus()->dispatch(new InsertCoinCommand(VendingMachineMother::ID, '1'));

        self::assertSame(1, $clock->interferences());
        self::assertEquals(new InsertCoinResult('1.25'), $result);
        self::assertSame([100 => 1, 25 => 1], $this->insertedCoins());
        self::assertSame(3, $this->machineVersion());
        $events = $this->queuedMessages();
        self::assertCount(1, $events);
        self::assertInstanceOf(CoinWasInserted::class, $events[0]);
        self::assertSame(125, $events[0]->balanceCents);
    }

    public function testACommandThatKeepsLosingTheRaceFailsWithTheConflictAfterThreeAttempts(): void
    {
        $clock = $this->otherProcessInsertsAQuarter(times: 4);

        try {
            $this->commandBus()->dispatch(new InsertCoinCommand(VendingMachineMother::ID, '1'));
            self::fail('The conflict should have reached the caller.');
        } catch (ConcurrentMachineModification) {
        }

        self::assertSame(3, $clock->interferences());
        self::assertSame([25 => 3], $this->insertedCoins());
        self::assertSame(4, $this->machineVersion());
        self::assertSame(0, $this->storedMessageCount());
    }

    /**
     * The use case reads the clock between loading the machine and saving it: the other
     * process acts right then, the first $times times.
     */
    private function otherProcessInsertsAQuarter(int $times): InterferingClock
    {
        $this->otherConnection = DriverManager::getConnection($this->connection()->getParams());
        $otherRepository = new DbalVendingMachineRepository($this->otherConnection);

        $clock = new InterferingClock(static function () use ($otherRepository): void {
            $machine = $otherRepository->find(MachineId::fromString(VendingMachineMother::ID));
            self::assertNotNull($machine);
            $machine->insertCoin(Coin::TwentyFiveCents, VendingMachineMother::occurredOn());
            $otherRepository->save($machine);
        }, $times);
        Clock::set($clock);

        return $clock;
    }

    private function commandBus(): CommandBus
    {
        $commandBus = self::getContainer()->get(CommandBus::class);
        self::assertInstanceOf(CommandBus::class, $commandBus);

        return $commandBus;
    }

    /**
     * @return array<mixed> number of coins keyed by coin value in cents, highest first
     */
    private function insertedCoins(): array
    {
        $json = $this->connection()->fetchOne('SELECT inserted_coins FROM machines WHERE id = ?', [VendingMachineMother::ID]);
        self::assertIsString($json);
        $coins = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($coins);
        krsort($coins);

        return $coins;
    }

    private function machineVersion(): int
    {
        $version = $this->connection()->fetchOne('SELECT version FROM machines WHERE id = ?', [VendingMachineMother::ID]);
        self::assertIsInt($version);

        return $version;
    }
}
