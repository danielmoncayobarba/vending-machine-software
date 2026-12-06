<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Infrastructure\Persistence\Dbal;

use App\Tests\Support\Shared\Infrastructure\Persistence\DatabaseTestCase;
use App\Tests\Support\Vending\Application\ReadModel\VendingMachineReadModelContract;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Query\GetInsertedCoins\InsertedCoinsResponse;
use App\Vending\Application\Query\GetItems\ItemResponse;
use App\Vending\Application\ReadModel\VendingMachineReadModel;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Infrastructure\Persistence\Dbal\DbalVendingMachineReadModel;
use App\Vending\Infrastructure\Persistence\Dbal\DbalVendingMachineRepository;
use Doctrine\DBAL\ParameterType;

final class DbalVendingMachineReadModelTest extends DatabaseTestCase
{
    use VendingMachineReadModelContract;

    private DbalVendingMachineRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new DbalVendingMachineRepository($this->connection());
    }

    protected function readModel(): VendingMachineReadModel
    {
        return new DbalVendingMachineReadModel($this->connection());
    }

    protected function persist(VendingMachine $machine): void
    {
        $this->repository->save($machine);
    }

    public function testTheContainerProvidesThisReadModelForThePort(): void
    {
        self::assertInstanceOf(DbalVendingMachineReadModel::class, self::getContainer()->get(VendingMachineReadModel::class));
    }

    public function testTheItemsFollowTheirPositionNotTheSelectorNorTheInsertionOrder(): void
    {
        $this->insertMachine();
        // Inserted as A, C, B; the primary key would give A, B, C; position says C, B, A.
        $this->insertItem('A', 'Apple', 50, 1, 2);
        $this->insertItem('C', 'Cherry', 70, 3, 0);
        $this->insertItem('B', 'Banana', 60, 2, 1);

        self::assertEquals(
            [
                new ItemResponse('C', 'Cherry', '0.70', 3),
                new ItemResponse('B', 'Banana', '0.60', 2),
                new ItemResponse('A', 'Apple', '0.50', 1),
            ],
            $this->readModel()->items(self::machineId())->items,
        );
    }

    public function testItReadsRowsWrittenWithoutTheRepository(): void
    {
        $this->insertMachine('{"100": 1, "25": 2}');
        $this->insertItem('1', 'Café con leche ñ', 120, 4, 0);

        $readModel = $this->readModel();

        self::assertEquals(
            [new ItemResponse('1', 'Café con leche ñ', '1.20', 4)],
            $readModel->items(self::machineId())->items,
        );
        self::assertEquals(
            new InsertedCoinsResponse('1.50', ['1.00', '0.25', '0.25']),
            $readModel->insertedCoins(self::machineId()),
        );
    }

    private function insertMachine(string $insertedCoins = '{}'): void
    {
        $this->connection()->insert('machines', [
            'id' => VendingMachineMother::ID,
            'available_change' => '{}',
            'inserted_coins' => $insertedCoins,
            'version' => 1,
        ], ['version' => ParameterType::INTEGER]);
    }

    private function insertItem(string $selector, string $name, int $priceCents, int $quantity, int $position): void
    {
        $this->connection()->insert('machine_items', [
            'machine_id' => VendingMachineMother::ID,
            'selector' => $selector,
            'name' => $name,
            'price_cents' => $priceCents,
            'quantity' => $quantity,
            'position' => $position,
        ], [
            'price_cents' => ParameterType::INTEGER,
            'quantity' => ParameterType::INTEGER,
            'position' => ParameterType::INTEGER,
        ]);
    }
}
