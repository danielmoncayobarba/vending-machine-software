<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Domain;

use App\Shared\Domain\Event\DomainEvent;

final readonly class FakeEvent extends DomainEvent
{
    public static function eventName(): string
    {
        return 'tests.fake_event';
    }
}
