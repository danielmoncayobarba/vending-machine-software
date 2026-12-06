<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Persistence\Dbal;

use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\MachineId;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\ParameterType;

/**
 * Stores each machine as a row in machines plus one row per item in machine_items, with
 * optimistic locking on the machines.version column.
 */
final class DbalVendingMachineRepository implements VendingMachineRepository
{
    /**
     * The version each loaded instance was read at. It lives here and not in the aggregate,
     * so the domain knows nothing about locking; keyed by the object itself, the entry goes
     * away when the caller drops the machine.
     *
     * @var \WeakMap<VendingMachine, int>
     */
    private \WeakMap $loadedVersions;

    public function __construct(
        private readonly Connection $connection,
    ) {
        $this->loadedVersions = new \WeakMap();
    }

    public function find(MachineId $id): ?VendingMachine
    {
        // One transaction so both reads come from the same snapshot of the machine.
        [$machineRow, $itemRows] = $this->connection->transactional(static fn (Connection $connection): array => [
            $connection->fetchAssociative(
                'SELECT available_change, inserted_coins, version FROM machines WHERE id = ?',
                [$id->value()],
            ),
            $connection->fetchAllAssociative(
                'SELECT selector, name, price_cents, quantity FROM machine_items WHERE machine_id = ? ORDER BY position',
                [$id->value()],
            ),
        ]);

        if (false === $machineRow) {
            return null;
        }

        $machine = VendingMachineRowMapper::toMachine($id, $machineRow, $itemRows);
        $this->loadedVersions[$machine] = VendingMachineRowMapper::toInt($machineRow['version']);

        return $machine;
    }

    public function save(VendingMachine $machine): void
    {
        $version = $this->connection->transactional(function () use ($machine): int {
            $version = $this->saveMachineRow($machine);
            $this->replaceItemRows($machine);

            return $version;
        });

        // Only after the commit: if anything failed, the instance keeps the version it was loaded at.
        $this->loadedVersions[$machine] = $version;
    }

    /**
     * The machine row is written on every save, even when only an item changed, so that its
     * version alone guards the whole aggregate.
     *
     * @return int the version now stored
     */
    private function saveMachineRow(VendingMachine $machine): int
    {
        $loadedVersion = $this->loadedVersions[$machine] ?? null;

        if (null === $loadedVersion) {
            try {
                $this->connection->insert('machines', [
                    'id' => $machine->id()->value(),
                    'available_change' => VendingMachineRowMapper::toJson($machine->availableChange()),
                    'inserted_coins' => VendingMachineRowMapper::toJson($machine->insertedCoins()),
                    'version' => 1,
                ], ['version' => ParameterType::INTEGER]);
            } catch (UniqueConstraintViolationException) {
                // A new instance whose id is taken would otherwise overwrite someone else's machine.
                throw ConcurrentMachineModification::withId($machine->id());
            }

            return 1;
        }

        $updated = $this->connection->executeStatement(
            'UPDATE machines SET available_change = ?, inserted_coins = ?, version = ? WHERE id = ? AND version = ?',
            [
                VendingMachineRowMapper::toJson($machine->availableChange()),
                VendingMachineRowMapper::toJson($machine->insertedCoins()),
                $loadedVersion + 1,
                $machine->id()->value(),
                $loadedVersion,
            ],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER, ParameterType::STRING, ParameterType::INTEGER],
        );

        if (1 !== $updated) {
            throw ConcurrentMachineModification::withId($machine->id());
        }

        return $loadedVersion + 1;
    }

    /**
     * Deleting and inserting again is simpler than diffing, costs little for the handful of
     * items a machine holds, and cannot race: the conditional write of the machine row above
     * already holds its lock until the commit.
     */
    private function replaceItemRows(VendingMachine $machine): void
    {
        $this->connection->delete('machine_items', ['machine_id' => $machine->id()->value()]);

        foreach (VendingMachineRowMapper::toItemRows($machine) as $row) {
            $this->connection->insert(
                'machine_items',
                ['machine_id' => $machine->id()->value()] + $row,
                [
                    'price_cents' => ParameterType::INTEGER,
                    'quantity' => ParameterType::INTEGER,
                    'position' => ParameterType::INTEGER,
                ],
            );
        }
    }
}
