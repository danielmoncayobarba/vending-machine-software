<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\Aggregate;

use App\Tests\Support\Shared\Domain\FakeAggregate;
use App\Tests\Support\Shared\Domain\FakeEvent;
use PHPUnit\Framework\TestCase;

final class AggregateRootTest extends TestCase
{
    public function testItHasNoEventsInitially(): void
    {
        self::assertSame([], new FakeAggregate()->pullDomainEvents());
    }

    public function testItReturnsTheRecordedEventsInOrder(): void
    {
        $aggregate = new FakeAggregate();
        $first = $this->anEvent();
        $second = $this->anEvent();

        $aggregate->recordEvent($first);
        $aggregate->recordEvent($second);

        self::assertSame([$first, $second], $aggregate->pullDomainEvents());
    }

    public function testPullingTheEventsClearsThem(): void
    {
        $aggregate = new FakeAggregate();
        $aggregate->recordEvent($this->anEvent());

        $aggregate->pullDomainEvents();

        self::assertSame([], $aggregate->pullDomainEvents());
    }

    private function anEvent(): FakeEvent
    {
        return new FakeEvent('0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1b', new \DateTimeImmutable('2026-01-15 10:30:00'));
    }
}
