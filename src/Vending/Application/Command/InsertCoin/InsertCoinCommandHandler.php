<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\InsertCoin;

use App\Shared\Application\Bus\Command\CommandHandler;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;

final readonly class InsertCoinCommandHandler implements CommandHandler
{
    public function __construct(private CoinInserter $inserter)
    {
    }

    public function __invoke(InsertCoinCommand $command): InsertCoinResult
    {
        return $this->inserter->insert(
            MachineId::fromString($command->machineId),
            Coin::fromDecimalString($command->coin),
        );
    }
}
