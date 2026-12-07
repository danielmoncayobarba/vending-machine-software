<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

/**
 * Reads a sequence written as in the statement, e.g. "1, 0.25, 0.25, GET-SODA".
 * It only checks the syntax: whether a coin or a selector exists is up to the domain.
 */
final readonly class SequenceParser
{
    private const string COIN_PATTERN = '/^\d+(?:\.\d+)?$/D';
    private const string RETURN_COIN = 'RETURN-COIN';
    private const string GET_PREFIX = 'GET-';

    /**
     * @return non-empty-list<Step>
     *
     * @throws InvalidSequence
     */
    public function parse(string $sequence): array
    {
        if ('' === trim($sequence)) {
            throw InvalidSequence::empty();
        }

        $steps = [];
        foreach (explode(',', $sequence) as $index => $token) {
            $steps[] = $this->step(trim($token), $index + 1);
        }

        return $steps;
    }

    private function step(string $token, int $position): Step
    {
        if ('' === $token) {
            throw InvalidSequence::emptyToken($position);
        }

        if (1 === preg_match(self::COIN_PATTERN, $token)) {
            return new InsertCoinStep($token);
        }

        $keyword = strtoupper($token);

        if (self::RETURN_COIN === $keyword) {
            return new ReturnCoinsStep();
        }

        if (str_starts_with($keyword, self::GET_PREFIX)) {
            $selector = substr($token, \strlen(self::GET_PREFIX));

            return '' !== $selector
                ? new PurchaseItemStep($selector)
                : throw InvalidSequence::missingSelector($token, $position);
        }

        throw InvalidSequence::unknownToken($token, $position);
    }
}
