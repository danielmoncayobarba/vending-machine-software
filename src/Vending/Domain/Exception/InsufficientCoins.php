<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Vending\Domain\ValueObject\Coin;

final class InsufficientCoins extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forCoin(Coin $coin, int $available, int $requested): self
    {
        return new self(\sprintf(
            'Not enough %s coins: %d requested but only %d available.',
            $coin->toDecimalString(),
            $requested,
            $available,
        ));
    }

    public function errorCode(): string
    {
        return 'insufficient_coins';
    }
}
