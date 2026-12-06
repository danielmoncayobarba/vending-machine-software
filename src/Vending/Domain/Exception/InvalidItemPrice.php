<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Shared\Domain\ValueObject\Money;

final class InvalidItemPrice extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function notPositive(Money $price): self
    {
        return new self(\sprintf(
            'An item price must be greater than zero, %s given.',
            $price->toDecimalString(),
        ));
    }

    public function errorCode(): string
    {
        return 'invalid_item_price';
    }
}
