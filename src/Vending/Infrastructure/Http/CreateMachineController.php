<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Application\Bus\Command\CommandBus;
use App\Shared\Infrastructure\Http\ApiKey\RequiresApiKey;
use App\Shared\Infrastructure\Http\Request\JsonBody;
use App\Vending\Application\Command\CreateMachine\CreateMachineCommand;
use App\Vending\Domain\ValueObject\MachineId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[RequiresApiKey]
#[Route('/v1/machines', name: 'vending_create_machine', methods: ['POST'])]
final readonly class CreateMachineController
{
    public function __construct(private CommandBus $commandBus)
    {
    }

    public function __invoke(JsonBody $body): JsonResponse
    {
        // A client-chosen id makes retrying a creation safe. Parsing it here lets the
        // response echo it in its canonical (lowercase) form.
        $requestedId = $body->optionalString('id');
        $machineId = null !== $requestedId ? MachineId::fromString($requestedId) : MachineId::generate();

        $this->commandBus->dispatch(new CreateMachineCommand($machineId->value()));

        return new JsonResponse(['id' => $machineId->value()], Response::HTTP_CREATED);
    }
}
