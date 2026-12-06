<?php

declare(strict_types=1);

namespace App\Vending\Domain\ValueObject;

use App\Vending\Domain\Exception\InvalidSelector;

/**
 * Code the customer uses to pick a product, e.g. WATER or A1.
 */
final readonly class Selector implements \Stringable
{
    private const string PATTERN = '/^[A-Z0-9][A-Z0-9_-]{0,31}$/D';

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $normalised = strtoupper(trim($value));

        if (1 !== preg_match(self::PATTERN, $normalised)) {
            throw InvalidSelector::fromValue($value);
        }

        return new self($normalised);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
