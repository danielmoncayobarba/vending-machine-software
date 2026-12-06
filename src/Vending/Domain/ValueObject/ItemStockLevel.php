<?php

declare(strict_types=1);

namespace App\Vending\Domain\ValueObject;

/**
 * Quantity a given item must be left with after a service operation.
 */
final readonly class ItemStockLevel
{
    private function __construct(
        private Selector $selector,
        private Quantity $quantity,
    ) {
    }

    public static function of(Selector $selector, Quantity $quantity): self
    {
        return new self($selector, $quantity);
    }

    public function selector(): Selector
    {
        return $this->selector;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }
}
