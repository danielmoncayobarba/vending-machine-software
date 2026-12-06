<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Persistence\InMemory;

use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\MachineId;

/**
 * Keeps each machine as a serialized snapshot so it behaves like a real database: callers never
 * share mutable state with what is stored, and changes only count once they are saved.
 */
final class InMemoryVendingMachineRepository implements VendingMachineRepository
{
    /** @var array<string, string> serialized machines by id */
    private array $snapshots = [];

    public function find(MachineId $id): ?VendingMachine
    {
        $snapshot = $this->snapshots[$id->value()] ?? null;

        return null === $snapshot ? null : self::restore($snapshot);
    }

    public function save(VendingMachine $machine): void
    {
        // Pending events are not state: a database would not keep them, and storing them would
        // hand them back on the next find and get them published twice. They are dropped from a
        // copy so the caller can still pull them from the machine it passed in.
        $copy = self::restore(serialize($machine));
        $copy->pullDomainEvents();

        $this->snapshots[$machine->id()->value()] = serialize($copy);
    }

    private static function restore(string $snapshot): VendingMachine
    {
        $machine = unserialize($snapshot);
        if (!$machine instanceof VendingMachine) {
            throw new \LogicException('A stored snapshot does not hold a vending machine.');
        }

        return $machine;
    }
}
