<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidMoney;

/**
 * A non-negative amount in integer cents of the single, implicit currency the machine works with.
 */
final readonly class Money
{
    private function __construct(private int $cents)
    {
        if ($cents < 0) {
            throw InvalidMoney::negative($cents);
        }
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Parses the string digit by digit so no float ever takes part in the conversion.
     */
    public static function fromDecimalString(string $amount): self
    {
        if (1 !== preg_match('/^(\d+)(?:\.(\d{1,2}))?$/D', $amount, $matches)) {
            throw InvalidMoney::malformed($amount);
        }

        $units = (int) $matches[1];
        $fraction = (int) str_pad($matches[2] ?? '', 2, '0');

        if ($units > intdiv(\PHP_INT_MAX - $fraction, 100)) {
            throw InvalidMoney::malformed($amount);
        }

        return new self($units * 100 + $fraction);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function multiply(int $factor): self
    {
        if ($factor < 0) {
            throw InvalidMoney::negativeFactor($factor);
        }

        return new self($this->cents * $factor);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }

    public function isGreaterThanOrEqual(self $other): bool
    {
        return $this->cents >= $other->cents;
    }

    public function isZero(): bool
    {
        return 0 === $this->cents;
    }

    public function toDecimalString(): string
    {
        return \sprintf('%d.%02d', intdiv($this->cents, 100), $this->cents % 100);
    }
}
