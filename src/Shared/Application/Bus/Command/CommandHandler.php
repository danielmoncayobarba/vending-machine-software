<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Command;

/**
 * Marker that registers an invokable handler, __invoke(XCommand $command), on the
 * command bus through configuration, so the application layer needs no framework attribute.
 */
interface CommandHandler
{
}
