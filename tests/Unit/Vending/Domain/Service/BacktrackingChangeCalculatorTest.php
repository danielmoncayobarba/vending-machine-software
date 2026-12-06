<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\Service;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\Service\BacktrackingChangeCalculator;
use App\Vending\Domain\ValueObject\CoinStock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BacktrackingChangeCalculatorTest extends TestCase
{
    /**
     * @param array<int, int> $stock
     * @param array<int, int> $expected
     */
    #[DataProvider('payableChange')]
    public function testItPicksTheExpectedCoins(int $amount, array $stock, array $expected): void
    {
        $available = CoinStock::fromCounts($stock);

        $change = new BacktrackingChangeCalculator()->calculate(Money::fromCents($amount), $available);

        self::assertSame(CoinStock::fromCounts($expected)->toCounts(), $change->toCounts());
        self::assertSame($amount, $change->total()->cents());
        self::assertTrue($available->contains($change));
    }

    /** @return iterable<string, array{int, array<int, int>, array<int, int>}> */
    public static function payableChange(): iterable
    {
        yield 'zero needs no coins' => [0, [5 => 3, 100 => 1], []];
        yield 'zero from an empty stock' => [0, [], []];
        yield 'a single exact coin' => [25, [5 => 5, 25 => 1], [25 => 1]];
        yield 'greedy trap: skip the 0.25 and use three 0.10' => [30, [25 => 1, 10 => 3], [10 => 3]];
        yield 'statement example: 1 for water at 0.65 returns 0.25 + 0.10' => [35, [5 => 10, 10 => 10, 25 => 10, 100 => 10], [25 => 1, 10 => 1]];
        yield 'uses the 1 coin' => [135, [5 => 10, 10 => 10, 25 => 10, 100 => 10], [100 => 1, 25 => 1, 10 => 1]];
        yield 'tie-break favours the highest denominations' => [40, [25 => 1, 10 => 4, 5 => 3], [25 => 1, 10 => 1, 5 => 1]];
        yield 'uses the whole stock' => [150, [5 => 1, 10 => 2, 25 => 1, 100 => 1], [5 => 1, 10 => 2, 25 => 1, 100 => 1]];
        yield 'backtracks past the 1 and one of the 0.25' => [105, [100 => 1, 25 => 2, 10 => 8], [25 => 1, 10 => 8]];
        yield 'backtracks one 0.25 but keeps the 1' => [130, [100 => 1, 25 => 1, 10 => 3], [100 => 1, 10 => 3]];
        yield 'many coins of the same kind' => [60, [5 => 20], [5 => 12]];
    }

    /**
     * @param array<int, int> $stock
     */
    #[DataProvider('unpayableChange')]
    public function testItRefusesWhenNoCombinationAddsUp(int $amount, array $stock): void
    {
        try {
            new BacktrackingChangeCalculator()->calculate(Money::fromCents($amount), CoinStock::fromCounts($stock));
            self::fail('Expected ChangeNotAvailable to be thrown.');
        } catch (ChangeNotAvailable $error) {
            self::assertSame('change_not_available', $error->errorCode());
            self::assertStringContainsString(Money::fromCents($amount)->toDecimalString(), $error->getMessage());
        }
    }

    /** @return iterable<string, array{int, array<int, int>}> */
    public static function unpayableChange(): iterable
    {
        yield 'empty stock' => [5, []];
        yield 'total too small' => [150, [100 => 1, 25 => 1, 10 => 2]];
        yield 'not a multiple of five cents' => [7, [5 => 10, 10 => 10, 25 => 10, 100 => 10]];
        yield 'small coins missing' => [5, [10 => 5, 25 => 5, 100 => 5]];
        yield 'only big coins left' => [30, [25 => 1, 100 => 3]];
        yield 'enough value but wrong denominations' => [15, [10 => 1, 25 => 4]];
    }

    public function testItAgreesWithABruteForceSearchOnEverySmallStock(): void
    {
        $calculator = new BacktrackingChangeCalculator();
        $denominations = [100, 25, 10, 5];
        $candidates = self::countCombinations(\count($denominations), 2);

        foreach ($candidates as $stockCounts) {
            $stock = CoinStock::fromCounts(array_combine($denominations, $stockCounts));
            $maximum = $stock->total()->cents() + 5;

            for ($amount = 0; $amount <= $maximum; $amount += 5) {
                $expected = self::bruteForce($denominations, $candidates, $stockCounts, $amount);
                $context = \sprintf('amount %d from %s', $amount, json_encode($stock->toCounts()));

                try {
                    $change = $calculator->calculate(Money::fromCents($amount), $stock);
                } catch (ChangeNotAvailable) {
                    self::assertNull($expected, 'Brute force found change for '.$context);
                    continue;
                }

                self::assertNotNull($expected, 'Calculator found change brute force missed for '.$context);
                self::assertSame(
                    CoinStock::fromCounts(array_combine($denominations, $expected))->toCounts(),
                    $change->toCounts(),
                    'Wrong pick for '.$context,
                );
            }
        }
    }

    public function testItFinishesInstantlyWithALargeStock(): void
    {
        $calculator = new BacktrackingChangeCalculator();
        $large = CoinStock::fromCounts([5 => 1000, 10 => 1000, 25 => 1000, 100 => 1000]);

        $change = $calculator->calculate(Money::fromCents(99_995), $large);

        self::assertSame([10 => 2, 25 => 3, 100 => 999], $change->toCounts());
    }

    public function testItGivesUpInstantlyWhenALargeStockCannotPay(): void
    {
        $withoutOddCoins = CoinStock::fromCounts([10 => 1000, 100 => 1000]);

        $this->expectException(ChangeNotAvailable::class);

        new BacktrackingChangeCalculator()->calculate(Money::fromCents(99_995), $withoutOddCoins);
    }

    public function testItLeavesTheStockUntouchedAndKeepsNoStateBetweenCalls(): void
    {
        $calculator = new BacktrackingChangeCalculator();
        $stock = CoinStock::fromCounts([5 => 3, 10 => 4, 25 => 1, 100 => 2]);
        $amount = Money::fromCents(40);

        $first = $calculator->calculate($amount, $stock);
        $second = $calculator->calculate($amount, $stock);

        self::assertSame([5 => 3, 10 => 4, 25 => 1, 100 => 2], $stock->toCounts());
        self::assertTrue($first->equals($second));

        try {
            $calculator->calculate(Money::fromCents(500), $stock);
            self::fail('Expected ChangeNotAvailable to be thrown.');
        } catch (ChangeNotAvailable) {
            // A failed search must not leave anything behind for the next call.
        }
        self::assertTrue($calculator->calculate($amount, $stock)->equals($first));
    }

    /**
     * Every vector of $length counts in 0..$max, in lexicographically descending order.
     *
     * @return list<list<int>>
     */
    private static function countCombinations(int $length, int $max): array
    {
        if (0 === $length) {
            return [[]];
        }

        $combinations = [];
        for ($count = $max; $count >= 0; --$count) {
            foreach (self::countCombinations($length - 1, $max) as $tail) {
                $combinations[] = [$count, ...$tail];
            }
        }

        return $combinations;
    }

    /**
     * Tries every sub-multiset of the stock, highest denominations first, so the first match is
     * the lexicographic maximum.
     *
     * @param list<int>       $denominations
     * @param list<list<int>> $candidates    every pick to try, in lexicographically descending order
     * @param list<int>       $stockCounts
     *
     * @return list<int>|null
     */
    private static function bruteForce(array $denominations, array $candidates, array $stockCounts, int $amount): ?array
    {
        foreach ($candidates as $picked) {
            $total = 0;
            foreach ($picked as $i => $count) {
                if ($count > $stockCounts[$i]) {
                    continue 2;
                }
                $total += $count * $denominations[$i];
            }
            if ($total === $amount) {
                return $picked;
            }
        }

        return null;
    }
}
