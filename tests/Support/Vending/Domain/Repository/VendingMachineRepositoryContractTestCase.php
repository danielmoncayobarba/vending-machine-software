<?php

declare(strict_types=1);

namespace App\Tests\Support\Vending\Domain\Repository;

use App\Shared\Domain\ValueObject\Money;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Domain\Aggregate\Item;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\Service\BacktrackingChangeCalculator;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\TestCase;

/**
 * What every VendingMachineRepository must do, whatever its storage. Each implementation
 * gets these tests by extending this class.
 */
abstract class VendingMachineRepositoryContractTestCase extends TestCase
{
    abstract protected function repository(): VendingMachineRepository;

    /**
     * Called before reading back what was saved. Implementations that cache loaded objects
     * (such as an ORM identity map) must drop them here so the next find reads from storage.
     */
    protected function forgetLoadedMachines(): void
    {
    }

    public function testItFindsNothingForAnUnknownId(): void
    {
        self::assertNull($this->repository()->find(MachineId::generate()));
    }

    public function testItGivesBackASavedMachineWithAllItsState(): void
    {
        $machine = VendingMachineMother::stocked(quantity: 7);
        $machine->insertCoin(Coin::TwentyFiveCents, VendingMachineMother::occurredOn());
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());

        $this->repository()->save($machine);

        self::assertSame(self::stateOf($machine), self::stateOf($this->findSaved($machine->id())));
    }

    public function testSavingAgainUpdatesTheStoredMachine(): void
    {
        $repository = $this->repository();
        $machine = VendingMachineMother::stocked();
        $repository->save($machine);

        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $repository->save($machine);
        self::assertSame(self::stateOf($machine), self::stateOf($this->findSaved($machine->id())));

        $machine->purchase(self::water(), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());
        $repository->save($machine);
        $stored = $this->findSaved($machine->id());

        self::assertSame(self::stateOf($machine), self::stateOf($stored));
        self::assertSame(9, $stored->item(self::water())->quantity()->value());
        self::assertTrue($stored->insertedCoins()->isEmpty());
    }

    public function testChangesAreNotStoredUntilTheMachineIsSaved(): void
    {
        $id = MachineId::fromString(VendingMachineMother::ID);
        $this->repository()->save(VendingMachineMother::stocked());
        $saved = self::stateOf($this->findSaved($id));

        $loaded = $this->findSaved($id);
        $loaded->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $loaded->purchase(self::water(), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());

        self::assertSame($saved, self::stateOf($this->findSaved($id)));
    }

    public function testDifferentMachinesAreKeptApart(): void
    {
        $repository = $this->repository();
        $stocked = VendingMachineMother::stocked();
        $other = self::machineWithCoffee(MachineId::generate());
        $other->insertCoin(Coin::FiveCents, VendingMachineMother::occurredOn());
        $repository->save($stocked);
        $repository->save($other);

        self::assertSame(self::stateOf($stocked), self::stateOf($this->findSaved($stocked->id())));
        self::assertSame(self::stateOf($other), self::stateOf($this->findSaved($other->id())));
    }

    public function testAFoundMachineHasNoPendingEvents(): void
    {
        $machine = self::machineWithCoffee(MachineId::generate());
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());

        $this->repository()->save($machine);

        self::assertSame([], $this->findSaved($machine->id())->pullDomainEvents());
    }

    public function testSavingKeepsThePendingEventsOfTheSavedMachine(): void
    {
        $machine = VendingMachineMother::stocked();
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());

        $this->repository()->save($machine);

        self::assertCount(1, $machine->pullDomainEvents());
    }

    public function testAFoundMachineKeepsWorking(): void
    {
        $repository = $this->repository();
        $repository->save(VendingMachineMother::stocked());
        $machine = $this->findSaved(MachineId::fromString(VendingMachineMother::ID));

        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $change = $machine->purchase(self::water(), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());
        $repository->save($machine);

        self::assertSame(35, $change->total()->cents());
        self::assertCount(2, $machine->pullDomainEvents());
        self::assertSame(self::stateOf($machine), self::stateOf($this->findSaved($machine->id())));
    }

    protected function findSaved(MachineId $id): VendingMachine
    {
        $this->forgetLoadedMachines();
        $machine = $this->repository()->find($id);
        self::assertNotNull($machine, \sprintf('Machine "%s" should have been stored.', $id->value()));

        return $machine;
    }

    /**
     * Everything a repository must keep, as plain values so two machines compare by content.
     *
     * @return array{id: string, items: list<array{string, string, int, int}>, availableChange: array<int, int>, insertedCoins: array<int, int>}
     */
    protected static function stateOf(VendingMachine $machine): array
    {
        return [
            'id' => $machine->id()->value(),
            'items' => array_map(
                static fn (Item $item): array => [
                    $item->selector()->value(),
                    $item->name()->value(),
                    $item->price()->cents(),
                    $item->quantity()->value(),
                ],
                $machine->items(),
            ),
            'availableChange' => $machine->availableChange()->toCounts(),
            'insertedCoins' => $machine->insertedCoins()->toCounts(),
        ];
    }

    protected static function water(): Selector
    {
        return Selector::fromString('WATER');
    }

    private static function machineWithCoffee(MachineId $id): VendingMachine
    {
        $machine = VendingMachine::create($id, VendingMachineMother::occurredOn());
        $machine->addItem(
            Selector::fromString('COFFEE'),
            ItemName::fromString('Coffee'),
            Money::fromCents(120),
            Quantity::fromInt(3),
            VendingMachineMother::occurredOn(),
        );
        $machine->pullDomainEvents();

        return $machine;
    }
}
