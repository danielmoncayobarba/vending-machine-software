<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Vending\Domain\ValueObject\Coin;

final class InvalidCoinStock extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function negativeCount(Coin $coin, int $count): self
    {
        return new self(\sprintf(
            'The count of %s coins cannot be negative, got %d.',
            $coin->toDecimalString(),
            $count,
        ));
    }

    public function errorCode(): string
    {
        return 'invalid_coin_stock';
    }
}
