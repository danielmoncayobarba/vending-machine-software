<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Http\Request;

use App\Shared\Infrastructure\Http\Request\JsonBody;
use App\Shared\Infrastructure\Http\Request\JsonBodyValueResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

final class JsonBodyValueResolverTest extends TestCase
{
    public function testItBuildsTheBodyForAJsonBodyArgument(): void
    {
        $request = Request::create('/', 'POST', content: '{"coin": "0.25"}');

        $values = [...new JsonBodyValueResolver()->resolve($request, $this->argument(JsonBody::class))];

        self::assertCount(1, $values);
        self::assertSame('0.25', $values[0]->string('coin'));
    }

    public function testItIgnoresAnyOtherArgument(): void
    {
        $request = Request::create('/', 'POST', content: '{"coin": "0.25"}');

        self::assertSame([], [...new JsonBodyValueResolver()->resolve($request, $this->argument('string'))]);
    }

    private function argument(string $type): ArgumentMetadata
    {
        return new ArgumentMetadata('body', $type, false, false, null);
    }
}
