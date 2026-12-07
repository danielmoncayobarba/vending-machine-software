<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\ApiKey\RequiresApiKey;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Keeps the hand-written contract in docs/openapi.yaml in step with the routes the application really serves.
 */
final class OpenApiDocumentTest extends KernelTestCase
{
    private const string DOCUMENT = __DIR__.'/../../../../../docs/openapi.yaml';

    private const array HTTP_METHODS = ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'];

    public function testEveryRouteIsDocumentedAndEveryDocumentedOperationExists(): void
    {
        $routed = array_keys($this->routedOperations());
        $documented = array_keys($this->documentedOperations());

        $mismatches = [
            ...array_map(static fn (string $operation): string => \sprintf('%s is served but missing from the document', $operation), array_diff($routed, $documented)),
            ...array_map(static fn (string $operation): string => \sprintf('%s is documented but no route serves it', $operation), array_diff($documented, $routed)),
        ];

        self::assertSame([], $mismatches, 'docs/openapi.yaml is out of sync with the router.');
    }

    public function testOnlyTheOperationsBehindTheApiKeyRequireASecurityScheme(): void
    {
        $document = $this->document();
        self::assertEmpty($document['security'] ?? [], 'docs/openapi.yaml must not require a security scheme at the root: only the operations behind the API key do.');

        $documented = $this->documentedOperations();
        $mismatches = [];
        foreach ($this->routedOperations() as $operation => $requiresApiKey) {
            if (!\array_key_exists($operation, $documented)) {
                continue;
            }

            $listsAScheme = [] !== ($documented[$operation]['security'] ?? []);
            if ($requiresApiKey && !$listsAScheme) {
                $mismatches[] = \sprintf('%s requires the API key but its security lists no scheme', $operation);
            } elseif (!$requiresApiKey && $listsAScheme) {
                $mismatches[] = \sprintf('%s lists a security scheme but does not require the API key', $operation);
            }
        }

        self::assertSame([], $mismatches, 'The security of docs/openapi.yaml does not match #[RequiresApiKey].');
    }

    public function testEveryOperationHasAUniqueOperationId(): void
    {
        $missing = [];
        $operationsById = [];
        foreach ($this->documentedOperations() as $operation => $definition) {
            $operationId = $definition['operationId'] ?? null;
            if (!\is_string($operationId) || '' === $operationId) {
                $missing[] = $operation;
                continue;
            }
            $operationsById[$operationId][] = $operation;
        }

        self::assertSame([], $missing, 'These operations have no operationId.');
        self::assertSame(
            [],
            array_filter($operationsById, static fn (array $operations): bool => \count($operations) > 1),
            'These operationIds are used by more than one operation.',
        );
    }

    /**
     * @return array<string, bool> whether each "METHOD /path" served by the application requires the API key
     */
    private function routedOperations(): array
    {
        $router = self::getContainer()->get(RouterInterface::class);
        self::assertInstanceOf(RouterInterface::class, $router);

        $operations = [];
        foreach ($router->getRouteCollection() as $name => $route) {
            if (str_starts_with($route->getPath(), '/_')) {
                continue;
            }

            $methods = $route->getMethods();
            self::assertNotSame([], $methods, \sprintf('Route "%s" accepts any method: restrict it so that it can be documented.', $name));

            $controller = $route->getDefault('_controller');
            self::assertIsString($controller, \sprintf('Route "%s" has no controller.', $name));
            $requiresApiKey = self::requiresApiKey($controller);

            foreach ($methods as $method) {
                $operations[\sprintf('%s %s', $method, $route->getPath())] = $requiresApiKey;
            }
        }
        ksort($operations);

        return $operations;
    }

    /** Mirrors ApiKeyListener: the attribute guards the whole controller class or a single action. */
    private static function requiresApiKey(string $controller): bool
    {
        [$class, $method] = str_contains($controller, '::') ? explode('::', $controller, 2) : [$controller, '__invoke'];
        self::assertTrue(class_exists($class), \sprintf('Controller "%s" does not exist.', $class));

        $reflection = new \ReflectionClass($class);
        if ([] !== $reflection->getAttributes(RequiresApiKey::class)) {
            return true;
        }

        return $reflection->hasMethod($method) && [] !== $reflection->getMethod($method)->getAttributes(RequiresApiKey::class);
    }

    /**
     * @return array<string, array<mixed>> each documented operation, keyed by "METHOD /path"
     */
    private function documentedOperations(): array
    {
        $paths = $this->document()['paths'] ?? null;
        self::assertIsArray($paths, 'docs/openapi.yaml has no paths.');

        $operations = [];
        foreach ($paths as $path => $pathItem) {
            self::assertIsArray($pathItem, \sprintf('Path "%s" in docs/openapi.yaml is not an object.', $path));
            foreach ($pathItem as $method => $operation) {
                if (!\in_array($method, self::HTTP_METHODS, true)) {
                    continue;
                }
                self::assertIsArray($operation, \sprintf('Operation "%s %s" in docs/openapi.yaml is not an object.', $method, $path));
                $operations[\sprintf('%s %s', strtoupper($method), $path)] = $operation;
            }
        }
        ksort($operations);

        return $operations;
    }

    /**
     * @return array<mixed>
     */
    private function document(): array
    {
        $document = Yaml::parseFile(self::DOCUMENT);
        self::assertIsArray($document, 'docs/openapi.yaml is not a YAML mapping.');

        return $document;
    }
}
