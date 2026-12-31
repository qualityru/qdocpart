<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\Http;

use App\Application\Auth\TwoFactor\TwoFactorSessionStateInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * Сброс ключей 2FA в session при logout admin/client firewall.
 */
final class TwoFactorLogoutSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private TwoFactorSessionStateInterface $sessionState,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            LogoutEvent::class => 'onLogout',
        ];
    }

    public function onLogout(LogoutEvent $event): void
    {
        $firewall = $event->getToken()?->getFirewallName();

        match ($firewall) {
            'admin' => $this->sessionState->clearAll(WebPageArea::ADMIN),
            'client' => $this->sessionState->clearAll(WebPageArea::CLIENT),
            default => null,
        };
    }
}
