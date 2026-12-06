<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Command;

interface CommandBus
{
    /**
     * Handles the command synchronously and rethrows any exception of its handler as is.
     *
     * @template TResult
     *
     * @param Command<TResult> $command
     *
     * @return TResult
     */
    public function dispatch(Command $command): mixed;
}
