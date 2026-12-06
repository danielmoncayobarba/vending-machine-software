<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Infrastructure\Http\Request\JsonBody;
use App\Vending\Application\Command\PurchaseItem\PurchaseItemCommand;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The GET-<selector> action. Answers 200 rather than 201: a purchase is not a resource that can be fetched later.
 */
#[Route('/v1/machines/{id}/purchases', name: 'vending_purchase_item', methods: ['POST'])]
final readonly class PurchaseItemController
{
    public function __construct(private CommandBus $commandBus)
    {
    }

    public function __invoke(string $id, JsonBody $body): JsonResponse
    {
        $result = $this->commandBus->dispatch(new PurchaseItemCommand($id, $body->string('selector')));

        return new JsonResponse([
            'selector' => $result->selector,
            'name' => $result->name,
            'change' => $result->change,
        ]);
    }
}
