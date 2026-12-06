<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Infrastructure\Persistence\Dbal;

use App\Shared\Domain\ValueObject\Money;
use App\Tests\Support\Shared\Infrastructure\Persistence\DatabaseTestCase;
use App\Tests\Support\Vending\Domain\Repository\VendingMachineRepositoryContract;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\Service\BacktrackingChangeCalculator;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\ItemStockLevel;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;
use App\Vending\Infrastructure\Persistence\Dbal\DbalVendingMachineRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception as DbalException;

final class DbalVendingMachineRepositoryTest extends DatabaseTestCase
{
    use VendingMachineRepositoryContract;

    private DbalVendingMachineRepository $repository;

    private ?Connection $otherConnection = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new DbalVendingMachineRepository($this->connection());
    }

    protected function tearDown(): void
    {
        $this->otherConnection?->close();
        $this->otherConnection = null;
        parent::tearDown();
    }

    protected function repository(): VendingMachineRepository
    {
        return $this->repository;
    }

    public function testTheContainerProvidesThisRepositoryForThePort(): void
    {
        self::assertInstanceOf(DbalVendingMachineRepository::class, self::getContainer()->get(VendingMachineRepository::class));
    }

    public function testItStoresCoinsAsCountsByCentsAndItemsInTheOrderTheyWereAdded(): void
    {
        $machine = VendingMachineMother::stocked(CoinStock::fromCounts([5 => 3, 100 => 2]), quantity: 4);

        $this->repository->save($machine);

        $row = $this->machineRow();
        self::assertSame([5 => 3, 100 => 2], json_decode($row['available_change'], true, flags: \JSON_THROW_ON_ERROR));
        self::assertSame('{}', $row['inserted_coins']);
        self::assertSame(1, $row['version']);
        self::assertSame([
            ['WATER', 'Water', 65, 4, 0],
            ['JUICE', 'Juice', 100, 4, 1],
            ['SODA', 'Soda', 150, 4, 2],
        ], $this->itemRows());
    }

    public function testEverySaveBumpsTheVersionEvenWhenOnlyAnItemChanged(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->repository->save($machine);
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $this->repository->save($machine);
        self::assertSame(2, $this->machineRow()['version']);

        $loaded = $this->findSaved($machine->id());
        $loaded->service($loaded->availableChange(), [self::stockLevel('WATER', 3)], VendingMachineMother::occurredOn());
        $this->repository->save($loaded);

        self::assertSame(3, $this->machineRow()['version']);
        self::assertSame(3, $this->itemRows()[0][3]);
    }

    public function testANumericSelectorAndANonAsciiNameSurviveTheRoundTrip(): void
    {
        $machine = VendingMachineMother::empty();
        $machine->addItem(
            Selector::fromString('1'),
            ItemName::fromString('Café con leche ñ'),
            Money::fromCents(120),
            Quantity::fromInt(2),
            VendingMachineMother::occurredOn(),
        );

        $this->repository->save($machine);
        $stored = $this->findSaved($machine->id());

        self::assertSame('1', $stored->items()[0]->selector()->value());
        self::assertSame('Café con leche ñ', $stored->items()[0]->name()->value());
    }

    public function testAConflictLeavesTheItemsAsTheWinnerSavedThem(): void
    {
        $this->repository->save(VendingMachineMother::stocked());
        $id = MachineId::fromString(VendingMachineMother::ID);
        $winner = $this->findSaved($id);
        $loser = $this->findSaved($id);
        $winner->service($winner->availableChange(), [self::stockLevel('WATER', 1)], VendingMachineMother::occurredOn());
        $this->repository->save($winner);

        $loser->service($loser->availableChange(), [self::stockLevel('WATER', 7), self::stockLevel('SODA', 0)], VendingMachineMother::occurredOn());
        $this->assertSavingConflicts($loser);

        self::assertSame(2, $this->machineRow()['version']);
        self::assertSame([
            ['WATER', 'Water', 65, 1, 0],
            ['JUICE', 'Juice', 100, 10, 1],
            ['SODA', 'Soda', 150, 10, 2],
        ], $this->itemRows());
    }

    public function testASaveThatFailsHalfwayIsRolledBackAndKeepsTheLoadedVersion(): void
    {
        $this->repository->save(VendingMachineMother::stocked());
        $machine = $this->findSaved(MachineId::fromString(VendingMachineMother::ID));
        $before = $this->itemRows();

        // The machine row is written first; this quantity then overflows the UNSIGNED INT column.
        $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
        $machine->service($machine->availableChange(), [self::stockLevel('SODA', 5_000_000_000)], VendingMachineMother::occurredOn());
        try {
            $this->repository->save($machine);
            self::fail('Saving a quantity the column cannot hold should have failed.');
        } catch (DbalException) {
        }

        self::assertSame(1, $this->machineRow()['version']);
        self::assertSame('{}', $this->machineRow()['inserted_coins']);
        self::assertSame($before, $this->itemRows());

        // The instance still holds version 1, so once fixed it saves cleanly.
        $machine->service($machine->availableChange(), [self::stockLevel('SODA', 5)], VendingMachineMother::occurredOn());
        $this->repository->save($machine);
        self::assertSame(2, $this->machineRow()['version']);
    }

    /**
     * Two processes, each with its own connection, sell the last water at the same time.
     * Without the version check the second save would silently overwrite the first one.
     */
    public function testTwoConnectionsCannotBothSellTheLastUnit(): void
    {
        $this->repository->save(VendingMachineMother::stocked(quantity: 1));
        $this->otherConnection = DriverManager::getConnection($this->connection()->getParams());
        $other = new DbalVendingMachineRepository($this->otherConnection);
        $id = MachineId::fromString(VendingMachineMother::ID);

        $first = $this->repository->find($id);
        $second = $other->find($id);
        self::assertNotNull($first);
        self::assertNotNull($second);
        foreach ([$first, $second] as $machine) {
            $machine->insertCoin(Coin::One, VendingMachineMother::occurredOn());
            $machine->purchase(self::water(), new BacktrackingChangeCalculator(), VendingMachineMother::occurredOn());
        }

        $this->repository->save($first);
        try {
            $other->save($second);
            self::fail('The second sale should have been rejected.');
        } catch (ConcurrentMachineModification) {
        }

        $stored = $this->findSaved($id);
        self::assertSame(0, $stored->item(self::water())->quantity()->value());
        self::assertSame(
            VendingMachineMother::tenOfEachCoin()->add(Coin::One)->subtract(CoinStock::fromCounts([25 => 1, 10 => 1]))->toCounts(),
            $stored->availableChange()->toCounts(),
        );
        self::assertSame(2, $this->machineRow()['version']);
    }

    /**
     * @return array{available_change: string, inserted_coins: string, version: int}
     */
    private function machineRow(): array
    {
        $row = $this->connection()->fetchAssociative(
            'SELECT available_change, inserted_coins, version FROM machines WHERE id = ?',
            [VendingMachineMother::ID],
        );
        self::assertIsArray($row);
        self::assertIsString($row['available_change']);
        self::assertIsString($row['inserted_coins']);
        self::assertIsInt($row['version']);

        return ['available_change' => $row['available_change'], 'inserted_coins' => $row['inserted_coins'], 'version' => $row['version']];
    }

    /**
     * @return list<list<mixed>> selector, name, price_cents, quantity and position of each item row
     */
    private function itemRows(): array
    {
        return $this->connection()->fetchAllNumeric(
            'SELECT selector, name, price_cents, quantity, position FROM machine_items WHERE machine_id = ? ORDER BY position',
            [VendingMachineMother::ID],
        );
    }

    private static function stockLevel(string $selector, int $quantity): ItemStockLevel
    {
        return ItemStockLevel::of(Selector::fromString($selector), Quantity::fromInt($quantity));
    }
}
