<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidMoney;
use App\Shared\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testItIsCreatedFromCents(): void
    {
        self::assertSame(65, Money::fromCents(65)->cents());
    }

    public function testZeroHasNoCents(): void
    {
        self::assertSame(0, Money::zero()->cents());
        self::assertTrue(Money::zero()->isZero());
        self::assertFalse(Money::fromCents(5)->isZero());
    }

    public function testItRejectsNegativeCents(): void
    {
        $this->expectException(InvalidMoney::class);

        Money::fromCents(-1);
    }

    public function testItsErrorHasAStableCodeAndNamesTheOffendingValue(): void
    {
        try {
            Money::fromCents(-1);
            self::fail('Expected InvalidMoney to be thrown.');
        } catch (InvalidMoney $error) {
            self::assertSame('invalid_money', $error->errorCode());
            self::assertStringContainsString('-1', $error->getMessage());
        }
    }

    #[DataProvider('validDecimalStrings')]
    public function testItParsesDecimalStrings(string $amount, int $expectedCents): void
    {
        self::assertSame($expectedCents, Money::fromDecimalString($amount)->cents());
    }

    /** @return iterable<string, array{string, int}> */
    public static function validDecimalStrings(): iterable
    {
        yield 'whole units' => ['1', 100];
        yield 'one decimal' => ['0.5', 50];
        yield 'two decimals' => ['0.65', 65];
        yield 'trailing zero' => ['1.50', 150];
        yield 'leading zero in the cents' => ['0.05', 5];
        yield 'several units' => ['10', 1000];
        yield 'zero' => ['0', 0];
    }

    #[DataProvider('invalidDecimalStrings')]
    public function testItRejectsMalformedDecimalStrings(string $amount): void
    {
        $this->expectException(InvalidMoney::class);

        Money::fromDecimalString($amount);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDecimalStrings(): iterable
    {
        yield 'empty' => [''];
        yield 'letters' => ['abc'];
        yield 'negative' => ['-1'];
        yield 'three decimals' => ['0.655'];
        yield 'dot without decimals' => ['1.'];
        yield 'dot without units' => ['.5'];
        yield 'comma separator' => ['1,50'];
        yield 'leading space' => [' 1'];
        yield 'trailing newline' => ["1\n"];
        yield 'too large for an integer' => ['99999999999999999999'];
    }

    #[DataProvider('formattedAmounts')]
    public function testItFormatsWithTwoDecimals(int $cents, string $expected): void
    {
        self::assertSame($expected, Money::fromCents($cents)->toDecimalString());
    }

    /** @return iterable<string, array{int, string}> */
    public static function formattedAmounts(): iterable
    {
        yield 'zero' => [0, '0.00'];
        yield 'cents only' => [5, '0.05'];
        yield 'tens of cents' => [65, '0.65'];
        yield 'whole units' => [100, '1.00'];
        yield 'units and cents' => [150, '1.50'];
        yield 'several units' => [1234, '12.34'];
    }

    #[DataProvider('validDecimalStrings')]
    public function testItSurvivesARoundTripThroughItsDecimalString(string $amount, int $expectedCents): void
    {
        $money = Money::fromDecimalString($amount);

        $roundTripped = Money::fromDecimalString($money->toDecimalString());

        self::assertTrue($roundTripped->equals($money));
        self::assertSame($expectedCents, $roundTripped->cents());
    }

    public function testItAdds(): void
    {
        self::assertSame(90, Money::fromCents(65)->add(Money::fromCents(25))->cents());
    }

    public function testItSubtracts(): void
    {
        self::assertSame(40, Money::fromCents(65)->subtract(Money::fromCents(25))->cents());
        self::assertTrue(Money::fromCents(65)->subtract(Money::fromCents(65))->isZero());
    }

    public function testItCannotSubtractMoreThanItHas(): void
    {
        $this->expectException(InvalidMoney::class);

        Money::fromCents(25)->subtract(Money::fromCents(65));
    }

    public function testItMultiplies(): void
    {
        self::assertSame(75, Money::fromCents(25)->multiply(3)->cents());
        self::assertTrue(Money::fromCents(25)->multiply(0)->isZero());
    }

    public function testItCannotBeMultipliedByANegativeFactor(): void
    {
        $this->expectException(InvalidMoney::class);

        Money::zero()->multiply(-1);
    }

    public function testOperationsReturnNewInstancesAndLeaveTheOriginalUntouched(): void
    {
        $original = Money::fromCents(100);

        $results = [
            $original->add(Money::fromCents(10)),
            $original->subtract(Money::fromCents(10)),
            $original->multiply(2),
        ];

        foreach ($results as $result) {
            self::assertNotSame($original, $result);
        }
        self::assertSame(100, $original->cents());
    }

    public function testItComparesByAmount(): void
    {
        $small = Money::fromCents(10);
        $big = Money::fromCents(25);

        self::assertTrue($small->equals(Money::fromCents(10)));
        self::assertFalse($small->equals($big));

        self::assertTrue($big->isGreaterThan($small));
        self::assertFalse($small->isGreaterThan($big));
        self::assertFalse($small->isGreaterThan(Money::fromCents(10)));

        self::assertTrue($big->isGreaterThanOrEqual($small));
        self::assertTrue($small->isGreaterThanOrEqual(Money::fromCents(10)));
        self::assertFalse($small->isGreaterThanOrEqual($big));
    }
}
