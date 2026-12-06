<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\ApiKey\RequiresApiKey;
use Symfony\Component\HttpFoundation\Response;

#[RequiresApiKey]
final class FakeMaintenanceController
{
    public function __invoke(): Response
    {
        return new Response();
    }
}
