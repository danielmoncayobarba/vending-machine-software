<?php

declare(strict_types=1);

namespace App\Vending\Application\Query\GetPurchases;

use App\Shared\Application\Bus\Query\QueryHandler;
use App\Shared\Domain\Exception\InvalidUuid;
use App\Shared\Domain\ValueObject\Money;
use App\Vending\Application\ReadModel\PurchaseHistory;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\MachineId;

/**
 * The history only knows events, not machines: an unknown machine simply has no entries.
 */
final readonly class GetPurchasesQueryHandler implements QueryHandler
{
    /** Pagination is out of scope: only the most recent entries are listed. */
    public const int LIMIT = 100;

    public function __construct(
        private PurchaseHistory $history,
    ) {
    }

    /**
     * @throws InvalidUuid
     */
    public function __invoke(GetPurchasesQuery $query): PurchasesResponse
    {
        return new PurchasesResponse(array_map(
            self::toResponse(...),
            $this->history->ofMachine(MachineId::fromString($query->machineId), self::LIMIT),
        ));
    }

    private static function toResponse(PurchaseRecord $record): PurchaseResponse
    {
        return new PurchaseResponse(
            $record->id,
            $record->status->value,
            $record->selector,
            $record->productName,
            null === $record->priceCents ? null : Money::fromCents($record->priceCents)->toDecimalString(),
            self::toCoinList($record->insertedCoins),
            self::toCoinList($record->changeCoins),
            $record->occurredOn->setTimezone(new \DateTimeZone('UTC'))->format(\DATE_ATOM),
        );
    }

    /**
     * @param array<int, int> $counts
     *
     * @return list<string>
     */
    private static function toCoinList(array $counts): array
    {
        return array_map(
            static fn (Coin $coin): string => $coin->toDecimalString(),
            CoinStock::fromCounts($counts)->coins(),
        );
    }
}
