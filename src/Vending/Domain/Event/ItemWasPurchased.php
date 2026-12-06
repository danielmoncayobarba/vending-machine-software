<?php

declare(strict_types=1);

namespace App\Vending\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;

final readonly class ItemWasPurchased extends DomainEvent
{
    /**
     * @param array<int, int> $insertedCoins number of coins keyed by coin value in cents
     * @param array<int, int> $changeCoins   number of coins keyed by coin value in cents
     */
    public function __construct(
        string $aggregateId,
        public string $selector,
        public string $name,
        public int $priceCents,
        public array $insertedCoins,
        public array $changeCoins,
        \DateTimeImmutable $occurredOn,
        ?string $eventId = null,
    ) {
        parent::__construct($aggregateId, $occurredOn, $eventId);
    }

    public static function eventName(): string
    {
        return 'vending.machine.item_purchased';
    }
}
