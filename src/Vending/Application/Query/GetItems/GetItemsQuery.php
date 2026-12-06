<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetItems;

use App\Shared\Application\Bus\Query\Query;

/**
 * @implements Query<ItemsResponse>
 */
final readonly class GetItemsQuery implements Query
{
    public function __construct(
        public string $machineId,
    ) {
    }
}
