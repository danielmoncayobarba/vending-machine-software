<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Infrastructure\Persistence\InMemory;

use App\Tests\Support\Vending\Domain\Repository\VendingMachineRepositoryContract;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\Service\BacktrackingChangeCalculator;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryVendingMachineRepository;
use PHPUnit\Framework\TestCase;

final class InMemoryVendingMachineRepositoryTest extends TestCase
{
    use VendingMachineRepositoryContract;

    private InMemoryVendingMachineRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryVendingMachineRepository();
    }

    protected function repository(): VendingMachineRepository
    {
        return $this->repository;
    }

    public function testEveryFindReturnsAnIndependentCopy(): void
    {
        $this->repository->save(VendingMachineMother::stocked());
        $id = MachineId::fromString(VendingMachineMother::ID);

        $first = $this->findSaved($id);
        $second = $this->findSaved($id);
        $first->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $first->purchase(self::water(), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());

        self::assertNotSame($first, $second);
        self::assertSame(10, $second->item(self::water())->quantity()->value());
        self::assertTrue($second->availableChange()->equals(VendingMachineMother::tenOfEachCoin()));
    }

    public function testChangingAnItemOfTheSavedObjectDoesNotReachTheStoredOne(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->repository->save($machine);

        // Item is a mutable entity: a shallow copy would share it with the stored machine.
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $machine->purchase(self::water(), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());

        self::assertSame(10, $this->findSaved($machine->id())->item(self::water())->quantity()->value());
    }
}
