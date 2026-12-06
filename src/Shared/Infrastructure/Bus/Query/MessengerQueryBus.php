<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus\Query;

use App\Shared\Application\Bus\Query\Query;
use App\Shared\Application\Bus\Query\QueryBus;
use App\Shared\Infrastructure\Bus\RethrowsHandlerFailures;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class MessengerQueryBus implements QueryBus
{
    use RethrowsHandlerFailures;

    public function __construct(private MessageBusInterface $queryBus)
    {
    }

    /**
     * @template TResult
     *
     * @param Query<TResult> $query
     *
     * @return TResult
     */
    public function ask(Query $query): mixed
    {
        /** @var TResult $result Messenger erases the type; the handler is bound to return TResult. */
        $result = $this->dispatchAndReturnResult($this->queryBus, $query);

        return $result;
    }
}
