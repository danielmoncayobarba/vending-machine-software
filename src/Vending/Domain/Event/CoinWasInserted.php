<?php

declare(strict_types=1);

namespace App\Vending\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;

final readonly class CoinWasInserted extends DomainEvent
{
    /**
     * @param int $balanceCents inserted balance right after this coin
     */
    public function __construct(
        string $aggregateId,
        public int $coinCents,
        public int $balanceCents,
        \DateTimeImmutable $occurredOn,
        ?string $eventId = null,
    ) {
        parent::__construct($aggregateId, $occurredOn, $eventId);
    }

    public static function eventName(): string
    {
        return 'vending.machine.coin_inserted';
    }
}
