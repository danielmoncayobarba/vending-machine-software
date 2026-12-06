<?php

declare(strict_types=1);

namespace App\Vending\Domain\Service;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;

/**
 * Exact change from a limited stock of coins.
 *
 * A greedy pick (always the biggest coin that fits) is not enough once the stock is limited:
 * 0.30 from 1x0.25 and 3x0.10 takes the 0.25 and gets stuck, while 3x0.10 works. So this
 * backtracks from the highest denomination down, trying the most coins of each first; the first
 * combination found is therefore the one with the most high-value coins (the lexicographic
 * maximum over the denominations in descending order), which makes the answer deterministic.
 *
 * Dead ends (denomination index + remaining amount) are memoised, so each of the D * (A + 1)
 * states is solved at most once and tries at most A / value + 1 counts: O(D * A^2 / v_min) in the
 * worst case, with A the amount in cents. It never depends on how many coins are in stock.
 */
final readonly class BacktrackingChangeCalculator implements ChangeCalculator
{
    public function calculate(Money $amount, CoinStock $available): CoinStock
    {
        $coins = self::changeableCoins();
        $counts = array_map($available->countOf(...), $coins);

        // $valueFrom[$i]: total value of the stock from denomination $i downwards, for pruning.
        $valueFrom = array_fill(0, \count($coins) + 1, 0);
        for ($i = \count($coins) - 1; $i >= 0; --$i) {
            $valueFrom[$i] = $valueFrom[$i + 1] + $coins[$i]->value * $counts[$i];
        }

        $deadEnds = [];
        $picked = self::pick($coins, $counts, $valueFrom, 0, $amount->cents(), $deadEnds);
        if (null === $picked) {
            throw ChangeNotAvailable::forAmount($amount);
        }

        $change = CoinStock::empty();
        foreach ($coins as $i => $coin) {
            $change = $change->add($coin, $picked[$i]);
        }

        return $change;
    }

    /**
     * The only place deciding which denominations may be handed back as change.
     *
     * @return list<Coin> highest value first
     */
    private static function changeableCoins(): array
    {
        return Coin::descending();
    }

    /**
     * @param list<Coin>         $coins
     * @param list<int>          $counts
     * @param array<int, int>    $valueFrom
     * @param array<string,true> $deadEnds
     *
     * @return list<int>|null how many coins of each denomination from $index on, or null if impossible
     */
    private static function pick(array $coins, array $counts, array $valueFrom, int $index, int $remaining, array &$deadEnds): ?array
    {
        if (0 === $remaining) {
            return array_fill(0, \count($coins) - $index, 0);
        }
        if ($index >= \count($coins) || $remaining > $valueFrom[$index]) {
            return null;
        }

        $value = $coins[$index]->value;

        // Last denomination: either it covers the rest exactly or nothing does.
        if ($index === \count($coins) - 1) {
            return 0 === $remaining % $value && intdiv($remaining, $value) <= $counts[$index]
                ? [intdiv($remaining, $value)]
                : null;
        }

        $key = $index.':'.$remaining;
        if (isset($deadEnds[$key])) {
            return null;
        }

        for ($take = min($counts[$index], intdiv($remaining, $value)); $take >= 0; --$take) {
            $rest = $remaining - $take * $value;
            // Taking fewer coins only leaves more to cover, so once the rest is out of reach it stays so.
            if ($rest > $valueFrom[$index + 1]) {
                break;
            }
            $tail = self::pick($coins, $counts, $valueFrom, $index + 1, $rest, $deadEnds);
            if (null !== $tail) {
                return [$take, ...$tail];
            }
        }

        $deadEnds[$key] = true;

        return null;
    }
}
