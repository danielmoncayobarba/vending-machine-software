<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\PurchaseItem;

final readonly class PurchaseResult
{
    /**
     * @param list<string> $change one decimal value per coin of change, highest first, e.g. ['0.25', '0.10']
     */
    public function __construct(
        public string $selector,
        public string $name,
        public array $change,
    ) {
    }
}
