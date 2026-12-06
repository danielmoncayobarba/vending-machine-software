<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Bus\Query;

use App\Shared\Infrastructure\Bus\Query\MessengerQueryBus;
use App\Tests\Support\Shared\Application\FakeQuery;
use App\Tests\Support\Shared\Application\FakeVoidQuery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;

final class MessengerQueryBusTest extends TestCase
{
    public function testItReturnsTheResultOfTheHandler(): void
    {
        $bus = $this->busWith([
            FakeQuery::class => static fn (FakeQuery $query): string => strtoupper($query->value),
        ]);

        // Passing the result to strtolower() only passes PHPStan if Query<string> types it as string.
        $result = strtolower($bus->ask(new FakeQuery('stock')));

        self::assertSame('stock', $result);
    }

    public function testItReturnsNullWhenTheHandlerReturnsNothing(): void
    {
        $bus = $this->busWith([
            FakeVoidQuery::class => static function (FakeVoidQuery $query): void {
            },
        ]);

        self::assertNull($bus->ask(new FakeVoidQuery()));
    }

    public function testItRethrowsTheOriginalExceptionOfTheHandler(): void
    {
        $original = new \DomainException('Unknown machine.');
        $bus = $this->busWith([
            FakeQuery::class => static fn (FakeQuery $query): never => throw $original,
        ]);

        try {
            $bus->ask(new FakeQuery('stock'));
            self::fail('The handler exception was not rethrown.');
        } catch (\DomainException $exception) {
            self::assertSame($original, $exception);
        }
    }

    /** @param array<class-string, callable> $handlers */
    private function busWith(array $handlers): MessengerQueryBus
    {
        $locator = new HandlersLocator(array_map(static fn (callable $handler): array => [$handler], $handlers));

        return new MessengerQueryBus(new MessageBus([new HandleMessageMiddleware($locator)]));
    }
}
