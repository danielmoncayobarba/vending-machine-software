<?php

declare(strict_types=1);

namespace App\Vending\Domain\ValueObject;

use App\Vending\Domain\Exception\InvalidItemName;

/**
 * Human-readable product name shown to the customer, e.g. "Water".
 */
final readonly class ItemName implements \Stringable
{
    private const int MAX_LENGTH = 64;

    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $trimmed = trim($value);

        if (!self::isValid($trimmed)) {
            throw InvalidItemName::fromValue($value);
        }

        return new self($trimmed);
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

    private static function isValid(string $value): bool
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            return false;
        }

        $length = mb_strlen($value, 'UTF-8');
        if ($length < 1 || $length > self::MAX_LENGTH) {
            return false;
        }

        return 0 === preg_match('/\p{Cc}/u', $value);
    }
}
