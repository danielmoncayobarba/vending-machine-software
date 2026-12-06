<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\ValueObject;

use App\Vending\Domain\Exception\InvalidQuantity;
use App\Vending\Domain\ValueObject\Quantity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QuantityTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testItIsCreatedFromANonNegativeInteger(int $value): void
    {
        self::assertSame($value, Quantity::fromInt($value)->value());
    }

    /** @return iterable<string, array{int}> */
    public static function validValues(): iterable
    {
        yield 'zero' => [0];
        yield 'one' => [1];
        yield 'many' => [250];
    }

    #[DataProvider('negativeValues')]
    public function testItRejectsNegativeValues(int $value): void
    {
        $this->expectException(InvalidQuantity::class);

        Quantity::fromInt($value);
    }

    /** @return iterable<string, array{int}> */
    public static function negativeValues(): iterable
    {
        yield 'minus one' => [-1];
        yield 'large negative' => [-100];
        yield 'minimum integer' => [\PHP_INT_MIN];
    }

    public function testNegativeErrorHasAStableCodeAndNamesTheOffendingValue(): void
    {
        try {
            Quantity::fromInt(-7);
            self::fail('Expected InvalidQuantity to be thrown.');
        } catch (InvalidQuantity $error) {
            self::assertSame('invalid_quantity', $error->errorCode());
            self::assertStringContainsString('-7', $error->getMessage());
        }
    }

    public function testZeroIsEmpty(): void
    {
        self::assertSame(0, Quantity::zero()->value());
        self::assertTrue(Quantity::zero()->isZero());
        self::assertTrue(Quantity::zero()->equals(Quantity::fromInt(0)));
        self::assertFalse(Quantity::fromInt(1)->isZero());
    }

    public function testDecrementReturnsANewInstanceWithOneUnitLess(): void
    {
        $quantity = Quantity::fromInt(2);

        $decremented = $quantity->decrement();

        self::assertSame(1, $decremented->value());
        self::assertSame(2, $quantity->value());
        self::assertNotSame($quantity, $decremented);
    }

    public function testDecrementingTheLastUnitLeavesZero(): void
    {
        self::assertTrue(Quantity::fromInt(1)->decrement()->isZero());
    }

    public function testZeroCannotBeDecremented(): void
    {
        try {
            Quantity::zero()->decrement();
            self::fail('Expected InvalidQuantity to be thrown.');
        } catch (InvalidQuantity $error) {
            self::assertSame('invalid_quantity', $error->errorCode());
        }
    }

    public function testQuantitiesAreEqualOnlyWithTheSameValue(): void
    {
        self::assertTrue(Quantity::fromInt(3)->equals(Quantity::fromInt(3)));
        self::assertFalse(Quantity::fromInt(3)->equals(Quantity::fromInt(4)));
    }
}
