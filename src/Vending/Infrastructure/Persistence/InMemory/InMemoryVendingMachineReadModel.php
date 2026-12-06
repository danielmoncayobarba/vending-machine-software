<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Persistence\InMemory;

use App\Vending\Application\Query\GetInsertedCoins\InsertedCoinsResponse;
use App\Vending\Application\Query\GetItems\ItemResponse;
use App\Vending\Application\Query\GetItems\ItemsResponse;
use App\Vending\Application\ReadModel\VendingMachineReadModel;
use App\Vending\Domain\Aggregate\Item;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;

/**
 * Read side while there is no database: it projects the stored aggregate. The definitive
 * implementation queries the tables directly, without rebuilding the aggregate.
 */
final readonly class InMemoryVendingMachineReadModel implements VendingMachineReadModel
{
    public function __construct(
        private VendingMachineRepository $repository,
    ) {
    }

    public function items(MachineId $machineId): ItemsResponse
    {
        return new ItemsResponse(array_map(
            static fn (Item $item): ItemResponse => new ItemResponse(
                $item->selector()->value(),
                $item->name()->value(),
                $item->price()->toDecimalString(),
                $item->quantity()->value(),
            ),
            $this->machine($machineId)->items(),
        ));
    }

    public function insertedCoins(MachineId $machineId): InsertedCoinsResponse
    {
        $coins = $this->machine($machineId)->insertedCoins();

        return new InsertedCoinsResponse(
            $coins->total()->toDecimalString(),
            array_map(static fn (Coin $coin): string => $coin->toDecimalString(), $coins->coins()),
        );
    }

    private function machine(MachineId $machineId): VendingMachine
    {
        return $this->repository->find($machineId) ?? throw MachineNotFound::withId($machineId);
    }
}
