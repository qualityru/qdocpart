<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Endpoint\Http;

use App\Application\WebApp\Locale\RequestLocaleResolver;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\LocaleAwareInterface;

/**
 * Locale endpoint-запросов: AJAX — сессия/cookie/URL/Accept-Language; API — Accept-Language.
 */
final class EndpointRequestLocaleSubscriber implements EventSubscriberInterface
{
    /** @var list<string> */
    private const SUPPORTED_LOCALES = ['ru', 'en'];

    private const SESSION_LOCALE_KEY = '_locale';

    public function __construct(
        private LocaleAwareInterface $translator,
        private RequestLocaleResolver $requestLocaleResolver,
        private string $defaultLocale,
        private string $localeCookieName,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 20],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $routeType = $request->attributes->get('_route_type');

        $locale = match ($routeType) {
            'ajax' => $this->resolveBrowserLocale($request),
            'api' => $this->requestLocaleResolver->resolveForApi(
                $request->getPreferredLanguage(self::SUPPORTED_LOCALES),
                $this->defaultLocale,
                self::SUPPORTED_LOCALES,
            ),
            default => null,
        };

        if ($locale === null) {
            return;
        }

        $request->setLocale($locale);
        $this->translator->setLocale($locale);
    }

    private function resolveBrowserLocale(Request $request): string
    {
        $sessionLocale = null;
        if ($request->hasSession()) {
            $value = $request->getSession()->get(self::SESSION_LOCALE_KEY);
            $sessionLocale = is_string($value) ? $value : null;
        }

        $cookieValue = $request->cookies->get($this->localeCookieName);
        $cookieLocale = is_string($cookieValue) ? $cookieValue : null;

        $routeLocale = $request->attributes->get('_locale');
        $routeLocale = is_string($routeLocale) ? $routeLocale : null;

        return $this->requestLocaleResolver->resolveForBrowser(
            $sessionLocale,
            $cookieLocale,
            $routeLocale,
            $request->getPreferredLanguage(self::SUPPORTED_LOCALES),
            $this->defaultLocale,
            self::SUPPORTED_LOCALES,
        );
    }
}
