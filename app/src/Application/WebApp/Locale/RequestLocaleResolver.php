<?php

declare(strict_types=1);

namespace App\Application\WebApp\Locale;

/**
 * Выбор locale HTTP-запроса: чистая логика приоритетов без Symfony.
 */
final class RequestLocaleResolver
{
    /**
     * @param list<string> $supportedLocales
     */
    public function resolveForBrowser(
        ?string $sessionLocale,
        ?string $cookieLocale,
        ?string $routeLocale,
        ?string $acceptLanguageLocale,
        string $defaultLocale,
        array $supportedLocales,
    ): string {
        foreach ([$sessionLocale, $cookieLocale, $routeLocale, $acceptLanguageLocale] as $candidate) {
            $normalized = $this->normalize($candidate, $supportedLocales);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return $this->normalize($defaultLocale, $supportedLocales) ?? $supportedLocales[0];
    }

    /**
     * @param list<string> $supportedLocales
     */
    public function resolveForApi(
        ?string $acceptLanguageLocale,
        string $defaultLocale,
        array $supportedLocales,
    ): string {
        $normalized = $this->normalize($acceptLanguageLocale, $supportedLocales);
        if ($normalized !== null) {
            return $normalized;
        }

        return $this->normalize($defaultLocale, $supportedLocales) ?? $supportedLocales[0];
    }

    /**
     * @param list<string> $supportedLocales
     */
    private function normalize(?string $locale, array $supportedLocales): ?string
    {
        if ($locale === null || $locale === '') {
            return null;
        }

        $locale = strtolower($locale);

        return in_array($locale, $supportedLocales, true) ? $locale : null;
    }
}
