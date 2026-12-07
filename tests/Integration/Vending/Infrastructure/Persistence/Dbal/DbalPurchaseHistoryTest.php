<?php

declare(strict_types=1);

namespace App\Tests\Integration\Vending\Infrastructure\Persistence\Dbal;

use App\Tests\Support\Shared\Infrastructure\Persistence\DatabaseTestCase;
use App\Tests\Support\Vending\Application\ReadModel\PurchaseHistoryContract;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Application\ReadModel\PurchaseHistory;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Application\ReadModel\PurchaseStatus;
use App\Vending\Infrastructure\Persistence\Dbal\DbalPurchaseHistory;

final class DbalPurchaseHistoryTest extends DatabaseTestCase
{
    use PurchaseHistoryContract;

    protected function history(): PurchaseHistory
    {
        return new DbalPurchaseHistory($this->connection());
    }

    public function testTheContainerProvidesThisHistoryForThePort(): void
    {
        self::assertInstanceOf(DbalPurchaseHistory::class, self::getContainer()->get(PurchaseHistory::class));
    }

    public function testItStoresTheRowInUtcWithTheCoinsAsCountsByValue(): void
    {
        $this->history()->record(new PurchaseRecord(
            '0193b6c4-1d2e-7f3a-9b4c-000000000001',
            VendingMachineMother::ID,
            PurchaseStatus::Completed,
            'WATER',
            'Water',
            65,
            [100 => 1],
            [25 => 1, 10 => 1],
            new \DateTimeImmutable('2026-12-07 11:15:30.5', new \DateTimeZone('Europe/Madrid')),
        ));

        self::assertSame(
            [
                'status' => 'COMPLETED',
                'price_cents' => 65,
                'inserted_coins' => '{"100": 1}',
                'change_coins' => '{"10": 1, "25": 1}',
                'occurred_on' => '2026-12-07 10:15:30.500000',
            ],
            $this->connection()->fetchAssociative('SELECT status, price_cents, inserted_coins, change_coins, occurred_on FROM purchases'),
        );
    }
}
