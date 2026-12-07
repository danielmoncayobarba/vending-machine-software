<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Application\Query\GetPurchases;

use App\Shared\Domain\Exception\InvalidUuid;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\Query\GetPurchases\GetPurchasesQuery;
use App\Vending\Application\Query\GetPurchases\GetPurchasesQueryHandler;
use App\Vending\Application\Query\GetPurchases\PurchaseResponse;
use App\Vending\Application\Query\GetPurchases\PurchasesResponse;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Application\ReadModel\PurchaseStatus;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryPurchaseHistory;
use PHPUnit\Framework\TestCase;

final class GetPurchasesQueryHandlerTest extends TestCase
{
    private const string PURCHASE_ID = '0193b6c4-1d2e-7f3a-9b4c-000000000001';
    private const string RETURN_ID = '0193b6c4-1d2e-7f3a-9b4c-000000000002';

    private InMemoryPurchaseHistory $history;
    private GetPurchasesQueryHandler $handler;

    protected function setUp(): void
    {
        $this->history = new InMemoryPurchaseHistory();
        $this->handler = new GetPurchasesQueryHandler($this->history);
    }

    public function testItFormatsTheEntriesMostRecentFirst(): void
    {
        $this->history->record(new PurchaseRecord(
            self::PURCHASE_ID,
            VendingMachineMother::ID,
            PurchaseStatus::Completed,
            'WATER',
            'Water',
            65,
            [100 => 1],
            [10 => 1, 25 => 1],
            new \DateTimeImmutable('2026-12-07 11:15:30.123456', new \DateTimeZone('Europe/Madrid')),
        ));
        $this->history->record(new PurchaseRecord(
            self::RETURN_ID,
            VendingMachineMother::ID,
            PurchaseStatus::Returned,
            null,
            null,
            null,
            [10 => 2],
            [10 => 2],
            new \DateTimeImmutable('2026-12-07 10:20:00', new \DateTimeZone('UTC')),
        ));

        $response = ($this->handler)(new GetPurchasesQuery(VendingMachineMother::ID));

        self::assertEquals(
            new PurchasesResponse([
                new PurchaseResponse(self::RETURN_ID, 'RETURNED', null, null, null, ['0.10', '0.10'], ['0.10', '0.10'], '2026-12-07T10:20:00+00:00'),
                new PurchaseResponse(self::PURCHASE_ID, 'COMPLETED', 'WATER', 'Water', '0.65', ['1.00'], ['0.25', '0.10'], '2026-12-07T10:15:30+00:00'),
            ]),
            $response,
        );
    }

    public function testItListsAtMostTheLimit(): void
    {
        $start = new \DateTimeImmutable('2026-12-07 10:00:00', new \DateTimeZone('UTC'));
        for ($i = 0; $i <= GetPurchasesQueryHandler::LIMIT; ++$i) {
            $this->history->record(new PurchaseRecord(
                \sprintf('0193b6c4-1d2e-7f3a-9b4c-%012d', $i),
                VendingMachineMother::ID,
                PurchaseStatus::Returned,
                null,
                null,
                null,
                [5 => 1],
                [5 => 1],
                $start->modify("+{$i} seconds"),
            ));
        }

        $purchases = ($this->handler)(new GetPurchasesQuery(VendingMachineMother::ID))->purchases;

        self::assertCount(GetPurchasesQueryHandler::LIMIT, $purchases);
        self::assertSame('2026-12-07T10:01:40+00:00', $purchases[0]->occurredOn);
    }

    public function testAMachineWithoutHistoryHasNoEntries(): void
    {
        self::assertEquals(
            new PurchasesResponse([]),
            ($this->handler)(new GetPurchasesQuery(MachineId::generate()->value())),
        );
    }

    public function testItRejectsAnIdThatIsNotAUuid(): void
    {
        $this->expectException(InvalidUuid::class);

        ($this->handler)(new GetPurchasesQuery('not-a-uuid'));
    }
}
