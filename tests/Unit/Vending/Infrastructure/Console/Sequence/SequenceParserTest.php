<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Infrastructure\Console\Sequence;

use App\Vending\Infrastructure\Console\Sequence\InsertCoinStep;
use App\Vending\Infrastructure\Console\Sequence\InvalidSequence;
use App\Vending\Infrastructure\Console\Sequence\PurchaseItemStep;
use App\Vending\Infrastructure\Console\Sequence\ReturnCoinsStep;
use App\Vending\Infrastructure\Console\Sequence\SequenceParser;
use App\Vending\Infrastructure\Console\Sequence\Step;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SequenceParserTest extends TestCase
{
    /**
     * @param list<Step> $expected
     */
    #[DataProvider('validSequences')]
    public function testItTurnsEveryTokenIntoAStepInOrder(string $sequence, array $expected): void
    {
        self::assertEquals($expected, new SequenceParser()->parse($sequence));
    }

    /** @return iterable<string, array{string, list<Step>}> */
    public static function validSequences(): iterable
    {
        yield 'first statement example' => [
            '1, 0.25, 0.25, GET-SODA',
            [new InsertCoinStep('1'), new InsertCoinStep('0.25'), new InsertCoinStep('0.25'), new PurchaseItemStep('SODA')],
        ];
        yield 'second statement example' => [
            '0.10, 0.10, RETURN-COIN',
            [new InsertCoinStep('0.10'), new InsertCoinStep('0.10'), new ReturnCoinsStep()],
        ];
        yield 'third statement example' => [
            '1, GET-WATER',
            [new InsertCoinStep('1'), new PurchaseItemStep('WATER')],
        ];
        yield 'coin with two decimals' => ['1.00', [new InsertCoinStep('1.00')]];
        yield 'lowercase keywords' => ['get-soda, return-coin', [new PurchaseItemStep('soda'), new ReturnCoinsStep()]];
        yield 'mixed case keywords' => ['Get-Water, Return-Coin', [new PurchaseItemStep('Water'), new ReturnCoinsStep()]];
        yield 'no spaces' => ['0.05,0.05,RETURN-COIN', [new InsertCoinStep('0.05'), new InsertCoinStep('0.05'), new ReturnCoinsStep()]];
        yield 'extra spaces' => ['   0.25 ,   GET-JUICE   ', [new InsertCoinStep('0.25'), new PurchaseItemStep('JUICE')]];
        yield 'a numeric amount that is not a coin is left to the domain' => ['0.50', [new InsertCoinStep('0.50')]];
    }

    #[DataProvider('invalidSequences')]
    public function testItRejectsASequenceThatIsNotInTheStatementFormat(string $sequence, string $message): void
    {
        $this->expectException(InvalidSequence::class);
        $this->expectExceptionMessage($message);

        new SequenceParser()->parse($sequence);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidSequences(): iterable
    {
        yield 'empty sequence' => ['', 'The sequence is empty'];
        yield 'blank sequence' => ['   ', 'The sequence is empty'];
        yield 'empty token in the middle' => ['0.25, , GET-SODA', 'Token 2 of the sequence is empty'];
        yield 'trailing comma' => ['0.25,', 'Token 2 of the sequence is empty'];
        yield 'unknown token' => ['0.25, FOO', 'Unknown token "FOO" at position 2'];
        yield 'negative amount' => ['-1', 'Unknown token "-1" at position 1'];
        yield 'amount with a currency sign' => ['$1', 'Unknown token "$1" at position 1'];
        yield 'RETURN-COIN with a suffix' => ['RETURN-COINS', 'Unknown token "RETURN-COINS" at position 1'];
        yield 'GET without a dash' => ['GET SODA', 'Unknown token "GET SODA" at position 1'];
        yield 'GET- without a selector' => ['1, GET-', 'Token "GET-" at position 2 has no selector'];
    }
}
