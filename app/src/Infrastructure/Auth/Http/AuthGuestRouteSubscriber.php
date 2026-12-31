<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\Http;

use App\Application\Auth\TwoFactor\TwoFactorAreaContext;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Guest-only auth-маршруты: redirect, если пользователь уже аутентифицирован в firewall текущей зоны.
 *
 * Маршрут помечается defaults: `_auth_guest_only: true`.
 * Опционально: `_auth_guest_redirect: page_admin_root` (иначе admin → page_admin_root, client → page_client_root).
 */
final class AuthGuestRouteSubscriber implements EventSubscriberInterface
{
    public const ROUTE_DEFAULT_GUEST_ONLY = '_auth_guest_only';
    public const ROUTE_DEFAULT_REDIRECT = '_auth_guest_redirect';

    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
        private WebPageAreaResolverInterface $webPageAreaResolver,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            // После FirewallListener (8): нужен Token текущего firewall (admin_context / main_site_context).
            KernelEvents::REQUEST => ['onKernelRequest', 6],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if ($request->attributes->get(self::ROUTE_DEFAULT_GUEST_ONLY) !== true) {
            return;
        }

        if ($this->security->getUser() === null) {
            return;
        }

        if ($this->security->isGranted('ROLE_2FA_PENDING') && !$this->security->isGranted('ROLE_ADMIN')) {
            $event->setResponse(new RedirectResponse(
                $this->urlGenerator->generate(TwoFactorAreaContext::twoFactorRoute(
                    $this->webPageAreaResolver->resolveFromPath($request->getPathInfo()),
                )),
            ));

            return;
        }

        $redirectRoute = $request->attributes->get(self::ROUTE_DEFAULT_REDIRECT);
        if (!is_string($redirectRoute) || $redirectRoute === '') {
            $redirectRoute = $this->resolveDefaultRedirectRoute($request->getPathInfo());
        }

        $event->setResponse(new RedirectResponse(
            $this->urlGenerator->generate($redirectRoute),
        ));
    }

    /** Redirect по префиксу URL: admin firewall vs client firewall. */
    private function resolveDefaultRedirectRoute(string $pathInfo): string
    {
        if ($this->webPageAreaResolver->resolveFromPath($pathInfo) === WebPageArea::ADMIN) {
            return 'page_admin_root';
        }

        return 'page_client_root';
    }
}
