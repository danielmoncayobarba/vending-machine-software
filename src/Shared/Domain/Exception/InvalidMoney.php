<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

final class InvalidMoney extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function negative(int $cents): self
    {
        return new self(\sprintf('Money cannot be negative, got %d cents.', $cents));
    }

    public static function malformed(string $amount): self
    {
        return new self(\sprintf('"%s" is not a valid amount, expected a value like "1", "0.5" or "1.50".', $amount));
    }

    public static function negativeFactor(int $factor): self
    {
        return new self(\sprintf('Money cannot be multiplied by a negative factor, got %d.', $factor));
    }

    public function errorCode(): string
    {
        return 'invalid_money';
    }
}
