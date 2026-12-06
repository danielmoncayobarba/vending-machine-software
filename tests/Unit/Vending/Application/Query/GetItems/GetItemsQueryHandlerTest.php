<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Query\GetItems;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Query\GetItems\GetItemsQuery;
use App\Vending\Application\Query\GetItems\GetItemsQueryHandler;
use App\Vending\Application\Query\GetItems\ItemResponse;
use App\Vending\Application\Query\GetItems\ItemsResponse;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryVendingMachineReadModel;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryVendingMachineRepository;
use PHPUnit\Framework\TestCase;

final class GetItemsQueryHandlerTest extends TestCase
{
    private InMemoryVendingMachineRepository $repository;
    private GetItemsQueryHandler $handler;

    protected function setUp(): void
    {
        $this->repository = new InMemoryVendingMachineRepository();
        $this->handler = new GetItemsQueryHandler(new InMemoryVendingMachineReadModel($this->repository));
    }

    public function testItReturnsTheItemsOfTheMachine(): void
    {
        $this->repository->save(VendingMachineMother::stocked(quantity: 4));

        $response = ($this->handler)(new GetItemsQuery(VendingMachineMother::ID));

        self::assertEquals(
            new ItemsResponse([
                new ItemResponse('WATER', 'Water', '0.65', 4),
                new ItemResponse('JUICE', 'Juice', '1.00', 4),
                new ItemResponse('SODA', 'Soda', '1.50', 4),
            ]),
            $response,
        );
    }

    public function testItRejectsAnIdThatIsNotAUuid(): void
    {
        $this->expectException(InvalidUuid::class);

        ($this->handler)(new GetItemsQuery('not-a-uuid'));
    }

    public function testItFailsForAnUnknownMachine(): void
    {
        $this->expectException(MachineNotFound::class);

        ($this->handler)(new GetItemsQuery(MachineId::generate()->value()));
    }
}
