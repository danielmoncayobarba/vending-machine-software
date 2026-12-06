<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\ValueObject;

use App\Vending\Domain\Exception\CoinNotAccepted;
use App\Vending\Domain\ValueObject\Coin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoinTest extends TestCase
{
    #[DataProvider('coinsAndCents')]
    public function testItIsWorthItsValueInCents(Coin $coin, int $cents): void
    {
        self::assertSame($cents, $coin->value()->cents());
    }

    #[DataProvider('coinsAndCents')]
    public function testItIsCreatedFromItsCents(Coin $coin, int $cents): void
    {
        self::assertSame($coin, Coin::fromCents($cents));
    }

    /** @return iterable<string, array{Coin, int}> */
    public static function coinsAndCents(): iterable
    {
        yield 'five cents' => [Coin::FiveCents, 5];
        yield 'ten cents' => [Coin::TenCents, 10];
        yield 'twenty-five cents' => [Coin::TwentyFiveCents, 25];
        yield 'one' => [Coin::One, 100];
    }

    #[DataProvider('unacceptedCents')]
    public function testItRejectsUnacceptedCents(int $cents): void
    {
        $this->expectException(CoinNotAccepted::class);

        Coin::fromCents($cents);
    }

    /** @return iterable<string, array{int}> */
    public static function unacceptedCents(): iterable
    {
        yield 'zero' => [0];
        yield 'one cent' => [1];
        yield 'fifty cents' => [50];
        yield 'two units' => [200];
        yield 'negative' => [-5];
    }

    #[DataProvider('validDecimalStrings')]
    public function testItIsCreatedFromADecimalString(string $amount, Coin $expected): void
    {
        self::assertSame($expected, Coin::fromDecimalString($amount));
    }

    /** @return iterable<string, array{string, Coin}> */
    public static function validDecimalStrings(): iterable
    {
        yield 'five cents' => ['0.05', Coin::FiveCents];
        yield 'ten cents' => ['0.10', Coin::TenCents];
        yield 'ten cents with one decimal' => ['0.1', Coin::TenCents];
        yield 'twenty-five cents' => ['0.25', Coin::TwentyFiveCents];
        yield 'one without decimals' => ['1', Coin::One];
        yield 'one with decimals' => ['1.00', Coin::One];
    }

    #[DataProvider('invalidDecimalStrings')]
    public function testItRejectsDecimalStringsThatAreNotAcceptedCoins(string $amount): void
    {
        $this->expectException(CoinNotAccepted::class);

        Coin::fromDecimalString($amount);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDecimalStrings(): iterable
    {
        yield 'empty' => [''];
        yield 'letters' => ['abc'];
        yield 'negative' => ['-1'];
        yield 'three decimals' => ['0.255'];
        yield 'zero' => ['0'];
        yield 'fifty cents' => ['0.50'];
        yield 'two units' => ['2'];
        yield 'comma separator' => ['0,25'];
        yield 'too large for an integer' => ['99999999999999999999'];
    }

    public function testItsErrorHasAStableCodeAndNamesTheRejectedValueAndTheAcceptedCoins(): void
    {
        try {
            Coin::fromDecimalString('0.255');
            self::fail('Expected CoinNotAccepted to be thrown.');
        } catch (CoinNotAccepted $error) {
            self::assertSame('coin_not_accepted', $error->errorCode());
            self::assertStringContainsString('0.255', $error->getMessage());
            foreach (['0.05', '0.10', '0.25', '1.00'] as $accepted) {
                self::assertStringContainsString($accepted, $error->getMessage());
            }
        }
    }

    #[DataProvider('formattedCoins')]
    public function testItFormatsAsADecimalString(Coin $coin, string $expected): void
    {
        self::assertSame($expected, $coin->toDecimalString());
    }

    /** @return iterable<string, array{Coin, string}> */
    public static function formattedCoins(): iterable
    {
        yield 'five cents' => [Coin::FiveCents, '0.05'];
        yield 'ten cents' => [Coin::TenCents, '0.10'];
        yield 'twenty-five cents' => [Coin::TwentyFiveCents, '0.25'];
        yield 'one' => [Coin::One, '1.00'];
    }

    public function testEveryCoinSurvivesARoundTripThroughItsDecimalString(): void
    {
        foreach (Coin::cases() as $coin) {
            self::assertSame($coin, Coin::fromDecimalString($coin->toDecimalString()));
        }
    }

    public function testItListsEveryCoinFromHighestToLowestValue(): void
    {
        self::assertSame(
            [Coin::One, Coin::TwentyFiveCents, Coin::TenCents, Coin::FiveCents],
            Coin::descending(),
        );
        self::assertEqualsCanonicalizing(Coin::cases(), Coin::descending());
    }
}
