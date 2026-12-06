<?php

declare(strict_types=1);

namespace App\Vending\Domain\Service;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\ValueObject\CoinStock;

interface ChangeCalculator
{
    /**
     * Picks coins out of $available whose total is exactly $amount.
     *
     * @throws ChangeNotAvailable when no combination of the available coins adds up to the amount
     */
    public function calculate(Money $amount, CoinStock $available): CoinStock;
}
