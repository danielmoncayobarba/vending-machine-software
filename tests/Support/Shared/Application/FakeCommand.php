<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Application;

use App\Shared\Application\Bus\Command\Command;

/** @implements Command<int> */
final readonly class FakeCommand implements Command
{
    public function __construct(public int $value)
    {
    }
}
