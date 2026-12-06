<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Application;

use App\Shared\Application\Event\EventPublisher;
use App\Shared\Domain\Event\DomainEvent;

final class InMemoryEventPublisher implements EventPublisher
{
    /** @var list<DomainEvent> */
    private array $events = [];

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->events[] = $event;
        }
    }

    /** @return list<DomainEvent> */
    public function events(): array
    {
        return $this->events;
    }
}
