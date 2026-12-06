<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\InsertCoin;

use App\Shared\Application\Bus\Command\Command;

/**
 * @implements Command<InsertCoinResult>
 */
final readonly class InsertCoinCommand implements Command
{
    /**
     * @param string $coin decimal value of the coin, e.g. "0.25" or "1"
     */
    public function __construct(
        public string $machineId,
        public string $coin,
    ) {
    }
}
