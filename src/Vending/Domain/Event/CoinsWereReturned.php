<?php

declare(strict_types=1);

namespace App\Vending\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;

final readonly class CoinsWereReturned extends DomainEvent
{
    /**
     * @param array<int, int> $coins number of coins keyed by coin value in cents
     */
    public function __construct(
        string $aggregateId,
        public array $coins,
        \DateTimeImmutable $occurredOn,
        ?string $eventId = null,
    ) {
        parent::__construct($aggregateId, $occurredOn, $eventId);
    }

    public static function eventName(): string
    {
        return 'vending.machine.coins_returned';
    }
}
