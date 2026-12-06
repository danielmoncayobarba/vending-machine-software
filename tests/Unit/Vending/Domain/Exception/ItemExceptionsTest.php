<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Exception\InsufficientFunds;
use App\Vending\Domain\Exception\InvalidItemName;
use App\Vending\Domain\Exception\InvalidItemPrice;
use App\Vending\Domain\Exception\ItemAlreadyExists;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ItemExceptionsTest extends TestCase
{
    /** @param list<string> $expectedFragments */
    #[DataProvider('errors')]
    public function testItHasAStableCodeAndAMessageWithTheRelevantData(
        DomainError $error,
        string $expectedCode,
        array $expectedFragments,
    ): void {
        self::assertSame($expectedCode, $error->errorCode());

        foreach ($expectedFragments as $fragment) {
            self::assertStringContainsString($fragment, $error->getMessage());
        }
    }

    /** @return iterable<string, array{DomainError, string, list<string>}> */
    public static function errors(): iterable
    {
        $water = Selector::fromString('WATER');

        yield 'invalid item name' => [InvalidItemName::fromValue('Bad Name!'), 'invalid_item_name', ['Bad Name!']];
        yield 'invalid item price' => [InvalidItemPrice::notPositive(Money::zero()), 'invalid_item_price', ['0.00']];
        yield 'item not found' => [ItemNotFound::withSelector($water), 'item_not_found', ['WATER']];
        yield 'item sold out' => [ItemSoldOut::withSelector($water), 'item_sold_out', ['WATER']];
        yield 'item already exists' => [ItemAlreadyExists::withSelector($water), 'item_already_exists', ['WATER']];
        yield 'insufficient funds' => [
            InsufficientFunds::forItem($water, Money::fromCents(65), Money::fromCents(25)),
            'insufficient_funds',
            ['WATER', '0.65', '0.25'],
        ];
    }
}
