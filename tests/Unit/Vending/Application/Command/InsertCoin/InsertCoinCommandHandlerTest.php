<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Command\InsertCoin;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Vending\Application\CommandHandlerTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\InsertCoin\CoinInserter;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommandHandler;
use App\Vending\Application\Command\InsertCoin\InsertCoinResult;
use App\Vending\Domain\Event\CoinWasInserted;
use App\Vending\Domain\Exception\CoinNotAccepted;
use App\Vending\Domain\Exception\MachineNotFound;
use PHPUnit\Framework\Attributes\DataProvider;

final class InsertCoinCommandHandlerTest extends CommandHandlerTestCase
{
    private InsertCoinCommandHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new InsertCoinCommandHandler(
            new CoinInserter($this->repository, $this->eventPublisher, $this->clock),
        );
    }

    #[DataProvider('acceptedCoins')]
    public function testStoresTheCoinApartFromTheChangeBoxAndReturnsTheBalance(string $coin, int $cents, string $balance): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        $result = ($this->handler)(new InsertCoinCommand(VendingMachineMother::ID, $coin));

        self::assertEquals(new InsertCoinResult($balance), $result);
        $machine = $this->storedMachine();
        self::assertSame([$cents => 1], $machine->insertedCoins()->toCounts());
        self::assertTrue($machine->availableChange()->equals(VendingMachineMother::tenOfEachCoin()));

        $event = $this->assertSinglePublishedEvent(CoinWasInserted::class);
        self::assertSame($cents, $event->coinCents);
        self::assertSame($cents, $event->balanceCents);
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function acceptedCoins(): iterable
    {
        yield '0.05' => ['0.05', 5, '0.05'];
        yield '0.10' => ['0.10', 10, '0.10'];
        yield '0.1' => ['0.1', 10, '0.10'];
        yield '0.25' => ['0.25', 25, '0.25'];
        yield '1' => ['1', 100, '1.00'];
        yield '1.00' => ['1.00', 100, '1.00'];
    }

    public function testTheBalanceAddsUpEveryCoinInsertedSoFar(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('1');

        $result = ($this->handler)(new InsertCoinCommand(VendingMachineMother::ID, '0.25'));

        self::assertSame('1.25', $result->balance);
        self::assertSame([25 => 1, 100 => 1], $this->storedMachine()->insertedCoins()->toCounts());
        self::assertSame(125, $this->assertSinglePublishedEvent(CoinWasInserted::class)->balanceCents);
    }

    public function testFailsWhenTheMachineDoesNotExist(): void
    {
        $this->assertFailsWithoutSideEffects(
            MachineNotFound::class,
            fn () => ($this->handler)(new InsertCoinCommand(VendingMachineMother::ID, '0.25')),
        );
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('invalidInput')]
    public function testRejectsInvalidInputWithoutTouchingTheMachine(InsertCoinCommand $command, string $exception): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        $this->assertFailsWithoutSideEffects($exception, fn () => ($this->handler)($command));
    }

    /**
     * @return iterable<string, array{InsertCoinCommand, class-string<\Throwable>}>
     */
    public static function invalidInput(): iterable
    {
        $id = VendingMachineMother::ID;

        yield 'id that is not a uuid' => [new InsertCoinCommand('machine-1', '0.25'), InvalidUuid::class];
        yield 'denomination not accepted' => [new InsertCoinCommand($id, '0.50'), CoinNotAccepted::class];
        yield 'one cent' => [new InsertCoinCommand($id, '0.01'), CoinNotAccepted::class];
        yield 'not a number' => [new InsertCoinCommand($id, 'abc'), CoinNotAccepted::class];
        yield 'empty' => [new InsertCoinCommand($id, ''), CoinNotAccepted::class];
        yield 'negative' => [new InsertCoinCommand($id, '-0.25'), CoinNotAccepted::class];
    }
}
