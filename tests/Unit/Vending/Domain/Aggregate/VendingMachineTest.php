<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Domain\Aggregate;

use App\Shared\Domain\ValueObject\Money;
use App\Tests\Support\Vending\Domain\VendingMachineMother;
use App\Vending\Domain\Aggregate\Item;
use App\Vending\Domain\Aggregate\VendingMachine;
use App\Vending\Domain\Event\CoinsWereReturned;
use App\Vending\Domain\Event\CoinWasInserted;
use App\Vending\Domain\Event\ItemWasAdded;
use App\Vending\Domain\Event\ItemWasPurchased;
use App\Vending\Domain\Event\MachineWasCreated;
use App\Vending\Domain\Event\MachineWasServiced;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\Exception\InsufficientFunds;
use App\Vending\Domain\Exception\InvalidItemPrice;
use App\Vending\Domain\Exception\ItemAlreadyExists;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\Service\BacktrackingChangeCalculator;
use App\Vending\Domain\Service\ChangeCalculator;
use App\Vending\Domain\ValueObject\Coin;
use App\Vending\Domain\ValueObject\CoinStock;
use App\Vending\Domain\ValueObject\ItemName;
use App\Vending\Domain\ValueObject\ItemStockLevel;
use App\Vending\Domain\ValueObject\MachineId;
use App\Vending\Domain\ValueObject\Quantity;
use App\Vending\Domain\ValueObject\Selector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VendingMachineTest extends TestCase
{
    private ChangeCalculator $changeCalculator;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->changeCalculator = new BacktrackingChangeCalculator();
        $this->now = new \DateTimeImmutable('2026-02-01 12:30:00');
    }

    // --- Statement examples -------------------------------------------------------------------

    public function testStatementExample1ExactPaymentForASodaReturnsNoChange(): void
    {
        $machine = VendingMachineMother::stocked();

        $this->insert($machine, Coin::One, Coin::TwentyFiveCents, Coin::TwentyFiveCents);
        $change = $this->buy($machine, 'SODA');

        self::assertSame([], $change->coins());
        self::assertSame(9, $machine->item(Selector::fromString('SODA'))->quantity()->value());
    }

    public function testStatementExample2ReturnCoinGivesBackTheInsertedCoins(): void
    {
        $machine = VendingMachineMother::stocked();

        $this->insert($machine, Coin::TenCents, Coin::TenCents);
        $returned = $machine->returnCoins($this->now);

        self::assertSame([Coin::TenCents, Coin::TenCents], $returned->coins());
    }

    public function testStatementExample3BuyingWaterWithOneReturnsAQuarterAndADime(): void
    {
        $machine = VendingMachineMother::stocked();

        $this->insert($machine, Coin::One);
        $change = $this->buy($machine, 'WATER');

        self::assertSame([Coin::TwentyFiveCents, Coin::TenCents], $change->coins());
        self::assertSame(9, $machine->item(Selector::fromString('WATER'))->quantity()->value());
    }

    // --- create -------------------------------------------------------------------------------

    public function testANewMachineHasNoItemsNoChangeAndNoBalance(): void
    {
        $id = MachineId::fromString(VendingMachineMother::ID);

        $machine = VendingMachine::create($id, $this->now);

        self::assertTrue($machine->id()->equals($id));
        self::assertSame([], $machine->items());
        self::assertTrue($machine->availableChange()->isEmpty());
        self::assertTrue($machine->insertedCoins()->isEmpty());
        self::assertTrue($machine->insertedAmount()->isZero());
    }

    public function testCreatingAMachineRecordsMachineWasCreated(): void
    {
        $machine = VendingMachine::create(MachineId::fromString(VendingMachineMother::ID), $this->now);

        $event = self::singleEvent($machine, MachineWasCreated::class);
        self::assertSame(VendingMachineMother::ID, $event->aggregateId);
        self::assertSame($this->now, $event->occurredOn);
    }

    // --- restore ------------------------------------------------------------------------------

    public function testARestoredMachineHasTheGivenStateAndRecordsNoEvent(): void
    {
        $id = MachineId::fromString(VendingMachineMother::ID);
        $water = Item::create(Selector::fromString('WATER'), ItemName::fromString('Water'), Money::fromCents(65), Quantity::fromInt(2));
        $soda = Item::create(Selector::fromString('SODA'), ItemName::fromString('Soda'), Money::fromCents(150), Quantity::fromInt(1));
        $change = CoinStock::fromCounts([25 => 4]);
        $inserted = CoinStock::fromCoins(Coin::One);

        $machine = VendingMachine::restore($id, [$water, $soda], $change, $inserted);

        self::assertTrue($machine->id()->equals($id));
        self::assertSame([$water, $soda], $machine->items());
        self::assertTrue($machine->availableChange()->equals($change));
        self::assertTrue($machine->insertedCoins()->equals($inserted));
        self::assertSame([], $machine->pullDomainEvents());
    }

    public function testARestoredMachineKeepsWorking(): void
    {
        $water = Item::create(Selector::fromString('WATER'), ItemName::fromString('Water'), Money::fromCents(65), Quantity::fromInt(1));
        $machine = VendingMachine::restore(
            MachineId::fromString(VendingMachineMother::ID),
            [$water],
            CoinStock::fromCoins(Coin::TwentyFiveCents, Coin::TenCents),
            CoinStock::fromCoins(Coin::One),
        );

        $change = $this->buy($machine, 'WATER');

        self::assertSame([Coin::TwentyFiveCents, Coin::TenCents], $change->coins());
        self::assertTrue($water->isSoldOut());
        self::assertCount(1, $machine->pullDomainEvents());
    }

    // --- addItem ------------------------------------------------------------------------------

    public function testAnAddedItemCanBeLookedUpBySelector(): void
    {
        $machine = VendingMachineMother::empty();

        $this->addItem($machine, 'JUICE', 'Juice', 100, 4);

        $item = $machine->item(Selector::fromString('JUICE'));
        self::assertSame('Juice', $item->name()->value());
        self::assertSame(100, $item->price()->cents());
        self::assertSame(4, $item->quantity()->value());
    }

    public function testItemsAreListedInTheOrderTheyWereAdded(): void
    {
        $machine = VendingMachineMother::empty();

        $this->addItem($machine, 'SODA', 'Soda', 150, 1);
        $this->addItem($machine, '42', 'Snack', 80, 1);
        $this->addItem($machine, 'WATER', 'Water', 65, 1);

        self::assertSame(['SODA', '42', 'WATER'], self::selectorsOf($machine));
    }

    public function testAddingAnItemWithAnExistingSelectorFailsAndKeepsTheOriginal(): void
    {
        $machine = VendingMachineMother::stocked();

        try {
            $this->addItem($machine, 'water', 'Sparkling water', 90, 3);
            self::fail('Expected ItemAlreadyExists to be thrown.');
        } catch (ItemAlreadyExists) {
        }

        self::assertSame(['WATER', 'JUICE', 'SODA'], self::selectorsOf($machine));
        self::assertSame('Water', $machine->item(Selector::fromString('WATER'))->name()->value());
        self::assertSame([], $machine->pullDomainEvents());
    }

    public function testAnItemCannotBeAddedForFree(): void
    {
        $machine = VendingMachineMother::empty();

        $this->expectException(InvalidItemPrice::class);

        $this->addItem($machine, 'GUM', 'Gum', 0, 1);
    }

    public function testAddingAnItemRecordsItemWasAdded(): void
    {
        $machine = VendingMachineMother::empty();

        $this->addItem($machine, 'JUICE', 'Juice', 100, 4);

        $event = self::singleEvent($machine, ItemWasAdded::class);
        self::assertSame(VendingMachineMother::ID, $event->aggregateId);
        self::assertSame('JUICE', $event->selector);
        self::assertSame('Juice', $event->name);
        self::assertSame(100, $event->priceCents);
        self::assertSame(4, $event->quantity);
        self::assertSame($this->now, $event->occurredOn);
    }

    public function testLookingUpAnUnknownSelectorFails(): void
    {
        $this->expectException(ItemNotFound::class);

        VendingMachineMother::stocked()->item(Selector::fromString('COFFEE'));
    }

    // --- insertCoin ---------------------------------------------------------------------------

    public function testInsertedCoinsAddUpToTheBalanceWithoutTouchingTheChangeBox(): void
    {
        $machine = VendingMachineMother::stocked();
        $boxBefore = $machine->availableChange();

        $this->insert($machine, Coin::One, Coin::TwentyFiveCents, Coin::FiveCents);

        self::assertSame(130, $machine->insertedAmount()->cents());
        self::assertSame([5 => 1, 25 => 1, 100 => 1], $machine->insertedCoins()->toCounts());
        self::assertTrue($machine->availableChange()->equals($boxBefore));
    }

    public function testEachInsertedCoinRecordsTheCoinAndTheBalanceAfterIt(): void
    {
        $machine = VendingMachineMother::stocked();

        $this->insert($machine, Coin::TwentyFiveCents, Coin::TenCents, Coin::One);

        $events = $machine->pullDomainEvents();
        self::assertCount(3, $events);
        $payloads = [];
        foreach ($events as $event) {
            self::assertInstanceOf(CoinWasInserted::class, $event);
            self::assertSame(VendingMachineMother::ID, $event->aggregateId);
            $payloads[] = [$event->coinCents, $event->balanceCents];
        }
        self::assertSame([[25, 25], [10, 35], [100, 135]], $payloads);
    }

    // --- returnCoins --------------------------------------------------------------------------

    public function testReturnCoinsGivesBackTheVeryCoinsInsertedAndClearsTheBalance(): void
    {
        $machine = VendingMachineMother::stocked();
        $boxBefore = $machine->availableChange();

        // 4 x 0.25 must come back as such, not as an equivalent 1.00 coin.
        $this->insert($machine, ...array_fill(0, 4, Coin::TwentyFiveCents));
        $returned = $machine->returnCoins($this->now);

        self::assertSame([25 => 4], $returned->toCounts());
        self::assertTrue($machine->insertedCoins()->isEmpty());
        self::assertTrue($machine->insertedAmount()->isZero());
        self::assertTrue($machine->availableChange()->equals($boxBefore));
    }

    public function testReturningCoinsRecordsCoinsWereReturned(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->insert($machine, Coin::TenCents, Coin::One);
        $machine->pullDomainEvents();

        $machine->returnCoins($this->now);

        $event = self::singleEvent($machine, CoinsWereReturned::class);
        self::assertSame(VendingMachineMother::ID, $event->aggregateId);
        self::assertSame([10 => 1, 100 => 1], $event->coins);
        self::assertSame($this->now, $event->occurredOn);
    }

    public function testReturningCoinsWithNothingInsertedReturnsNothingAndRecordsNoEvent(): void
    {
        $machine = VendingMachineMother::stocked();

        $returned = $machine->returnCoins($this->now);

        self::assertTrue($returned->isEmpty());
        self::assertSame([], $machine->pullDomainEvents());
    }

    // --- purchase: success --------------------------------------------------------------------

    /**
     * @param list<Coin>      $inserted
     * @param array<int, int> $expectedChange
     */
    #[DataProvider('successfulPurchases')]
    public function testAPurchaseHandsOutTheItemAndTheChange(string $selector, array $inserted, array $expectedChange): void
    {
        $machine = VendingMachineMother::stocked();
        $boxBefore = $machine->availableChange();
        $price = $machine->item(Selector::fromString($selector))->price();
        $this->insert($machine, ...$inserted);
        $insertedCoins = $machine->insertedCoins();

        $change = $this->buy($machine, $selector);

        self::assertSame($expectedChange, $change->toCounts());
        self::assertSame(9, $machine->item(Selector::fromString($selector))->quantity()->value());
        self::assertTrue($machine->insertedCoins()->isEmpty());
        self::assertTrue($machine->insertedAmount()->isZero());
        self::assertTrue($machine->availableChange()->equals($boxBefore->merge($insertedCoins)->subtract($change)));
        self::assertTrue($machine->availableChange()->total()->equals($boxBefore->total()->add($price)));
    }

    /** @return iterable<string, array{string, list<Coin>, array<int, int>}> */
    public static function successfulPurchases(): iterable
    {
        yield 'exact payment' => ['JUICE', [Coin::One], []];
        yield 'exact payment with small coins' => ['WATER', [Coin::TwentyFiveCents, Coin::TwentyFiveCents, Coin::TenCents, Coin::FiveCents], []];
        yield 'change from the box' => ['WATER', [Coin::One], [10 => 1, 25 => 1]];
        yield 'large change' => ['WATER', [Coin::One, Coin::One], [10 => 1, 25 => 1, 100 => 1]];
        yield 'change for a soda' => ['SODA', [Coin::One, Coin::One], [25 => 2]];
    }

    public function testChangeCanComeFromTheCustomersOwnCoinsWhenTheBoxIsEmpty(): void
    {
        $machine = VendingMachineMother::stocked(CoinStock::empty());
        $this->insert($machine, ...array_fill(0, 5, Coin::TwentyFiveCents));

        $change = $this->buy($machine, 'JUICE');

        self::assertSame([25 => 1], $change->toCounts());
        self::assertSame([25 => 4], $machine->availableChange()->toCounts());
    }

    public function testBuyingTheLastUnitLeavesTheItemSoldOut(): void
    {
        $machine = VendingMachineMother::stocked(quantity: 1);
        $this->insert($machine, Coin::One);

        $this->buy($machine, 'JUICE');

        self::assertTrue($machine->item(Selector::fromString('JUICE'))->isSoldOut());
    }

    public function testAPurchaseRecordsItemWasPurchasedWithTheCoinsPaidAndTheChange(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->insert($machine, Coin::One, Coin::TwentyFiveCents);
        $machine->pullDomainEvents();

        $this->buy($machine, 'WATER');

        $event = self::singleEvent($machine, ItemWasPurchased::class);
        self::assertSame(VendingMachineMother::ID, $event->aggregateId);
        self::assertSame('WATER', $event->selector);
        self::assertSame('Water', $event->name);
        self::assertSame(65, $event->priceCents);
        self::assertSame([25 => 1, 100 => 1], $event->insertedCoins);
        self::assertSame([10 => 1, 25 => 2], $event->changeCoins);
        self::assertSame($this->now, $event->occurredOn);
    }

    // --- purchase: failures change nothing ----------------------------------------------------

    public function testBuyingAnUnknownItemFailsAndChangesNothing(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->insert($machine, Coin::One);
        $machine->pullDomainEvents();
        $before = self::stateOf($machine);

        $this->assertPurchaseFails($machine, 'COFFEE', ItemNotFound::class);

        self::assertSame($before, self::stateOf($machine));
        self::assertSame([], $machine->pullDomainEvents());

        // The customer can still pick something that exists with the same balance.
        self::assertSame([], $this->buy($machine, 'JUICE')->toCounts());
    }

    public function testBuyingASoldOutItemFailsAndChangesNothing(): void
    {
        $machine = VendingMachineMother::stocked(quantity: 0);
        $this->insert($machine, Coin::One, Coin::TenCents);
        $machine->pullDomainEvents();
        $before = self::stateOf($machine);

        $this->assertPurchaseFails($machine, 'WATER', ItemSoldOut::class);

        self::assertSame($before, self::stateOf($machine));
        self::assertSame([], $machine->pullDomainEvents());

        // The customer gets their money back.
        self::assertSame([10 => 1, 100 => 1], $machine->returnCoins($this->now)->toCounts());
    }

    public function testBuyingWithoutEnoughMoneyFailsAndChangesNothing(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->insert($machine, Coin::One);
        $machine->pullDomainEvents();
        $before = self::stateOf($machine);

        $this->assertPurchaseFails($machine, 'SODA', InsufficientFunds::class);

        self::assertSame($before, self::stateOf($machine));
        self::assertSame([], $machine->pullDomainEvents());

        // The balance is kept, so topping it up completes the purchase.
        $this->insert($machine, Coin::TwentyFiveCents, Coin::TwentyFiveCents);
        self::assertTrue($this->buy($machine, 'SODA')->isEmpty());
        self::assertSame(9, $machine->item(Selector::fromString('SODA'))->quantity()->value());
    }

    public function testInsufficientFundsTellsThePriceAndTheBalance(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->insert($machine, Coin::One);

        try {
            $this->buy($machine, 'SODA');
            self::fail('Expected InsufficientFunds to be thrown.');
        } catch (InsufficientFunds $error) {
            self::assertSame(
                InsufficientFunds::forItem(Selector::fromString('SODA'), Money::fromCents(150), Money::fromCents(100))->getMessage(),
                $error->getMessage(),
            );
        }
    }

    public function testBuyingWhenTheChangeCannotBeMadeFailsAndChangesNothing(): void
    {
        // The box is empty and 0.35 cannot be made out of the inserted 1.00 coin.
        $machine = VendingMachineMother::stocked(CoinStock::empty());
        $this->insert($machine, Coin::One);
        $machine->pullDomainEvents();
        $before = self::stateOf($machine);

        $this->assertPurchaseFails($machine, 'WATER', ChangeNotAvailable::class);

        self::assertSame($before, self::stateOf($machine));
        self::assertSame([], $machine->pullDomainEvents());

        // The customer gets their very coin back.
        self::assertSame([100 => 1], $machine->returnCoins($this->now)->toCounts());
    }

    public function testASoldOutItemIsReportedBeforeAMissingBalance(): void
    {
        $machine = VendingMachineMother::stocked(quantity: 0);

        $this->assertPurchaseFails($machine, 'SODA', ItemSoldOut::class);
    }

    // --- service ------------------------------------------------------------------------------

    public function testServiceReplacesTheChangeBoxInsteadOfToppingItUp(): void
    {
        $machine = VendingMachineMother::stocked();

        $machine->service(CoinStock::fromCounts([5 => 3, 100 => 1]), [], $this->now);

        self::assertSame([5 => 3, 100 => 1], $machine->availableChange()->toCounts());
    }

    public function testServiceSetsTheQuantityOfTheListedItemsAndKeepsTheRest(): void
    {
        $machine = VendingMachineMother::stocked(quantity: 5);

        $machine->service($machine->availableChange(), [
            self::level('WATER', 20),
            self::level('SODA', 0),
        ], $this->now);

        self::assertSame(['WATER' => 20, 'JUICE' => 5, 'SODA' => 0], self::quantitiesOf($machine));
    }

    public function testWhenASelectorIsListedTwiceTheLastLevelWins(): void
    {
        $machine = VendingMachineMother::stocked();

        $machine->service($machine->availableChange(), [self::level('JUICE', 3), self::level('JUICE', 7)], $this->now);

        self::assertSame(7, $machine->item(Selector::fromString('JUICE'))->quantity()->value());
    }

    public function testServiceLeavesTheCustomersInsertedCoinsAlone(): void
    {
        $machine = VendingMachineMother::stocked();
        $this->insert($machine, Coin::TwentyFiveCents, Coin::TenCents);

        $machine->service(CoinStock::empty(), [self::level('WATER', 1)], $this->now);

        self::assertSame([10 => 1, 25 => 1], $machine->insertedCoins()->toCounts());
        self::assertSame(35, $machine->insertedAmount()->cents());
    }

    public function testServiceWithAnUnknownSelectorFailsWithoutApplyingAnyChange(): void
    {
        $machine = VendingMachineMother::stocked();
        $before = self::stateOf($machine);

        try {
            $machine->service(
                CoinStock::fromCounts([5 => 1]),
                [self::level('WATER', 1), self::level('COFFEE', 3)],
                $this->now,
            );
            self::fail('Expected ItemNotFound to be thrown.');
        } catch (ItemNotFound) {
        }

        self::assertSame($before, self::stateOf($machine));
        self::assertSame([], $machine->pullDomainEvents());
    }

    public function testServicingTwiceWithTheSameDataLeavesTheSameState(): void
    {
        $machine = VendingMachineMother::stocked();
        $box = CoinStock::fromCounts([10 => 4, 25 => 2]);
        $levels = [self::level('WATER', 8), self::level('SODA', 2)];

        $machine->service($box, $levels, $this->now);
        $once = self::stateOf($machine);
        $machine->service($box, $levels, $this->now);

        self::assertSame($once, self::stateOf($machine));
    }

    public function testServiceRecordsMachineWasServicedWithTheNewChangeAndLevels(): void
    {
        $machine = VendingMachineMother::stocked();

        $machine->service(
            CoinStock::fromCounts([100 => 2, 5 => 7]),
            [self::level('SODA', 4), self::level('water', 6)],
            $this->now,
        );

        $event = self::singleEvent($machine, MachineWasServiced::class);
        self::assertSame(VendingMachineMother::ID, $event->aggregateId);
        self::assertSame([5 => 7, 100 => 2], $event->availableChange);
        self::assertSame(
            [['selector' => 'SODA', 'quantity' => 4], ['selector' => 'WATER', 'quantity' => 6]],
            $event->itemQuantities,
        );
        self::assertSame($this->now, $event->occurredOn);
    }

    // --- events -------------------------------------------------------------------------------

    public function testDomainEventsArePulledInTheOrderTheyHappenedAndOnlyOnce(): void
    {
        $machine = VendingMachine::create(MachineId::fromString(VendingMachineMother::ID), $this->now);
        $this->addItem($machine, 'WATER', 'Water', 65, 2);
        $machine->service(VendingMachineMother::tenOfEachCoin(), [], $this->now);
        $this->insert($machine, Coin::One);
        $this->buy($machine, 'WATER');
        $machine->returnCoins($this->now);
        $this->insert($machine, Coin::FiveCents);
        $machine->returnCoins($this->now);

        $events = array_map(static fn (object $event): string => $event::class, $machine->pullDomainEvents());

        self::assertSame([
            MachineWasCreated::class,
            ItemWasAdded::class,
            MachineWasServiced::class,
            CoinWasInserted::class,
            ItemWasPurchased::class,
            CoinWasInserted::class,
            CoinsWereReturned::class,
        ], $events);
        self::assertSame([], $machine->pullDomainEvents());
    }

    // --- helpers ------------------------------------------------------------------------------

    private function insert(VendingMachine $machine, Coin ...$coins): void
    {
        foreach ($coins as $coin) {
            $machine->insertCoin($coin, $this->now);
        }
    }

    private function buy(VendingMachine $machine, string $selector): CoinStock
    {
        return $machine->purchase(Selector::fromString($selector), $this->changeCalculator, $this->now);
    }

    private function addItem(VendingMachine $machine, string $selector, string $name, int $priceCents, int $quantity): void
    {
        $machine->addItem(
            Selector::fromString($selector),
            ItemName::fromString($name),
            Money::fromCents($priceCents),
            Quantity::fromInt($quantity),
            $this->now,
        );
    }

    /**
     * @param class-string<\Throwable> $expected
     */
    private function assertPurchaseFails(VendingMachine $machine, string $selector, string $expected): void
    {
        try {
            $this->buy($machine, $selector);
        } catch (\Throwable $error) {
            self::assertInstanceOf($expected, $error);

            return;
        }

        self::fail(\sprintf('Expected %s to be thrown.', $expected));
    }

    private static function level(string $selector, int $quantity): ItemStockLevel
    {
        return ItemStockLevel::of(Selector::fromString($selector), Quantity::fromInt($quantity));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function singleEvent(VendingMachine $machine, string $class): object
    {
        $events = $machine->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf($class, $events[0]);

        return $events[0];
    }

    /** @return list<string> */
    private static function selectorsOf(VendingMachine $machine): array
    {
        return array_map(static fn (Item $item): string => $item->selector()->value(), $machine->items());
    }

    /** @return array<string, int> */
    private static function quantitiesOf(VendingMachine $machine): array
    {
        $quantities = [];
        foreach ($machine->items() as $item) {
            $quantities[$item->selector()->value()] = $item->quantity()->value();
        }

        return $quantities;
    }

    /**
     * Everything a failed operation must leave untouched.
     *
     * @return array{inserted: array<int, int>, box: array<int, int>, quantities: array<string, int>}
     */
    private static function stateOf(VendingMachine $machine): array
    {
        return [
            'inserted' => $machine->insertedCoins()->toCounts(),
            'box' => $machine->availableChange()->toCounts(),
            'quantities' => self::quantitiesOf($machine),
        ];
    }
}
