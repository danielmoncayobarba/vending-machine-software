<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetInsertedCoins;

final readonly class InsertedCoinsResponse
{
    /**
     * @param string       $balance total inserted with two decimals, "0.00" when nothing was inserted
     * @param list<string> $coins   one entry per inserted coin, highest value first, such as "0.25"
     */
    public function __construct(
        public string $balance,
        public array $coins,
    ) {
    }
}
