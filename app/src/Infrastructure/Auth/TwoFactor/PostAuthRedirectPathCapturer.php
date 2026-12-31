<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\TwoFactor;

use App\Application\Auth\TwoFactor\TwoFactorSessionStateInterface;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use Symfony\Component\HttpFoundation\Request;

/**
 * Сохраняет безопасный deep link (legacy redirect / _target_path) до завершения 2FA.
 */
final class PostAuthRedirectPathCapturer
{
    public function __construct(
        private TwoFactorSessionStateInterface $sessionState,
        private WebPageAreaResolverInterface $webPageAreaResolver,
    ) {}

    public function captureFromRequest(Request $request, WebPageArea $area): void
    {
        if ($this->sessionState->getPostAuthRedirectPath($area) !== null) {
            return;
        }

        $session = $request->getSession();
        $targetPath = trim((string) $request->request->get('_target_path', ''));

        if ($targetPath === '') {
            $targetPath = trim((string) $request->query->get('redirect', ''));
        }

        if ($targetPath === '') {
            $firewallKey = match ($area) {
                WebPageArea::ADMIN => 'admin',
                WebPageArea::CLIENT => 'client',
            };
            $targetPath = trim((string) $session->get('_security.'.$firewallKey.'.target_path', ''));
        }

        if ($targetPath === '' || !$this->isSafePath($targetPath, $area)) {
            return;
        }

        $this->sessionState->setPostAuthRedirectPath($area, $targetPath);
    }

    private function isSafePath(string $path, WebPageArea $area): bool
    {
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return false;
        }

        if (str_contains($path, '://') || str_contains($path, '\\')) {
            return false;
        }

        return match ($area) {
            WebPageArea::ADMIN => $this->webPageAreaResolver->isAdminPath($path),
            WebPageArea::CLIENT => !$this->webPageAreaResolver->isAdminPath($path),
        };
    }
}
