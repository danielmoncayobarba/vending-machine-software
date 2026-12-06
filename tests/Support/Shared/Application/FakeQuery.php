<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Application;

use App\Shared\Application\Bus\Query\Query;

/** @implements Query<string> */
final readonly class FakeQuery implements Query
{
    public function __construct(public string $value)
    {
    }
}
