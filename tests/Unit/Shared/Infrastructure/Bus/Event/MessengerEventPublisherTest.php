<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Bus\Event;

use App\Shared\Infrastructure\Bus\Event\MessengerEventPublisher;
use App\Tests\Support\Shared\Domain\FakeEvent;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;

final class MessengerEventPublisherTest extends TestCase
{
    public function testItDispatchesEveryEventInOrder(): void
    {
        /** @var \ArrayObject<int, FakeEvent> $handled */
        $handled = new \ArrayObject();
        $publisher = $this->publisherWith([
            FakeEvent::class => [static function (FakeEvent $event) use ($handled): void {
                $handled->append($event);
            }],
        ]);
        $first = $this->anEvent();
        $second = $this->anEvent();

        $publisher->publish($first, $second);

        self::assertSame([$first, $second], $handled->getArrayCopy());
    }

    public function testItDoesNotFailWhenNobodyListens(): void
    {
        $this->expectNotToPerformAssertions();

        $this->publisherWith([])->publish($this->anEvent());
    }

    public function testItRethrowsTheOriginalExceptionOfAListener(): void
    {
        $original = new \RuntimeException('The listener failed.');
        $publisher = $this->publisherWith([
            FakeEvent::class => [static fn (FakeEvent $event): never => throw $original],
        ]);

        try {
            $publisher->publish($this->anEvent());
            self::fail('The listener exception was not rethrown.');
        } catch (\RuntimeException $exception) {
            self::assertSame($original, $exception);
        }
    }

    /** @param array<class-string, list<callable>> $handlers */
    private function publisherWith(array $handlers): MessengerEventPublisher
    {
        $middleware = new HandleMessageMiddleware(new HandlersLocator($handlers), allowNoHandlers: true);

        return new MessengerEventPublisher(new MessageBus([$middleware]));
    }

    private function anEvent(): FakeEvent
    {
        return new FakeEvent('0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1b', new \DateTimeImmutable('2026-01-15 10:30:00'));
    }
}
