<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Shared\Domain\FakeId;
use App\Tests\Support\Shared\Domain\OtherFakeId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UuidTest extends TestCase
{
    private const string VALUE = '0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1b';

    public function testItGeneratesAVersion7Uuid(): void
    {
        $id = FakeId::generate();

        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $id->value());
    }

    public function testGeneratedUuidsAreUniqueAndTimeOrdered(): void
    {
        $first = FakeId::generate();
        $second = FakeId::generate();

        self::assertFalse($first->equals($second));
        self::assertLessThan(0, strcmp($first->value(), $second->value()));
    }

    public function testItIsCreatedFromAValidString(): void
    {
        $id = FakeId::fromString(self::VALUE);

        self::assertSame(self::VALUE, $id->value());
        self::assertSame(self::VALUE, (string) $id);
    }

    public function testItAcceptsAnyUuidVersion(): void
    {
        $version4 = '9b2f4c1e-3a5d-4f6e-8b7c-1d2e3f4a5b6c';

        self::assertSame($version4, FakeId::fromString($version4)->value());
    }

    public function testItNormalisesToLowercase(): void
    {
        $id = FakeId::fromString(strtoupper(self::VALUE));

        self::assertSame(self::VALUE, $id->value());
        self::assertTrue($id->equals(FakeId::fromString(self::VALUE)));
    }

    #[DataProvider('invalidUuids')]
    public function testItRejectsInvalidStrings(string $value): void
    {
        $this->expectException(InvalidUuid::class);

        FakeId::fromString($value);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidUuids(): iterable
    {
        yield 'empty' => [''];
        yield 'random text' => ['not-a-uuid'];
        yield 'one character short' => ['0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1'];
        yield 'non hexadecimal character' => ['0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1z'];
        yield 'without dashes' => ['0193a1b27c3d7e4f8a5b6c7d8e9f0a1b'];
    }

    public function testItsErrorHasAStableCodeAndNamesTheOffendingValue(): void
    {
        try {
            FakeId::fromString('not-a-uuid');
            self::fail('Expected InvalidUuid to be thrown.');
        } catch (InvalidUuid $error) {
            self::assertSame('invalid_uuid', $error->errorCode());
            self::assertStringContainsString('not-a-uuid', $error->getMessage());
        }
    }

    public function testIdentifiersAreEqualOnlyWithTheSameValueAndClass(): void
    {
        self::assertTrue(FakeId::fromString(self::VALUE)->equals(FakeId::fromString(self::VALUE)));
        self::assertFalse(FakeId::fromString(self::VALUE)->equals(OtherFakeId::fromString(self::VALUE)));
    }
}
