<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Page\Http;

use App\Domain\WebApp\Page\DTO\WebPageRedirect;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Преобразует доменный WebPageRedirect в RedirectResponse: генерация URL маршрута
 * и перевод messageKey flash-сообщений (перевод - только на границе HTTP).
 * Аналог WebPageViewRenderer для read-ветки и JsonResponder для endpoint.
 */
final class WebPageRedirectResponder
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private TranslatorInterface $translator,
        private RequestStack $requestStack,
    ) {}

    public function toResponse(WebPageRedirect $redirect): RedirectResponse
    {
        $this->addFlashMessages($redirect);

        return new RedirectResponse($this->urlGenerator->generate(
            $redirect->getRouteName(),
            $redirect->getRouteParams(),
        ));
    }

    private function addFlashMessages(WebPageRedirect $redirect): void
    {
        $flashMessages = $redirect->getFlashMessages();
        if ($flashMessages === []) {
            return;
        }

        $request = $this->requestStack->getMainRequest();
        if ($request === null || !$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        if (!$session instanceof FlashBagAwareSessionInterface) {
            return;
        }

        foreach ($flashMessages as $flashMessage) {
            $session->getFlashBag()->add(
                $flashMessage->getType()->value,
                $this->translator->trans($flashMessage->getMessageKey(), $flashMessage->getMessageParams()),
            );
        }
    }
}
