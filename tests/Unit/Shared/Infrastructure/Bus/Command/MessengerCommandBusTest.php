<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Bus\Command;

use App\Shared\Infrastructure\Bus\Command\MessengerCommandBus;
use App\Tests\Support\Shared\Application\FakeCommand;
use App\Tests\Support\Shared\Application\FakeVoidCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;

final class MessengerCommandBusTest extends TestCase
{
    public function testItReturnsTheResultOfTheHandler(): void
    {
        $bus = $this->busWith([
            FakeCommand::class => static fn (FakeCommand $command): int => $command->value * 2,
        ]);

        // Arithmetic on the result only passes PHPStan if Command<int> types it as int.
        $result = $bus->dispatch(new FakeCommand(21)) + 1;

        self::assertSame(43, $result);
    }

    public function testItReturnsNullWhenTheHandlerReturnsNothing(): void
    {
        $bus = $this->busWith([
            FakeVoidCommand::class => static function (FakeVoidCommand $command): void {
            },
        ]);

        self::assertNull($bus->dispatch(new FakeVoidCommand()));
    }

    public function testItRethrowsTheOriginalExceptionOfTheHandler(): void
    {
        $original = new \DomainException('The machine is out of service.');
        $bus = $this->busWith([
            FakeCommand::class => static fn (FakeCommand $command): never => throw $original,
        ]);

        try {
            $bus->dispatch(new FakeCommand(1));
            self::fail('The handler exception was not rethrown.');
        } catch (\DomainException $exception) {
            self::assertSame($original, $exception);
        }
    }

    /** @param array<class-string, callable> $handlers */
    private function busWith(array $handlers): MessengerCommandBus
    {
        $locator = new HandlersLocator(array_map(static fn (callable $handler): array => [$handler], $handlers));

        return new MessengerCommandBus(new MessageBus([new HandleMessageMiddleware($locator)]));
    }
}
