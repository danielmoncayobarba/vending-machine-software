<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetPurchases;

final readonly class PurchasesResponse
{
    /**
     * @param list<PurchaseResponse> $purchases most recent first
     */
    public function __construct(
        public array $purchases,
    ) {
    }
}
