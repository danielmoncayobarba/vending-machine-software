<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Command\ServiceMachine;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Vending\Application\CommandHandlerTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\ServiceMachine\MachineServicer;
use App\Vending\Application\Command\ServiceMachine\ServiceMachineCommand;
use App\Vending\Application\Command\ServiceMachine\ServiceMachineCommandHandler;
use App\Vending\Domain\Event\MachineWasServiced;
use App\Vending\Domain\Exception\CoinNotAccepted;
use App\Vending\Domain\Exception\InvalidCoinStock;
use App\Vending\Domain\Exception\InvalidQuantity;
use App\Vending\Domain\Exception\InvalidSelector;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\Attributes\DataProvider;

final class ServiceMachineCommandHandlerTest extends CommandHandlerTestCase
{
    private ServiceMachineCommandHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new ServiceMachineCommandHandler(
            new MachineServicer($this->repository, $this->eventPublisher, $this->clock),
        );
    }

    public function testReplacesTheChangeBoxSetsTheListedQuantitiesAndPublishesTheService(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        ($this->handler)(new ServiceMachineCommand(
            VendingMachineMother::ID,
            [['coin' => '0.25', 'count' => 4], ['coin' => '1', 'count' => 2], ['coin' => '0.25', 'count' => 1]],
            [['selector' => 'water', 'quantity' => 3]],
        ));

        $machine = $this->storedMachine();
        self::assertSame([25 => 5, 100 => 2], $machine->availableChange()->toCounts());
        self::assertSame(3, $machine->item(Selector::fromString('WATER'))->quantity()->value());
        self::assertSame(10, $machine->item(Selector::fromString('JUICE'))->quantity()->value());

        $event = $this->assertSinglePublishedEvent(MachineWasServiced::class);
        self::assertSame([25 => 5, 100 => 2], $event->availableChange);
        self::assertSame([['selector' => 'WATER', 'quantity' => 3]], $event->itemQuantities);
    }

    public function testAnEmptyChangeListLeavesTheChangeBoxEmpty(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        ($this->handler)(new ServiceMachineCommand(VendingMachineMother::ID, [], []));

        self::assertTrue($this->storedMachine()->availableChange()->equals(CoinStock::empty()));
        $this->assertSinglePublishedEvent(MachineWasServiced::class);
    }

    public function testFailsWhenTheMachineDoesNotExist(): void
    {
        $this->assertFailsWithoutSideEffects(
            MachineNotFound::class,
            fn () => ($this->handler)(new ServiceMachineCommand(VendingMachineMother::ID, [], [])),
        );
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('invalidInput')]
    public function testRejectsInvalidInputWithoutTouchingTheMachine(ServiceMachineCommand $command, string $exception): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        $this->assertFailsWithoutSideEffects($exception, fn () => ($this->handler)($command));
    }

    /**
     * @return iterable<string, array{ServiceMachineCommand, class-string<\Throwable>}>
     */
    public static function invalidInput(): iterable
    {
        $id = VendingMachineMother::ID;

        yield 'id that is not a uuid' => [new ServiceMachineCommand('machine-1', [], []), InvalidUuid::class];
        yield 'coin the machine does not accept' => [new ServiceMachineCommand($id, [['coin' => '0.50', 'count' => 1]], []), CoinNotAccepted::class];
        yield 'coin that is not a number' => [new ServiceMachineCommand($id, [['coin' => 'abc', 'count' => 1]], []), CoinNotAccepted::class];
        yield 'negative coin count' => [new ServiceMachineCommand($id, [['coin' => '0.25', 'count' => -1]], []), InvalidCoinStock::class];
        yield 'invalid selector' => [new ServiceMachineCommand($id, [], [['selector' => 'A 1', 'quantity' => 1]]), InvalidSelector::class];
        yield 'negative quantity' => [new ServiceMachineCommand($id, [], [['selector' => 'WATER', 'quantity' => -1]]), InvalidQuantity::class];
    }

    public function testAnUnknownSelectorAbortsTheWholeService(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        $this->assertFailsWithoutSideEffects(
            ItemNotFound::class,
            fn () => ($this->handler)(new ServiceMachineCommand(
                VendingMachineMother::ID,
                [['coin' => '1', 'count' => 3]],
                [['selector' => 'WATER', 'quantity' => 1], ['selector' => 'COFFEE', 'quantity' => 1]],
            )),
        );
    }
}
