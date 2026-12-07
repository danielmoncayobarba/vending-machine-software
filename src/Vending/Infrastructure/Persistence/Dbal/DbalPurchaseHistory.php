<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Persistence\Dbal;

use App\Vending\Application\ReadModel\PurchaseHistory;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Application\ReadModel\PurchaseStatus;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\MachineId;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/**
 * Stores the purchase history in the purchases table, one row per entry. Dates are kept in UTC.
 */
final readonly class DbalPurchaseHistory implements PurchaseHistory
{
    private const string DATE_FORMAT = 'Y-m-d H:i:s.u';

    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * A duplicate id turns the insert into an update that changes nothing. Unlike INSERT IGNORE
     * it does not hide any other error (a value that does not fit is still rejected), and
     * unlike catching the unique violation no failed statement is left inside the transaction
     * of the caller.
     */
    public function record(PurchaseRecord $record): void
    {
        $this->connection->executeStatement(
            'INSERT INTO purchases
                (id, machine_id, status, selector, product_name, price_cents, inserted_coins, change_coins, occurred_on)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            [
                $record->id,
                $record->machineId,
                $record->status->value,
                $record->selector,
                $record->productName,
                $record->priceCents,
                VendingMachineRowMapper::toJson(CoinStock::fromCounts($record->insertedCoins)),
                VendingMachineRowMapper::toJson(CoinStock::fromCounts($record->changeCoins)),
                $record->occurredOn->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT),
            ],
            [
                ParameterType::STRING,
                ParameterType::STRING,
                ParameterType::STRING,
                ParameterType::STRING,
                ParameterType::STRING,
                null === $record->priceCents ? ParameterType::NULL : ParameterType::INTEGER,
                ParameterType::STRING,
                ParameterType::STRING,
                ParameterType::STRING,
            ],
        );
    }

    public function ofMachine(MachineId $machineId, int $limit): array
    {
        // The id breaks ties between entries of the same microsecond: event ids are time-ordered UUIDs.
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, machine_id, status, selector, product_name, price_cents, inserted_coins, change_coins, occurred_on
               FROM purchases
              WHERE machine_id = ?
              ORDER BY occurred_on DESC, id DESC
              LIMIT ?',
            [$machineId->value(), $limit],
            [ParameterType::STRING, ParameterType::INTEGER],
        );

        return array_map(self::toRecord(...), $rows);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function toRecord(array $row): PurchaseRecord
    {
        return new PurchaseRecord(
            self::toString($row['id']),
            self::toString($row['machine_id']),
            PurchaseStatus::from(self::toString($row['status'])),
            null === $row['selector'] ? null : self::toString($row['selector']),
            null === $row['product_name'] ? null : self::toString($row['product_name']),
            null === $row['price_cents'] ? null : VendingMachineRowMapper::toInt($row['price_cents']),
            VendingMachineRowMapper::toCoinStock($row['inserted_coins'])->toCounts(),
            VendingMachineRowMapper::toCoinStock($row['change_coins'])->toCounts(),
            self::toDate($row['occurred_on']),
        );
    }

    private static function toDate(mixed $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat(self::DATE_FORMAT, self::toString($value), new \DateTimeZone('UTC'));
        if (false === $date) {
            throw new \UnexpectedValueException('A stored purchase date is not in the expected format.');
        }

        return $date;
    }

    private static function toString(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new \UnexpectedValueException(\sprintf('Expected a string column value, got %s.', get_debug_type($value)));
        }

        return $value;
    }
}
