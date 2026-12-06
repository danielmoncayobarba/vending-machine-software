<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Infrastructure\Http\ApiKey\RequiresApiKey;
use App\Shared\Infrastructure\Http\Request\JsonBody;
use App\Vending\Application\Command\AddItem\AddItemCommand;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[RequiresApiKey]
#[Route('/v1/machines/{id}/items', name: 'vending_add_item', methods: ['POST'])]
final readonly class AddItemController
{
    public function __construct(private CommandBus $commandBus)
    {
    }

    public function __invoke(string $id, JsonBody $body): Response
    {
        $this->commandBus->dispatch(new AddItemCommand(
            $id,
            $body->string('selector'),
            $body->string('name'),
            $body->string('price'),
            $body->int('quantity'),
        ));

        return new Response(status: Response::HTTP_CREATED);
    }
}
