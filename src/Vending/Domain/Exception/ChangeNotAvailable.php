<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Shared\Domain\ValueObject\Money;

final class ChangeNotAvailable extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forAmount(Money $amount): self
    {
        return new self(\sprintf(
            'Cannot return %s in change with the coins available.',
            $amount->toDecimalString(),
        ));
    }

    public function errorCode(): string
    {
        return 'change_not_available';
    }
}
