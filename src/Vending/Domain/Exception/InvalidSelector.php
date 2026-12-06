<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;

final class InvalidSelector extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function fromValue(string $value): self
    {
        return new self(\sprintf(
            '"%s" is not a valid selector, expected 1 to 32 letters, digits, "-" or "_" starting with a letter or digit.',
            $value,
        ));
    }

    public function errorCode(): string
    {
        return 'invalid_selector';
    }
}
