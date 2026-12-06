<?php

declare(strict_types=1);

namespace App\Vending\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;

final readonly class ItemWasAdded extends DomainEvent
{
    public function __construct(
        string $aggregateId,
        public string $selector,
        public string $name,
        public int $priceCents,
        public int $quantity,
        \DateTimeImmutable $occurredOn,
        ?string $eventId = null,
    ) {
        parent::__construct($aggregateId, $occurredOn, $eventId);
    }

    public static function eventName(): string
    {
        return 'vending.machine.item_added';
    }
}
