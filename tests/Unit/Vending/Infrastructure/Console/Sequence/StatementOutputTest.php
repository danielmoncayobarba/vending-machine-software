<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Infrastructure\Console\Sequence;

use App\Vending\Application\Command\PurchaseItem\PurchaseResult;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsResult;
use App\Vending\Infrastructure\Console\Sequence\StatementOutput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StatementOutputTest extends TestCase
{
    #[DataProvider('coins')]
    public function testItWritesWholeCoinsWithoutDecimalsAndTheRestWithTwo(string $coin, string $expected): void
    {
        self::assertSame($expected, new StatementOutput()->coin($coin));
    }

    /** @return iterable<string, array{string, string}> */
    public static function coins(): iterable
    {
        yield 'one' => ['1.00', '1'];
        yield 'twenty-five cents' => ['0.25', '0.25'];
        yield 'ten cents' => ['0.10', '0.10'];
        yield 'five cents' => ['0.05', '0.05'];
    }

    /**
     * @param list<PurchaseResult|ReturnCoinsResult> $deliveries
     */
    #[DataProvider('deliveries')]
    public function testItJoinsEverythingHandedOutOnOneLineInOrder(array $deliveries, string $expected): void
    {
        self::assertSame($expected, new StatementOutput()->line($deliveries));
    }

    /** @return iterable<string, array{list<PurchaseResult|ReturnCoinsResult>, string}> */
    public static function deliveries(): iterable
    {
        yield 'nothing handed out' => [[], ''];
        yield 'purchase without change' => [[new PurchaseResult('SODA', 'Soda', [])], 'SODA'];
        yield 'purchase with change' => [[new PurchaseResult('WATER', 'Water', ['0.25', '0.10'])], 'WATER, 0.25, 0.10'];
        yield 'returned coins' => [[new ReturnCoinsResult(['1.00', '0.10', '0.10'])], '1, 0.10, 0.10'];
        yield 'nothing to return' => [[new ReturnCoinsResult([])], ''];
        yield 'several deliveries' => [
            [new PurchaseResult('WATER', 'Water', ['0.25', '0.10']), new ReturnCoinsResult(['0.10'])],
            'WATER, 0.25, 0.10, 0.10',
        ];
    }
}
