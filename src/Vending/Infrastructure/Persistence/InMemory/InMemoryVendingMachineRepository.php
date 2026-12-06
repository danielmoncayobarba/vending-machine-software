<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Persistence\InMemory;

use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\MachineId;

/**
 * Keeps each machine as a serialized snapshot so it behaves like a real database: callers never
 * share mutable state with what is stored, changes only count once they are saved, and saving
 * over someone else's changes fails just as the DBAL repository does.
 */
final class InMemoryVendingMachineRepository implements VendingMachineRepository
{
    /** @var array<string, array{snapshot: string, version: int}> stored machines by id */
    private array $stored = [];

    /**
     * The version each loaded instance was read at. It lives here and not in the aggregate,
     * keyed by the object itself, so the entry goes away when the caller drops the machine.
     *
     * @var \WeakMap<VendingMachine, int>
     */
    private \WeakMap $loadedVersions;

    public function __construct()
    {
        $this->loadedVersions = new \WeakMap();
    }

    public function find(MachineId $id): ?VendingMachine
    {
        $stored = $this->stored[$id->value()] ?? null;
        if (null === $stored) {
            return null;
        }

        $machine = self::restore($stored['snapshot']);
        $this->loadedVersions[$machine] = $stored['version'];

        return $machine;
    }

    public function save(VendingMachine $machine): void
    {
        $id = $machine->id()->value();
        $storedVersion = $this->stored[$id]['version'] ?? null;
        $loadedVersion = $this->loadedVersions[$machine] ?? null;

        if ($storedVersion !== $loadedVersion) {
            throw ConcurrentMachineModification::withId($machine->id());
        }

        // Pending events are not state: a database would not keep them, and storing them would
        // hand them back on the next find and get them published twice. They are dropped from a
        // copy so the caller can still pull them from the machine it passed in.
        $copy = self::restore(serialize($machine));
        $copy->pullDomainEvents();

        $version = ($storedVersion ?? 0) + 1;
        $this->stored[$id] = ['snapshot' => serialize($copy), 'version' => $version];
        $this->loadedVersions[$machine] = $version;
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
