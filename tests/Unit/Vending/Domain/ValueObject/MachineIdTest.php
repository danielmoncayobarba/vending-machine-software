<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Shared\Domain\FakeId;
use App\Vending\Domain\ValueObject\MachineId;
use PHPUnit\Framework\TestCase;

final class MachineIdTest extends TestCase
{
    private const string VALUE = '0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1b';

    public function testItGeneratesANewIdentifier(): void
    {
        $id = MachineId::generate();

        self::assertTrue($id->equals(MachineId::fromString($id->value())));
        self::assertFalse($id->equals(MachineId::generate()));
    }

    public function testItIsRebuiltFromAString(): void
    {
        $id = MachineId::fromString(self::VALUE);

        self::assertSame(self::VALUE, $id->value());
        self::assertTrue($id->equals(MachineId::fromString(self::VALUE)));
    }

    public function testItRejectsInvalidValues(): void
    {
        $this->expectException(InvalidUuid::class);

        MachineId::fromString('not-a-uuid');
    }

    public function testItIsNotEqualToAnotherKindOfIdentifierWithTheSameValue(): void
    {
        self::assertFalse(MachineId::fromString(self::VALUE)->equals(FakeId::fromString(self::VALUE)));
    }
}
