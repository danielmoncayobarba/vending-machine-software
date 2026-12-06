<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\CreateMachine;

use App\Shared\Application\Bus\Command\CommandHandler;
use App\Vending\Domain\ValueObject\MachineId;

final readonly class CreateMachineCommandHandler implements CommandHandler
{
    public function __construct(private MachineCreator $creator)
    {
    }

    public function __invoke(CreateMachineCommand $command): void
    {
        $this->creator->create(MachineId::fromString($command->machineId));
    }
}
