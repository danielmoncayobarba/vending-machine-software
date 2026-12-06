<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Command\CreateMachine;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Vending\Application\CommandHandlerTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\CreateMachine\CreateMachineCommand;
use App\Vending\Application\Command\CreateMachine\CreateMachineCommandHandler;
use App\Vending\Application\Command\CreateMachine\MachineCreator;
use App\Vending\Domain\Event\MachineWasCreated;
use App\Vending\Domain\Exception\MachineAlreadyExists;

final class CreateMachineCommandHandlerTest extends CommandHandlerTestCase
{
    private CreateMachineCommandHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new CreateMachineCommandHandler(
            new MachineCreator($this->repository, $this->eventPublisher, $this->clock),
        );
    }

    public function testStoresAnEmptyMachineAndPublishesThatItWasCreated(): void
    {
        ($this->handler)(new CreateMachineCommand(VendingMachineMother::ID));

        $machine = $this->storedMachine();
        self::assertSame(VendingMachineMother::ID, $machine->id()->value());
        self::assertSame([], $machine->items());
        self::assertTrue($machine->availableChange()->isEmpty());
        self::assertTrue($machine->insertedCoins()->isEmpty());
        $this->assertSinglePublishedEvent(MachineWasCreated::class);
    }

    public function testRefusesAnIdAlreadyTakenAndLeavesTheExistingMachineUntouched(): void
    {
        $this->givenMachine(VendingMachineMother::stocked());

        $this->assertFailsWithoutSideEffects(
            MachineAlreadyExists::class,
            fn () => ($this->handler)(new CreateMachineCommand(VendingMachineMother::ID)),
        );
    }

    public function testRejectsAnIdThatIsNotAUuid(): void
    {
        $this->assertFailsWithoutSideEffects(
            InvalidUuid::class,
            fn () => ($this->handler)(new CreateMachineCommand('machine-1')),
        );
    }
}
