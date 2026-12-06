<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Infrastructure\Http\ApiKey\RequiresApiKey;
use App\Shared\Infrastructure\Http\Request\JsonBody;
use App\Vending\Application\Command\ServiceMachine\ServiceMachineCommand;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The SERVICE action: replaces the whole change box and sets the quantity of the listed items.
 */
#[RequiresApiKey]
#[Route('/v1/machines/{id}/stock', name: 'vending_service_machine', methods: ['PUT'])]
final readonly class ServiceMachineController
{
    public function __construct(private CommandBus $commandBus)
    {
    }

    public function __invoke(string $id, JsonBody $body): Response
    {
        $change = array_map(
            static fn (JsonBody $coin): array => ['coin' => $coin->string('coin'), 'count' => $coin->int('count')],
            $body->objects('change'),
        );
        $items = array_map(
            static fn (JsonBody $item): array => ['selector' => $item->string('selector'), 'quantity' => $item->int('quantity')],
            $body->objects('items'),
        );

        $this->commandBus->dispatch(new ServiceMachineCommand($id, $change, $items));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
