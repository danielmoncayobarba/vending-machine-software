<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\Aggregate;

use App\Shared\Domain\ValueObject\Money;
use App\Tests\Support\Vending\Domain\ItemMother;
use App\Vending\Domain\Aggregate\Item;
use App\Vending\Domain\Exception\InvalidItemPrice;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItemTest extends TestCase
{
    public function testItIsCreatedWithItsData(): void
    {
        $item = Item::create(
            Selector::fromString('JUICE'),
            ItemName::fromString('Juice'),
            Money::fromCents(100),
            Quantity::fromInt(5),
        );

        self::assertSame('JUICE', $item->selector()->value());
        self::assertSame('Juice', $item->name()->value());
        self::assertSame(100, $item->price()->cents());
        self::assertSame(5, $item->quantity()->value());
        self::assertFalse($item->isSoldOut());
    }

    public function testItRejectsAZeroPrice(): void
    {
        $this->expectException(InvalidItemPrice::class);

        Item::create(
            Selector::fromString('WATER'),
            ItemName::fromString('Water'),
            Money::zero(),
            Quantity::fromInt(1),
        );
    }

    public function testDispenseRemovesOneUnit(): void
    {
        $item = ItemMother::water(2);

        $item->dispense();

        self::assertSame(1, $item->quantity()->value());
    }

    public function testDispensingTheLastUnitLeavesItSoldOut(): void
    {
        $item = ItemMother::water(1);

        $item->dispense();

        self::assertTrue($item->isSoldOut());
    }

    public function testDispensingASoldOutItemFailsAndChangesNothing(): void
    {
        $item = ItemMother::soda(0);

        try {
            $item->dispense();
            self::fail('Expected ItemSoldOut to be thrown.');
        } catch (ItemSoldOut $error) {
            self::assertSame('item_sold_out', $error->errorCode());
            self::assertStringContainsString('SODA', $error->getMessage());
        }

        self::assertTrue($item->quantity()->isZero());
        self::assertTrue($item->isSoldOut());
    }

    #[DataProvider('quantityChanges')]
    public function testChangeQuantityReplacesTheCurrentQuantity(int $initial, int $new): void
    {
        $item = ItemMother::juice($initial);

        $item->changeQuantity(Quantity::fromInt($new));

        self::assertSame($new, $item->quantity()->value());
        self::assertSame(0 === $new, $item->isSoldOut());
    }

    /** @return iterable<string, array{int, int}> */
    public static function quantityChanges(): iterable
    {
        yield 'restock a sold out item' => [0, 8];
        yield 'lower the stock' => [10, 3];
        yield 'empty the stock' => [4, 0];
        yield 'same quantity' => [5, 5];
    }

    #[DataProvider('soldOutCases')]
    public function testIsSoldOutReflectsTheQuantity(int $quantity, bool $soldOut): void
    {
        self::assertSame($soldOut, ItemMother::create(quantity: $quantity)->isSoldOut());
    }

    /** @return iterable<string, array{int, bool}> */
    public static function soldOutCases(): iterable
    {
        yield 'no units' => [0, true];
        yield 'one unit' => [1, false];
        yield 'many units' => [10, false];
    }
}
