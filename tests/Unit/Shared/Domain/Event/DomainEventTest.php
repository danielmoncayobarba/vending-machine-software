<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\Event;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Shared\Domain\FakeEvent;
use PHPUnit\Framework\TestCase;

final class DomainEventTest extends TestCase
{
    private const string AGGREGATE_ID = '0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1b';

    public function testItExposesWhatHappenedAndWhen(): void
    {
        $occurredOn = new \DateTimeImmutable('2026-01-15 10:30:00');

        $event = new FakeEvent(self::AGGREGATE_ID, $occurredOn);

        self::assertSame(self::AGGREGATE_ID, $event->aggregateId);
        self::assertSame($occurredOn, $event->occurredOn);
        self::assertSame('tests.fake_event', FakeEvent::eventName());
    }

    public function testItGeneratesAUniqueVersion7EventIdWhenNoneIsGiven(): void
    {
        $occurredOn = new \DateTimeImmutable('2026-01-15 10:30:00');

        $first = new FakeEvent(self::AGGREGATE_ID, $occurredOn);
        $second = new FakeEvent(self::AGGREGATE_ID, $occurredOn);

        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $first->eventId);
        self::assertNotSame($first->eventId, $second->eventId);
    }

    public function testItKeepsAGivenEventId(): void
    {
        $eventId = '9b2f4c1e-3a5d-4f6e-8b7c-1d2e3f4a5b6c';

        $event = new FakeEvent(self::AGGREGATE_ID, new \DateTimeImmutable('2026-01-15 10:30:00'), $eventId);

        self::assertSame($eventId, $event->eventId);
    }

    public function testItRejectsAnInvalidEventId(): void
    {
        $this->expectException(InvalidUuid::class);

        new FakeEvent(self::AGGREGATE_ID, new \DateTimeImmutable('2026-01-15 10:30:00'), 'not-a-uuid');
    }
}
