<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\PurchaseItem;

use App\Shared\Application\Bus\Command\Command;

/**
 * @implements Command<PurchaseResult>
 */
final readonly class PurchaseItemCommand implements Command
{
    public function __construct(
        public string $machineId,
        public string $selector,
    ) {
    }
}
