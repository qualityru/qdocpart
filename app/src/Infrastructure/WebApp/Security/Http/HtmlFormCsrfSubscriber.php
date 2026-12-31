<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Security\Http;

use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Application\WebApp\Security\HtmlFormCsrfTokens;
use App\Infrastructure\WebApp\Endpoint\Http\EndpointRequestClassifier;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * CSRF для mutating HTML POST-форм: raw Twig с полем _token (token id submit).
 * API, AJAX, login/logout и dev/static — вне scope (см. doc/CSRF_AND_FORMS.md).
 */
final class HtmlFormCsrfSubscriber implements EventSubscriberInterface
{
    /** @var list<string> */
    private array $securityAuthPaths;

    public function __construct(
        private CsrfTokenManagerInterface $csrfTokenManager,
        private EndpointRequestClassifier $endpointRequestClassifier,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urlGenerator,
        WebPageAreaResolverInterface $webPageAreaResolver,
    ) {
        $adminPrefix = $webPageAreaResolver->adminPathPrefix();

        $this->securityAuthPaths = [
            '/login',
            '/logout',
        ];

        if ($adminPrefix !== '') {
            $this->securityAuthPaths[] = $adminPrefix.'/login';
            $this->securityAuthPaths[] = $adminPrefix.'/logout';
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // После RouterListener (32): нужен _route для redirect.
            KernelEvents::REQUEST => ['onKernelRequest', 16],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->isMethod('POST')) {
            return;
        }

        if ($this->shouldSkip($request)) {
            return;
        }

        $tokenValue = (string) $request->request->get(HtmlFormCsrfTokens::SUBMIT_FIELD_NAME, '');
        $token = new CsrfToken(HtmlFormCsrfTokens::SUBMIT_TOKEN_ID, $tokenValue);

        if ($this->csrfTokenManager->isTokenValid($token)) {
            return;
        }

        $event->setResponse($this->createInvalidCsrfResponse($request));
    }

    private function shouldSkip(Request $request): bool
    {
        if ($this->endpointRequestClassifier->isEndpointRequest($request)) {
            return true;
        }

        if ($request->attributes->get('_csrf') === false) {
            return true;
        }

        if ($this->isSecurityAuthPath($request)) {
            return true;
        }

        return $this->isDevOrStaticPath($request);
    }

    private function isSecurityAuthPath(Request $request): bool
    {
        $path = $request->getPathInfo();

        return in_array($path, $this->securityAuthPaths, true);
    }

    private function isDevOrStaticPath(Request $request): bool
    {
        $path = $request->getPathInfo();

        return preg_match('#^/(_profiler|_wdt|assets|build)(/|$)#', $path) === 1;
    }

    private function createInvalidCsrfResponse(Request $request): RedirectResponse
    {
        if ($request->hasSession()) {
            $request->getSession()->getFlashBag()->add(
                'danger',
                $this->translator->trans('form.error.csrf_invalid'),
            );
        }

        return new RedirectResponse($this->resolveRedirectUrl($request));
    }

    private function resolveRedirectUrl(Request $request): string
    {
        $referer = $request->headers->get('referer');
        if (is_string($referer) && str_starts_with($referer, $request->getSchemeAndHttpHost())) {
            return $referer;
        }

        $route = $request->attributes->get('_route');
        if (is_string($route) && $route !== '') {
            $params = $request->attributes->get('_route_params', []);
            if (!is_array($params)) {
                $params = [];
            }

            return $this->urlGenerator->generate($route, $params);
        }

        $path = $request->getPathInfo();

        return $path !== '' ? $path : '/';
    }
}
