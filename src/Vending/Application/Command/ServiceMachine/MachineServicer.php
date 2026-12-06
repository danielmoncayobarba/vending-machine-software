<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\ServiceMachine;

use App\Shared\Application\Event\EventPublisher;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\ItemStockLevel;
use App\Vending\Domain\ValueObject\MachineId;
use Psr\Clock\ClockInterface;

final readonly class MachineServicer
{
    public function __construct(
        private VendingMachineRepository $repository,
        private EventPublisher $eventPublisher,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param list<ItemStockLevel> $stockLevels
     *
     * @throws MachineNotFound
     * @throws ItemNotFound
     */
    public function service(MachineId $id, CoinStock $availableChange, array $stockLevels): void
    {
        $machine = $this->repository->find($id) ?? throw MachineNotFound::withId($id);

        $machine->service($availableChange, $stockLevels, $this->clock->now());

        $this->repository->save($machine);
        $this->eventPublisher->publish(...$machine->pullDomainEvents());
    }
}
