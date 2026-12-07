<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Infrastructure\Bus;

use App\Tests\Support\Shared\Infrastructure\Persistence\DatabaseTestCase;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;
use Symfony\Component\Messenger\Transport\TransportInterface;

/**
 * Like DatabaseTestCase, but the domain events go to the real Doctrine transport, as in
 * development and production, instead of the sync:// of .env.test.
 *
 * The container resolves %env()% when it builds a service, not when it is compiled, so
 * overriding the variable before booting the kernel is enough: no extra environment, and
 * the compiled test container stays the one every other test uses.
 */
abstract class DoctrineTransportTestCase extends DatabaseTestCase
{
    private const string DSN_VARIABLE = 'MESSENGER_TRANSPORT_DSN';
    private const string DOCTRINE_DSN = 'doctrine://default?auto_setup=0';

    private ?string $originalDsn;

    protected function setUp(): void
    {
        $originalDsn = $_SERVER[self::DSN_VARIABLE] ?? null;
        $this->originalDsn = \is_string($originalDsn) ? $originalDsn : null;
        $_SERVER[self::DSN_VARIABLE] = $_ENV[self::DSN_VARIABLE] = self::DOCTRINE_DSN;

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if (null === $this->originalDsn) {
            unset($_SERVER[self::DSN_VARIABLE], $_ENV[self::DSN_VARIABLE]);
        } else {
            $_SERVER[self::DSN_VARIABLE] = $_ENV[self::DSN_VARIABLE] = $this->originalDsn;
        }
    }

    /**
     * The messages waiting in the given queue, decoded as the worker would decode them.
     *
     * @return list<object>
     */
    protected function queuedMessages(string $queue = 'events'): array
    {
        $bodies = $this->connection()->fetchFirstColumn(
            'SELECT body FROM messenger_messages WHERE queue_name = ? ORDER BY id',
            [$queue],
        );
        $serializer = new PhpSerializer();

        return array_map(static function (mixed $body) use ($serializer): object {
            self::assertIsString($body);

            // The native serializer keeps the whole envelope in the body; the headers are only informative.
            return $serializer->decode(['body' => $body])->getMessage();
        }, $bodies);
    }

    protected function storedMessageCount(): int
    {
        $count = $this->connection()->fetchOne('SELECT COUNT(*) FROM messenger_messages');
        self::assertIsInt($count);

        return $count;
    }

    protected function eventsTransport(): TransportInterface
    {
        $transport = static::getContainer()->get('messenger.transport.events');
        self::assertInstanceOf(TransportInterface::class, $transport);

        return $transport;
    }
}
