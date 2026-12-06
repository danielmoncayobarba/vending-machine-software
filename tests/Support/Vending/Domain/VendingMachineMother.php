<?php

declare(strict_types=1);

namespace App\Tests\Support\Vending\Domain;

use App\Shared\Domain\ValueObject\Money;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;

/**
 * Machines ready to be exercised. Their setup events are already pulled, so a test only
 * sees the events of the action it is checking.
 */
final class VendingMachineMother
{
    public const string ID = '0193b6c4-1d2e-7f3a-9b4c-5d6e7f8a9b0c';

    public static function occurredOn(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-01-15 10:00:00');
    }

    public static function empty(): VendingMachine
    {
        $machine = VendingMachine::create(MachineId::fromString(self::ID), self::occurredOn());
        $machine->pullDomainEvents();

        return $machine;
    }

    /**
     * Water (0.65), Juice (1.00) and Soda (1.50) from the statement, with $quantity units each.
     *
     * @param CoinStock|null $availableChange defaults to ten coins of every denomination
     */
    public static function stocked(?CoinStock $availableChange = null, int $quantity = 10): VendingMachine
    {
        $machine = self::empty();
        $now = self::occurredOn();

        foreach ([['WATER', 'Water', 65], ['JUICE', 'Juice', 100], ['SODA', 'Soda', 150]] as [$selector, $name, $cents]) {
            $machine->addItem(
                Selector::fromString($selector),
                ItemName::fromString($name),
                Money::fromCents($cents),
                Quantity::fromInt($quantity),
                $now,
            );
        }

        $machine->service($availableChange ?? self::tenOfEachCoin(), [], $now);
        $machine->pullDomainEvents();

        return $machine;
    }

    public static function tenOfEachCoin(): CoinStock
    {
        $stock = CoinStock::empty();
        foreach (Coin::cases() as $coin) {
            $stock = $stock->add($coin, 10);
        }

        return $stock;
    }
}
