<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

use App\Shared\Domain\Exception\DomainError;
use App\Vending\Application\Command\PurchaseItem\PurchaseResult;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsResult;

/**
 * What the machine handed out while running a sequence and, if a step was refused, why it stopped there.
 */
final readonly class SequenceRun
{
    /**
     * @param list<PurchaseResult|ReturnCoinsResult> $deliveries in the order they happened
     */
    public function __construct(
        public array $deliveries,
        public ?DomainError $failure = null,
    ) {
    }
}
