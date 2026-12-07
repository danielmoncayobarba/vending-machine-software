<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Vending\Application\Command\AddItem\AddItemCommand;
use App\Vending\Application\Command\CreateMachine\CreateMachineCommand;
use App\Vending\Application\Command\ServiceMachine\ServiceMachineCommand;

/**
 * Creates the demo machine of the statement: Water, Juice and Soda, ten units each, and ten coins of every kind as change.
 */
final readonly class MachineSeeder
{
    /** @var list<array{selector: string, name: string, price: string, quantity: int}> */
    private const array ITEMS = [
        ['selector' => 'WATER', 'name' => 'Water', 'price' => '0.65', 'quantity' => 10],
        ['selector' => 'JUICE', 'name' => 'Juice', 'price' => '1.00', 'quantity' => 10],
        ['selector' => 'SODA', 'name' => 'Soda', 'price' => '1.50', 'quantity' => 10],
    ];

    /** @var list<array{coin: string, count: int}> */
    private const array AVAILABLE_CHANGE = [
        ['coin' => '0.05', 'count' => 10],
        ['coin' => '0.10', 'count' => 10],
        ['coin' => '0.25', 'count' => 10],
        ['coin' => '1.00', 'count' => 10],
    ];

    public function __construct(private CommandBus $commandBus)
    {
    }

    /**
     * Fails with MachineAlreadyExists when there is already a machine with that id, leaving it untouched.
     */
    public function seed(string $machineId): void
    {
        $this->commandBus->dispatch(new CreateMachineCommand($machineId));

        foreach (self::ITEMS as $item) {
            $this->commandBus->dispatch(new AddItemCommand(
                $machineId,
                $item['selector'],
                $item['name'],
                $item['price'],
                $item['quantity'],
            ));
        }
        $this->commandBus->dispatch(new ServiceMachineCommand($machineId, self::AVAILABLE_CHANGE, []));
    }
}
