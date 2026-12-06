<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Query\QueryBus;
use App\Vending\Application\Query\GetInsertedCoins\GetInsertedCoinsQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/v1/machines/{id}/coins', name: 'vending_get_inserted_coins', methods: ['GET'])]
final readonly class GetInsertedCoinsController
{
    public function __construct(private QueryBus $queryBus)
    {
    }

    public function __invoke(string $id): JsonResponse
    {
        $response = $this->queryBus->ask(new GetInsertedCoinsQuery($id));

        return new JsonResponse(['balance' => $response->balance, 'coins' => $response->coins]);
    }
}
