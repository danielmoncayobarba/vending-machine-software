<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

final class InvalidUuid extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function fromValue(string $value): self
    {
        return new self(\sprintf('"%s" is not a valid UUID.', $value));
    }

    public function errorCode(): string
    {
        return 'invalid_uuid';
    }
}
