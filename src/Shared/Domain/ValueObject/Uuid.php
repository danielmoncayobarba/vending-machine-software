<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidUuid;
use Symfony\Component\Uid\Uuid as SymfonyUuid;

/**
 * Base class for identifiers. It is the only place of the domain that knows about symfony/uid.
 */
abstract readonly class Uuid implements \Stringable
{
    final protected function __construct(private string $value)
    {
    }

    /**
     * Version 7 UUIDs are time-ordered, so identifiers sort by creation time.
     */
    public static function generate(): static
    {
        return new static(SymfonyUuid::v7()->toRfc4122());
    }

    public static function fromString(string $value): static
    {
        if (!SymfonyUuid::isValid($value)) {
            throw InvalidUuid::fromValue($value);
        }

        return new static(strtolower($value));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return static::class === $other::class && $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
