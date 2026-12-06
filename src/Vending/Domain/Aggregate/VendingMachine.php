<?php

declare(strict_types=1);

namespace App\Vending\Domain\Aggregate;

use App\Shared\Domain\Aggregate\AggregateRoot;
use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Event\CoinsWereReturned;
use App\Vending\Domain\Event\CoinWasInserted;
use App\Vending\Domain\Event\ItemWasAdded;
use App\Vending\Domain\Event\ItemWasPurchased;
use App\Vending\Domain\Event\MachineWasCreated;
use App\Vending\Domain\Event\MachineWasServiced;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\Exception\InsufficientFunds;
use App\Vending\Domain\Exception\ItemAlreadyExists;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\Service\ChangeCalculator;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\ItemStockLevel;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;

/**
 * A vending machine: its products, the coins it keeps to give change and the coins
 * the current customer has inserted but not yet spent or taken back.
 */
final class VendingMachine extends AggregateRoot
{
    /**
     * @param list<Item> $items in the order they were added
     */
    private function __construct(
        private readonly MachineId $id,
        private array $items,
        private CoinStock $availableChange,
        private CoinStock $insertedCoins,
    ) {
    }

    public static function create(MachineId $id, \DateTimeImmutable $occurredOn): self
    {
        $machine = new self($id, [], CoinStock::empty(), CoinStock::empty());
        $machine->record(new MachineWasCreated($id->value(), $occurredOn));

        return $machine;
    }

    /**
     * Rebuilds a machine from its stored state, for repositories. Nothing happens to it, so
     * no event is recorded.
     *
     * @param list<Item> $items in the order they were added
     */
    public static function restore(MachineId $id, array $items, CoinStock $availableChange, CoinStock $insertedCoins): self
    {
        return new self($id, $items, $availableChange, $insertedCoins);
    }

    public function addItem(Selector $selector, ItemName $name, Money $price, Quantity $quantity, \DateTimeImmutable $occurredOn): void
    {
        if (null !== $this->findItem($selector)) {
            throw ItemAlreadyExists::withSelector($selector);
        }

        $this->items[] = Item::create($selector, $name, $price, $quantity);

        $this->record(new ItemWasAdded(
            $this->id->value(),
            $selector->value(),
            $name->value(),
            $price->cents(),
            $quantity->value(),
            $occurredOn,
        ));
    }

    public function insertCoin(Coin $coin, \DateTimeImmutable $occurredOn): void
    {
        // Inserted coins stay apart from the change box: until a purchase succeeds they still
        // belong to the customer and must be returned exactly as they came in.
        $this->insertedCoins = $this->insertedCoins->add($coin);

        $this->record(new CoinWasInserted(
            $this->id->value(),
            $coin->value,
            $this->insertedAmount()->cents(),
            $occurredOn,
        ));
    }

    public function returnCoins(\DateTimeImmutable $occurredOn): CoinStock
    {
        if ($this->insertedCoins->isEmpty()) {
            return CoinStock::empty();
        }

        $returned = $this->insertedCoins;
        $this->insertedCoins = CoinStock::empty();

        $this->record(new CoinsWereReturned($this->id->value(), $returned->toCounts(), $occurredOn));

        return $returned;
    }

    /**
     * Sells one unit of the item and returns the change. Every check runs before any state
     * changes, so a failed purchase leaves the machine exactly as it was and the customer keeps
     * their balance to insert more coins or take it back.
     *
     * @throws ItemNotFound
     * @throws ItemSoldOut
     * @throws InsufficientFunds
     * @throws ChangeNotAvailable
     */
    public function purchase(Selector $selector, ChangeCalculator $changeCalculator, \DateTimeImmutable $occurredOn): CoinStock
    {
        $item = $this->item($selector);
        if ($item->isSoldOut()) {
            throw ItemSoldOut::withSelector($selector);
        }

        $inserted = $this->insertedAmount();
        if (!$inserted->isGreaterThanOrEqual($item->price())) {
            throw InsufficientFunds::forItem($selector, $item->price(), $inserted);
        }

        // The customer's coins drop into the box before the change is worked out, so they can
        // be handed back as change themselves: paying 1.00 with 5x0.25 returns one of those 0.25
        // even when the box was empty.
        $box = $this->availableChange->merge($this->insertedCoins);
        $change = $changeCalculator->calculate($inserted->subtract($item->price()), $box);

        $paidWith = $this->insertedCoins;
        $item->dispense();
        $this->availableChange = $box->subtract($change);
        $this->insertedCoins = CoinStock::empty();

        $this->record(new ItemWasPurchased(
            $this->id->value(),
            $selector->value(),
            $item->name()->value(),
            $item->price()->cents(),
            $paidWith->toCounts(),
            $change->toCounts(),
            $occurredOn,
        ));

        return $change;
    }

    /**
     * A technician sets the machine to a known state: the change box becomes exactly
     * $availableChange (it is replaced, not topped up, so repeating the operation is harmless)
     * and each listed item gets the given quantity. Items not listed and the customer's
     * inserted coins are left untouched.
     *
     * @param list<ItemStockLevel> $stockLevels if a selector appears twice, the last level wins
     *
     * @throws ItemNotFound when any selector is unknown; nothing is changed in that case
     */
    public function service(CoinStock $availableChange, array $stockLevels, \DateTimeImmutable $occurredOn): void
    {
        $changes = [];
        foreach ($stockLevels as $stockLevel) {
            $changes[] = [$this->item($stockLevel->selector()), $stockLevel->quantity()];
        }

        $this->availableChange = $availableChange;
        foreach ($changes as [$item, $quantity]) {
            $item->changeQuantity($quantity);
        }

        $this->record(new MachineWasServiced(
            $this->id->value(),
            $availableChange->toCounts(),
            array_map(
                static fn (ItemStockLevel $level): array => [
                    'selector' => $level->selector()->value(),
                    'quantity' => $level->quantity()->value(),
                ],
                $stockLevels,
            ),
            $occurredOn,
        ));
    }

    public function id(): MachineId
    {
        return $this->id;
    }

    /**
     * @return list<Item> in the order they were added
     */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * @throws ItemNotFound
     */
    public function item(Selector $selector): Item
    {
        return $this->findItem($selector) ?? throw ItemNotFound::withSelector($selector);
    }

    public function availableChange(): CoinStock
    {
        return $this->availableChange;
    }

    public function insertedCoins(): CoinStock
    {
        return $this->insertedCoins;
    }

    public function insertedAmount(): Money
    {
        return $this->insertedCoins->total();
    }

    // A machine holds a handful of items, so a linear search keeps the storage a plain list.
    private function findItem(Selector $selector): ?Item
    {
        foreach ($this->items as $item) {
            if ($item->selector()->equals($selector)) {
                return $item;
            }
        }

        return null;
    }
}
