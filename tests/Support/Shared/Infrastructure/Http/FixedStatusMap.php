<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Infrastructure\Http;

use App\Shared\Domain\Exception\DomainError;
use App\Shared\Infrastructure\Http\Error\DomainErrorStatusMap;

/** Answers the same status, or null, for every domain error. */
final readonly class FixedStatusMap implements DomainErrorStatusMap
{
    public function __construct(private ?int $status)
    {
    }

    public function statusFor(DomainError $error): ?int
    {
        return $this->status;
    }
}
