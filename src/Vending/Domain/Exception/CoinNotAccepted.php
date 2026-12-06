<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Vending\Domain\ValueObject\Coin;

final class CoinNotAccepted extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function forValue(string $value): self
    {
        $accepted = array_map(
            static fn (Coin $coin): string => $coin->toDecimalString(),
            Coin::descending(),
        );

        return new self(\sprintf(
            '"%s" is not an accepted coin, accepted coins are: %s.',
            $value,
            implode(', ', $accepted),
        ));
    }

    public function errorCode(): string
    {
        return 'coin_not_accepted';
    }
}
