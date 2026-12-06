<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Vending\Domain\ValueObject\Selector;

final class ItemAlreadyExists extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function withSelector(Selector $selector): self
    {
        return new self(\sprintf('An item with selector "%s" already exists.', $selector->value()));
    }

    public function errorCode(): string
    {
        return 'item_already_exists';
    }
}
