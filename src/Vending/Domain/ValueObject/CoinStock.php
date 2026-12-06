<?php

declare(strict_types=1);

namespace App\Vending\Domain\ValueObject;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Exception\InsufficientCoins;
use App\Vending\Domain\Exception\InvalidCoinStock;

/**
 * An immutable multiset of coins: how many coins of each denomination there are.
 */
final readonly class CoinStock
{
    /**
     * Kept normalised (only positive counts, keyed by cents in ascending order) so that
     * two stocks holding the same coins always have an identical representation.
     *
     * @param array<int, positive-int> $counts
     */
    private function __construct(private array $counts)
    {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * @param array<int, int> $countsByCents e.g. [5 => 10, 25 => 3]
     */
    public static function fromCounts(array $countsByCents): self
    {
        $stock = self::empty();
        foreach ($countsByCents as $cents => $count) {
            $stock = $stock->add(Coin::fromCents($cents), $count);
        }

        return $stock;
    }

    public static function fromCoins(Coin ...$coins): self
    {
        $stock = self::empty();
        foreach ($coins as $coin) {
            $stock = $stock->add($coin);
        }

        return $stock;
    }

    public function add(Coin $coin, int $count = 1): self
    {
        if ($count < 0) {
            throw InvalidCoinStock::negativeCount($coin, $count);
        }

        $counts = $this->counts;
        $counts[$coin->value] = $this->countOf($coin) + $count;

        return self::normalized($counts);
    }

    public function merge(self $other): self
    {
        $counts = $this->counts;
        foreach ($other->counts as $cents => $count) {
            $counts[$cents] = ($counts[$cents] ?? 0) + $count;
        }

        return self::normalized($counts);
    }

    public function subtract(self $other): self
    {
        $counts = $this->counts;
        foreach ($other->counts as $cents => $requested) {
            $available = $counts[$cents] ?? 0;
            if ($available < $requested) {
                throw InsufficientCoins::forCoin(Coin::fromCents($cents), $available, $requested);
            }
            $counts[$cents] = $available - $requested;
        }

        return self::normalized($counts);
    }

    public function contains(self $other): bool
    {
        foreach ($other->counts as $cents => $requested) {
            if (($this->counts[$cents] ?? 0) < $requested) {
                return false;
            }
        }

        return true;
    }

    public function countOf(Coin $coin): int
    {
        return $this->counts[$coin->value] ?? 0;
    }

    public function total(): Money
    {
        $total = Money::zero();
        foreach ($this->counts as $cents => $count) {
            $total = $total->add(Money::fromCents($cents)->multiply($count));
        }

        return $total;
    }

    public function isEmpty(): bool
    {
        return [] === $this->counts;
    }

    public function equals(self $other): bool
    {
        return $this->counts === $other->counts;
    }

    /**
     * @return array<int, positive-int> only denominations present, keyed by cents in ascending order
     */
    public function toCounts(): array
    {
        return $this->counts;
    }

    /**
     * @return list<Coin> one entry per coin, highest value first
     */
    public function coins(): array
    {
        $coins = [];
        foreach (Coin::descending() as $coin) {
            for ($i = $this->countOf($coin); $i > 0; --$i) {
                $coins[] = $coin;
            }
        }

        return $coins;
    }

    /**
     * @param array<int, int> $counts
     */
    private static function normalized(array $counts): self
    {
        $counts = array_filter($counts, static fn (int $count): bool => $count > 0);
        ksort($counts);

        return new self($counts);
    }
}
