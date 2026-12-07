<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Infrastructure\Bus;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Infrastructure\Bus\Command\RetryOnConflictCommandBus;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CommandBusWiringTest extends KernelTestCase
{
    public function testWhoeverAsksForTheCommandBusGetsTheRetryingDecorator(): void
    {
        self::bootKernel();

        self::assertInstanceOf(RetryOnConflictCommandBus::class, self::getContainer()->get(CommandBus::class));
    }
}
