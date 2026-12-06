<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Infrastructure\Persistence;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Boots the kernel against the real test database and empties the application tables
 * before every test. Tests are not wrapped in a transaction on purpose: concurrency tests
 * need several real connections that see each other's commits.
 */
abstract class DatabaseTestCase extends KernelTestCase
{
    use EmptiesDatabase;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->emptyDatabase();
    }
}
