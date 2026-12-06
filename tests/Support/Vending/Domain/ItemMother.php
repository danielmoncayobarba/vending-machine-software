<?php

declare(strict_types=1);

namespace App\Tests\Support\Vending\Domain;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Aggregate\Item;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;

final class ItemMother
{
    public static function water(int $quantity = 10): Item
    {
        return self::create('WATER', 'Water', 65, $quantity);
    }

    public static function juice(int $quantity = 10): Item
    {
        return self::create('JUICE', 'Juice', 100, $quantity);
    }

    public static function soda(int $quantity = 10): Item
    {
        return self::create('SODA', 'Soda', 150, $quantity);
    }

    public static function create(
        string $selector = 'WATER',
        string $name = 'Water',
        int $priceCents = 65,
        int $quantity = 10,
    ): Item {
        return Item::create(
            Selector::fromString($selector),
            ItemName::fromString($name),
            Money::fromCents($priceCents),
            Quantity::fromInt($quantity),
        );
    }
}
