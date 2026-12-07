<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetPurchases;

use App\Shared\Application\Bus\Query\Query;

/**
 * @implements Query<PurchasesResponse>
 */
final readonly class GetPurchasesQuery implements Query
{
    public function __construct(
        public string $machineId,
    ) {
    }
}
