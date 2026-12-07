<?php

declare(strict_types=1);

namespace App\Vending\Application\Subscriber;

use App\Shared\Application\Event\EventSubscriber;
use App\Vending\Application\ReadModel\PurchaseHistory;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Application\ReadModel\PurchaseStatus;
use App\Vending\Domain\Event\ItemWasPurchased;

final readonly class RecordPurchaseOnItemWasPurchased implements EventSubscriber
{
    public function __construct(private PurchaseHistory $history)
    {
    }

    public function __invoke(ItemWasPurchased $event): void
    {
        // The event id becomes the entry id, so the history discards a duplicate delivery.
        $this->history->record(new PurchaseRecord(
            $event->eventId,
            $event->aggregateId,
            PurchaseStatus::Completed,
            $event->selector,
            $event->name,
            $event->priceCents,
            $event->insertedCoins,
            $event->changeCoins,
            $event->occurredOn,
        ));
    }
}
