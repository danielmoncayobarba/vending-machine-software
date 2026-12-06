<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Command\ReturnCoins;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Shared\Application\InMemoryEventPublisher;
use App\Tests\Support\Vending\Application\CommandHandlerTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\PurchaseItem\ItemPurchaser;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommandHandler;
use App\Vending\Application\Command\ReturnCoins\CoinReturner;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsCommand;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsCommandHandler;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsResult;
use App\Vending\Domain\Event\CoinsWereReturned;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Service\BacktrackingChangeCalculator;

final class ReturnCoinsCommandHandlerTest extends CommandHandlerTestCase
{
    private ReturnCoinsCommandHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new ReturnCoinsCommandHandler(
            new CoinReturner($this->repository, $this->eventPublisher, $this->clock),
        );
    }

    public function testStatementExampleTwoGivesBackTheInsertedCoins(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('0.10', '0.10');

        $result = ($this->handler)(new ReturnCoinsCommand(VendingMachineMother::ID));

        self::assertEquals(new ReturnCoinsResult(['0.10', '0.10']), $result);
        $machine = $this->storedMachine();
        self::assertTrue($machine->insertedCoins()->isEmpty());
        self::assertTrue($machine->availableChange()->equals(VendingMachineMother::tenOfEachCoin()));

        $event = $this->assertSinglePublishedEvent(CoinsWereReturned::class);
        self::assertSame([10 => 2], $event->coins);
    }

    public function testReturnsTheVeryCoinsInsertedHighestFirst(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('0.05', '1', '0.25', '0.05');

        $result = ($this->handler)(new ReturnCoinsCommand(VendingMachineMother::ID));

        self::assertSame(['1.00', '0.25', '0.05', '0.05'], $result->coins);
    }

    public function testWithNothingInsertedReturnsNothingAndPublishesNothing(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        $result = ($this->handler)(new ReturnCoinsCommand(VendingMachineMother::ID));

        self::assertSame([], $result->coins);
        self::assertSame([], $this->eventPublisher->events());
        self::assertTrue($this->storedMachine()->availableChange()->equals(VendingMachineMother::tenOfEachCoin()));
    }

    public function testCoinsSpentOnAPurchaseCannotBeReturned(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('1');
        $purchase = new PurchaseItemCommandHandler(new ItemPurchaser(
            $this->repository,
            new BacktrackingChangeCalculator(),
            new InMemoryEventPublisher(),
            $this->clock,
        ));
        $purchase(new PurchaseItemCommand(VendingMachineMother::ID, 'JUICE'));

        $result = ($this->handler)(new ReturnCoinsCommand(VendingMachineMother::ID));

        self::assertSame([], $result->coins);
        self::assertSame([], $this->eventPublisher->events());
    }

    public function testFailsWhenTheMachineDoesNotExist(): void
    {
        $this->assertFailsWithoutSideEffects(
            MachineNotFound::class,
            fn () => ($this->handler)(new ReturnCoinsCommand(VendingMachineMother::ID)),
        );
    }

    public function testRejectsAnIdThatIsNotAUuid(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());
        $this->givenInsertedCoins('0.25');

        $this->assertFailsWithoutSideEffects(
            InvalidUuid::class,
            fn () => ($this->handler)(new ReturnCoinsCommand('machine-1')),
        );
    }
}
