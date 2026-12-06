<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus\Event;

use App\Shared\Application\Event\EventPublisher;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Infrastructure\Bus\RethrowsHandlerFailures;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class MessengerEventPublisher implements EventPublisher
{
    use RethrowsHandlerFailures;

    public function __construct(private MessageBusInterface $eventBus)
    {
    }

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->dispatchIgnoringResult($this->eventBus, $event);
        }
    }
}
