<?php

declare(strict_types=1);

namespace App\Vending\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;

final readonly class MachineWasServiced extends DomainEvent
{
    /**
     * @param array<int, int>                              $availableChange number of coins keyed by coin value in cents
     * @param list<array{selector: string, quantity: int}> $itemQuantities
     */
    public function __construct(
        string $aggregateId,
        public array $availableChange,
        public array $itemQuantities,
        \DateTimeImmutable $occurredOn,
        ?string $eventId = null,
    ) {
        parent::__construct($aggregateId, $occurredOn, $eventId);
    }

    public static function eventName(): string
    {
        return 'vending.machine.serviced';
    }
}
