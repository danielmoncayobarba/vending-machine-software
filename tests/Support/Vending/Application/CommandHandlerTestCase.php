<?php

declare(strict_types=1);

namespace App\Tests\Support\Vending\Application;

use App\Shared\Domain\Event\DomainEvent;
use App\Tests\Support\Shared\Application\InMemoryEventPublisher;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\InsertCoin\CoinInserter;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommandHandler;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryVendingMachineRepository;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * Runs a write use case through its real handler and service against in-memory doubles,
 * always on the machine with id VendingMachineMother::ID.
 */
abstract class CommandHandlerTestCase extends TestCase
{
    protected InMemoryVendingMachineRepository $repository;
    protected InMemoryEventPublisher $eventPublisher;
    protected MockClock $clock;

    protected function setUp(): void
    {
        $this->repository = new InMemoryVendingMachineRepository();
        $this->eventPublisher = new InMemoryEventPublisher();
        // Later than VendingMachineMother::occurredOn(), so an event stamped with the clock is told apart.
        $this->clock = new MockClock(new \DateTimeImmutable('2026-03-02 09:30:00'));
    }

    protected function givenMachine(VendingMachine $machine): void
    {
        $this->repository->save($machine);
    }

    /**
     * Inserts the coins through the real use case, but publishing to a separate publisher so the
     * test only sees the events of the action it checks.
     */
    protected function givenInsertedCoins(string ...$coins): void
    {
        $handler = new InsertCoinCommandHandler(new CoinInserter($this->repository, new InMemoryEventPublisher(), $this->clock));
        foreach ($coins as $coin) {
            $handler(new InsertCoinCommand(VendingMachineMother::ID, $coin));
        }
    }

    protected function storedMachine(): VendingMachine
    {
        $machine = $this->repository->find(MachineId::fromString(VendingMachineMother::ID));
        self::assertNotNull($machine, 'The machine was not stored.');

        return $machine;
    }

    /**
     * @template T of DomainEvent
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function assertSinglePublishedEvent(string $class): DomainEvent
    {
        $events = $this->eventPublisher->events();
        self::assertCount(1, $events);
        $event = $events[0];
        self::assertInstanceOf($class, $event);
        self::assertSame(VendingMachineMother::ID, $event->aggregateId);
        self::assertEquals($this->clock->now(), $event->occurredOn);

        return $event;
    }

    /**
     * Runs the action expecting it to fail with $exception and to leave no trace: the stored
     * machine (or its absence) is exactly as before and nothing is published.
     *
     * @param class-string<\Throwable> $exception
     */
    protected function assertFailsWithoutSideEffects(string $exception, callable $action): void
    {
        $before = $this->repository->find(MachineId::fromString(VendingMachineMother::ID));

        try {
            $action();
            self::fail(\sprintf('Expected %s to be thrown.', $exception));
        } catch (AssertionFailedError $failure) {
            throw $failure;
        } catch (\Throwable $error) {
            self::assertInstanceOf($exception, $error);
        }

        self::assertEquals($before, $this->repository->find(MachineId::fromString(VendingMachineMother::ID)));
        self::assertSame([], $this->eventPublisher->events());
    }
}
