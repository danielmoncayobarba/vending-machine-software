<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

abstract class DomainError extends \DomainException
{
    /** Machine-readable code, stable across message changes (e.g. "invalid_money"). */
    abstract public function errorCode(): string;
}
