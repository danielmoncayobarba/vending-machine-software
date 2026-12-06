<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\ServiceMachine;

use App\Shared\Application\Bus\Command\Command;

/**
 * @implements Command<null>
 */
final readonly class ServiceMachineCommand implements Command
{
    /**
     * @param list<array{coin: string, count: int}>        $availableChange the whole change box after the service, e.g. [['coin' => '0.25', 'count' => 10]]
     * @param list<array{selector: string, quantity: int}> $itemQuantities  quantity each listed item is left with
     */
    public function __construct(
        public string $machineId,
        public array $availableChange,
        public array $itemQuantities,
    ) {
    }
}
