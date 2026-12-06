<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Infrastructure\Persistence;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Boots the kernel against the real test database and empties the application tables
 * before every test. Tests are not wrapped in a transaction on purpose: concurrency tests
 * need several real connections that see each other's commits.
 */
abstract class DatabaseTestCase extends KernelTestCase
{
    /**
     * Deleted in this order, so list child tables before the tables they reference.
     *
     * @var list<string>
     */
    private const array TABLES = [
        'machine_items',
        'machines',
    ];

    protected function setUp(): void
    {
        self::bootKernel();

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
