<?php

declare(strict_types=1);

namespace App\Vending\Domain\Repository;

use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\ValueObject\MachineId;

interface VendingMachineRepository
{
    public function find(MachineId $id): ?VendingMachine;

    /**
     * Inserts the machine or updates it if one with the same id is already stored.
     */
    public function save(VendingMachine $machine): void;
}
