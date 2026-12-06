<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Infrastructure\Http\Request\JsonBody;
use App\Vending\Application\Command\InsertCoin\InsertCoinCommand;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/v1/machines/{id}/coins', name: 'vending_insert_coin', methods: ['POST'])]
final readonly class InsertCoinController
{
    public function __construct(private CommandBus $commandBus)
    {
    }

    public function __invoke(string $id, JsonBody $body): JsonResponse
    {
        $result = $this->commandBus->dispatch(new InsertCoinCommand($id, $body->string('coin')));

        return new JsonResponse(['balance' => $result->balance]);
    }
}
