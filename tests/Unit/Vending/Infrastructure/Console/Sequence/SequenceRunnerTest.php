<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Infrastructure\Console\Sequence;

use App\Tests\Support\Shared\Application\ScriptedCommandBus;
use App\Tests\Support\Shared\Domain\FakeDomainError;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Application\Command\InsertCoin\InsertCoinResult;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use App\Vending\Application\Command\PurchaseItem\PurchaseResult;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsCommand;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsResult;
use App\Vending\Infrastructure\Console\Sequence\InsertCoinStep;
use App\Vending\Infrastructure\Console\Sequence\PurchaseItemStep;
use App\Vending\Infrastructure\Console\Sequence\ReturnCoinsStep;
use App\Vending\Infrastructure\Console\Sequence\SequenceRunner;
use PHPUnit\Framework\TestCase;

final class SequenceRunnerTest extends TestCase
{
    private const string MACHINE_ID = '00000000-0000-7000-8000-0000000000aa';

    public function testItDispatchesOneCommandPerStepAndKeepsWhatTheMachineHandsOut(): void
    {
        $purchase = new PurchaseResult('WATER', 'Water', ['0.25', '0.10']);
        $returned = new ReturnCoinsResult(['0.10']);
        $bus = new ScriptedCommandBus([new InsertCoinResult('1.00'), $purchase, new InsertCoinResult('0.10'), $returned]);

        $run = new SequenceRunner($bus)->run(self::MACHINE_ID, [
            new InsertCoinStep('1'),
            new PurchaseItemStep('WATER'),
            new InsertCoinStep('0.10'),
            new ReturnCoinsStep(),
        ]);

        self::assertSame([$purchase, $returned], $run->deliveries);
        self::assertNull($run->failure);
        self::assertEquals([
            new InsertCoinCommand(self::MACHINE_ID, '1'),
            new PurchaseItemCommand(self::MACHINE_ID, 'WATER'),
            new InsertCoinCommand(self::MACHINE_ID, '0.10'),
            new ReturnCoinsCommand(self::MACHINE_ID),
        ], $bus->dispatched());
    }

    public function testItStopsAtTheFirstRefusedStepKeepingWhatWasHandedOutBefore(): void
    {
        $returned = new ReturnCoinsResult(['0.25']);
        $error = new FakeDomainError();
        $bus = new ScriptedCommandBus([new InsertCoinResult('0.25'), $returned, $error]);

        $run = new SequenceRunner($bus)->run(self::MACHINE_ID, [
            new InsertCoinStep('0.25'),
            new ReturnCoinsStep(),
            new PurchaseItemStep('SODA'),
            new InsertCoinStep('1'),
        ]);

        self::assertSame([$returned], $run->deliveries);
        self::assertSame($error, $run->failure);
        self::assertCount(3, $bus->dispatched());
    }

    public function testItLetsAnythingOtherThanADomainErrorThrough(): void
    {
        $bus = new ScriptedCommandBus([new \RuntimeException('The database is down.')]);

        $this->expectException(\RuntimeException::class);

        new SequenceRunner($bus)->run(self::MACHINE_ID, [new ReturnCoinsStep()]);
    }
}
