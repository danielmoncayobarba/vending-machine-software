<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\ValueObject;

use App\Vending\Domain\Exception\InvalidItemName;
use App\Vending\Domain\ValueObject\ItemName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItemNameTest extends TestCase
{
    public function testItTrimsSurroundingWhitespaceAndKeepsCase(): void
    {
        $name = ItemName::fromString('  Water ');

        self::assertSame('Water', $name->value());
        self::assertSame('Water', (string) $name);
    }

    #[DataProvider('validNames')]
    public function testItAcceptsValidNames(string $value): void
    {
        self::assertSame($value, ItemName::fromString($value)->value());
    }

    /** @return iterable<string, array{string}> */
    public static function validNames(): iterable
    {
        yield 'single character' => ['W'];
        yield 'with inner spaces' => ['Sparkling Water'];
        yield 'accented letters' => ['Agua con gas ñ'];
        yield 'exactly 64 ascii characters' => [str_repeat('a', 64)];
        yield 'exactly 64 multibyte characters' => [str_repeat('á', 64)];
    }

    #[DataProvider('invalidNames')]
    public function testItRejectsInvalidNames(string $value): void
    {
        $this->expectException(InvalidItemName::class);

        ItemName::fromString($value);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield '65 characters' => [str_repeat('a', 65)];
        yield '65 multibyte characters' => [str_repeat('á', 65)];
        yield 'inner newline' => ["Sparkling\nWater"];
        yield 'inner tab' => ["Sparkling\tWater"];
        yield 'null byte' => ["Wa\0ter"];
        yield 'invalid utf-8' => ["Wat\xC3er"];
    }

    public function testItsErrorHasAStableCodeAndNamesTheOffendingValue(): void
    {
        $tooLong = str_repeat('x', 65);

        try {
            ItemName::fromString($tooLong);
            self::fail('Expected InvalidItemName to be thrown.');
        } catch (InvalidItemName $error) {
            self::assertSame('invalid_item_name', $error->errorCode());
            self::assertStringContainsString($tooLong, $error->getMessage());
        }
    }

    public function testEqualityIsCaseSensitive(): void
    {
        self::assertTrue(ItemName::fromString('Water')->equals(ItemName::fromString(' Water ')));
        self::assertFalse(ItemName::fromString('Water')->equals(ItemName::fromString('water')));
    }
}
