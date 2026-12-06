<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Infrastructure\Persistence;

use App\Tests\Support\Shared\Infrastructure\Persistence\DatabaseTestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class DatabaseConnectionTest extends DatabaseTestCase
{
    public function testItConnectsToTheTestDatabase(): void
    {
        self::assertSame(1, $this->fetchInt('SELECT 1'));
        self::assertSame('vending_test', $this->connection()->fetchOne('SELECT DATABASE()'));
    }

    /**
     * @param list<string> $expectedColumns
     */
    #[TestWith(['machines', ['id', 'available_change', 'inserted_coins', 'version']])]
    #[TestWith(['machine_items', ['machine_id', 'selector', 'name', 'price_cents', 'quantity', 'position']])]
    public function testTheMigrationsCreatedTheTable(string $table, array $expectedColumns): void
    {
        $columns = $this->connection()->fetchFirstColumn(
            'SELECT column_name FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ?
             ORDER BY ordinal_position',
            [$table],
        );

        self::assertSame($expectedColumns, $columns);
    }

    /**
     * Runs twice with the same rows: the second run would hit a duplicate primary key, and
     * find rows left behind, if the tables were not emptied between tests.
     */
    #[TestWith(['first run'])]
    #[TestWith(['second run'])]
    public function testEveryTestStartsWithEmptyTables(string $run): void
    {
        self::assertSame(0, $this->fetchInt('SELECT COUNT(*) FROM machines'), $run);
        self::assertSame(0, $this->fetchInt('SELECT COUNT(*) FROM machine_items'), $run);

        $connection = $this->connection();

        $machineId = '0193a5e4-7b1c-7f00-8000-000000000001';
        $connection->insert('machines', [
            'id' => $machineId,
            'available_change' => '{}',
            'inserted_coins' => '{}',
            'version' => 1,
        ]);
        $connection->insert('machine_items', [
            'machine_id' => $machineId,
            'selector' => 'WATER',
            'name' => 'Water',
            'price_cents' => 65,
            'quantity' => 10,
            'position' => 0,
        ]);

        self::assertSame(1, $this->fetchInt('SELECT COUNT(*) FROM machine_items'), $run);
    }

    private function fetchInt(string $sql): int
    {
        $value = $this->connection()->fetchOne($sql);
        self::assertIsNumeric($value);

        return (int) $value;
    }
}
