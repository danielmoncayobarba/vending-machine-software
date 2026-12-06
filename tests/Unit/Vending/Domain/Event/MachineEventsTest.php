<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;
use App\Vending\Domain\Event\CoinsWereReturned;
use App\Vending\Domain\Event\CoinWasInserted;
use App\Vending\Domain\Event\ItemWasAdded;
use App\Vending\Domain\Event\ItemWasPurchased;
use App\Vending\Domain\Event\MachineWasCreated;
use App\Vending\Domain\Event\MachineWasServiced;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MachineEventsTest extends TestCase
{
    private const string AGGREGATE_ID = '0193a1b2-7c3d-7e4f-8a5b-6c7d8e9f0a1b';
    private const string EVENT_ID = '9b2f4c1e-3a5d-4f6e-8b7c-1d2e3f4a5b6c';
    private const array BASE_PROPERTIES = ['aggregateId', 'occurredOn', 'eventId'];

    /**
     * @return iterable<string, array{\Closure(string, \DateTimeImmutable, ?string): DomainEvent, array<string, mixed>, string}>
     */
    public static function events(): iterable
    {
        yield 'machine created' => [
            static fn (string $id, \DateTimeImmutable $on, ?string $eventId): DomainEvent => new MachineWasCreated($id, $on, $eventId),
            [],
            'vending.machine.created',
        ];

        yield 'item added' => [
            static fn (string $id, \DateTimeImmutable $on, ?string $eventId): DomainEvent => new ItemWasAdded($id, 'WATER', 'Water', 65, 10, $on, $eventId),
            ['selector' => 'WATER', 'name' => 'Water', 'priceCents' => 65, 'quantity' => 10],
            'vending.machine.item_added',
        ];

        yield 'machine serviced' => [
            static fn (string $id, \DateTimeImmutable $on, ?string $eventId): DomainEvent => new MachineWasServiced(
                $id,
                [5 => 10, 25 => 4],
                [['selector' => 'WATER', 'quantity' => 8], ['selector' => 'SODA', 'quantity' => 0]],
                $on,
                $eventId,
            ),
            [
                'availableChange' => [5 => 10, 25 => 4],
                'itemQuantities' => [['selector' => 'WATER', 'quantity' => 8], ['selector' => 'SODA', 'quantity' => 0]],
            ],
            'vending.machine.serviced',
        ];

        yield 'coin inserted' => [
            static fn (string $id, \DateTimeImmutable $on, ?string $eventId): DomainEvent => new CoinWasInserted($id, 25, 35, $on, $eventId),
            ['coinCents' => 25, 'balanceCents' => 35],
            'vending.machine.coin_inserted',
        ];

        yield 'coins returned' => [
            static fn (string $id, \DateTimeImmutable $on, ?string $eventId): DomainEvent => new CoinsWereReturned($id, [10 => 1, 100 => 2], $on, $eventId),
            ['coins' => [10 => 1, 100 => 2]],
            'vending.machine.coins_returned',
        ];

        yield 'item purchased' => [
            static fn (string $id, \DateTimeImmutable $on, ?string $eventId): DomainEvent => new ItemWasPurchased(
                $id,
                'SODA',
                'Soda',
                150,
                [100 => 2],
                [25 => 2],
                $on,
                $eventId,
            ),
            ['selector' => 'SODA', 'name' => 'Soda', 'priceCents' => 150, 'insertedCoins' => [100 => 2], 'changeCoins' => [25 => 2]],
            'vending.machine.item_purchased',
        ];
    }

    /**
     * @return iterable<string, array{\Closure(string, \DateTimeImmutable, ?string): DomainEvent}>
     */
    public static function eventFactories(): iterable
    {
        foreach (self::events() as $case => [$create]) {
            yield $case => [$create];
        }
    }

    /**
     * @param \Closure(string, \DateTimeImmutable, ?string): DomainEvent $create
     * @param array<string, mixed>                                       $expectedPayload
     */
    #[DataProvider('events')]
    public function testItExposesItsNamePayloadAggregateAndTime(\Closure $create, array $expectedPayload, string $expectedName): void
    {
        $occurredOn = new \DateTimeImmutable('2026-01-15 10:30:00');

        $event = $create(self::AGGREGATE_ID, $occurredOn, null);

        $payload = array_diff_key(get_object_vars($event), array_flip(self::BASE_PROPERTIES));
        ksort($payload);
        ksort($expectedPayload);

        self::assertSame($expectedName, $event::eventName());
        self::assertSame($expectedPayload, $payload);
        self::assertSame(self::AGGREGATE_ID, $event->aggregateId);
        self::assertSame($occurredOn, $event->occurredOn);
    }

    /**
     * @param \Closure(string, \DateTimeImmutable, ?string): DomainEvent $create
     */
    #[DataProvider('eventFactories')]
    public function testItGeneratesAnEventIdWhenNoneIsGiven(\Closure $create): void
    {
        $occurredOn = new \DateTimeImmutable('2026-01-15 10:30:00');

        $first = $create(self::AGGREGATE_ID, $occurredOn, null);
        $second = $create(self::AGGREGATE_ID, $occurredOn, null);

        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $first->eventId);
        self::assertNotSame($first->eventId, $second->eventId);
    }

    /**
     * @param \Closure(string, \DateTimeImmutable, ?string): DomainEvent $create
     */
    #[DataProvider('eventFactories')]
    public function testItKeepsAGivenEventId(\Closure $create): void
    {
        $event = $create(self::AGGREGATE_ID, new \DateTimeImmutable('2026-01-15 10:30:00'), self::EVENT_ID);

        self::assertSame(self::EVENT_ID, $event->eventId);
    }

    public function testEventNamesAreUniqueAndNamespaced(): void
    {
        $names = [
            MachineWasCreated::eventName(),
            ItemWasAdded::eventName(),
            MachineWasServiced::eventName(),
            CoinWasInserted::eventName(),
            CoinsWereReturned::eventName(),
            ItemWasPurchased::eventName(),
        ];

        self::assertSame($names, array_values(array_unique($names)));
        foreach ($names as $name) {
            self::assertStringStartsWith('vending.machine.', $name);
        }
    }
}
