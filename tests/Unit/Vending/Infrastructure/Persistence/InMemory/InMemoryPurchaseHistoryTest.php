<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Infrastructure\Persistence\InMemory;

use App\Tests\Support\Vending\Application\ReadModel\PurchaseHistoryContract;
use App\Vending\Application\ReadModel\PurchaseHistory;
use App\Vending\Infrastructure\Persistence\InMemory\InMemoryPurchaseHistory;
use PHPUnit\Framework\TestCase;

final class InMemoryPurchaseHistoryTest extends TestCase
{
    use PurchaseHistoryContract;

    private InMemoryPurchaseHistory $history;

    protected function setUp(): void
    {
        $this->history = new InMemoryPurchaseHistory();
    }

    protected function history(): PurchaseHistory
    {
        return $this->history;
    }
}
