<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;

final class InvalidQuantity extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function negative(int $value): self
    {
        return new self(\sprintf('Quantity cannot be negative, got %d.', $value));
    }

    public static function cannotDecrementZero(): self
    {
        return new self('Quantity cannot be decremented below 0.');
    }

    public function errorCode(): string
    {
        return 'invalid_quantity';
    }
}
