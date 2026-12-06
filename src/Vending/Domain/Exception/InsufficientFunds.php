<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\ValueObject\Selector;

final class InsufficientFunds extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forItem(Selector $selector, Money $price, Money $inserted): self
    {
        return new self(\sprintf(
            'Item "%s" costs %s but only %s has been inserted.',
            $selector->value(),
            $price->toDecimalString(),
            $inserted->toDecimalString(),
        ));
    }

    public function errorCode(): string
    {
        return 'insufficient_funds';
    }
}
