<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared\Infrastructure\Http;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ProblemDetailsTest extends WebTestCase
{
    public function testAnUnknownRouteIsANotFoundProblem(): void
    {
        $client = self::createClient();

        $client->request('GET', '/does-not-exist');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertSame([
            'type' => 'about:blank',
            'title' => 'Not Found',
            'status' => 404,
            'detail' => 'No route found for "GET http://localhost/does-not-exist"',
            'code' => 'not_found',
        ], $this->body($client));
    }

    public function testAnUnsupportedMethodIsAMethodNotAllowedProblem(): void
    {
        $client = self::createClient();

        $client->request('POST', '/health');

        self::assertResponseStatusCodeSame(405);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertResponseHeaderSame('Allow', 'GET');
        $body = $this->body($client);
        self::assertSame('method_not_allowed', $body['code'] ?? null);
        self::assertSame('Method Not Allowed', $body['title'] ?? null);
        self::assertSame(405, $body['status'] ?? null);
    }

    /**
     * @return array<mixed>
     */
    private function body(KernelBrowser $client): array
    {
        $content = $client->getResponse()->getContent();
        self::assertIsString($content);
        $body = json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        return $body;
    }
}
