<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

/**
 * Messenger wraps whatever a handler throws in a HandlerFailedException. The buses
 * unwrap it so callers (and the input adapters that map errors to responses) see
 * the original exception, e.g. a DomainError.
 */
trait RethrowsHandlerFailures
{
    private function dispatchAndReturnResult(MessageBusInterface $bus, object $message): mixed
    {
        try {
            $envelope = $bus->dispatch($message);
        } catch (HandlerFailedException $failure) {
            throw $this->originalFailure($failure);
        }

        return $envelope->last(HandledStamp::class)?->getResult();
    }

    private function dispatchIgnoringResult(MessageBusInterface $bus, object $message): void
    {
        try {
            $bus->dispatch($message);
        } catch (HandlerFailedException $failure) {
            throw $this->originalFailure($failure);
        }
    }

    private function originalFailure(HandlerFailedException $failure): \Throwable
    {
        return $failure->getPrevious() ?? $failure;
    }
}
