<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Application;

use App\Shared\Application\Bus\Query\Query;

/**
 * Typed as mixed rather than null on purpose: with Query<null> PHPStan would already
 * know the result and flag the runtime check that the bus returns null as redundant.
 *
 * @implements Query<mixed>
 */
final readonly class FakeVoidQuery implements Query
{
}
