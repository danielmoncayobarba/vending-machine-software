<?php

declare(strict_types=1);

namespace App\Vending\Application\Command\PurchaseItem;

use App\Shared\Application\Event\EventPublisher;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\Exception\InsufficientFunds;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Domain\Repository\VendingMachineRepository;
use App\Vending\Domain\Service\ChangeCalculator;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Selector;
use Psr\Clock\ClockInterface;

final readonly class ItemPurchaser
{
    public function __construct(
        private VendingMachineRepository $repository,
        private ChangeCalculator $changeCalculator,
        private EventPublisher $eventPublisher,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws MachineNotFound
     * @throws ItemNotFound
     * @throws ItemSoldOut
     * @throws InsufficientFunds
     * @throws ChangeNotAvailable
     */
    public function purchase(MachineId $id, Selector $selector): PurchaseResult
    {
        $machine = $this->repository->find($id) ?? throw MachineNotFound::withId($id);

        $change = $machine->purchase($selector, $this->changeCalculator, $this->clock->now());

        $this->repository->save($machine);
        $this->eventPublisher->publish(...$machine->pullDomainEvents());

        return new PurchaseResult(
            $selector->value(),
            $machine->item($selector)->name()->value(),
            array_map(static fn (Coin $coin): string => $coin->toDecimalString(), $change->coins()),
        );
    }
}
