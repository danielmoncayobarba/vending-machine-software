<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Command\AddItem;

use App\Shared\Domain\Exception\InvalidMoney;
use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Vending\Application\CommandHandlerTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\AddItem\AddItemCommand;
use App\Vending\Application\Command\AddItem\AddItemCommandHandler;
use App\Vending\Application\Command\AddItem\ItemAdder;
use App\Vending\Domain\Event\ItemWasAdded;
use App\Vending\Domain\Exception\InvalidItemName;
use App\Vending\Domain\Exception\InvalidItemPrice;
use App\Vending\Domain\Exception\InvalidQuantity;
use App\Vending\Domain\Exception\InvalidSelector;
use App\Vending\Domain\Exception\ItemAlreadyExists;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\Attributes\DataProvider;

final class AddItemCommandHandlerTest extends CommandHandlerTestCase
{
    private AddItemCommandHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new AddItemCommandHandler(
            new ItemAdder($this->repository, $this->eventPublisher, $this->clock),
        );
    }

    public function testStoresTheNewItemAndPublishesThatItWasAdded(): void
    {
        $this->givenMachine(VendingMachineMother::empty());

        ($this->handler)(new AddItemCommand(VendingMachineMother::ID, 'a1', 'Crisps', '0.65', 5));

        $item = $this->storedMachine()->item(Selector::fromString('A1'));
        self::assertSame('Crisps', $item->name()->value());
        self::assertSame(65, $item->price()->cents());
        self::assertSame(5, $item->quantity()->value());

        $event = $this->assertSinglePublishedEvent(ItemWasAdded::class);
        self::assertSame('A1', $event->selector);
        self::assertSame('Crisps', $event->name);
        self::assertSame(65, $event->priceCents);
        self::assertSame(5, $event->quantity);
    }

    public function testFailsWhenTheMachineDoesNotExist(): void
    {
        $this->assertFailsWithoutSideEffects(
            MachineNotFound::class,
            fn () => ($this->handler)(new AddItemCommand(VendingMachineMother::ID, 'A1', 'Crisps', '0.65', 5)),
        );
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('invalidInput')]
    public function testRejectsInvalidInputWithoutTouchingTheMachine(AddItemCommand $command, string $exception): void
    {
        $this->givenMachine(VendingMachineMother::empty());

        $this->assertFailsWithoutSideEffects($exception, fn () => ($this->handler)($command));
    }

    /**
     * @return iterable<string, array{AddItemCommand, class-string<\Throwable>}>
     */
    public static function invalidInput(): iterable
    {
        $id = VendingMachineMother::ID;

        yield 'id that is not a uuid' => [new AddItemCommand('machine-1', 'A1', 'Crisps', '0.65', 5), InvalidUuid::class];
        yield 'selector with spaces' => [new AddItemCommand($id, 'A 1', 'Crisps', '0.65', 5), InvalidSelector::class];
        yield 'empty selector' => [new AddItemCommand($id, '', 'Crisps', '0.65', 5), InvalidSelector::class];
        yield 'blank name' => [new AddItemCommand($id, 'A1', '   ', '0.65', 5), InvalidItemName::class];
        yield 'price with three decimals' => [new AddItemCommand($id, 'A1', 'Crisps', '0.655', 5), InvalidMoney::class];
        yield 'negative price' => [new AddItemCommand($id, 'A1', 'Crisps', '-1', 5), InvalidMoney::class];
        yield 'price that is not a number' => [new AddItemCommand($id, 'A1', 'Crisps', 'abc', 5), InvalidMoney::class];
        yield 'negative quantity' => [new AddItemCommand($id, 'A1', 'Crisps', '0.65', -1), InvalidQuantity::class];
    }

    public function testRefusesAnItemPricedAtZero(): void
    {
        $this->givenMachine(VendingMachineMother::empty());

        $this->assertFailsWithoutSideEffects(
            InvalidItemPrice::class,
            fn () => ($this->handler)(new AddItemCommand(VendingMachineMother::ID, 'A1', 'Crisps', '0', 5)),
        );
    }

    public function testRefusesASelectorAlreadyInUse(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        $this->assertFailsWithoutSideEffects(
            ItemAlreadyExists::class,
            fn () => ($this->handler)(new AddItemCommand(VendingMachineMother::ID, 'water', 'Sparkling water', '0.80', 5)),
        );
    }
}
