<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Console\Sequence;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Domain\Exception\DomainError;
use App\Vending\Application\Command\PurchaseItem\PurchaseResult;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsResult;

/**
 * Dispatches each step as its own command, the way a customer presses one button at a time:
 * when a step is refused, the steps before it stay applied and the rest are not run.
 */
final readonly class SequenceRunner
{
    public function __construct(private CommandBus $commandBus)
    {
    }

    /**
     * @param list<Step> $steps
     */
    public function run(string $machineId, array $steps): SequenceRun
    {
        $deliveries = [];

        foreach ($steps as $step) {
            try {
                $result = $this->commandBus->dispatch($step->toCommand($machineId));
            } catch (DomainError $error) {
                return new SequenceRun($deliveries, $error);
            }

            if ($result instanceof PurchaseResult || $result instanceof ReturnCoinsResult) {
                $deliveries[] = $result;
            }
        }

        return new SequenceRun($deliveries);
    }
}
