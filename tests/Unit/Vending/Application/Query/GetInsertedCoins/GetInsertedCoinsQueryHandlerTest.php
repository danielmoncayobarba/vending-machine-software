<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Query\GetInsertedCoins;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Query\GetInsertedCoins\GetInsertedCoinsQuery;
use App\Vending\Application\Query\GetInsertedCoins\GetInsertedCoinsQueryHandler;
use App\Vending\Application\Query\GetInsertedCoins\InsertedCoinsResponse;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryVendingMachineReadModel;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryVendingMachineRepository;
use PHPUnit\Framework\TestCase;

final class GetInsertedCoinsQueryHandlerTest extends TestCase
{
    private InMemoryVendingMachineRepository $repository;
    private GetInsertedCoinsQueryHandler $handler;

    protected function setUp(): void
    {
        $this->repository = new InMemoryVendingMachineRepository();
        $this->handler = new GetInsertedCoinsQueryHandler(new InMemoryVendingMachineReadModel($this->repository));
    }

    public function testItReturnsTheCoinsInsertedInTheMachine(): void
    {
        $machine = VendingMachineMother::stocked();
        $machine->insertCoin(Coin::TenCents, VendingMachineMother::occurredOn());
        $machine->insertCoin(Coin::TenCents, VendingMachineMother::occurredOn());
        $this->repository->save($machine);

        $response = ($this->handler)(new GetInsertedCoinsQuery(VendingMachineMother::ID));

        self::assertEquals(new InsertedCoinsResponse('0.20', ['0.10', '0.10']), $response);
    }

    public function testItRejectsAnIdThatIsNotAUuid(): void
    {
        $this->expectException(InvalidUuid::class);

        ($this->handler)(new GetInsertedCoinsQuery('not-a-uuid'));
    }

    public function testItFailsForAnUnknownMachine(): void
    {
        $this->expectException(MachineNotFound::class);

        ($this->handler)(new GetInsertedCoinsQuery(MachineId::generate()->value()));
    }
}
