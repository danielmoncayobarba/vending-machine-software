<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http\Error;

use App\Shared\Domain\Exception\DomainError;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Translates domain errors into HTTP statuses, which the domain knows nothing about.
 * Each bounded context registers its own map just by implementing this interface.
 */
#[AutoconfigureTag]
interface DomainErrorStatusMap
{
    /** The HTTP status for the error, or null when this map does not know it. */
    public function statusFor(DomainError $error): ?int;
}
