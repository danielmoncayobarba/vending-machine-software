<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Infrastructure\Http\ApiKey;

use App\Shared\Infrastructure\Http\ApiKey\ApiKeyListener;
use App\Shared\Infrastructure\Http\HealthController;
use App\Tests\Support\Shared\Infrastructure\Http\FakeMaintenanceController;
use App\Tests\Support\Shared\Infrastructure\Http\FakeMixedController;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiKeyListenerTest extends KernelTestCase
{
    private const string KEY = 'the-maintenance-key';

    public function testTheRightKeyLetsTheRequestThrough(): void
    {
        $this->expectNotToPerformAssertions();

        $this->dispatch(new ApiKeyListener(self::KEY), new FakeMaintenanceController(), self::KEY);
    }

    #[DataProvider('wrongKeys')]
    public function testAMissingOrWrongKeyIsUnauthorized(?string $sentKey): void
    {
        $this->expectUnauthorized();

        $this->dispatch(new ApiKeyListener(self::KEY), new FakeMaintenanceController(), $sentKey);
    }

    /** @return iterable<string, array{?string}> */
    public static function wrongKeys(): iterable
    {
        yield 'no header' => [null];
        yield 'empty header' => [''];
        yield 'wrong key' => ['not-the-key'];
        yield 'key prefix' => ['the-maintenance'];
    }

    public function testAnEmptyConfiguredKeyLetsNobodyIn(): void
    {
        $this->expectUnauthorized();

        $this->dispatch(new ApiKeyListener(''), new FakeMaintenanceController(), '');
    }

    public function testControllersWithoutTheAttributeRequireNothing(): void
    {
        $this->expectNotToPerformAssertions();

        $listener = new ApiKeyListener(self::KEY);
        $this->dispatch($listener, new HealthController(), null);
        $this->dispatch($listener, [new FakeMixedController(), 'open'], null);
    }

    public function testTheAttributeAlsoWorksOnASingleAction(): void
    {
        $this->expectUnauthorized();

        $this->dispatch(new ApiKeyListener(self::KEY), [new FakeMixedController(), 'restricted'], null);
    }

    public function testTheChallengeNamesTheApiKeyScheme(): void
    {
        try {
            $this->dispatch(new ApiKeyListener(self::KEY), new FakeMaintenanceController(), null);
            self::fail('The request should have been rejected.');
        } catch (UnauthorizedHttpException $exception) {
            self::assertSame(['WWW-Authenticate' => 'ApiKey'], $exception->getHeaders());
        }
    }

    public function testTheContainerReadsTheKeyFromTheEnvironment(): void
    {
        $listener = self::getContainer()->get(ApiKeyListener::class);
        self::assertInstanceOf(ApiKeyListener::class, $listener);

        $this->dispatch($listener, new FakeMaintenanceController(), 'test-maintenance-key');
    }

    private function dispatch(ApiKeyListener $listener, callable $controller, ?string $sentKey): void
    {
        $request = new Request();
        if (null !== $sentKey) {
            $request->headers->set(ApiKeyListener::HEADER, $sentKey);
        }

        $kernel = self::$kernel ?? self::bootKernel();
        $listener(new ControllerEvent($kernel, $controller, $request, HttpKernelInterface::MAIN_REQUEST));
    }

    private function expectUnauthorized(): void
    {
        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('A valid API key is required.');
    }
}
