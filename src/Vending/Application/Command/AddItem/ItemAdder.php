<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\AddItem;

use App\Shared\Application\Event\EventPublisher;
use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Exception\ItemAlreadyExists;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;
use Psr\Clock\ClockInterface;

final readonly class ItemAdder
{
    public function __construct(
        private VendingMachineRepository $repository,
        private EventPublisher $eventPublisher,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws MachineNotFound
     * @throws ItemAlreadyExists
     */
    public function add(MachineId $id, Selector $selector, ItemName $name, Money $price, Quantity $quantity): void
    {
        $machine = $this->repository->find($id) ?? throw MachineNotFound::withId($id);

        $machine->addItem($selector, $name, $price, $quantity, $this->clock->now());

        $this->repository->save($machine);
        $this->eventPublisher->publish(...$machine->pullDomainEvents());
    }
}
