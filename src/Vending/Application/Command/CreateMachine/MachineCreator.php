<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\CreateMachine;

use App\Shared\Application\Event\EventPublisher;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Exception\MachineAlreadyExists;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\MachineId;
use Psr\Clock\ClockInterface;

final readonly class MachineCreator
{
    public function __construct(
        private VendingMachineRepository $repository,
        private EventPublisher $eventPublisher,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws MachineAlreadyExists
     */
    public function create(MachineId $id): void
    {
        if (null !== $this->repository->find($id)) {
            throw MachineAlreadyExists::withId($id);
        }

        $machine = VendingMachine::create($id, $this->clock->now());

        $this->repository->save($machine);
        $this->eventPublisher->publish(...$machine->pullDomainEvents());
    }
}
