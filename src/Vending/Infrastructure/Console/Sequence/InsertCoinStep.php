<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;

final readonly class InsertCoinStep implements Step
{
    /**
     * @param string $coin decimal amount as typed, e.g. "1" or "0.25"; the domain decides whether it is accepted
     */
    public function __construct(public string $coin)
    {
    }

    public function toCommand(string $machineId): InsertCoinCommand
    {
        return new InsertCoinCommand($machineId, $this->coin);
    }
}
