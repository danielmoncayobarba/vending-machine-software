<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

/**
 * The aggregate changed since it was loaded, so the operation was rejected instead of
 * overwriting someone else's change. Repeating the whole operation from scratch, on the
 * fresh state, may succeed.
 */
interface ConcurrencyConflict extends \Throwable
{
}
