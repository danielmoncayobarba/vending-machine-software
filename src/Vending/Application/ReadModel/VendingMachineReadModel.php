<?php

declare(strict_types=1);

namespace App\Vending\Application\ReadModel;

use App\Vending\Application\Query\GetInsertedCoins\InsertedCoinsResponse;
use App\Vending\Application\Query\GetItems\ItemsResponse;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\ValueObject\MachineId;

/**
 * Answers the read side straight from storage, already shaped as responses, so queries
 * never load the aggregate.
 */
interface VendingMachineReadModel
{
    /**
     * @throws MachineNotFound
     */
    public function items(MachineId $machineId): ItemsResponse;

    /**
     * @throws MachineNotFound
     */
    public function insertedCoins(MachineId $machineId): InsertedCoinsResponse;
}
