<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus\Command;

use App\Shared\Application\Bus\Command\Command;
use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Infrastructure\Bus\RethrowsHandlerFailures;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class MessengerCommandBus implements CommandBus
{
    use RethrowsHandlerFailures;

    public function __construct(private MessageBusInterface $commandBus)
    {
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
        /** @var TResult $result Messenger erases the type; the handler is bound to return TResult. */
        $result = $this->dispatchAndReturnResult($this->commandBus, $command);

        return $result;
    }
}
