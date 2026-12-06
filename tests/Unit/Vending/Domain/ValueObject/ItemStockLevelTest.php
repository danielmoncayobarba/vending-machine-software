<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\ValueObject;

use App\Vending\Domain\ValueObject\ItemStockLevel;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\TestCase;

final class ItemStockLevelTest extends TestCase
{
    public function testItPairsASelectorWithAQuantity(): void
    {
        $level = ItemStockLevel::of(Selector::fromString('WATER'), Quantity::fromInt(7));

        self::assertTrue($level->selector()->equals(Selector::fromString('WATER')));
        self::assertSame(7, $level->quantity()->value());
    }

    public function testItAcceptsAZeroQuantity(): void
    {
        $level = ItemStockLevel::of(Selector::fromString('SODA'), Quantity::zero());

        self::assertTrue($level->quantity()->isZero());
    }
}
