<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Page\Http\Controller;

use App\Application\Auth\ClientAuthFeature;
use App\Application\Auth\CompletePasswordResetHandler;
use App\Application\Auth\DTO\CompletePasswordResetCommand;
use App\Application\Auth\DTO\RequestPasswordResetCommand;
use App\Application\Auth\Enum\ContactType;
use App\Application\Auth\RequestPasswordResetHandler;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use App\Infrastructure\WebApp\Page\Template\WebPageViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Guest auth клиентской зоны: вход, восстановление пароля, 2FA (задел).
 *
 * Пока DOCPART_CLIENT_AUTH_SYMFONY_ENABLED=0 — UI-заготовки + ссылки на legacy.
 * См. doc/AUTH_MODULE.md § Client-зона (задел).
 */
final class ClientAuthController extends AbstractController
{
    public function __construct(
        private WebPageViewRenderer $webPageViewRenderer,
        private ClientAuthFeature $clientAuthFeature,
        private string $legacyLoginPath,
        private string $legacyForgotPasswordPath,
    ) {}

    /** Вход в клиентскую зону. */
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->renderAuthPage('auth/auth-sign-in.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    /** Запрос восстановления пароля в клиентской зоне. */
    public function forgotPassword(
        Request $request,
        RequestPasswordResetHandler $requestPasswordResetHandler,
        TranslatorInterface $translator,
    ): Response {
        $contact = trim((string) $request->request->get('contact', ''));

        if ($request->isMethod('POST')) {
            if (!$this->clientAuthFeature->isSymfonyEnabled()) {
                $this->addFoundationNotActiveFlash($translator);
            } else {
                $result = $requestPasswordResetHandler->handle(new RequestPasswordResetCommand(
                    WebPageArea::CLIENT,
                    $contact,
                ));

                $this->addFlash(
                    $result->flashType,
                    $translator->trans($result->flashMessageKey, $result->flashMessageParams),
                );

                if ($result->redirectRoute !== null) {
                    return $this->redirectToRoute($result->redirectRoute, $result->redirectRouteParams);
                }

                $contact = $result->contact;
            }
        }

        return $this->renderAuthPage('auth/auth-forgot-password.html.twig', [
            'contact' => $contact,
        ]);
    }

    /** Установка нового пароля после сброса в клиентской зоне. */
    public function resetPassword(
        Request $request,
        CompletePasswordResetHandler $completePasswordResetHandler,
        TranslatorInterface $translator,
    ): Response {
        $type = (string) ($request->request->get('type') ?? $request->query->get('type') ?? 'email');
        $contact = (string) ($request->request->get('contact') ?? $request->query->get('contact') ?? '');
        $code = (string) ($request->request->get('code') ?? $request->query->get('code') ?? '');

        if ($request->isMethod('POST')) {
            if (!$this->clientAuthFeature->isSymfonyEnabled()) {
                $this->addFoundationNotActiveFlash($translator);
            } else {
                $contactType = ContactType::tryFrom($type) ?? ContactType::EMAIL;

                $result = $completePasswordResetHandler->handle(new CompletePasswordResetCommand(
                    WebPageArea::CLIENT,
                    $contactType,
                    $contact,
                    $code,
                    (string) $request->request->get('password', ''),
                    (string) $request->request->get('password_confirm', ''),
                ));

                $this->addFlash(
                    $result->flashType,
                    $translator->trans($result->flashMessageKey, $result->flashMessageParams),
                );

                if ($result->redirectRoute !== null) {
                    return $this->redirectToRoute($result->redirectRoute);
                }

                $type = $result->contactType->value;
                $contact = $result->contact;
                $code = $result->code;
            }
        }

        return $this->renderAuthPage('auth/auth-reset-password.html.twig', [
            'type' => $type,
            'contact' => $contact,
            'code' => $code,
        ]);
    }

    /** Заготовка: ввод кода двухфакторной аутентификации. */
    public function twoFactor(): Response
    {
        return $this->renderAuthPage('auth/auth-two-factor.html.twig');
    }

    /** Заготовка: повторная отправка кода 2FA. */
    public function twoFactorResend(TranslatorInterface $translator): Response
    {
        if (!$this->clientAuthFeature->isSymfonyEnabled()) {
            $this->addFoundationNotActiveFlash($translator);
        }

        return $this->redirectToRoute('page_client_two_factor');
    }

    /**
     * @param array<string, mixed> $params
     */
    private function renderAuthPage(string $relativePath, array $params = []): Response
    {
        return $this->webPageViewRenderer->render(
            WebPageArea::CLIENT,
            $relativePath,
            array_merge($this->foundationViewParams(), $params),
        );
    }

    /** @return array<string, mixed> */
    private function foundationViewParams(): array
    {
        return [
            'client_auth_active' => $this->clientAuthFeature->isSymfonyEnabled(),
            'legacy_login_url' => $this->legacyLoginPath,
            'legacy_forgot_password_url' => $this->legacyForgotPasswordPath,
        ];
    }

    private function addFoundationNotActiveFlash(TranslatorInterface $translator): void
    {
        $this->addFlash(
            'warning',
            $translator->trans('client.auth.foundation.not_active'),
        );
    }
}
