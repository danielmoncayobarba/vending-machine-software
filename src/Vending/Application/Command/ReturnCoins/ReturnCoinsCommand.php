<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\ReturnCoins;

use App\Shared\Application\Bus\Command\Command;

/**
 * @implements Command<ReturnCoinsResult>
 */
final readonly class ReturnCoinsCommand implements Command
{
    public function __construct(public string $machineId)
    {
    }
}
