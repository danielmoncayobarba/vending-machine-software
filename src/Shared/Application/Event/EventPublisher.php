<?php

declare(strict_types=1);

namespace App\Shared\Application\Event;

use App\Shared\Domain\Event\DomainEvent;

interface EventPublisher
{
    /** Publishes the events in the given order. */
    public function publish(DomainEvent ...$events): void;
}
