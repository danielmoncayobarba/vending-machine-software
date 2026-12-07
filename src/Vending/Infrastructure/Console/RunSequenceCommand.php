<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console;

use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Console\Sequence\InvalidSequence;
use App\Vending\Infrastructure\Console\Sequence\SequenceParser;
use App\Vending\Infrastructure\Console\Sequence\SequenceRunner;
use App\Vending\Infrastructure\Console\Sequence\StatementOutput;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The statement's examples, typed as they are written. It drives the same use cases as the HTTP API.
 */
#[AsCommand(
    name: 'vending:run',
    description: 'Runs a sequence of customer actions written as in the statement, e.g. "1, 0.25, 0.25, GET-SODA"',
)]
final class RunSequenceCommand extends Command
{
    public function __construct(
        private readonly SequenceParser $parser,
        private readonly SequenceRunner $runner,
        private readonly StatementOutput $statementOutput,
        private readonly MachineSeeder $seeder,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('sequence', InputArgument::REQUIRED, 'Comma-separated actions: coins (1, 0.25, 0.10, 0.05), RETURN-COIN and GET-<selector>')
            ->addOption('machine', null, InputOption::VALUE_REQUIRED, 'UUID of an existing machine to use instead of the seeded one')
            ->addOption('new-machine', null, InputOption::VALUE_NONE, 'Run the sequence on a newly created machine with the seeded stock')
            ->setHelp(<<<'HELP'
                Runs the actions one after another on a machine and prints, on a single line, everything it hands out:
                the selector of each item bought followed by its change, and the coins of each RETURN-COIN.

                  <info>php %command.full_name% "1, 0.25, 0.25, GET-SODA"</info>          prints SODA
                  <info>php %command.full_name% "0.10, 0.10, RETURN-COIN"</info>          prints 0.10, 0.10
                  <info>php %command.full_name% --new-machine "1, GET-WATER"</info>      prints WATER, 0.25, 0.10

                It uses the seeded machine unless <comment>--machine</comment> or <comment>--new-machine</comment> is given.
                The machine lives in the database, so coins inserted in one run are still there in the next.

                Exit codes: 0 when every action succeeds, 1 when the machine refuses one (what it handed out
                until then is printed, the earlier actions stay applied and the error goes to stderr),
                2 when the sequence or the options are invalid (nothing is run).
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;

        $sequence = $input->getArgument('sequence');
        \assert(\is_string($sequence));
        $machine = $input->getOption('machine');
        \assert(null === $machine || \is_string($machine));
        $newMachine = (bool) $input->getOption('new-machine');

        if (null !== $machine && $newMachine) {
            $errorOutput->writeln('The --machine and --new-machine options cannot be used together.', OutputInterface::OUTPUT_RAW);

            return Command::INVALID;
        }

        try {
            $steps = $this->parser->parse($sequence);
        } catch (InvalidSequence $error) {
            $errorOutput->writeln($error->getMessage(), OutputInterface::OUTPUT_RAW);

            return Command::INVALID;
        }

        if ($newMachine) {
            $machine = MachineId::generate()->value();
            $this->seeder->seed($machine);
            $errorOutput->writeln(\sprintf('Created machine %s.', $machine), OutputInterface::OUTPUT_RAW | OutputInterface::VERBOSITY_VERBOSE);
        }

        $run = $this->runner->run($machine ?? SeedMachineCommand::DEFAULT_MACHINE_ID, $steps);

        $line = $this->statementOutput->line($run->deliveries);
        if ('' !== $line) {
            $output->writeln($line, OutputInterface::OUTPUT_RAW);
        }

        if (null !== $run->failure) {
            $errorOutput->writeln($run->failure->getMessage(), OutputInterface::OUTPUT_RAW);

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
