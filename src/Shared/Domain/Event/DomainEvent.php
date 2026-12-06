<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

use App\Shared\Domain\ValueObject\EventId;

abstract readonly class DomainEvent
{
    /** Unique per event, so consumers can discard duplicates. */
    public string $eventId;

    /**
     * The caller provides the time (from a clock): the domain never reads the system time on its own.
     */
    public function __construct(
        public string $aggregateId,
        public \DateTimeImmutable $occurredOn,
        ?string $eventId = null,
    ) {
        $this->eventId = null === $eventId ? EventId::generate()->value() : EventId::fromString($eventId)->value();
    }

    /** Stable name used to identify the event outside the process, e.g. "vending.machine.coin_inserted". */
    abstract public static function eventName(): string;
}
