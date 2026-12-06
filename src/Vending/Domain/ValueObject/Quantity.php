<?php

declare(strict_types=1);

namespace App\Vending\Domain\ValueObject;

use App\Vending\Domain\Exception\InvalidQuantity;

/**
 * Units of a product in stock.
 */
final readonly class Quantity
{
    private function __construct(private int $value)
    {
    }

    public static function fromInt(int $value): self
    {
        if ($value < 0) {
            throw InvalidQuantity::negative($value);
        }

        return new self($value);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function value(): int
    {
        return $this->value;
    }

    public function isZero(): bool
    {
        return 0 === $this->value;
    }

    public function decrement(): self
    {
        if ($this->isZero()) {
            throw InvalidQuantity::cannotDecrementZero();
        }

        return new self($this->value - 1);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
