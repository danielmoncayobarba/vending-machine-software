<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

use App\Vending\Application\Command\PurchaseItem\PurchaseResult;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsResult;

/**
 * Writes what the machine handed out in the statement's notation, e.g. "WATER, 0.25, 0.10".
 */
final readonly class StatementOutput
{
    /**
     * @param list<PurchaseResult|ReturnCoinsResult> $deliveries
     */
    public function line(array $deliveries): string
    {
        $tokens = [];

        foreach ($deliveries as $delivery) {
            if ($delivery instanceof PurchaseResult) {
                $tokens[] = $delivery->selector;
                $coins = $delivery->change;
            } else {
                $coins = $delivery->coins;
            }

            foreach ($coins as $coin) {
                $tokens[] = $this->coin($coin);
            }
        }

        return implode(', ', $tokens);
    }

    /**
     * The statement writes whole amounts without decimals ("1") and the rest with two ("0.10").
     * The string is edited directly so the amount never goes through a float.
     *
     * @param string $coin decimal amount with two decimals, as the application returns it, e.g. "1.00"
     */
    public function coin(string $coin): string
    {
        return str_ends_with($coin, '.00') ? substr($coin, 0, -3) : $coin;
    }
}
