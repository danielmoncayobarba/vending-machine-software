<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/**
 * Handles each command inside one transaction of the DBAL connection. The domain events
 * the handler publishes are stored by the Doctrine transport in a table of the same
 * database through the same connection, so the new state and its events are committed
 * together or not at all: an outbox without building one.
 *
 * Own middleware because the doctrine_transaction one of Symfony needs the ORM, which this
 * project does not use. The transactions the repositories open inside it become savepoints.
 */
final readonly class DbalTransactionMiddleware implements MiddlewareInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        return $this->connection->transactional(
            static fn (): Envelope => $stack->next()->handle($envelope, $stack),
        );
    }
}
