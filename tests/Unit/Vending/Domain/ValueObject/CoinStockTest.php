<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\ValueObject;

use App\Vending\Domain\Exception\CoinNotAccepted;
use App\Vending\Domain\Exception\InsufficientCoins;
use App\Vending\Domain\Exception\InvalidCoinStock;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoinStockTest extends TestCase
{
    public function testAnEmptyStockHasNoCoins(): void
    {
        $stock = CoinStock::empty();

        self::assertTrue($stock->isEmpty());
        self::assertTrue($stock->total()->isZero());
        self::assertSame([], $stock->toCounts());
        self::assertSame([], $stock->coins());
        foreach (Coin::cases() as $coin) {
            self::assertSame(0, $stock->countOf($coin));
        }
    }

    public function testItIsCreatedFromCountsByCents(): void
    {
        $stock = CoinStock::fromCounts([5 => 10, 25 => 3]);

        self::assertFalse($stock->isEmpty());
        self::assertSame(10, $stock->countOf(Coin::FiveCents));
        self::assertSame(0, $stock->countOf(Coin::TenCents));
        self::assertSame(3, $stock->countOf(Coin::TwentyFiveCents));
        self::assertSame(0, $stock->countOf(Coin::One));
        self::assertSame(125, $stock->total()->cents());
    }

    public function testItRejectsCountsOfUnknownDenominations(): void
    {
        $this->expectException(CoinNotAccepted::class);

        CoinStock::fromCounts([5 => 1, 50 => 2]);
    }

    public function testItRejectsNegativeCounts(): void
    {
        $this->expectException(InvalidCoinStock::class);

        CoinStock::fromCounts([25 => -1]);
    }

    public function testItIsCreatedFromCoins(): void
    {
        $stock = CoinStock::fromCoins(Coin::TenCents, Coin::One, Coin::TenCents);

        self::assertSame([10 => 2, 100 => 1], $stock->toCounts());
        self::assertTrue(CoinStock::fromCoins()->isEmpty());
    }

    /**
     * @param array<int, int> $counts
     * @param array<int, int> $expected
     */
    #[DataProvider('countsAndTheirNormalisedForm')]
    public function testItExposesNormalisedCounts(array $counts, array $expected): void
    {
        self::assertSame($expected, CoinStock::fromCounts($counts)->toCounts());
    }

    /** @return iterable<string, array{array<int, int>, array<int, int>}> */
    public static function countsAndTheirNormalisedForm(): iterable
    {
        yield 'empty' => [[], []];
        yield 'zero counts are dropped' => [[5 => 0, 10 => 2, 100 => 0], [10 => 2]];
        yield 'keys are sorted ascending' => [[100 => 1, 5 => 3, 25 => 2], [5 => 3, 25 => 2, 100 => 1]];
        yield 'every denomination' => [[5 => 1, 10 => 1, 25 => 1, 100 => 1], [5 => 1, 10 => 1, 25 => 1, 100 => 1]];
    }

    /**
     * @param array<int, int> $counts
     * @param array<int, int> $normalised
     */
    #[DataProvider('countsAndTheirNormalisedForm')]
    public function testItsCountsSurviveARoundTrip(array $counts, array $normalised): void
    {
        $stock = CoinStock::fromCounts($counts);
        $roundTripped = CoinStock::fromCounts($stock->toCounts());

        self::assertTrue($roundTripped->equals($stock));
        self::assertSame($normalised, $roundTripped->toCounts());
    }

    public function testZeroCountsAreEquivalentToAnEmptyStock(): void
    {
        self::assertTrue(CoinStock::fromCounts([5 => 0])->equals(CoinStock::empty()));
        self::assertTrue(CoinStock::fromCounts([5 => 0])->isEmpty());
    }

    public function testItAddsCoins(): void
    {
        $stock = CoinStock::fromCounts([25 => 1])
            ->add(Coin::TwentyFiveCents)
            ->add(Coin::FiveCents, 3);

        self::assertSame([5 => 3, 25 => 2], $stock->toCounts());
    }

    public function testAddingZeroCoinsLeavesAnEquivalentStock(): void
    {
        $stock = CoinStock::fromCounts([10 => 2]);

        self::assertTrue($stock->add(Coin::One, 0)->equals($stock));
        self::assertSame([10 => 2], $stock->add(Coin::One, 0)->toCounts());
    }

    public function testItRejectsAddingANegativeNumberOfCoins(): void
    {
        try {
            CoinStock::fromCounts([10 => 5])->add(Coin::TenCents, -1);
            self::fail('Expected InvalidCoinStock to be thrown.');
        } catch (InvalidCoinStock $error) {
            self::assertSame('invalid_coin_stock', $error->errorCode());
            self::assertStringContainsString('-1', $error->getMessage());
            self::assertStringContainsString('0.10', $error->getMessage());
        }
    }

    public function testItMergesAnotherStock(): void
    {
        $merged = CoinStock::fromCounts([5 => 1, 25 => 2])->merge(CoinStock::fromCounts([25 => 1, 100 => 4]));

        self::assertSame([5 => 1, 25 => 3, 100 => 4], $merged->toCounts());
        self::assertTrue(CoinStock::empty()->merge(CoinStock::empty())->isEmpty());
    }

    public function testItSubtractsAnotherStock(): void
    {
        $result = CoinStock::fromCounts([5 => 2, 25 => 3, 100 => 1])->subtract(CoinStock::fromCounts([5 => 2, 25 => 1]));

        self::assertSame([25 => 2, 100 => 1], $result->toCounts());
        self::assertSame(0, $result->countOf(Coin::FiveCents));
    }

    public function testSubtractingItselfLeavesAnEmptyStock(): void
    {
        $stock = CoinStock::fromCounts([10 => 3, 100 => 2]);

        self::assertTrue($stock->subtract($stock)->equals(CoinStock::empty()));
    }

    public function testItCannotSubtractCoinsItDoesNotHave(): void
    {
        try {
            CoinStock::fromCounts([25 => 1, 100 => 5])->subtract(CoinStock::fromCounts([25 => 3]));
            self::fail('Expected InsufficientCoins to be thrown.');
        } catch (InsufficientCoins $error) {
            self::assertSame('insufficient_coins', $error->errorCode());
            self::assertStringContainsString('0.25', $error->getMessage());
            self::assertStringContainsString('3', $error->getMessage());
            self::assertStringContainsString('1', $error->getMessage());
        }
    }

    public function testItCannotSubtractADenominationItLacksEntirely(): void
    {
        $this->expectException(InsufficientCoins::class);

        CoinStock::fromCounts([100 => 5])->subtract(CoinStock::fromCoins(Coin::FiveCents));
    }

    /**
     * @param array<int, int> $stock
     * @param array<int, int> $other
     */
    #[DataProvider('containment')]
    public function testItTellsWhetherItContainsAnotherStock(array $stock, array $other, bool $expected): void
    {
        $container = CoinStock::fromCounts($stock);
        $contained = CoinStock::fromCounts($other);

        self::assertSame($expected, $container->contains($contained));
    }

    /** @return iterable<string, array{array<int, int>, array<int, int>, bool}> */
    public static function containment(): iterable
    {
        yield 'empty contains empty' => [[], [], true];
        yield 'anything contains empty' => [[5 => 1], [], true];
        yield 'empty does not contain coins' => [[], [5 => 1], false];
        yield 'contains itself' => [[5 => 2, 25 => 1], [5 => 2, 25 => 1], true];
        yield 'contains a subset' => [[5 => 2, 25 => 1, 100 => 3], [5 => 1, 100 => 3], true];
        yield 'too few of a denomination' => [[5 => 2, 25 => 1], [25 => 2], false];
        yield 'missing denomination' => [[5 => 20], [10 => 1], false];
        yield 'same total but different coins' => [[5 => 5], [25 => 1], false];
    }

    /**
     * @param array<int, int> $stock
     * @param array<int, int> $other
     */
    #[DataProvider('containment')]
    public function testContainsAgreesWithSubtract(array $stock, array $other, bool $expected): void
    {
        $subtracted = true;
        try {
            CoinStock::fromCounts($stock)->subtract(CoinStock::fromCounts($other));
        } catch (InsufficientCoins) {
            $subtracted = false;
        }

        self::assertSame($expected, $subtracted);
    }

    public function testItAddsUpTheValueOfEveryCoin(): void
    {
        self::assertSame(
            5 * 3 + 10 * 2 + 25 * 4 + 100 * 7,
            CoinStock::fromCounts([5 => 3, 10 => 2, 25 => 4, 100 => 7])->total()->cents(),
        );
    }

    public function testItExpandsIntoIndividualCoinsFromHighestToLowestValue(): void
    {
        $stock = CoinStock::fromCoins(Coin::TenCents, Coin::TwentyFiveCents, Coin::One, Coin::TwentyFiveCents);

        self::assertSame(
            [Coin::One, Coin::TwentyFiveCents, Coin::TwentyFiveCents, Coin::TenCents],
            $stock->coins(),
        );
    }

    public function testItsExpandedCoinsRebuildTheSameStock(): void
    {
        $stock = CoinStock::fromCounts([5 => 2, 10 => 1, 25 => 3, 100 => 1]);

        self::assertTrue(CoinStock::fromCoins(...$stock->coins())->equals($stock));
    }

    public function testItComparesByContentRegardlessOfHowItWasBuilt(): void
    {
        $fromCounts = CoinStock::fromCounts([100 => 1, 10 => 2]);
        $fromCoins = CoinStock::fromCoins(Coin::TenCents, Coin::One, Coin::TenCents);
        $byAdding = CoinStock::empty()->add(Coin::One)->add(Coin::TenCents, 2);

        self::assertTrue($fromCounts->equals($fromCoins));
        self::assertTrue($fromCoins->equals($byAdding));
        self::assertFalse($fromCounts->equals(CoinStock::fromCounts([100 => 1, 10 => 1])));
        self::assertFalse($fromCounts->equals(CoinStock::fromCounts([100 => 1, 5 => 2])));
    }

    public function testOperationsReturnNewInstancesAndLeaveTheOriginalUntouched(): void
    {
        $original = CoinStock::fromCounts([5 => 2, 25 => 1]);
        $other = CoinStock::fromCounts([5 => 1]);

        $results = [
            $original->add(Coin::One),
            $original->add(Coin::FiveCents, 0),
            $original->merge($other),
            $original->subtract($other),
        ];

        foreach ($results as $result) {
            self::assertNotSame($original, $result);
        }
        self::assertSame([5 => 2, 25 => 1], $original->toCounts());
        self::assertSame([5 => 1], $other->toCounts());
    }
}
