<?php

declare(strict_types=1);

namespace App\Vending\Domain\Repository;

use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\ValueObject\MachineId;

interface VendingMachineRepository
{
    public function find(MachineId $id): ?VendingMachine;

    /**
     * Inserts the machine or updates it if one with the same id is already stored.
     *
     * Optimistic locking: saving fails, and stores nothing, if the stored machine changed since
     * this very instance was obtained with find, or if a new machine's id is already taken.
     *
     * @throws ConcurrentMachineModification
     */
    public function save(VendingMachine $machine): void;
}
