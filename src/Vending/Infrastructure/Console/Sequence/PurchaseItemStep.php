<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;

final readonly class PurchaseItemStep implements Step
{
    /**
     * @param string $selector the selector without the GET- prefix of the statement, e.g. "SODA"
     */
    public function __construct(public string $selector)
    {
    }

    public function toCommand(string $machineId): PurchaseItemCommand
    {
        return new PurchaseItemCommand($machineId, $this->selector);
    }
}
