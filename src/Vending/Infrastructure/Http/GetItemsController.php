<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Query\QueryBus;
use App\Vending\Application\Query\GetItems\GetItemsQuery;
use App\Vending\Application\Query\GetItems\ItemResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/v1/machines/{id}/items', name: 'vending_get_items', methods: ['GET'])]
final readonly class GetItemsController
{
    public function __construct(private QueryBus $queryBus)
    {
    }

    public function __invoke(string $id): JsonResponse
    {
        $response = $this->queryBus->ask(new GetItemsQuery($id));

        return new JsonResponse([
            'items' => array_map(
                static fn (ItemResponse $item): array => [
                    'selector' => $item->selector,
                    'name' => $item->name,
                    'price' => $item->price,
                    'quantity' => $item->quantity,
                ],
                $response->items,
            ),
        ]);
    }
}
