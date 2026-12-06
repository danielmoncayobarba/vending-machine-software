<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http\ApiKey;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Guards the controllers marked with #[RequiresApiKey] with the X-API-Key header.
 *
 * One shared secret for one role needs no users, firewalls or voters, hence no symfony/security.
 */
#[AsEventListener(event: KernelEvents::CONTROLLER)]
final readonly class ApiKeyListener
{
    public const string HEADER = 'X-API-Key';

    public function __construct(
        #[Autowire(env: 'MAINTENANCE_API_KEY')]
        private string $apiKey,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        if ([] === $event->getAttributes(RequiresApiKey::class)) {
            return;
        }

        $given = $event->getRequest()->headers->get(self::HEADER);

        // An empty configured key fails closed; hash_equals keeps the comparison constant-time.
        if ('' === $this->apiKey || null === $given || !hash_equals($this->apiKey, $given)) {
            throw new UnauthorizedHttpException('ApiKey', 'A valid API key is required.');
        }
    }
}
