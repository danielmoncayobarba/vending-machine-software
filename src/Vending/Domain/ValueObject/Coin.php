<?php

declare(strict_types=1);

namespace App\Vending\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidMoney;
use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Exception\CoinNotAccepted;

/**
 * The denominations the machine accepts, backed by their value in cents.
 */
enum Coin: int
{
    case FiveCents = 5;
    case TenCents = 10;
    case TwentyFiveCents = 25;
    case One = 100;

    public function value(): Money
    {
        return Money::fromCents($this->value);
    }

    public static function fromCents(int $cents): self
    {
        return self::tryFrom($cents) ?? throw CoinNotAccepted::forValue((string) $cents);
    }

    public static function fromDecimalString(string $amount): self
    {
        try {
            $cents = Money::fromDecimalString($amount)->cents();
        } catch (InvalidMoney) {
            throw CoinNotAccepted::forValue($amount);
        }

        return self::tryFrom($cents) ?? throw CoinNotAccepted::forValue($amount);
    }

    public function toDecimalString(): string
    {
        return $this->value()->toDecimalString();
    }

    /** @return list<self> */
    public static function descending(): array
    {
        return [self::One, self::TwentyFiveCents, self::TenCents, self::FiveCents];
    }
}
