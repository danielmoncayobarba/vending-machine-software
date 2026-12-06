<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\Exception\MachineAlreadyExists;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\ValueObject\MachineId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MachineExceptionsTest extends TestCase
{
    #[DataProvider('errors')]
    public function testItHasAStableCodeAndAMessageWithTheMachineId(DomainError $error, string $expectedCode): void
    {
        self::assertSame($expectedCode, $error->errorCode());
        self::assertStringContainsString(VendingMachineMother::ID, $error->getMessage());
    }

    /** @return iterable<string, array{DomainError, string}> */
    public static function errors(): iterable
    {
        $id = MachineId::fromString(VendingMachineMother::ID);

        yield 'machine not found' => [MachineNotFound::withId($id), 'machine_not_found'];
        yield 'machine already exists' => [MachineAlreadyExists::withId($id), 'machine_already_exists'];
        yield 'concurrent machine modification' => [ConcurrentMachineModification::withId($id), 'concurrent_modification'];
    }
}
