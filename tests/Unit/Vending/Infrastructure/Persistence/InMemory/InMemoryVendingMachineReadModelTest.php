<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Infrastructure\Persistence\InMemory;

use App\Tests\Support\Vending\Application\ReadModel\VendingMachineReadModelContractTestCase;
use App\Vending\Application\ReadModel\VendingMachineReadModel;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryVendingMachineReadModel;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryVendingMachineRepository;

final class InMemoryVendingMachineReadModelTest extends VendingMachineReadModelContractTestCase
{
    private InMemoryVendingMachineRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryVendingMachineRepository();
    }

    protected function readModel(): VendingMachineReadModel
    {
        return new InMemoryVendingMachineReadModel($this->repository);
    }

    protected function persist(VendingMachine $machine): void
    {
        $this->repository->save($machine);
    }
}
