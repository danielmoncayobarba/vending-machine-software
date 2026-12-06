<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http\Error;

use App\Shared\Domain\Exception\DomainError;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Renders every exception as an RFC 9457 "application/problem+json" response.
 *
 * Runs after Symfony logs the exception (priority 0), since setResponse() stops propagation, and before its HTML renderer (-128).
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -100)]
final readonly class ProblemDetailsListener
{
    private const int DEFAULT_DOMAIN_ERROR_STATUS = Response::HTTP_BAD_REQUEST;

    private const array HTTP_ERROR_CODES = [
        Response::HTTP_BAD_REQUEST => 'malformed_request',
        Response::HTTP_UNAUTHORIZED => 'unauthorized',
        Response::HTTP_NOT_FOUND => 'not_found',
        Response::HTTP_METHOD_NOT_ALLOWED => 'method_not_allowed',
    ];

    /**
     * @param iterable<DomainErrorStatusMap> $statusMaps
     */
    public function __construct(
        #[AutowireIterator(DomainErrorStatusMap::class)]
        private iterable $statusMaps,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $response = match (true) {
            $exception instanceof DomainError => $this->problem(
                $this->statusFor($exception),
                $exception->errorCode(),
                $exception->getMessage(),
            ),
            $exception instanceof HttpExceptionInterface => $this->problem(
                $exception->getStatusCode(),
                self::HTTP_ERROR_CODES[$exception->getStatusCode()] ?? 'http_error',
                $exception->getMessage(),
                $exception->getHeaders(),
            ),
            // Internal messages and traces may leak implementation details: never expose them.
            default => $this->problem(Response::HTTP_INTERNAL_SERVER_ERROR, 'internal_error', 'An unexpected error occurred.'),
        };

        $event->setResponse($response);
    }

    private function statusFor(DomainError $error): int
    {
        foreach ($this->statusMaps as $map) {
            $status = $map->statusFor($error);
            if (null !== $status) {
                return $status;
            }
        }

        return self::DEFAULT_DOMAIN_ERROR_STATUS;
    }

    /**
     * @param array<mixed> $headers
     */
    private function problem(int $status, string $code, string $detail, array $headers = []): JsonResponse
    {
        $title = Response::$statusTexts[$status] ?? 'Unknown Error';

        $response = new JsonResponse(
            [
                'type' => 'about:blank',
                'title' => $title,
                'status' => $status,
                'detail' => '' !== $detail ? $detail : $title,
                'code' => $code,
            ],
            $status,
            ['Content-Type' => 'application/problem+json'] + $headers,
        );

        // Keeps quotes and slashes readable in "detail"; tags stay escaped in case a client ever shows the body as HTML.
        return $response->setEncodingOptions(\JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_UNESCAPED_SLASHES);
    }
}
