<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http\Request;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * Hands the request body to any controller argument typed JsonBody.
 */
final readonly class JsonBodyValueResolver implements ValueResolverInterface
{
    /**
     * @return iterable<JsonBody>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if (JsonBody::class !== $argument->getType()) {
            return [];
        }

        return [JsonBody::fromJson($request->getContent())];
    }
}
