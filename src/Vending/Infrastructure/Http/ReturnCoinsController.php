<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Vending\Application\Command\ReturnCoins\ReturnCoinsCommand;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The RETURN-COIN action. Answers 200 with the coins rather than 204: handing them back is its result.
 */
#[Route('/v1/machines/{id}/coins', name: 'vending_return_coins', methods: ['DELETE'])]
final readonly class ReturnCoinsController
{
    public function __construct(private CommandBus $commandBus)
    {
    }

    public function __invoke(string $id): JsonResponse
    {
        $result = $this->commandBus->dispatch(new ReturnCoinsCommand($id));

        return new JsonResponse(['coins' => $result->coins]);
    }
}
