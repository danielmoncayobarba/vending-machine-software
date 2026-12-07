<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus\Command;

use App\Shared\Application\Bus\Command\Command;
use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Domain\Exception\ConcurrencyConflict;

/**
 * Dispatches the same command again, from scratch, when it loses an optimistic locking race,
 * up to a limit; then the last conflict reaches the caller. Any other failure is not retried.
 *
 * Retrying is safe because the failed attempt was rolled back entirely, its events included,
 * and the handler loads the fresh state and applies the rules again: a retried purchase may
 * legitimately fail, e.g. because the other buyer took the last unit.
 *
 * A decorator of the port rather than a Messenger middleware, so that each attempt runs in
 * a transaction of its own (the retry sits outside it) without depending on the order of
 * the middleware stack. There is no wait between attempts: the transactions are short.
 */
final readonly class RetryOnConflictCommandBus implements CommandBus
{
    public const int MAX_ATTEMPTS = 3;

    public function __construct(
        private CommandBus $decorated,
        private int $maxAttempts = self::MAX_ATTEMPTS,
    ) {
        if ($maxAttempts < 1) {
            throw new \InvalidArgumentException(\sprintf('At least one attempt is needed, %d given.', $maxAttempts));
        }
    }

    /**
     * @template TResult
     *
     * @param Command<TResult> $command
     *
     * @return TResult
     */
    public function dispatch(Command $command): mixed
    {
        $attempt = 1;

        while (true) {
            try {
                return $this->decorated->dispatch($command);
            } catch (ConcurrencyConflict $conflict) {
                if ($attempt >= $this->maxAttempts) {
                    throw $conflict;
                }

                ++$attempt;
            }
        }
    }
}
