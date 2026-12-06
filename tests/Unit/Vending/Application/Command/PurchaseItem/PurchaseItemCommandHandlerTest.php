<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Command\PurchaseItem;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Vending\Application\CommandHandlerTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\PurchaseItem\ItemPurchaser;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommandHandler;
use App\Vending\Application\Command\PurchaseItem\PurchaseResult;
use App\Vending\Domain\Event\ItemWasPurchased;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\Exception\InsufficientFunds;
use App\Vending\Domain\Exception\InvalidSelector;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Service\BacktrackingChangeCalculator;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\Attributes\DataProvider;

final class PurchaseItemCommandHandlerTest extends CommandHandlerTestCase
{
    private PurchaseItemCommandHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new PurchaseItemCommandHandler(new ItemPurchaser(
            $this->repository,
            new BacktrackingChangeCalculator(),
            $this->eventPublisher,
            $this->clock,
        ));
    }

    public function testStatementExampleOneSellsASodaPaidExactlyWithNoChange(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('1', '0.25', '0.25');

        $result = ($this->handler)(new PurchaseItemCommand(VendingMachineMother::ID, 'SODA'));

        self::assertEquals(new PurchaseResult('SODA', 'Soda', []), $result);

        $machine = $this->storedMachine();
        self::assertSame(9, $machine->item(Selector::fromString('SODA'))->quantity()->value());
        self::assertTrue($machine->insertedCoins()->isEmpty());
        self::assertTrue($machine->availableChange()->equals(
            VendingMachineMother::tenOfEachCoin()->add(Coin::One)->add(Coin::TwentyFiveCents, 2),
        ));

        $event = $this->assertSinglePublishedEvent(ItemWasPurchased::class);
        self::assertSame('SODA', $event->selector);
        self::assertSame('Soda', $event->name);
        self::assertSame(150, $event->priceCents);
        self::assertSame([25 => 2, 100 => 1], $event->insertedCoins);
        self::assertSame([], $event->changeCoins);
    }

    public function testStatementExampleThreeSellsAWaterAndGivesTheChangeHighestCoinFirst(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('1');

        $result = ($this->handler)(new PurchaseItemCommand(VendingMachineMother::ID, 'WATER'));

        self::assertEquals(new PurchaseResult('WATER', 'Water', ['0.25', '0.10']), $result);

        $machine = $this->storedMachine();
        self::assertSame(9, $machine->item(Selector::fromString('WATER'))->quantity()->value());
        self::assertTrue($machine->insertedCoins()->isEmpty());
        self::assertSame([5 => 10, 10 => 9, 25 => 9, 100 => 11], $machine->availableChange()->toCounts());

        $event = $this->assertSinglePublishedEvent(ItemWasPurchased::class);
        self::assertSame([100 => 1], $event->insertedCoins);
        self::assertSame([10 => 1, 25 => 1], $event->changeCoins);
    }

    public function testTheSelectorIsNormalisedBeforeLookingTheItemUp(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('1');

        $result = ($this->handler)(new PurchaseItemCommand(VendingMachineMother::ID, ' juice '));

        self::assertEquals(new PurchaseResult('JUICE', 'Juice', []), $result);
    }

    public function testFailsWhenTheMachineDoesNotExist(): void
    {
        $this->assertFailsWithoutSideEffects(
            MachineNotFound::class,
            fn () => ($this->handler)(new PurchaseItemCommand(VendingMachineMother::ID, 'WATER')),
        );
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('invalidInput')]
    public function testRejectsInvalidInputWithoutTouchingTheMachine(PurchaseItemCommand $command, string $exception): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('1');

        $this->assertFailsWithoutSideEffects($exception, fn () => ($this->handler)($command));
    }

    /**
     * @return iterable<string, array{PurchaseItemCommand, class-string<\Throwable>}>
     */
    public static function invalidInput(): iterable
    {
        yield 'id that is not a uuid' => [new PurchaseItemCommand('machine-1', 'WATER'), InvalidUuid::class];
        yield 'empty selector' => [new PurchaseItemCommand(VendingMachineMother::ID, ''), InvalidSelector::class];
        yield 'selector with symbols' => [new PurchaseItemCommand(VendingMachineMother::ID, 'GET-WATER!'), InvalidSelector::class];
    }

    public function testWithoutEnoughMoneyNothingIsSoldAndTheCustomerKeepsTheBalance(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('1', '0.25');

        $this->assertFailsWithoutSideEffects(
            InsufficientFunds::class,
            fn () => ($this->handler)(new PurchaseItemCommand(VendingMachineMother::ID, 'SODA')),
        );
        self::assertSame(125, $this->storedMachine()->insertedAmount()->cents());
    }

    public function testWhenTheExactChangeCannotBeGivenNothingIsSold(): void
    {
        $this->givenMachine(VendingMachineMother::stocked(CoinStock::empty()));
        $this->givenInsertedCoins('1');

        $this->assertFailsWithoutSideEffects(
            ChangeNotAvailable::class,
            fn () => ($this->handler)(new PurchaseItemCommand(VendingMachineMother::ID, 'WATER')),
        );
    }

    public function testASoldOutItemCannotBeBought(): void
    {
        $this->givenMachine(VendingMachineMother::stocked(quantity: 0));
        $this->givenInsertedCoins('1');

        $this->assertFailsWithoutSideEffects(
            ItemSoldOut::class,
            fn () => ($this->handler)(new PurchaseItemCommand(VendingMachineMother::ID, 'WATER')),
        );
    }

    public function testAnItemTheMachineDoesNotSellCannotBeBought(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('1');

        $this->assertFailsWithoutSideEffects(
            ItemNotFound::class,
            fn () => ($this->handler)(new PurchaseItemCommand(VendingMachineMother::ID, 'COFFEE')),
        );
    }
}
