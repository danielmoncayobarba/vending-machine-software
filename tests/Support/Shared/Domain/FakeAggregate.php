<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Domain;

use App\Shared\Domain\Aggregate\AggregateRoot;
use App\Shared\Domain\Event\DomainEvent;

final class FakeAggregate extends AggregateRoot
{
    public function recordEvent(DomainEvent $event): void
    {
        $this->record($event);
    }
}
