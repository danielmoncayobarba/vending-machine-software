<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http\ApiKey;

/**
 * Restricts a controller, or one of its actions, to callers sending the maintenance API key.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class RequiresApiKey
{
}
