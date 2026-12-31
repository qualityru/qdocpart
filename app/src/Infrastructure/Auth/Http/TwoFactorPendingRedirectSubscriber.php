<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\Http;

use App\Application\Auth\TwoFactor\TwoFactorAreaContext;
use App\Application\Auth\TwoFactor\TwoFactorSessionStateInterface;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Пользователь с ROLE_2FA_PENDING → redirect на /two-factor (не на login).
 */
final class TwoFactorPendingRedirectSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,
        private TwoFactorSessionStateInterface $sessionState,
        private UrlGeneratorInterface $urlGenerator,
        private WebPageAreaResolverInterface $webPageAreaResolver,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 6],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (!$this->security->isGranted('ROLE_2FA_PENDING')) {
            return;
        }

        if ($this->security->isGranted('ROLE_ADMIN')) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        $area = $this->webPageAreaResolver->resolveFromPath($path);
        if ($this->sessionState->isVerified($area)) {
            return;
        }

        if ($this->isAllowedPath($path)) {
            return;
        }

        $event->setResponse(new RedirectResponse(
            $this->urlGenerator->generate(TwoFactorAreaContext::twoFactorRoute($area)),
        ));
    }

    private function isAllowedPath(string $pathInfo): bool
    {
        $adminPrefix = $this->webPageAreaResolver->adminPathPrefix();
        if ($adminPrefix !== '') {
            if (str_starts_with($pathInfo, $adminPrefix.'/two-factor')
                || $pathInfo === $adminPrefix.'/login'
                || $pathInfo === $adminPrefix.'/logout') {
                return true;
            }
        }

        if (str_starts_with($pathInfo, '/two-factor')
            || $pathInfo === '/login'
            || $pathInfo === '/logout') {
            return true;
        }

        return false;
    }
}
