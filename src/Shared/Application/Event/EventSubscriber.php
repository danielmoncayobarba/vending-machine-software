<?php

declare(strict_types=1);

namespace App\Shared\Application\Event;

/**
 * Marker that registers an invokable subscriber, __invoke(XEvent $event), on the event bus
 * through configuration, so the application layer needs no framework attribute.
 *
 * Events travel through a queue, so a subscriber runs after the command that raised the
 * event has committed, may receive the same event more than once (discard it by eventId)
 * and must not expect events of different aggregates in any given order.
 */
interface EventSubscriber
{
}
