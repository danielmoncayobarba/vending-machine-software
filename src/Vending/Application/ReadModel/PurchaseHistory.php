<?php

declare(strict_types=1);

namespace App\Vending\Application\ReadModel;

use App\Vending\Domain\ValueObject\MachineId;

/**
 * Append-only history of what each machine sold or gave back, projected from domain events.
 */
interface PurchaseHistory
{
    /**
     * Recording an id that is already there changes nothing, so an event delivered twice
     * leaves a single entry.
     */
    public function record(PurchaseRecord $record): void;

    /**
     * @param positive-int $limit
     *
     * @return list<PurchaseRecord> most recent first, at most $limit
     */
    public function ofMachine(MachineId $machineId, int $limit): array;
}
