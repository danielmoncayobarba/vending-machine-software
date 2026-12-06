<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\AddItem;

use App\Shared\Application\Bus\Command\Command;

/**
 * @implements Command<null>
 */
final readonly class AddItemCommand implements Command
{
    /**
     * @param string $price decimal amount, e.g. "0.65"
     */
    public function __construct(
        public string $machineId,
        public string $selector,
        public string $name,
        public string $price,
        public int $quantity,
    ) {
    }
}
