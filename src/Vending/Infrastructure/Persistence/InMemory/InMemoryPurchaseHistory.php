<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Persistence\InMemory;

use App\Vending\Application\ReadModel\PurchaseHistory;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Domain\ValueObject\MachineId;

/**
 * Keeps the entries in an array keyed by id, which makes recording an id twice a no-op,
 * as the primary key does in the database.
 */
final class InMemoryPurchaseHistory implements PurchaseHistory
{
    /** @var array<string, PurchaseRecord> */
    private array $records = [];

    public function record(PurchaseRecord $record): void
    {
        $this->records[$record->id] ??= $record;
    }

    public function ofMachine(MachineId $machineId, int $limit): array
    {
        $records = array_filter(
            $this->records,
            static fn (PurchaseRecord $record): bool => $record->machineId === $machineId->value(),
        );

        // Same order as the database: most recent first, ties broken by the time-ordered id.
        usort($records, static fn (PurchaseRecord $a, PurchaseRecord $b): int => [$b->occurredOn, $b->id] <=> [$a->occurredOn, $a->id]);

        return \array_slice($records, 0, $limit);
    }
}
