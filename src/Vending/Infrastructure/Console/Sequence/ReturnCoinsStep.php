<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

use App\Vending\Application\Command\ReturnCoins\ReturnCoinsCommand;

final readonly class ReturnCoinsStep implements Step
{
    public function toCommand(string $machineId): ReturnCoinsCommand
    {
        return new ReturnCoinsCommand($machineId);
    }
}
