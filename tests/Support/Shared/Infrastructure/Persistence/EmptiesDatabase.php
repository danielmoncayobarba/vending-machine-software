<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Infrastructure\Persistence;

use Doctrine\DBAL\Connection;

/**
 * Empties the application tables of the real test database, for test cases that boot the kernel.
 */
trait EmptiesDatabase
{
    /**
     * Deleted in this order, so list child tables before the tables they reference.
     *
     * @var list<string>
     */
    private const array TABLES = [
        'messenger_messages',
        'purchases',
        'machine_items',
        'machines',
    ];

    protected function emptyDatabase(): void
    {
        foreach (self::TABLES as $table) {
            $this->connection()->executeStatement('DELETE FROM '.$table);
        }
    }

    protected function connection(): Connection
    {
        $connection = static::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }
}
