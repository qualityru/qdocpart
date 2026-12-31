<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\Http;

use App\Application\Auth\TwoFactor\TwoFactorRequirementResolver;
use App\Application\Auth\TwoFactor\TwoFactorSessionStateInterface;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use App\Infrastructure\User\Security\UserSecurityAdapter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Сессии до внедрения 2FA: выставляет verified=true, если policy OFF.
 */
final class TwoFactorLegacySessionCompatSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,
        private TwoFactorRequirementResolver $requirementResolver,
        private TwoFactorSessionStateInterface $sessionState,
        private WebPageAreaResolverInterface $webPageAreaResolver,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 7],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$this->webPageAreaResolver->isAdminPath($request->getPathInfo())) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof UserSecurityAdapter) {
            return;
        }

        $area = WebPageArea::ADMIN;
        if ($this->sessionState->isVerified($area)) {
            return;
        }

        if (!$this->requirementResolver->isRequired($area, $user->getDomainUser())) {
            $this->sessionState->setVerified($area, true);
        }
    }
}
