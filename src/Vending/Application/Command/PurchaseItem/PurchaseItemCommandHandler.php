<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\PurchaseItem;

use App\Shared\Application\Bus\Command\CommandHandler;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Selector;

final readonly class PurchaseItemCommandHandler implements CommandHandler
{
    public function __construct(private ItemPurchaser $purchaser)
    {
    }

    public function __invoke(PurchaseItemCommand $command): PurchaseResult
    {
        return $this->purchaser->purchase(
            MachineId::fromString($command->machineId),
            Selector::fromString($command->selector),
        );
    }
}
