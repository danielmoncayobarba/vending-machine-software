<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\ReturnCoins;

use App\Shared\Application\Event\EventPublisher;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use Psr\Clock\ClockInterface;

final readonly class CoinReturner
{
    public function __construct(
        private VendingMachineRepository $repository,
        private EventPublisher $eventPublisher,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws MachineNotFound
     */
    public function returnCoins(MachineId $id): ReturnCoinsResult
    {
        $machine = $this->repository->find($id) ?? throw MachineNotFound::withId($id);

        $returned = $machine->returnCoins($this->clock->now());

        $this->repository->save($machine);
        $this->eventPublisher->publish(...$machine->pullDomainEvents());

        return new ReturnCoinsResult(array_map(
            static fn (Coin $coin): string => $coin->toDecimalString(),
            $returned->coins(),
        ));
    }
}
