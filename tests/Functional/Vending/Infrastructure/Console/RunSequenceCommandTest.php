<?php

declare(strict_types=1);

namespace App\Tests\Functional\Vending\Infrastructure\Console;

use App\Shared\Application\Bus\Query\QueryBus;
use App\Tests\Support\Shared\Infrastructure\Persistence\DatabaseTestCase;
use App\Vending\Application\Query\GetItems\GetItemsQuery;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Console\SeedMachineCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The console adapter end to end: the real kernel, command bus and test database.
 */
final class RunSequenceCommandTest extends DatabaseTestCase
{
    #[DataProvider('statementExamples')]
    public function testItPrintsTheStatementExamplesExactly(string $sequence, string $expected): void
    {
        $tester = $this->runSequence($sequence, ['--new-machine' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame($expected."\n", $tester->getDisplay());
        self::assertSame('', $tester->getErrorOutput());
    }

    /** @return iterable<string, array{string, string}> */
    public static function statementExamples(): iterable
    {
        yield 'exact payment for a soda' => ['1, 0.25, 0.25, GET-SODA', 'SODA'];
        yield 'return coin' => ['0.10, 0.10, RETURN-COIN', '0.10, 0.10'];
        yield 'overpayment for a water' => ['1, GET-WATER', 'WATER, 0.25, 0.10'];
        yield 'several deliveries on one line' => ['1, GET-WATER, 0.10, RETURN-COIN', 'WATER, 0.25, 0.10, 0.10'];
        yield 'returned coins in the statement notation' => ['1, 0.25, RETURN-COIN', '1, 0.25'];
        yield 'lowercase keywords' => ['1, 0.25, 0.25, get-soda', 'SODA'];
    }

    public function testItUsesTheSeededMachineByDefault(): void
    {
        $this->seedDefaultMachine();

        $tester = $this->runSequence('1, GET-WATER');

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame("WATER, 0.25, 0.10\n", $tester->getDisplay());
        self::assertSame(9, $this->quantityOf(SeedMachineCommand::DEFAULT_MACHINE_ID, 'WATER'));
    }

    #[DataProvider('sequencesSplitAcrossRuns')]
    public function testTheMachineKeepsItsStateBetweenRuns(string $firstRun, string $secondRun, string $expected): void
    {
        $this->seedDefaultMachine();

        $first = $this->runSequence($firstRun);
        $second = $this->runSequence($secondRun);

        self::assertSame(Command::SUCCESS, $first->getStatusCode());
        self::assertSame('', $first->getDisplay());
        self::assertSame(Command::SUCCESS, $second->getStatusCode());
        self::assertSame($expected."\n", $second->getDisplay());
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function sequencesSplitAcrossRuns(): iterable
    {
        yield 'purchase paid in an earlier run' => ['1, 0.25', '0.25, GET-SODA', 'SODA'];
        yield 'coins returned in a later run' => ['0.10, 0.10', 'RETURN-COIN', '0.10, 0.10'];
    }

    public function testItPrintsNothingWhenTheSequenceHandsNothingOut(): void
    {
        $this->seedDefaultMachine();

        $tester = $this->runSequence('0.25, 0.10');

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame('', $tester->getDisplay());
        self::assertSame('', $tester->getErrorOutput());
    }

    public function testItRunsOnTheMachineGivenAsOption(): void
    {
        $this->seedDefaultMachine();
        $machineId = MachineId::generate()->value();
        $this->seed($machineId);

        $tester = $this->runSequence('1, GET-WATER', ['--machine' => $machineId]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame("WATER, 0.25, 0.10\n", $tester->getDisplay());
        self::assertSame(9, $this->quantityOf($machineId, 'WATER'));
        self::assertSame(10, $this->quantityOf(SeedMachineCommand::DEFAULT_MACHINE_ID, 'WATER'));
    }

    public function testANewMachineLeavesTheSeededOneUntouched(): void
    {
        $this->seedDefaultMachine();
        $this->runSequence('0.25');

        $tester = $this->runSequence('1, GET-WATER', ['--new-machine' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame("WATER, 0.25, 0.10\n", $tester->getDisplay());
        self::assertSame(2, $this->machineCount());
        self::assertSame(10, $this->quantityOf(SeedMachineCommand::DEFAULT_MACHINE_ID, 'WATER'));
        self::assertSame("0.25\n", $this->runSequence('RETURN-COIN')->getDisplay());
    }

    public function testARefusedStepStopsTheSequenceAfterPrintingWhatWasHandedOut(): void
    {
        $this->seedDefaultMachine();

        $tester = $this->runSequence('0.10, RETURN-COIN, 0.25, GET-SODA, 1');

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame("0.10\n", $tester->getDisplay());
        self::assertSame("Item \"SODA\" costs 1.50 but only 0.25 has been inserted.\n", $tester->getErrorOutput());
        // The coin inserted before the refused purchase is still in; the one after it never was.
        self::assertSame("0.25\n", $this->runSequence('RETURN-COIN')->getDisplay());
    }

    #[DataProvider('refusedSequences')]
    public function testItReportsWhyTheMachineRefusedAStep(string $sequence, string $error): void
    {
        $this->seedDefaultMachine();

        $tester = $this->runSequence($sequence);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame('', $tester->getDisplay());
        self::assertStringContainsString($error, $tester->getErrorOutput());
    }

    /** @return iterable<string, array{string, string}> */
    public static function refusedSequences(): iterable
    {
        yield 'coin not accepted' => ['0.50', '"0.50" is not an accepted coin'];
        yield 'unknown selector' => ['1, GET-COFFEE', 'COFFEE'];
        yield 'insufficient funds' => ['0.25, GET-SODA', 'only 0.25 has been inserted'];
    }

    /**
     * @param array<string, string> $options
     */
    #[DataProvider('missingMachines')]
    public function testItFailsOnAMachineThatDoesNotExist(array $options, string $error): void
    {
        $tester = $this->runSequence('0.25', $options);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame('', $tester->getDisplay());
        self::assertStringContainsString($error, $tester->getErrorOutput());
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function missingMachines(): iterable
    {
        yield 'seeded machine not created yet' => [[], \sprintf('There is no machine with id "%s".', SeedMachineCommand::DEFAULT_MACHINE_ID)];
        yield 'unknown machine' => [['--machine' => '00000000-0000-7000-8000-0000000000ff'], 'There is no machine with id "00000000-0000-7000-8000-0000000000ff".'];
        yield 'invalid id' => [['--machine' => 'not-a-uuid'], '"not-a-uuid" is not a valid UUID.'];
    }

    #[DataProvider('invalidSequences')]
    public function testItRunsNothingWhenTheSequenceIsInvalid(string $sequence, string $error): void
    {
        $this->seedDefaultMachine();

        $tester = $this->runSequence($sequence);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
        self::assertSame('', $tester->getDisplay());
        self::assertStringContainsString($error, $tester->getErrorOutput());
        self::assertSame('', $this->runSequence('RETURN-COIN')->getDisplay(), 'No coin was inserted.');
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidSequences(): iterable
    {
        yield 'unknown token after a coin' => ['0.25, FOO', 'Unknown token "FOO" at position 2'];
        yield 'empty token' => ['0.25, , RETURN-COIN', 'Token 2 of the sequence is empty'];
        yield 'GET- without a selector' => ['0.25, GET-', 'Token "GET-" at position 2 has no selector'];
        yield 'empty sequence' => ['', 'The sequence is empty'];
    }

    public function testMachineAndNewMachineCannotBeCombined(): void
    {
        $tester = $this->runSequence('0.25', ['--machine' => SeedMachineCommand::DEFAULT_MACHINE_ID, '--new-machine' => true]);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
        self::assertSame('', $tester->getDisplay());
        self::assertStringContainsString('--machine and --new-machine options cannot be used together', $tester->getErrorOutput());
        self::assertSame(0, $this->machineCount());
    }

    /**
     * @param array<string, string|bool> $options
     */
    private function runSequence(string $sequence, array $options = []): CommandTester
    {
        $tester = $this->tester('vending:run');
        $tester->execute(['sequence' => $sequence, ...$options], ['capture_stderr_separately' => true]);

        return $tester;
    }

    private function seedDefaultMachine(): void
    {
        $this->seed(SeedMachineCommand::DEFAULT_MACHINE_ID);
    }

    private function seed(string $machineId): void
    {
        self::assertSame(Command::SUCCESS, $this->tester('vending:seed')->execute(['machine-id' => $machineId]));
    }

    private function tester(string $command): CommandTester
    {
        self::assertNotNull(self::$kernel);

        return new CommandTester(new Application(self::$kernel)->find($command));
    }

    private function quantityOf(string $machineId, string $selector): int
    {
        $queryBus = static::getContainer()->get(QueryBus::class);
        self::assertInstanceOf(QueryBus::class, $queryBus);

        foreach ($queryBus->ask(new GetItemsQuery($machineId))->items as $item) {
            if ($selector === $item->selector) {
                return $item->quantity;
            }
        }

        self::fail(\sprintf('Machine %s has no item %s.', $machineId, $selector));
    }

    private function machineCount(): int
    {
        $count = $this->connection()->fetchOne('SELECT COUNT(*) FROM machines');
        self::assertIsNumeric($count);

        return (int) $count;
    }
}
