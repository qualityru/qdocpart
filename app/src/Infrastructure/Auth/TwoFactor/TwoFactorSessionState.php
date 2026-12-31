<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;
use App\Application\Auth\TwoFactor\TwoFactorSessionStateInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Symfony session attributes для состояния 2FA (контракт doc/2FA.md).
 */
final class TwoFactorSessionState implements TwoFactorSessionStateInterface
{
    public function __construct(
        private RequestStack $requestStack,
    ) {}

    public function isVerified(WebPageArea $area): bool
    {
        $value = $this->getSession()?->get($this->key($area, '2faVerified'));

        return $value === true || $value === 1 || $value === '1';
    }

    public function setVerified(WebPageArea $area, bool $verified): void
    {
        $this->getSession()?->set($this->key($area, '2faVerified'), $verified);
    }

    public function getLoginContactType(WebPageArea $area): ?ContactType
    {
        $value = $this->getSession()?->get($this->key($area, 'LoginContactType'));
        if (!is_string($value) || $value === '') {
            return null;
        }

        return ContactType::tryFrom($value);
    }

    public function setLoginContactType(WebPageArea $area, ContactType $contactType): void
    {
        $this->getSession()?->set($this->key($area, 'LoginContactType'), $contactType->value);
    }

    public function getMethod(WebPageArea $area): ?string
    {
        $value = $this->getSession()?->get($this->key($area, '2faMethod'));

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function setMethod(WebPageArea $area, string $method): void
    {
        $this->getSession()?->set($this->key($area, '2faMethod'), $method);
    }

    public function getCodeHash(WebPageArea $area): ?string
    {
        $value = $this->getSession()?->get($this->key($area, '2faCodeHash'));

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function setCodeHash(WebPageArea $area, string $hash): void
    {
        $this->getSession()?->set($this->key($area, '2faCodeHash'), $hash);
    }

    public function getCodeTime(WebPageArea $area): ?int
    {
        $value = $this->getSession()?->get($this->key($area, '2faCodeTime'));

        return is_int($value) ? $value : (is_numeric($value) ? (int) $value : null);
    }

    public function setCodeTime(WebPageArea $area, int $time): void
    {
        $this->getSession()?->set($this->key($area, '2faCodeTime'), $time);
    }

    public function getAttempts(WebPageArea $area): int
    {
        $value = $this->getSession()?->get($this->key($area, '2faAttempts'));

        return is_int($value) ? $value : (is_numeric($value) ? (int) $value : 0);
    }

    public function setAttempts(WebPageArea $area, int $attempts): void
    {
        $this->getSession()?->set($this->key($area, '2faAttempts'), $attempts);
    }

    public function incrementAttempts(WebPageArea $area): int
    {
        $attempts = $this->getAttempts($area) + 1;
        $this->setAttempts($area, $attempts);

        return $attempts;
    }

    public function getSendLockExpired(WebPageArea $area): int
    {
        $value = $this->getSession()?->get($this->key($area, '2faSendLockExpired'));

        return is_int($value) ? $value : (is_numeric($value) ? (int) $value : 0);
    }

    public function setSendLockExpired(WebPageArea $area, int $timestamp): void
    {
        $this->getSession()?->set($this->key($area, '2faSendLockExpired'), $timestamp);
    }

    public function clearOtpState(WebPageArea $area): void
    {
        $session = $this->getSession();
        if ($session === null) {
            return;
        }

        foreach (['2faMethod', '2faCodeHash', '2faCodeTime', '2faAttempts', '2faSendLockExpired'] as $suffix) {
            $session->remove($this->key($area, $suffix));
        }
    }

    public function getPostAuthRedirectPath(WebPageArea $area): ?string
    {
        $value = $this->getSession()?->get($this->key($area, 'PostAuthRedirect'));

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function setPostAuthRedirectPath(WebPageArea $area, string $path): void
    {
        $this->getSession()?->set($this->key($area, 'PostAuthRedirect'), $path);
    }

    public function takePostAuthRedirectPath(WebPageArea $area): ?string
    {
        $path = $this->getPostAuthRedirectPath($area);
        if ($path === null) {
            return null;
        }

        $this->getSession()?->remove($this->key($area, 'PostAuthRedirect'));

        return $path;
    }

    public function clearAll(WebPageArea $area): void
    {
        $session = $this->getSession();
        if ($session === null) {
            return;
        }

        foreach ([
            '2faVerified',
            'LoginContactType',
            'PostAuthRedirect',
            '2faMethod',
            '2faCodeHash',
            '2faCodeTime',
            '2faAttempts',
            '2faSendLockExpired',
        ] as $suffix) {
            $session->remove($this->key($area, $suffix));
        }
    }

    private function key(WebPageArea $area, string $suffix): string
    {
        $prefix = match ($area) {
            WebPageArea::ADMIN => 'symfonyAdmin',
            WebPageArea::CLIENT => 'symfonyClient',
        };

        return $prefix.$suffix;
    }

    private function getSession(): ?SessionInterface
    {
        return $this->requestStack->getSession();
    }
}
