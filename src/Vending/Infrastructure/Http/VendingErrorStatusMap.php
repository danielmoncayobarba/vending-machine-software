<?php

declare(strict_types=1);

namespace App\Vending\Infrastructure\Http;

use App\Shared\Domain\Exception\DomainError;
use App\Shared\Infrastructure\Http\Error\DomainErrorStatusMap;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\Exception\CoinNotAccepted;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\Exception\InsufficientFunds;
use App\Vending\Domain\Exception\ItemAlreadyExists;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\Exception\MachineAlreadyExists;
use App\Vending\Domain\Exception\MachineNotFound;
use Symfony\Component\HttpFoundation\Response;

/**
 * 404: the machine or the item does not exist.
 * 409: the request is right, but the current state of the machine does not allow it.
 * 422: the request is understood, but the business does not accept the value (a coin it does not take).
 * Any other error is a malformed value and keeps the default 400.
 */
final readonly class VendingErrorStatusMap implements DomainErrorStatusMap
{
    private const array STATUSES = [
        MachineNotFound::class => Response::HTTP_NOT_FOUND,
        ItemNotFound::class => Response::HTTP_NOT_FOUND,
        InsufficientFunds::class => Response::HTTP_CONFLICT,
        ItemSoldOut::class => Response::HTTP_CONFLICT,
        ChangeNotAvailable::class => Response::HTTP_CONFLICT,
        ItemAlreadyExists::class => Response::HTTP_CONFLICT,
        MachineAlreadyExists::class => Response::HTTP_CONFLICT,
        ConcurrentMachineModification::class => Response::HTTP_CONFLICT,
        CoinNotAccepted::class => Response::HTTP_UNPROCESSABLE_ENTITY,
    ];

    public function statusFor(DomainError $error): ?int
    {
        return self::STATUSES[$error::class] ?? null;
    }
}
