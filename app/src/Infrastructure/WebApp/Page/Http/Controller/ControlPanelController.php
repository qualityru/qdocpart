<?php

namespace App\Infrastructure\WebApp\Page\Http\Controller;

use App\Application\Auth\CompletePasswordResetHandler;
use App\Application\Auth\DTO\CompletePasswordResetCommand;
use App\Application\Auth\DTO\RequestPasswordResetCommand;
use App\Application\Auth\Enum\ContactType;
use App\Application\Auth\RequestPasswordResetHandler;
use App\Application\Auth\TwoFactor\DTO\InitiateTwoFactorCommand;
use App\Application\Auth\TwoFactor\DTO\VerifyTwoFactorCommand;
use App\Application\Auth\TwoFactor\InitiateTwoFactorHandler;
use App\Application\Auth\TwoFactor\ResendTwoFactorHandler;
use App\Application\Auth\TwoFactor\VerifyTwoFactorHandler;
use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use App\Infrastructure\Auth\TwoFactor\PostAuthRedirectPathCapturer;
use App\Infrastructure\User\Security\UserSecurityAdapter;
use App\Infrastructure\User\Security\AuthenticatedUserTokenRefresher;
use App\Infrastructure\WebApp\Page\Http\WebPageRedirectResponder;
use App\Infrastructure\WebApp\Page\Template\WebPageViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Contracts\Translation\TranslatorInterface;

//Класс котроллера для панели управления

class ControlPanelController extends AbstractController
{
    public function __construct(
        private WebPageViewRenderer $webPageViewRenderer,
        private WebPageRedirectResponder $webPageRedirectResponder,
    ) {}

    //Главная страница ПУ
    public function controlPanelMainPage(WebPage $webPage): Response
    {
        return $this->webPageViewRenderer->renderWebPage($webPage, 'index.html.twig');
    }

    //Настройка прав для системных разделов
    public function systemAccess(WebPage $webPage): Response
    {
        //POST обработан билдером страницы: WebPage содержит только данные редиректа (PRG)
        $redirect = $webPage->getRedirect();
        if ($redirect !== null) {
            return $this->webPageRedirectResponder->toResponse($redirect);
        }

        return $this->webPageViewRenderer->renderWebPage($webPage, 'system_access.html.twig');
    }

    //Главная страница ПУ (НА ЭТАПЕ ОТРАБОТКИ РЕСУРСОВ)
    public function controlPanelMainPage_Test(WebPage $webPage): Response
    {
        return $this->webPageViewRenderer->renderWebPage($webPage, 'index.html.twig');
    }

    //Аутентификация в ПУ
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->webPageViewRenderer->render(WebPageArea::ADMIN, 'auth/auth-sign-in.html.twig', [
            'controller_name' => 'LoginController',
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    /** Запрос восстановления пароля в админ-зоне. */
    public function forgotPassword(
        Request $request,
        RequestPasswordResetHandler $requestPasswordResetHandler,
        TranslatorInterface $translator,
    ): Response {
        $contact = trim((string) $request->request->get('contact', ''));

        if ($request->isMethod('POST')) {
            $result = $requestPasswordResetHandler->handle(new RequestPasswordResetCommand(
                WebPageArea::ADMIN,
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

        return $this->webPageViewRenderer->render(WebPageArea::ADMIN, 'auth/auth-forgot-password.html.twig', [
            'contact' => $contact,
        ]);
    }

    /** Установка нового пароля после сброса в админ-зоне. */
    public function resetPassword(
        Request $request,
        CompletePasswordResetHandler $completePasswordResetHandler,
        TranslatorInterface $translator,
    ): Response {
        $type = (string) ($request->request->get('type') ?? $request->query->get('type') ?? 'email');
        $contact = (string) ($request->request->get('contact') ?? $request->query->get('contact') ?? '');
        $code = (string) ($request->request->get('code') ?? $request->query->get('code') ?? '');

        if ($request->isMethod('POST')) {
            $contactType = ContactType::tryFrom($type) ?? ContactType::EMAIL;

            $result = $completePasswordResetHandler->handle(new CompletePasswordResetCommand(
                WebPageArea::ADMIN,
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

        return $this->webPageViewRenderer->render(WebPageArea::ADMIN, 'auth/auth-reset-password.html.twig', [
            'type' => $type,
            'contact' => $contact,
            'code' => $code,
        ]);
    }

    /** Ввод кода двухфакторной аутентификации в админ-зоне. */
    public function twoFactor(
        Request $request,
        InitiateTwoFactorHandler $initiateTwoFactorHandler,
        VerifyTwoFactorHandler $verifyTwoFactorHandler,
        AuthenticatedUserTokenRefresher $tokenRefresher,
        PostAuthRedirectPathCapturer $postAuthRedirectPathCapturer,
        Security $security,
        TranslatorInterface $translator,
    ): Response {
        if (!$this->isGranted('ROLE_2FA_PENDING') && $this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('page_admin_root');
        }

        if (!$this->isGranted('ROLE_2FA_PENDING')) {
            return $this->redirectToRoute('page_admin_login');
        }

        $area = WebPageArea::ADMIN;
        $postAuthRedirectPathCapturer->captureFromRequest($request, $area);
        $code = '';
        $twoFactorHint = '';

        if ($request->isMethod('POST')) {
            $result = $verifyTwoFactorHandler->handle(new VerifyTwoFactorCommand(
                $area,
                (string) $request->request->get('code', ''),
            ));

            if ($result->logoutRequired) {
                $security->logout(false);
            }

            $this->addFlash(
                $result->flashType,
                $translator->trans($result->flashMessageKey, $result->flashMessageParams),
            );

            if ($result->verified) {
                $user = $this->getUser();
                if ($user instanceof UserSecurityAdapter) {
                    $tokenRefresher->refresh($user, 'admin');
                }
            }

            if ($result->redirectPath !== null) {
                return $this->redirect($result->redirectPath);
            }

            if ($result->redirectRoute !== null) {
                return $this->redirectToRoute($result->redirectRoute);
            }

            $code = $result->code;
        } else {
            $initResult = $initiateTwoFactorHandler->handle(new InitiateTwoFactorCommand(
                $area,
                onlyIfCodeMissing: true,
            ));
            $twoFactorHint = $initResult->hintMessageKey ?? '';
            if ($initResult->flashMessageKey !== '') {
                $this->addFlash(
                    $initResult->flashType,
                    $translator->trans($initResult->flashMessageKey, $initResult->flashMessageParams),
                );
            }
        }

        return $this->webPageViewRenderer->render(WebPageArea::ADMIN, 'auth/auth-two-factor.html.twig', [
            'code' => $code,
            'two_factor_hint' => $twoFactorHint,
        ]);
    }

    /** Повторная отправка кода 2FA в админ-зоне. */
    public function twoFactorResend(
        ResendTwoFactorHandler $resendTwoFactorHandler,
        TranslatorInterface $translator,
    ): Response {
        $result = $resendTwoFactorHandler->handle(new InitiateTwoFactorCommand(WebPageArea::ADMIN));

        $this->addFlash(
            $result->flashType,
            $translator->trans($result->flashMessageKey, $result->flashMessageParams),
        );

        return $this->redirectToRoute('page_admin_two_factor');
    }
}
