<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\InsertCoin;

use App\Shared\Application\Event\EventPublisher;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use Psr\Clock\ClockInterface;

final readonly class CoinInserter
{
    public function __construct(
        private VendingMachineRepository $repository,
        private EventPublisher $eventPublisher,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws MachineNotFound
     */
    public function insert(MachineId $id, Coin $coin): InsertCoinResult
    {
        $machine = $this->repository->find($id) ?? throw MachineNotFound::withId($id);

        $machine->insertCoin($coin, $this->clock->now());

        $this->repository->save($machine);
        $this->eventPublisher->publish(...$machine->pullDomainEvents());

        return new InsertCoinResult($machine->insertedAmount()->toDecimalString());
    }
}
