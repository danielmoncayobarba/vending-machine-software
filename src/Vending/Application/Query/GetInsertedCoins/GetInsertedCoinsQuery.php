<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetInsertedCoins;

use App\Shared\Application\Bus\Query\Query;

/**
 * @implements Query<InsertedCoinsResponse>
 */
final readonly class GetInsertedCoinsQuery implements Query
{
    public function __construct(
        public string $machineId,
    ) {
    }
}
