<?php

declare(strict_types=1);

namespace App\Tests\Support\Shared\Domain;

use App\Shared\Domain\Exception\DomainError;

final class FakeDomainError extends DomainError
{
    public function __construct()
    {
        parent::__construct('Something in the domain went wrong.');
    }

    public function errorCode(): string
    {
        return 'fake_domain_error';
    }
}
