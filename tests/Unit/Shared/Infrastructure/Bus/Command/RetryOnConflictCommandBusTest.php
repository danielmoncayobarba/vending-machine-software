<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Bus\Command;

use App\Shared\Infrastructure\Bus\Command\RetryOnConflictCommandBus;
use App\Tests\Support\Shared\Application\FakeCommand;
use App\Tests\Support\Shared\Application\ScriptedCommandBus;
use App\Tests\Support\Shared\Domain\FakeConcurrencyConflict;
use App\Tests\Support\Shared\Domain\FakeDomainError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RetryOnConflictCommandBusTest extends TestCase
{
    public function testItReturnsTheResultOfAFirstSuccessfulAttemptWithoutRetrying(): void
    {
        $inner = new ScriptedCommandBus([42]);

        $result = new RetryOnConflictCommandBus($inner)->dispatch(new FakeCommand(1));

        self::assertSame(42, $result);
        self::assertCount(1, $inner->dispatched());
    }

    #[DataProvider('conflictsBeforeSucceeding')]
    public function testItDispatchesTheSameCommandAgainAfterAConflictUntilItSucceeds(int $conflicts): void
    {
        $command = new FakeCommand(1);
        $inner = new ScriptedCommandBus([...array_fill(0, $conflicts, new FakeConcurrencyConflict()), 42]);

        $result = new RetryOnConflictCommandBus($inner)->dispatch($command);

        self::assertSame(42, $result);
        self::assertSame(array_fill(0, $conflicts + 1, $command), $inner->dispatched());
    }

    /** @return iterable<string, array{int}> */
    public static function conflictsBeforeSucceeding(): iterable
    {
        yield 'one conflict' => [1];
        yield 'two conflicts' => [2];
    }

    public function testItRethrowsTheLastConflictOnceTheAttemptsRunOut(): void
    {
        $last = new FakeConcurrencyConflict();
        $inner = new ScriptedCommandBus([new FakeConcurrencyConflict(), new FakeConcurrencyConflict(), $last, 42]);

        try {
            new RetryOnConflictCommandBus($inner)->dispatch(new FakeCommand(1));
            self::fail('The conflict should have reached the caller.');
        } catch (FakeConcurrencyConflict $conflict) {
            self::assertSame($last, $conflict);
        }

        self::assertCount(RetryOnConflictCommandBus::MAX_ATTEMPTS, $inner->dispatched());
    }

    public function testTheNumberOfAttemptsCanBeChosen(): void
    {
        $inner = new ScriptedCommandBus([new FakeConcurrencyConflict(), 42]);

        try {
            new RetryOnConflictCommandBus($inner, maxAttempts: 1)->dispatch(new FakeCommand(1));
            self::fail('A single attempt leaves no room for a retry.');
        } catch (FakeConcurrencyConflict) {
        }

        self::assertCount(1, $inner->dispatched());
    }

    public function testAnyOtherFailureReachesTheCallerAtTheFirstAttempt(): void
    {
        $failure = new FakeDomainError();
        $inner = new ScriptedCommandBus([$failure, 42]);

        try {
            new RetryOnConflictCommandBus($inner)->dispatch(new FakeCommand(1));
            self::fail('The failure should have reached the caller.');
        } catch (FakeDomainError $error) {
            self::assertSame($failure, $error);
        }

        self::assertCount(1, $inner->dispatched());
    }

    public function testItNeedsAtLeastOneAttempt(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RetryOnConflictCommandBus(new ScriptedCommandBus([]), maxAttempts: 0);
    }
}
