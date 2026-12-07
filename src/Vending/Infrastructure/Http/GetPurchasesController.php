<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Query\QueryBus;
use App\Shared\Infrastructure\Http\ApiKey\RequiresApiKey;
use App\Vending\Application\Query\GetPurchases\GetPurchasesQuery;
use App\Vending\Application\Query\GetPurchases\PurchaseResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[RequiresApiKey]
#[Route('/v1/machines/{id}/purchases', name: 'vending_get_purchases', methods: ['GET'])]
final readonly class GetPurchasesController
{
    public function __construct(private QueryBus $queryBus)
    {
    }

    public function __invoke(string $id): JsonResponse
    {
        $response = $this->queryBus->ask(new GetPurchasesQuery($id));

        return new JsonResponse([
            'purchases' => array_map(
                static fn (PurchaseResponse $purchase): array => [
                    'id' => $purchase->id,
                    'status' => $purchase->status,
                    'selector' => $purchase->selector,
                    'name' => $purchase->name,
                    'price' => $purchase->price,
                    'inserted_coins' => $purchase->insertedCoins,
                    'change_coins' => $purchase->changeCoins,
                    'occurred_on' => $purchase->occurredOn,
                ],
                $response->purchases,
            ),
        ]);
    }
}
