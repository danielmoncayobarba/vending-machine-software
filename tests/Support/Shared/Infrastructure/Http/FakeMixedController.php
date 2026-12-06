<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\ApiKey\RequiresApiKey;
use Symfony\Component\HttpFoundation\Response;

/** Only one of its actions requires the API key. */
final class FakeMixedController
{
    public function open(): Response
    {
        return new Response();
    }

    #[RequiresApiKey]
    public function restricted(): Response
    {
        return new Response();
    }
}
