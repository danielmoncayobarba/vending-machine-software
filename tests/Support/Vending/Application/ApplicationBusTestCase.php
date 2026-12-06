<?php

declare(strict_types=1);

namespace App\Tests\Support\Vending\Application;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Application\Bus\Query\QueryBus;
use App\Vending\Application\Command\AddItem\AddItemCommand;
use App\Vending\Application\Command\CreateMachine\CreateMachineCommand;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Command\ServiceMachine\ServiceMachineCommand;
use App\Vending\Application\Query\GetInsertedCoins\GetInsertedCoinsQuery;
use App\Vending\Application\Query\GetInsertedCoins\InsertedCoinsResponse;
use App\Vending\Application\Query\GetItems\GetItemsQuery;
use App\Vending\Domain\ValueObject\MachineId;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Talks to the application only through the real buses of the booted kernel. Every test
 * works on a machine of its own, so it relies neither on earlier tests nor on the storage.
 */
abstract class ApplicationBusTestCase extends KernelTestCase
{
    protected CommandBus $commandBus;
    protected QueryBus $queryBus;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();

        $commandBus = $container->get(CommandBus::class);
        self::assertInstanceOf(CommandBus::class, $commandBus);
        $this->commandBus = $commandBus;

        $queryBus = $container->get(QueryBus::class);
        self::assertInstanceOf(QueryBus::class, $queryBus);
        $this->queryBus = $queryBus;
    }

    protected function newMachineId(): string
    {
        return MachineId::generate()->value();
    }

    /**
     * Creates a machine with Water (0.65), Juice (1.00) and Soda (1.50), $quantity units each,
     * and ten coins of every denomination as change, through the setup use cases.
     */
    protected function givenStockedMachine(int $quantity = 10): string
    {
        $machineId = $this->newMachineId();

        $this->commandBus->dispatch(new CreateMachineCommand($machineId));
        $this->commandBus->dispatch(new AddItemCommand($machineId, 'WATER', 'Water', '0.65', 0));
        $this->commandBus->dispatch(new AddItemCommand($machineId, 'JUICE', 'Juice', '1.00', 0));
        $this->commandBus->dispatch(new AddItemCommand($machineId, 'SODA', 'Soda', '1.50', 0));
        $this->commandBus->dispatch(new ServiceMachineCommand(
            $machineId,
            [
                ['coin' => '0.05', 'count' => 10],
                ['coin' => '0.10', 'count' => 10],
                ['coin' => '0.25', 'count' => 10],
                ['coin' => '1', 'count' => 10],
            ],
            [
                ['selector' => 'WATER', 'quantity' => $quantity],
                ['selector' => 'JUICE', 'quantity' => $quantity],
                ['selector' => 'SODA', 'quantity' => $quantity],
            ],
        ));

        return $machineId;
    }

    protected function givenInsertedCoins(string $machineId, string ...$coins): void
    {
        foreach ($coins as $coin) {
            $this->commandBus->dispatch(new InsertCoinCommand($machineId, $coin));
        }
    }

    protected function quantityOf(string $machineId, string $selector): int
    {
        foreach ($this->queryBus->ask(new GetItemsQuery($machineId))->items as $item) {
            if ($item->selector === $selector) {
                return $item->quantity;
            }
        }

        self::fail(\sprintf('Item "%s" is not in the machine.', $selector));
    }

    protected function insertedCoins(string $machineId): InsertedCoinsResponse
    {
        return $this->queryBus->ask(new GetInsertedCoinsQuery($machineId));
    }
}
