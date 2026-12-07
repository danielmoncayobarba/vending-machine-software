<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Infrastructure\Messaging;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Application\Event\EventPublisher;
use App\Tests\Support\Shared\Infrastructure\Bus\DoctrineTransportTestCase;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use App\Vending\Domain\Event\ItemWasPurchased;
use App\Vending\Infrastructure\Persistence\Dbal\DbalVendingMachineRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Domain events leave the command through the Doctrine transport and a worker consumes them.
 */
final class DomainEventQueueTest extends DoctrineTransportTestCase
{
    public function testAPublishedEventWaitsInTheEventsQueueUntilTheWorkerConsumesIt(): void
    {
        new DbalVendingMachineRepository($this->connection())->save(VendingMachineMother::stocked());
        $commandBus = self::getContainer()->get(CommandBus::class);
        self::assertInstanceOf(CommandBus::class, $commandBus);

        $commandBus->dispatch(new InsertCoinCommand(VendingMachineMother::ID, '1'));

        self::assertSame(
            [['queue_name' => 'events', 'delivered_at' => null]],
            $this->connection()->fetchAllAssociative('SELECT queue_name, delivered_at FROM messenger_messages'),
        );

        self::assertNotNull(self::$kernel);
        $worker = new CommandTester(new Application(self::$kernel)->find('messenger:consume'));
        $worker->execute(['receivers' => ['events'], '--limit' => 1, '--time-limit' => 5]);

        $worker->assertCommandIsSuccessful();
        self::assertSame(0, $this->storedMessageCount(), 'The queue is empty and nothing went to the failed transport.');
    }

    /**
     * Messages are stored with PHP's native serializer: a final readonly event, with arrays
     * and a date, comes back from the table equal to the one published.
     */
    public function testAnEventComesBackFromTheTableEqualToThePublishedOne(): void
    {
        $event = new ItemWasPurchased(
            VendingMachineMother::ID,
            'WATER',
            'Water',
            65,
            [100 => 1],
            [25 => 1, 10 => 1],
            new \DateTimeImmutable('2026-03-02 09:30:00.123456', new \DateTimeZone('Europe/Madrid')),
        );
        $publisher = self::getContainer()->get(EventPublisher::class);
        self::assertInstanceOf(EventPublisher::class, $publisher);

        $publisher->publish($event);

        $transport = $this->eventsTransport();
        $envelopes = [...$transport->get()];
        self::assertCount(1, $envelopes);
        $received = $envelopes[0]->getMessage();
        self::assertInstanceOf(ItemWasPurchased::class, $received);
        self::assertEquals($event, $received);
        self::assertSame($event->eventId, $received->eventId);
        self::assertSame('2026-03-02T09:30:00.123456+01:00', $received->occurredOn->format('Y-m-d\TH:i:s.uP'));

        $transport->ack($envelopes[0]);
        self::assertSame(0, $this->storedMessageCount());
    }
}
