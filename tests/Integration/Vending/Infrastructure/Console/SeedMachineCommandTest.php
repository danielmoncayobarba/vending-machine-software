<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Infrastructure\Console;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Application\Bus\Query\QueryBus;
use App\Tests\Support\Shared\Infrastructure\Persistence\DatabaseTestCase;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Query\GetItems\GetItemsQuery;
use App\Vending\Application\Query\GetItems\ItemResponse;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Console\SeedMachineCommand;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SeedMachineCommandTest extends DatabaseTestCase
{
    private CommandTester $tester;

    protected function setUp(): void
    {
        parent::setUp();
        self::assertNotNull(self::$kernel);
        $this->tester = new CommandTester(new Application(self::$kernel)->find('vending:seed'));
    }

    public function testItCreatesTheDefaultMachineWithTheStatementItemsAndChange(): void
    {
        $exitCode = $this->tester->execute([]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertStringContainsString(SeedMachineCommand::DEFAULT_MACHINE_ID, $this->tester->getDisplay());
        self::assertStringContainsString('created', $this->tester->getDisplay());
        self::assertSame(
            [['WATER', 'Water', '0.65', 10], ['JUICE', 'Juice', '1.00', 10], ['SODA', 'Soda', '1.50', 10]],
            $this->items(SeedMachineCommand::DEFAULT_MACHINE_ID),
        );
        self::assertSame(
            [Coin::FiveCents->value => 10, Coin::TenCents->value => 10, Coin::TwentyFiveCents->value => 10, Coin::One->value => 10],
            $this->availableChange(SeedMachineCommand::DEFAULT_MACHINE_ID),
        );
    }

    public function testRunningItAgainLeavesAMachineInUseUntouched(): void
    {
        $this->tester->execute([]);
        $this->commandBus()->dispatch(new InsertCoinCommand(SeedMachineCommand::DEFAULT_MACHINE_ID, '0.25'));
        $machine = $this->repository()->find(MachineId::fromString(SeedMachineCommand::DEFAULT_MACHINE_ID));
        $itemsBefore = $this->items(SeedMachineCommand::DEFAULT_MACHINE_ID);

        $exitCode = $this->tester->execute([]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertStringContainsString('already exists, nothing to do', $this->tester->getDisplay());
        self::assertEquals($machine, $this->repository()->find(MachineId::fromString(SeedMachineCommand::DEFAULT_MACHINE_ID)));
        self::assertSame($itemsBefore, $this->items(SeedMachineCommand::DEFAULT_MACHINE_ID));
    }

    public function testItSeedsTheMachineGivenAsArgument(): void
    {
        $machineId = MachineId::generate()->value();

        $exitCode = $this->tester->execute(['machine-id' => $machineId]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertStringContainsString($machineId, $this->tester->getDisplay());
        self::assertCount(3, $this->items($machineId));
        self::assertNull($this->repository()->find(MachineId::fromString(SeedMachineCommand::DEFAULT_MACHINE_ID)));
    }

    public function testAnInvalidMachineIdFailsWithAClearMessage(): void
    {
        $exitCode = $this->tester->execute(['machine-id' => 'not-a-uuid']);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertStringContainsString('"not-a-uuid" is not a valid UUID.', $this->tester->getDisplay());
    }

    /**
     * @return list<array{string, string, string, int}>
     */
    private function items(string $machineId): array
    {
        $queryBus = static::getContainer()->get(QueryBus::class);
        self::assertInstanceOf(QueryBus::class, $queryBus);

        return array_map(
            static fn (ItemResponse $item): array => [$item->selector, $item->name, $item->price, $item->quantity],
            $queryBus->ask(new GetItemsQuery($machineId))->items,
        );
    }

    /**
     * @return array<int, positive-int>
     */
    private function availableChange(string $machineId): array
    {
        $machine = $this->repository()->find(MachineId::fromString($machineId));
        self::assertNotNull($machine);

        return $machine->availableChange()->toCounts();
    }

    private function commandBus(): CommandBus
    {
        $commandBus = static::getContainer()->get(CommandBus::class);
        self::assertInstanceOf(CommandBus::class, $commandBus);

        return $commandBus;
    }

    private function repository(): VendingMachineRepository
    {
        $repository = static::getContainer()->get(VendingMachineRepository::class);
        self::assertInstanceOf(VendingMachineRepository::class, $repository);

        return $repository;
    }
}
