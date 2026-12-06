<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\ValueObject;

use App\Vending\Domain\Exception\InvalidSelector;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SelectorTest extends TestCase
{
    #[DataProvider('equivalentSpellings')]
    public function testItNormalisesCaseAndSurroundingWhitespace(string $value): void
    {
        $selector = Selector::fromString($value);

        self::assertSame('WATER', $selector->value());
        self::assertSame('WATER', (string) $selector);
        self::assertTrue($selector->equals(Selector::fromString('WATER')));
    }

    /** @return iterable<string, array{string}> */
    public static function equivalentSpellings(): iterable
    {
        yield 'lowercase' => ['water'];
        yield 'surrounded by spaces' => [' Water '];
        yield 'uppercase' => ['WATER'];
    }

    #[DataProvider('validSelectors')]
    public function testItAcceptsValidSelectors(string $value): void
    {
        self::assertSame($value, Selector::fromString($value)->value());
    }

    /** @return iterable<string, array{string}> */
    public static function validSelectors(): iterable
    {
        yield 'letter and digit' => ['A1'];
        yield 'with dash' => ['SODA-ZERO'];
        yield 'with underscore' => ['ITEM_2'];
        yield 'single character' => ['X'];
        yield 'starting with a digit' => ['1A'];
        yield 'exactly 32 characters' => [str_repeat('A', 32)];
    }

    #[DataProvider('invalidSelectors')]
    public function testItRejectsInvalidSelectors(string $value): void
    {
        $this->expectException(InvalidSelector::class);

        Selector::fromString($value);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidSelectors(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield 'inner space' => ['SODA ZERO'];
        yield 'accented letter' => ['WÁTER'];
        yield 'punctuation' => ['SODA!'];
        yield 'starting with a dash' => ['-SODA'];
        yield 'starting with an underscore' => ['_SODA'];
        yield 'inner newline' => ["SODA\nZERO"];
        yield '33 characters' => [str_repeat('A', 33)];
    }

    public function testItsErrorHasAStableCodeAndNamesTheOffendingValue(): void
    {
        try {
            Selector::fromString('SODA!');
            self::fail('Expected InvalidSelector to be thrown.');
        } catch (InvalidSelector $error) {
            self::assertSame('invalid_selector', $error->errorCode());
            self::assertStringContainsString('SODA!', $error->getMessage());
        }
    }

    public function testDifferentSelectorsAreNotEqual(): void
    {
        self::assertFalse(Selector::fromString('WATER')->equals(Selector::fromString('SODA')));
    }
}
