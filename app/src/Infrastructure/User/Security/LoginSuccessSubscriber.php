<?php

declare(strict_types=1);

namespace App\Infrastructure\User\Security;

use App\Application\Auth\ContactTypeDetector;
use App\Application\Auth\Enum\ContactType;
use App\Application\Auth\TwoFactor\DTO\InitiateTwoFactorCommand;
use App\Application\Auth\TwoFactor\InitiateTwoFactorHandler;
use App\Application\Auth\TwoFactor\TwoFactorAreaContext;
use App\Application\Auth\TwoFactor\TwoFactorRequirementResolver;
use App\Application\Auth\TwoFactor\TwoFactorSessionStateInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use App\Infrastructure\Auth\TwoFactor\PostAuthRedirectPathCapturer;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * После успешного login: session keys для legacy, contact type, 2FA verified / redirect.
 */
final class LoginSuccessSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private TwoFactorRequirementResolver $twoFactorRequirementResolver,
        private TwoFactorSessionStateInterface $sessionState,
        private InitiateTwoFactorHandler $initiateTwoFactorHandler,
        private UrlGeneratorInterface $urlGenerator,
        private AuthenticatedUserTokenRefresher $tokenRefresher,
        private ContactTypeDetector $contactTypeDetector,
        private PostAuthRedirectPathCapturer $postAuthRedirectPathCapturer,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $authenticated = $event->getUser();
        if (!$authenticated instanceof UserSecurityAdapter) {
            return;
        }

        $user = $authenticated->getDomainUser();
        $request = $event->getRequest();
        $session = $request->getSession();
        $firewallName = $event->getFirewallName();

        $area = match ($firewallName) {
            'admin' => WebPageArea::ADMIN,
            'client' => WebPageArea::CLIENT,
            default => null,
        };

        if ($area === null) {
            return;
        }

        if ($area === WebPageArea::ADMIN) {
            $session->set('symfonyAdminUserId', $user->getId());
        } else {
            $session->set('symfonyClientUserId', $user->getId());
        }

        $contactType = $this->resolveLoginContactType($request, $authenticated);
        if ($contactType === null) {
            $contactType = ContactType::EMAIL;
        }
        $this->sessionState->setLoginContactType($area, $contactType);

        if ($this->sessionState->isVerified($area)) {
            $this->tokenRefresher->refresh($authenticated, $firewallName);

            return;
        }

        $twoFactorRequired = $this->twoFactorRequirementResolver->isRequired($area, $user);
        $skipTwoFactor = !$twoFactorRequired || $this->isRememberMeAuthentication($event);

        if ($skipTwoFactor) {
            $this->sessionState->setVerified($area, true);
            $this->sessionState->clearOtpState($area);
            $this->tokenRefresher->refresh($authenticated, $firewallName);

            return;
        }

        $this->sessionState->setVerified($area, false);
        $this->sessionState->clearOtpState($area);

        $this->initiateTwoFactorHandler->handle(new InitiateTwoFactorCommand($area));
        $this->tokenRefresher->refresh($authenticated, $firewallName);

        $this->postAuthRedirectPathCapturer->captureFromRequest($event->getRequest(), $area);

        $event->setResponse(new RedirectResponse(
            $this->urlGenerator->generate(TwoFactorAreaContext::twoFactorRoute($area)),
        ));
    }

    /** Канал входа — по тому, что пользователь ввёл в форме (_username), не по getUserIdentifier(). */
    private function resolveLoginContactType(
        Request $request,
        UserSecurityAdapter $user,
    ): ?ContactType {
        $loginInput = trim((string) $request->request->get('_username', ''));
        if ($loginInput !== '') {
            return $this->contactTypeDetector->detect($loginInput);
        }

        return $this->contactTypeDetector->detect($user->getUserIdentifier());
    }

    private function isRememberMeAuthentication(LoginSuccessEvent $event): bool
    {
        $request = $event->getRequest();

        // Только auto-login по cookie (без submit пароля). Badge при checkbox remember_me на form login — не skip 2FA.
        if ($request->request->has('_password')) {
            return false;
        }

        if ($request->cookies->has('ADMIN_REMEMBERME')) {
            return true;
        }

        if ($request->cookies->has('CLIENT_REMEMBERME')) {
            return true;
        }

        return false;
    }
}
