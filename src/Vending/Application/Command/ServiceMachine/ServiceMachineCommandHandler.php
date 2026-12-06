<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\ServiceMachine;

use App\Shared\Application\Bus\Command\CommandHandler;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\ItemStockLevel;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;

final readonly class ServiceMachineCommandHandler implements CommandHandler
{
    public function __construct(private MachineServicer $servicer)
    {
    }

    public function __invoke(ServiceMachineCommand $command): void
    {
        $availableChange = CoinStock::empty();
        foreach ($command->availableChange as $entry) {
            $availableChange = $availableChange->add(Coin::fromDecimalString($entry['coin']), $entry['count']);
        }

        $stockLevels = array_map(
            static fn (array $entry): ItemStockLevel => ItemStockLevel::of(
                Selector::fromString($entry['selector']),
                Quantity::fromInt($entry['quantity']),
            ),
            $command->itemQuantities,
        );

        $this->servicer->service(MachineId::fromString($command->machineId), $availableChange, $stockLevels);
    }
}
