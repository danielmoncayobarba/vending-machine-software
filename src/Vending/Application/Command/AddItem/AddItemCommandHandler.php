<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\AddItem;

use App\Shared\Application\Bus\Command\CommandHandler;
use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;

final readonly class AddItemCommandHandler implements CommandHandler
{
    public function __construct(private ItemAdder $adder)
    {
    }

    public function __invoke(AddItemCommand $command): void
    {
        $this->adder->add(
            MachineId::fromString($command->machineId),
            Selector::fromString($command->selector),
            ItemName::fromString($command->name),
            Money::fromDecimalString($command->price),
            Quantity::fromInt($command->quantity),
        );
    }
}
