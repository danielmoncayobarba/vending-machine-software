<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetItems;

use App\Shared\Application\Bus\Query\QueryHandler;
use App\Shared\Domain\Exception\InvalidUuid;
use App\Vending\Application\ReadModel\VendingMachineReadModel;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\ValueObject\MachineId;

final readonly class GetItemsQueryHandler implements QueryHandler
{
    public function __construct(
        private VendingMachineReadModel $readModel,
    ) {
    }

    /**
     * @throws InvalidUuid
     * @throws MachineNotFound
     */
    public function __invoke(GetItemsQuery $query): ItemsResponse
    {
        return $this->readModel->items(MachineId::fromString($query->machineId));
    }
}
