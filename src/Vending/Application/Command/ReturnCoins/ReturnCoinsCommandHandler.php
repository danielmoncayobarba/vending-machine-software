<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\ReturnCoins;

use App\Shared\Application\Bus\Command\CommandHandler;
use App\Vending\Domain\ValueObject\MachineId;

final readonly class ReturnCoinsCommandHandler implements CommandHandler
{
    public function __construct(private CoinReturner $returner)
    {
    }

    public function __invoke(ReturnCoinsCommand $command): ReturnCoinsResult
    {
        return $this->returner->returnCoins(MachineId::fromString($command->machineId));
    }
}
