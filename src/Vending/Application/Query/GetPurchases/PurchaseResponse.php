<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetPurchases;

final readonly class PurchaseResponse
{
    /**
     * @param string       $status        COMPLETED or RETURNED
     * @param string|null  $selector      null when the coins were returned
     * @param string|null  $name          null when the coins were returned
     * @param string|null  $price         decimal amount with two decimals, such as "0.65"; null when the coins were returned
     * @param list<string> $insertedCoins one entry per coin, highest value first, such as "0.25"
     * @param list<string> $changeCoins   one entry per coin, highest value first, such as "0.25"
     * @param string       $occurredOn    ISO 8601 date and time in UTC
     */
    public function __construct(
        public string $id,
        public string $status,
        public ?string $selector,
        public ?string $name,
        public ?string $price,
        public array $insertedCoins,
        public array $changeCoins,
        public string $occurredOn,
    ) {
    }
}
