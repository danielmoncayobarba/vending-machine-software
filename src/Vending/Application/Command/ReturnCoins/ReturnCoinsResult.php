<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\ReturnCoins;

final readonly class ReturnCoinsResult
{
    /**
     * @param list<string> $coins one decimal value per returned coin, highest first, e.g. ['0.10', '0.10']
     */
    public function __construct(public array $coins)
    {
    }
}
