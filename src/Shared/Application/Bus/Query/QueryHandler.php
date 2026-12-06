<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Query;

/**
 * Marker that registers an invokable handler, __invoke(XQuery $query), on the
 * query bus through configuration, so the application layer needs no framework attribute.
 */
interface QueryHandler
{
}
