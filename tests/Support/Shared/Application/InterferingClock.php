<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Application;

use Psr\Clock\ClockInterface;

/**
 * Tells the real time, but the first $times reads run $interference first. The use cases
 * read the clock between loading an aggregate and saving it, so the interference can play
 * another process that changes the aggregate exactly inside that window.
 */
final class InterferingClock implements ClockInterface
{
    private int $interferences = 0;

    /**
     * @param \Closure(): void $interference
     */
    public function __construct(
        private readonly \Closure $interference,
        private readonly int $times,
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        if ($this->interferences < $this->times) {
            ++$this->interferences;
            ($this->interference)();
        }

        return new \DateTimeImmutable();
    }

    public function interferences(): int
    {
        return $this->interferences;
    }
}
