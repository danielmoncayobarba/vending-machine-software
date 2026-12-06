<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Vending\Domain\ValueObject\Selector;

final class ItemSoldOut extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function withSelector(Selector $selector): self
    {
        return new self(\sprintf('Item "%s" is sold out.', $selector->value()));
    }

    public function errorCode(): string
    {
        return 'item_sold_out';
    }
}
