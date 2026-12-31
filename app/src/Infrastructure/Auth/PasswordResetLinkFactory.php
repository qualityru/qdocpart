<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Auth\PasswordResetAreaContext;
use App\Application\Auth\PasswordResetLinkFactoryInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Формирует HTML-ссылку forgot_password_code_href для письма восстановления пароля.
 */
final class PasswordResetLinkFactory implements PasswordResetLinkFactoryInterface
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private TranslatorInterface $translator,
        private string $domainPath,
    ) {}

    public function buildEmailResetHref(WebPageArea $area, string $code, string $contact): string
    {
        $url = match ($area) {
            WebPageArea::ADMIN => $this->buildAdminResetUrl($code, $contact),
            WebPageArea::CLIENT => $this->buildClientResetUrl($code, $contact),
        };

        $linkText = $this->translator->trans(PasswordResetAreaContext::messageKey($area, 'notification.reset_link_anchor'));

        return sprintf(
            '<a target="_blank" href="%s">%s</a>',
            htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            htmlspecialchars($linkText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        );
    }

    private function buildAdminResetUrl(string $code, string $contact): string
    {
        $path = $this->urlGenerator->generate('page_admin_reset_password', [
            'code' => $code,
            'type' => 'email',
            'contact' => $contact,
        ]);

        return rtrim($this->domainPath, '/') . $path;
    }

    private function buildClientResetUrl(string $code, string $contact): string
    {
        $path = $this->urlGenerator->generate('page_client_reset_password', [
            'code' => $code,
            'type' => 'email',
            'contact' => $contact,
        ]);

        return rtrim($this->domainPath, '/') . $path;
    }
}
