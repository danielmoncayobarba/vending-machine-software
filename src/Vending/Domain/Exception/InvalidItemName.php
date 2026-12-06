<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;

final class InvalidItemName extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function fromValue(string $value): self
    {
        return new self(\sprintf(
            '"%s" is not a valid item name, expected 1 to 64 characters without control characters.',
            $value,
        ));
    }

    public function errorCode(): string
    {
        return 'invalid_item_name';
    }
}
