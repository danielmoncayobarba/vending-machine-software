<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\InsertCoin;

final readonly class InsertCoinResult
{
    /**
     * @param string $balance amount inserted so far, this coin included, e.g. "1.25"
     */
    public function __construct(public string $balance)
    {
    }
}
