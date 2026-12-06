<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Query;

/**
 * A request to read the system state without changing it. TResult is what the handler returns.
 *
 * @template-covariant TResult
 */
interface Query
{
}
