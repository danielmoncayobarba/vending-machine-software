<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetItems;

final readonly class ItemResponse
{
    /**
     * @param string $price decimal amount with two decimals, such as "0.65"
     */
    public function __construct(
        public string $selector,
        public string $name,
        public string $price,
        public int $quantity,
    ) {
    }
}
