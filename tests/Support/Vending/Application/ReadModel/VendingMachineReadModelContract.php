<?php

declare(strict_types=1);

namespace App\Tests\Support\Vending\Application\ReadModel;

use App\Shared\Domain\ValueObject\Money;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Query\GetInsertedCoins\InsertedCoinsResponse;
use App\Vending\Application\Query\GetItems\ItemResponse;
use App\Vending\Application\ReadModel\VendingMachineReadModel;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Service\BacktrackingChangeCalculator;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;

/**
 * What every VendingMachineReadModel must answer, whatever its storage. A trait rather than a
 * base class so each implementation's test keeps its own parent: a plain TestCase for the
 * in-memory one, the database test case for the DBAL one.
 *
 * @phpstan-require-extends \PHPUnit\Framework\TestCase
 */
trait VendingMachineReadModelContract
{
    abstract protected function readModel(): VendingMachineReadModel;

    /**
     * Leaves the machine stored where this read model reads from.
     */
    abstract protected function persist(VendingMachine $machine): void;

    public function testItemsFailForAnUnknownMachine(): void
    {
        $this->expectException(MachineNotFound::class);

        $this->readModel()->items(MachineId::generate());
    }

    public function testInsertedCoinsFailForAnUnknownMachine(): void
    {
        $this->expectException(MachineNotFound::class);

        $this->readModel()->insertedCoins(MachineId::generate());
    }

    public function testAMachineWithoutItemsListsNone(): void
    {
        $this->persist(VendingMachineMother::empty());

        self::assertSame([], $this->readModel()->items(self::machineId())->items);
    }

    public function testItListsTheItemsInTheOrderTheyWereAdded(): void
    {
        $this->persist(VendingMachineMother::stocked(quantity: 7));

        self::assertEquals(
            [
                new ItemResponse('WATER', 'Water', '0.65', 7),
                new ItemResponse('JUICE', 'Juice', '1.00', 7),
                new ItemResponse('SODA', 'Soda', '1.50', 7),
            ],
            $this->readModel()->items(self::machineId())->items,
        );
    }

    public function testTheQuantityReflectsASavedPurchase(): void
    {
        $machine = VendingMachineMother::stocked();
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $machine->purchase(Selector::fromString('JUICE'), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());
        $this->persist($machine);

        $quantities = array_map(
            static fn (ItemResponse $item): int => $item->quantity,
            $this->readModel()->items(self::machineId())->items,
        );

        self::assertSame([10, 9, 10], $quantities);
    }

    public function testTheItemsReflectTheLastSave(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->persist($machine);
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $machine->purchase(Selector::fromString('JUICE'), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());
        $this->persist($machine);

        self::assertEquals(
            [
                new ItemResponse('WATER', 'Water', '0.65', 10),
                new ItemResponse('JUICE', 'Juice', '1.00', 9),
                new ItemResponse('SODA', 'Soda', '1.50', 10),
            ],
            $this->readModel()->items(self::machineId())->items,
        );
    }

    public function testAMachineWithoutInsertedCoinsHasAZeroBalance(): void
    {
        $this->persist(VendingMachineMother::stocked());

        self::assertEquals(new InsertedCoinsResponse('0.00', []), $this->readModel()->insertedCoins(self::machineId()));
    }

    public function testItListsTheInsertedCoinsHighestFirstWithTheirBalance(): void
    {
        $machine = VendingMachineMother::stocked();
        foreach ([Coin::TenCents, Coin::One, Coin::FiveCents, Coin::TenCents, Coin::TwentyFiveCents] as $coin) {
            $machine->insertCoin($coin, VendingMachineMother::occurredOn());
        }
        $this->persist($machine);

        self::assertEquals(
            new InsertedCoinsResponse('1.50', ['1.00', '0.25', '0.10', '0.10', '0.05']),
            $this->readModel()->insertedCoins(self::machineId()),
        );
    }

    public function testTheInsertedCoinsReflectTheLastSave(): void
    {
        $machine = VendingMachineMother::stocked();
        $machine->insertCoin(Coin::TenCents, VendingMachineMother::occurredOn());
        $this->persist($machine);
        $machine->insertCoin(Coin::TwentyFiveCents, VendingMachineMother::occurredOn());
        $this->persist($machine);

        self::assertEquals(
            new InsertedCoinsResponse('0.35', ['0.25', '0.10']),
            $this->readModel()->insertedCoins(self::machineId()),
        );
    }

    public function testNoCoinsAreLeftAfterASavedReturn(): void
    {
        $machine = VendingMachineMother::stocked();
        $machine->insertCoin(Coin::TwentyFiveCents, VendingMachineMother::occurredOn());
        $machine->insertCoin(Coin::TenCents, VendingMachineMother::occurredOn());
        $this->persist($machine);
        $machine->returnCoins(VendingMachineMother::occurredOn());
        $this->persist($machine);

        self::assertEquals(new InsertedCoinsResponse('0.00', []), $this->readModel()->insertedCoins(self::machineId()));
    }

    public function testNoCoinsAreLeftAfterASavedPurchase(): void
    {
        $machine = VendingMachineMother::stocked();
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $this->persist($machine);
        $machine->purchase(Selector::fromString('WATER'), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());
        $this->persist($machine);

        self::assertEquals(new InsertedCoinsResponse('0.00', []), $this->readModel()->insertedCoins(self::machineId()));
    }

    public function testDifferentMachinesAreKeptApart(): void
    {
        $stocked = VendingMachineMother::stocked();
        $stocked->insertCoin(Coin::TwentyFiveCents, VendingMachineMother::occurredOn());
        $other = VendingMachine::create(MachineId::generate(), VendingMachineMother::occurredOn());
        $other->addItem(
            Selector::fromString('COFFEE'),
            ItemName::fromString('Coffee'),
            Money::fromCents(120),
            Quantity::fromInt(3),
            VendingMachineMother::occurredOn(),
        );
        $other->insertCoin(Coin::FiveCents, VendingMachineMother::occurredOn());
        $this->persist($stocked);
        $this->persist($other);
        $readModel = $this->readModel();

        self::assertCount(3, $readModel->items($stocked->id())->items);
        self::assertEquals([new ItemResponse('COFFEE', 'Coffee', '1.20', 3)], $readModel->items($other->id())->items);
        self::assertEquals(new InsertedCoinsResponse('0.25', ['0.25']), $readModel->insertedCoins($stocked->id()));
        self::assertEquals(new InsertedCoinsResponse('0.05', ['0.05']), $readModel->insertedCoins($other->id()));
    }

    protected static function machineId(): MachineId
    {
        return MachineId::fromString(VendingMachineMother::ID);
    }
}
