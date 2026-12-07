<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

/**
 * The sequence is not written in the statement's format. Raised before any step runs.
 */
final class InvalidSequence extends \InvalidArgumentException
{
    private const string EXPECTED = 'expected a coin (e.g. 0.25), RETURN-COIN or GET-<selector> (e.g. GET-SODA)';

    public static function empty(): self
    {
        return new self(\sprintf('The sequence is empty: %s, separated by commas.', self::EXPECTED));
    }

    public static function emptyToken(int $position): self
    {
        return new self(\sprintf('Token %d of the sequence is empty: %s.', $position, self::EXPECTED));
    }

    public static function unknownToken(string $token, int $position): self
    {
        return new self(\sprintf('Unknown token "%s" at position %d: %s.', $token, $position, self::EXPECTED));
    }

    public static function missingSelector(string $token, int $position): self
    {
        return new self(\sprintf('Token "%s" at position %d has no selector: expected GET-<selector>, e.g. GET-SODA.', $token, $position));
    }
}
