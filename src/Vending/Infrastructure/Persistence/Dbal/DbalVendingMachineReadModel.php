<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Persistence\Dbal;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Application\Query\GetInsertedCoins\InsertedCoinsResponse;
use App\Vending\Application\Query\GetItems\ItemResponse;
use App\Vending\Application\Query\GetItems\ItemsResponse;
use App\Vending\Application\ReadModel\VendingMachineReadModel;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use Doctrine\DBAL\Connection;

/**
 * Answers queries straight from the tables. Reads change nothing, so they need neither the
 * aggregate, which exists to guard writes, nor the repository's version tracking: each query
 * goes from rows to the response in a single statement, without locks. Value objects are only
 * used to format amounts the same way the domain does.
 */
final readonly class DbalVendingMachineReadModel implements VendingMachineReadModel
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function items(MachineId $machineId): ItemsResponse
    {
        // Starting from machines tells an unknown machine (no rows at all) from one without
        // items (a single row whose item columns are NULL) in one statement, so one snapshot.
        $rows = $this->connection->fetchAllAssociative(
            'SELECT i.selector, i.name, i.price_cents, i.quantity
               FROM machines m
               LEFT JOIN machine_items i ON i.machine_id = m.id
              WHERE m.id = ?
              ORDER BY i.position',
            [$machineId->value()],
        );

        if ([] === $rows) {
            throw MachineNotFound::withId($machineId);
        }

        $items = [];
        foreach ($rows as $row) {
            if (null === $row['selector']) {
                continue;
            }

            $items[] = new ItemResponse(
                self::toString($row['selector']),
                self::toString($row['name']),
                Money::fromCents(VendingMachineRowMapper::toInt($row['price_cents']))->toDecimalString(),
                VendingMachineRowMapper::toInt($row['quantity']),
            );
        }

        return new ItemsResponse($items);
    }

    public function insertedCoins(MachineId $machineId): InsertedCoinsResponse
    {
        $json = $this->connection->fetchOne('SELECT inserted_coins FROM machines WHERE id = ?', [$machineId->value()]);

        if (false === $json) {
            throw MachineNotFound::withId($machineId);
        }

        $coins = VendingMachineRowMapper::toCoinStock($json);

        return new InsertedCoinsResponse(
            $coins->total()->toDecimalString(),
            array_map(static fn (Coin $coin): string => $coin->toDecimalString(), $coins->coins()),
        );
    }

    private static function toString(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new \UnexpectedValueException(\sprintf('Expected a string column value, got %s.', get_debug_type($value)));
        }

        return $value;
    }
}
