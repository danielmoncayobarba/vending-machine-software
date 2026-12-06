<?php

declare(strict_types=1);

namespace App\Tests\Unit\Vending\Infrastructure\Http;

use App\Shared\Domain\Exception\DomainError;
use App\Shared\Domain\Exception\InvalidMoney;
use App\Shared\Domain\Exception\InvalidUuid;
use App\Vending\Domain\Exception\ChangeNotAvailable;
use App\Vending\Domain\Exception\CoinNotAccepted;
use App\Vending\Domain\Exception\ConcurrentMachineModification;
use App\Vending\Domain\Exception\InsufficientCoins;
use App\Vending\Domain\Exception\InsufficientFunds;
use App\Vending\Domain\Exception\InvalidCoinStock;
use App\Vending\Domain\Exception\InvalidItemName;
use App\Vending\Domain\Exception\InvalidItemPrice;
use App\Vending\Domain\Exception\InvalidQuantity;
use App\Vending\Domain\Exception\InvalidSelector;
use App\Vending\Domain\Exception\ItemAlreadyExists;
use App\Vending\Domain\Exception\ItemNotFound;
use App\Vending\Domain\Exception\ItemSoldOut;
use App\Vending\Domain\Exception\MachineAlreadyExists;
use App\Vending\Domain\Exception\MachineNotFound;
use App\Vending\Infrastructure\Http\VendingErrorStatusMap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VendingErrorStatusMapTest extends TestCase
{
    /**
     * Every domain error the Vending API can raise, with its HTTP status; null keeps the default 400.
     */
    private const array EXPECTED_STATUSES = [
        MachineNotFound::class => 404,
        ItemNotFound::class => 404,
        InsufficientFunds::class => 409,
        ItemSoldOut::class => 409,
        ChangeNotAvailable::class => 409,
        ItemAlreadyExists::class => 409,
        MachineAlreadyExists::class => 409,
        ConcurrentMachineModification::class => 409,
        CoinNotAccepted::class => 422,
        InvalidSelector::class => null,
        InvalidQuantity::class => null,
        InvalidItemName::class => null,
        InvalidItemPrice::class => null,
        InvalidCoinStock::class => null,
        // Only the change calculator could cause it, after checking the coins are there.
        InsufficientCoins::class => null,
        InvalidUuid::class => null,
        InvalidMoney::class => null,
    ];

    /**
     * @param class-string<DomainError> $errorClass
     */
    #[DataProvider('errors')]
    public function testItMapsEachErrorToItsStatus(string $errorClass, ?int $expectedStatus): void
    {
        // The status depends on the class alone, so the error's own data does not matter.
        $error = new \ReflectionClass($errorClass)->newInstanceWithoutConstructor();

        self::assertSame($expectedStatus, new VendingErrorStatusMap()->statusFor($error));
    }

    /**
     * @return iterable<string, array{class-string<DomainError>, int|null}>
     */
    public static function errors(): iterable
    {
        foreach (self::EXPECTED_STATUSES as $errorClass => $status) {
            yield new \ReflectionClass($errorClass)->getShortName() => [$errorClass, $status];
        }
    }

    public function testEveryVendingDomainErrorHasADecidedStatus(): void
    {
        $files = glob(\dirname(__DIR__, 5).'/src/Vending/Domain/Exception/*.php');
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            $errorClass = 'App\\Vending\\Domain\\Exception\\'.basename($file, '.php');
            self::assertArrayHasKey(
                $errorClass,
                self::EXPECTED_STATUSES,
                \sprintf('Decide the HTTP status of %s and add it to this test.', $errorClass),
            );
        }
    }
}
