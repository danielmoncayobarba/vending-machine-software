<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Persistence\Dbal;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Aggregate\Item;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;

/**
 * Translates between the machine aggregate and the rows of the machines and machine_items tables.
 */
final class VendingMachineRowMapper
{
    /**
     * @param array<string, mixed>       $machineRow available_change and inserted_coins
     * @param list<array<string, mixed>> $itemRows   selector, name, price_cents and quantity, in position order
     */
    public static function toMachine(MachineId $id, array $machineRow, array $itemRows): VendingMachine
    {
        return VendingMachine::restore(
            $id,
            array_map(self::toItem(...), $itemRows),
            self::toCoinStock($machineRow['available_change'] ?? null),
            self::toCoinStock($machineRow['inserted_coins'] ?? null),
        );
    }

    /**
     * @return list<array{selector: string, name: string, price_cents: int, quantity: int, position: int}>
     */
    public static function toItemRows(VendingMachine $machine): array
    {
        $rows = [];
        foreach ($machine->items() as $position => $item) {
            $rows[] = [
                'selector' => $item->selector()->value(),
                'name' => $item->name()->value(),
                'price_cents' => $item->price()->cents(),
                'quantity' => $item->quantity()->value(),
                'position' => $position,
            ];
        }

        return $rows;
    }

    /**
     * Counts by value in cents, e.g. {"5": 10, "25": 4}. Forced to an object so an empty
     * stock is stored as {} and not as the empty list [].
     */
    public static function toJson(CoinStock $coins): string
    {
        return json_encode($coins->toCounts(), \JSON_FORCE_OBJECT | \JSON_THROW_ON_ERROR);
    }

    public static function toInt(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }
        if (\is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new \UnexpectedValueException(\sprintf('Expected an integer column value, got %s.', get_debug_type($value)));
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function toItem(array $row): Item
    {
        return Item::create(
            Selector::fromString(self::toString($row['selector'] ?? null)),
            ItemName::fromString(self::toString($row['name'] ?? null)),
            Money::fromCents(self::toInt($row['price_cents'] ?? null)),
            Quantity::fromInt(self::toInt($row['quantity'] ?? null)),
        );
    }

    public static function toCoinStock(mixed $json): CoinStock
    {
        $counts = json_decode(self::toString($json), true, flags: \JSON_THROW_ON_ERROR);
        if (!\is_array($counts)) {
            throw new \UnexpectedValueException('A stored coin stock is not a JSON object.');
        }

        $countsByCents = [];
        foreach ($counts as $cents => $count) {
            $countsByCents[self::toInt($cents)] = self::toInt($count);
        }

        return CoinStock::fromCounts($countsByCents);
    }

    private static function toString(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new \UnexpectedValueException(\sprintf('Expected a string column value, got %s.', get_debug_type($value)));
        }

        return $value;
    }
}
