<?php

declare(strict_types=1);

namespace App\Vending\Application\ReadModel;

enum PurchaseStatus: string
{
    /** An item was sold. */
    case Completed = 'COMPLETED';

    /** The customer took the inserted coins back without buying. */
    case Returned = 'RETURNED';
}
