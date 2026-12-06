<?php

declare(strict_types=1);

namespace App\Vending\Domain\Aggregate;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Exception\InvalidItemPrice;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;

/**
 * Product slot inside a vending machine, identified by its selector within that machine.
 */
final class Item
{
    private function __construct(
        private Selector $selector,
        private ItemName $name,
        private Money $price,
        private Quantity $quantity,
    ) {
    }

    public static function create(Selector $selector, ItemName $name, Money $price, Quantity $quantity): self
    {
        if ($price->isZero()) {
            throw InvalidItemPrice::notPositive($price);
        }

        return new self($selector, $name, $price, $quantity);
    }

    public function selector(): Selector
    {
        return $this->selector;
    }

    public function name(): ItemName
    {
        return $this->name;
    }

    public function price(): Money
    {
        return $this->price;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    public function isSoldOut(): bool
    {
        return $this->quantity->isZero();
    }

    /**
     * @internal only the VendingMachine aggregate root may call this
     */
    public function dispense(): void
    {
        // Checked here so callers get a business error instead of Quantity's invariant violation.
        if ($this->isSoldOut()) {
            throw ItemSoldOut::withSelector($this->selector);
        }

        $this->quantity = $this->quantity->decrement();
    }

    /**
     * @internal only the VendingMachine aggregate root may call this
     */
    public function changeQuantity(Quantity $quantity): void
    {
        $this->quantity = $quantity;
    }
}
