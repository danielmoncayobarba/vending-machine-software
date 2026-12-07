<?php

declare(strict_types=1);

namespace App\Vending\Application\ReadModel;

/**
 * One entry of the purchase history. Name and price are copied as they were at that moment,
 * so a later change of the item does not rewrite the history.
 */
final readonly class PurchaseRecord
{
    /**
     * @param string          $id            the id of the event the entry comes from
     * @param string|null     $selector      null when the coins were returned
     * @param string|null     $productName   null when the coins were returned
     * @param int|null        $priceCents    null when the coins were returned
     * @param array<int, int> $insertedCoins number of coins that went in, keyed by coin value in cents
     * @param array<int, int> $changeCoins   number of coins that came out, keyed by coin value in cents
     */
    public function __construct(
        public string $id,
        public string $machineId,
        public PurchaseStatus $status,
        public ?string $selector,
        public ?string $productName,
        public ?int $priceCents,
        public array $insertedCoins,
        public array $changeCoins,
        public \DateTimeImmutable $occurredOn,
    ) {
    }
}
