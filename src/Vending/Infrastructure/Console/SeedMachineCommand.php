<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Domain\Exception\DomainError;
use App\Vending\Application\Command\AddItem\AddItemCommand;
use App\Vending\Application\Command\CreateMachine\CreateMachineCommand;
use App\Vending\Application\Command\ServiceMachine\ServiceMachineCommand;
use App\Vending\Domain\Exception\MachineAlreadyExists;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'vending:seed',
    description: 'Creates a vending machine stocked with Water, Juice and Soda and some change, unless it already exists',
)]
final class SeedMachineCommand extends Command
{
    public const string DEFAULT_MACHINE_ID = '00000000-0000-7000-8000-000000000001';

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

    public function __construct(private readonly CommandBus $commandBus)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('machine-id', InputArgument::OPTIONAL, 'UUID of the machine to seed', self::DEFAULT_MACHINE_ID);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $machineId = $input->getArgument('machine-id');
        \assert(\is_string($machineId));

        try {
            $this->commandBus->dispatch(new CreateMachineCommand($machineId));
        } catch (MachineAlreadyExists) {
            // The container runs this on every start: an existing machine is left untouched, never reset.
            $io->writeln(\sprintf('Machine %s already exists, nothing to do.', $machineId));

            return Command::SUCCESS;
        } catch (DomainError $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        }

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

        $io->writeln(\sprintf('Machine %s created with Water, Juice, Soda and some change.', $machineId));

        return Command::SUCCESS;
    }
}
