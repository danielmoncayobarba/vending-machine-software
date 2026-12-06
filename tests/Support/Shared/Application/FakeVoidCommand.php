<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Application;

use App\Shared\Application\Bus\Command\Command;

/**
 * Typed as mixed rather than null on purpose: with Command<null> PHPStan would already
 * know the result and flag the runtime check that the bus returns null as redundant.
 *
 * @implements Command<mixed>
 */
final readonly class FakeVoidCommand implements Command
{
}
