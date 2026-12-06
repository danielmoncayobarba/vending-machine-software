<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Infrastructure\Http\Error;

use App\Shared\Infrastructure\Http\Error\ProblemDetailsListener;
use App\Tests\Support\Shared\Domain\FakeDomainError;
use App\Tests\Support\Shared\Infrastructure\Http\FixedStatusMap;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ProblemDetailsListenerTest extends KernelTestCase
{
    public function testADomainErrorTakesTheStatusOfTheFirstMapThatKnowsIt(): void
    {
        $listener = new ProblemDetailsListener([new FixedStatusMap(null), new FixedStatusMap(404), new FixedStatusMap(409)]);

        $response = $this->handle($listener, new FakeDomainError());

        $this->assertProblem($response, 404, [
            'type' => 'about:blank',
            'title' => 'Not Found',
            'status' => 404,
            'detail' => 'Something in the domain went wrong.',
            'code' => 'fake_domain_error',
        ]);
    }

    public function testADomainErrorThatNoMapKnowsIsABadRequest(): void
    {
        $listener = new ProblemDetailsListener([new FixedStatusMap(null)]);

        $response = $this->handle($listener, new FakeDomainError());

        $this->assertProblem($response, 400, [
            'type' => 'about:blank',
            'title' => 'Bad Request',
            'status' => 400,
            'detail' => 'Something in the domain went wrong.',
            'code' => 'fake_domain_error',
        ]);
    }

    public function testItWorksWithoutAnyMap(): void
    {
        $response = $this->handle(new ProblemDetailsListener([]), new FakeDomainError());

        self::assertSame(400, $response->getStatusCode());
    }

    /**
     * @param array<string, mixed> $expected
     */
    #[DataProvider('httpExceptions')]
    public function testAnHttpExceptionKeepsItsStatusAndGetsACodeFromIt(\Throwable $exception, int $status, array $expected): void
    {
        $response = $this->handle(new ProblemDetailsListener([]), $exception);

        $this->assertProblem($response, $status, $expected);
    }

    /** @return iterable<string, array{\Throwable, int, array<string, mixed>}> */
    public static function httpExceptions(): iterable
    {
        yield '400' => [new BadRequestHttpException('The field "price" must be a string.'), 400, [
            'type' => 'about:blank', 'title' => 'Bad Request', 'status' => 400,
            'detail' => 'The field "price" must be a string.', 'code' => 'malformed_request',
        ]];
        yield '401' => [new UnauthorizedHttpException('ApiKey', 'A valid API key is required.'), 401, [
            'type' => 'about:blank', 'title' => 'Unauthorized', 'status' => 401,
            'detail' => 'A valid API key is required.', 'code' => 'unauthorized',
        ]];
        yield '404' => [new NotFoundHttpException('No route found.'), 404, [
            'type' => 'about:blank', 'title' => 'Not Found', 'status' => 404,
            'detail' => 'No route found.', 'code' => 'not_found',
        ]];
        yield '405' => [new MethodNotAllowedHttpException(['GET'], 'Method Not Allowed.'), 405, [
            'type' => 'about:blank', 'title' => 'Method Not Allowed', 'status' => 405,
            'detail' => 'Method Not Allowed.', 'code' => 'method_not_allowed',
        ]];
        yield 'any other status' => [new ConflictHttpException('Already there.'), 409, [
            'type' => 'about:blank', 'title' => 'Conflict', 'status' => 409,
            'detail' => 'Already there.', 'code' => 'http_error',
        ]];
        yield 'no message' => [new NotFoundHttpException(), 404, [
            'type' => 'about:blank', 'title' => 'Not Found', 'status' => 404,
            'detail' => 'Not Found', 'code' => 'not_found',
        ]];
    }

    public function testItKeepsTheHeadersOfAnHttpException(): void
    {
        $listener = new ProblemDetailsListener([]);

        $unauthorized = $this->handle($listener, new UnauthorizedHttpException('ApiKey', 'A valid API key is required.'));
        $notAllowed = $this->handle($listener, new MethodNotAllowedHttpException(['GET', 'HEAD']));

        self::assertSame('ApiKey', $unauthorized->headers->get('WWW-Authenticate'));
        self::assertSame('GET, HEAD', $notAllowed->headers->get('Allow'));
        self::assertSame('application/problem+json', $notAllowed->headers->get('Content-Type'));
    }

    public function testAnyOtherExceptionIsAnInternalErrorThatHidesItsMessage(): void
    {
        $response = $this->handle(new ProblemDetailsListener([]), new \RuntimeException('SQLSTATE[HY000]: secret details'));

        $this->assertProblem($response, 500, [
            'type' => 'about:blank',
            'title' => 'Internal Server Error',
            'status' => 500,
            'detail' => 'An unexpected error occurred.',
            'code' => 'internal_error',
        ]);
    }

    public function testTheContainerWiresTheListenerWithTheRegisteredMaps(): void
    {
        $listener = self::getContainer()->get(ProblemDetailsListener::class);
        self::assertInstanceOf(ProblemDetailsListener::class, $listener);

        self::assertSame(400, $this->handle($listener, new FakeDomainError())->getStatusCode());
    }

    private function handle(ProblemDetailsListener $listener, \Throwable $exception): Response
    {
        $kernel = self::$kernel ?? self::bootKernel();
        $event = new ExceptionEvent($kernel, new Request(), HttpKernelInterface::MAIN_REQUEST, $exception);

        $listener($event);

        $response = $event->getResponse();
        self::assertNotNull($response);

        return $response;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function assertProblem(Response $response, int $status, array $body): void
    {
        self::assertSame($status, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));
        $content = $response->getContent();
        self::assertIsString($content);
        self::assertSame($body, json_decode($content, true, flags: \JSON_THROW_ON_ERROR));
    }
}
