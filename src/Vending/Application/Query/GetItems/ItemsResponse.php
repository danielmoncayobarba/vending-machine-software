<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetItems;

final readonly class ItemsResponse
{
    /**
     * @param list<ItemResponse> $items in the order they were added to the machine
     */
    public function __construct(
        public array $items,
    ) {
    }
}
