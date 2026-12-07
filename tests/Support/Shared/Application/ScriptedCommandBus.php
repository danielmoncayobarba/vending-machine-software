<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Application;

use App\Shared\Application\Bus\Command\Command;
use App\Shared\Application\Bus\Command\CommandBus;

/**
 * Plays back one outcome per dispatch, in order: a Throwable is thrown, anything else is
 * returned. It records every command it receives.
 */
final class ScriptedCommandBus implements CommandBus
{
    /** @var list<Command<mixed>> */
    private array $dispatched = [];

    /**
     * @param list<mixed> $outcomes
     */
    public function __construct(private array $outcomes)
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
        $this->dispatched[] = $command;

        if ([] === $this->outcomes) {
            throw new \LogicException('The bus was dispatched more times than scripted.');
        }

        /** @var TResult|\Throwable $outcome */
        $outcome = array_shift($this->outcomes);

        if ($outcome instanceof \Throwable) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * @return list<Command<mixed>>
     */
    public function dispatched(): array
    {
        return $this->dispatched;
    }
}
