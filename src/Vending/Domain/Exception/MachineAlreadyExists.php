<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\DomainError;
use App\Vending\Domain\ValueObject\MachineId;

final class MachineAlreadyExists extends DomainError
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function withId(MachineId $id): self
    {
        return new self(\sprintf('A machine with id "%s" already exists.', $id->value()));
    }

    public function errorCode(): string
    {
        return 'machine_already_exists';
    }
}
