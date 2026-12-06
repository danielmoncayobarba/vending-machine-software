<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\CreateMachine;

use App\Shared\Application\Bus\Command\Command;

/**
 * @implements Command<null>
 */
final readonly class CreateMachineCommand implements Command
{
    public function __construct(public string $machineId)
    {
    }
}
