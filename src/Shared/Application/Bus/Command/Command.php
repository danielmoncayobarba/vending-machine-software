<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Command;

/**
 * A request to change the system state. TResult is what the handler returns
 * (null when it returns nothing), so dispatching is typed end to end.
 *
 * @template-covariant TResult
 */
interface Command
{
}
