<?php

declare(strict_types=1);

namespace App\Tests\Support\Vending\Infrastructure\Http;

use App\Shared\Infrastructure\Http\ApiKey\ApiKeyListener;
use App\Tests\Support\Shared\Infrastructure\Persistence\EmptiesDatabase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Drives the HTTP API through the kernel, against an emptied test database.
 * Setup goes through the API too, so the tests only rely on the public contract.
 */
abstract class ApiTestCase extends WebTestCase
{
    use EmptiesDatabase;

    /** The MAINTENANCE_API_KEY of .env.test. */
    protected const string API_KEY = 'test-maintenance-key';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->emptyDatabase();
    }

    /**
     * Sends a JSON request, with no API key unless one is given (customer endpoints need none).
     *
     * @param array<mixed>|string|null $body an array is sent as JSON, a string as is
     */
    protected function request(string $method, string $uri, array|string|null $body = null, ?string $apiKey = null): void
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if (null !== $apiKey) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', ApiKeyListener::HEADER))] = $apiKey;
        }

        $content = \is_array($body) ? json_encode($body, \JSON_THROW_ON_ERROR) : $body;

        $this->client->request($method, $uri, server: $server, content: $content);
    }

    /**
     * Sends a maintenance request, with the right API key.
     *
     * @param array<mixed>|string|null $body an array is sent as JSON, a string as is
     */
    protected function maintenanceRequest(string $method, string $uri, array|string|null $body = null): void
    {
        $this->request($method, $uri, $body, self::API_KEY);
    }

    /**
     * @return array<mixed>
     */
    protected function responseBody(): array
    {
        $content = $this->client->getResponse()->getContent();
        self::assertIsString($content);
        $body = json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        return $body;
    }

    /**
     * @param array<mixed> $body
     */
    protected function assertJsonResponse(int $status, array $body): void
    {
        self::assertResponseStatusCodeSame($status);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame($body, $this->responseBody());
    }

    protected function assertEmptyResponse(int $status): void
    {
        self::assertResponseStatusCodeSame($status);
        self::assertSame('', $this->client->getResponse()->getContent());
    }

    /** Asserts an RFC 9457 problem; the detail is only compared when given. */
    protected function assertProblem(int $status, string $code, ?string $detail = null): void
    {
        self::assertResponseStatusCodeSame($status);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        $body = $this->responseBody();
        self::assertSame(['type', 'title', 'status', 'detail', 'code'], array_keys($body));
        self::assertSame('about:blank', $body['type']);
        self::assertSame($status, $body['status']);
        self::assertSame($code, $body['code']);
        self::assertIsString($body['detail']);
        self::assertNotSame('', $body['detail']);
        if (null !== $detail) {
            self::assertSame($detail, $body['detail']);
        }
    }

    protected function givenMachine(): string
    {
        $this->maintenanceRequest('POST', '/v1/machines');
        self::assertResponseStatusCodeSame(201);

        $id = $this->responseBody()['id'] ?? null;
        self::assertIsString($id);

        return $id;
    }

    /**
     * A machine with Water (0.65), Juice (1.00) and Soda (1.50), $quantity units each,
     * and ten coins of every denomination as change.
     */
    protected function givenStockedMachine(int $quantity = 10): string
    {
        $id = $this->givenMachine();

        foreach ([['WATER', 'Water', '0.65'], ['JUICE', 'Juice', '1.00'], ['SODA', 'Soda', '1.50']] as [$selector, $name, $price]) {
            $this->maintenanceRequest('POST', "/v1/machines/{$id}/items", [
                'selector' => $selector,
                'name' => $name,
                'price' => $price,
                'quantity' => 0,
            ]);
            self::assertResponseStatusCodeSame(201);
        }

        $this->maintenanceRequest('PUT', "/v1/machines/{$id}/stock", [
            'change' => [
                ['coin' => '0.05', 'count' => 10],
                ['coin' => '0.10', 'count' => 10],
                ['coin' => '0.25', 'count' => 10],
                ['coin' => '1', 'count' => 10],
            ],
            'items' => [
                ['selector' => 'WATER', 'quantity' => $quantity],
                ['selector' => 'JUICE', 'quantity' => $quantity],
                ['selector' => 'SODA', 'quantity' => $quantity],
            ],
        ]);
        self::assertResponseStatusCodeSame(204);

        return $id;
    }

    protected function givenInsertedCoins(string $machineId, string ...$coins): void
    {
        foreach ($coins as $coin) {
            $this->request('POST', "/v1/machines/{$machineId}/coins", ['coin' => $coin]);
            self::assertResponseStatusCodeSame(200);
        }
    }
}
