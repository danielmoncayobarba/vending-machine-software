<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

use App\Shared\Application\Bus\Command\Command;

/**
 * One customer action of a sequence, turned into the application command that performs it.
 */
interface Step
{
    /**
     * @return Command<mixed>
     */
    public function toCommand(string $machineId): Command;
}
