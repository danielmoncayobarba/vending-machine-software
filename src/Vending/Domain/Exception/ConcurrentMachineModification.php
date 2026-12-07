<?php

declare(strict_types=1);

namespace App\Vending\Domain\Exception;

use App\Shared\Domain\Exception\ConcurrencyConflict;
use App\Shared\Domain\Exception\DomainError;
use App\Vending\Domain\ValueObject\MachineId;

/**
 * Another process saved the machine after this one loaded it, so saving would overwrite its changes.
 */
final class ConcurrentMachineModification extends DomainError implements ConcurrencyConflict
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function withId(MachineId $id): self
    {
        return new self(\sprintf('The machine with id "%s" was modified by someone else since it was loaded.', $id->value()));
    }

    public function errorCode(): string
    {
        return 'concurrent_modification';
    }
}
