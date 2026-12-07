<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Domain;

use App\Shared\Domain\Exception\ConcurrencyConflict;

final class FakeConcurrencyConflict extends \RuntimeException implements ConcurrencyConflict
{
    public function __construct()
    {
        parent::__construct('Someone else changed the aggregate since it was loaded.');
    }
}
