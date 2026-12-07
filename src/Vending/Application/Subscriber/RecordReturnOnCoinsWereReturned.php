<?php

declare(strict_types=1);

namespace App\Vending\Application\Subscriber;

use App\Shared\Application\Event\EventSubscriber;
use App\Vending\Application\ReadModel\PurchaseHistory;
use App\Vending\Application\ReadModel\PurchaseRecord;
use App\Vending\Application\ReadModel\PurchaseStatus;
use App\Vending\Domain\Event\CoinsWereReturned;

final readonly class RecordReturnOnCoinsWereReturned implements EventSubscriber
{
    public function __construct(private PurchaseHistory $history)
    {
    }

    public function __invoke(CoinsWereReturned $event): void
    {
        // The event id becomes the entry id, so the history discards a duplicate delivery.
        // The machine hands back the very coins it took, so they are both what went in and what came out.
        $this->history->record(new PurchaseRecord(
            $event->eventId,
            $event->aggregateId,
            PurchaseStatus::Returned,
            null,
            null,
            null,
            $event->coins,
            $event->coins,
            $event->occurredOn,
        ));
    }
}
