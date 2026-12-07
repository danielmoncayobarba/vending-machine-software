<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Application;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Application\Event\EventPublisher;
use App\Shared\Infrastructure\Bus\Command\DbalTransactionMiddleware;
use App\Shared\Infrastructure\Bus\Command\MessengerCommandBus;
use App\Tests\Support\Shared\Application\FakeVoidCommand;
use App\Tests\Support\Shared\Application\InterferingClock;
use App\Tests\Support\Shared\Infrastructure\Bus\DoctrineTransportTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Event\CoinWasInserted;
use App\Vending\Domain\Event\ItemWasPurchased;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Selector;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;

/**
 * The state of the machine and the events it raised are committed together or not at all,
 * against MySQL and the real Doctrine transport.
 */
final class CommandTransactionTest extends DoctrineTransportTestCase
{
    private VendingMachineRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $repository = self::getContainer()->get(VendingMachineRepository::class);
        self::assertInstanceOf(VendingMachineRepository::class, $repository);
        $this->repository = $repository;
        $this->repository->save(VendingMachineMother::stocked());
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    /**
     * The use case reads the clock between loading and saving the machine, a moment when the
     * repository holds no transaction of its own open.
     */
    public function testTheRealCommandBusHandlesTheCommandInsideATransaction(): void
    {
        $insideTransaction = null;
        Clock::set(new InterferingClock(function () use (&$insideTransaction): void {
            $insideTransaction = $this->connection()->isTransactionActive();
        }, times: 1));

        $this->commandBus()->dispatch(new InsertCoinCommand(VendingMachineMother::ID, '1'));

        self::assertTrue($insideTransaction);
        self::assertFalse($this->connection()->isTransactionActive());
    }

    public function testASuccessfulCommandCommitsTheNewStateAndQueuesOneMessagePerEvent(): void
    {
        $commandBus = $this->commandBus();

        $commandBus->dispatch(new InsertCoinCommand(VendingMachineMother::ID, '1'));
        $commandBus->dispatch(new PurchaseItemCommand(VendingMachineMother::ID, 'WATER'));

        self::assertSame([CoinWasInserted::class, ItemWasPurchased::class], array_map(
            static fn (object $message): string => $message::class,
            $this->queuedMessages(),
        ));
        self::assertSame(3, $this->machineVersion());
        self::assertSame(9, $this->machine()->item(Selector::fromString('WATER'))->quantity()->value());
    }

    public function testAFailureAfterSavingAndPublishingRollsBackTheStateAndTheEvents(): void
    {
        $bus = $this->busHandlingWith(function (): void {
            $machine = $this->machine();
            $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
            $this->repository->save($machine);
            $this->eventPublisher()->publish(...$machine->pullDomainEvents());

            throw new \RuntimeException('Something failed after the events were published.');
        });

        try {
            $bus->dispatch(new FakeVoidCommand());
            self::fail('The failure should have reached the caller.');
        } catch (\RuntimeException) {
        }

        self::assertSame(1, $this->machineVersion());
        self::assertSame([], $this->machine()->insertedCoins()->toCounts());
        self::assertSame(0, $this->storedMessageCount());
    }

    /**
     * The repository opens its own transaction to save; inside the command one it becomes a
     * savepoint, and its conflict undoes the earlier save and the events of the whole command.
     */
    public function testAConflictInsideTheCommandRollsBackEverythingTheCommandDidBefore(): void
    {
        $bus = $this->busHandlingWith(function (): void {
            $stale = $this->machine();
            $machine = $this->machine();
            $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
            $this->repository->save($machine);
            $this->eventPublisher()->publish(...$machine->pullDomainEvents());

            $stale->insertCoin(Coin::TwentyFiveCents, VendingMachineMother::occurredOn());
            $this->repository->save($stale);
        });

        try {
            $bus->dispatch(new FakeVoidCommand());
            self::fail('Saving the stale machine should have conflicted.');
        } catch (ConcurrentMachineModification) {
        }

        self::assertSame(1, $this->machineVersion());
        self::assertSame([], $this->machine()->insertedCoins()->toCounts());
        self::assertSame(0, $this->storedMessageCount());
    }

    /**
     * A command bus built like the real one (transaction middleware right before the handler),
     * with a handler of the test's own, since no real use case fails after publishing.
     *
     * @param \Closure(): void $handler
     */
    private function busHandlingWith(\Closure $handler): CommandBus
    {
        return new MessengerCommandBus(new MessageBus([
            new DbalTransactionMiddleware($this->connection()),
            new HandleMessageMiddleware(new HandlersLocator([FakeVoidCommand::class => [$handler]])),
        ]));
    }

    private function commandBus(): CommandBus
    {
        $commandBus = self::getContainer()->get(CommandBus::class);
        self::assertInstanceOf(CommandBus::class, $commandBus);

        return $commandBus;
    }

    private function eventPublisher(): EventPublisher
    {
        $publisher = self::getContainer()->get(EventPublisher::class);
        self::assertInstanceOf(EventPublisher::class, $publisher);

        return $publisher;
    }

    private function machine(): VendingMachine
    {
        $machine = $this->repository->find(MachineId::fromString(VendingMachineMother::ID));
        self::assertNotNull($machine);

        return $machine;
    }

    private function machineVersion(): int
    {
        $version = $this->connection()->fetchOne('SELECT version FROM machines WHERE id = ?', [VendingMachineMother::ID]);
        self::assertIsInt($version);

        return $version;
    }
}
