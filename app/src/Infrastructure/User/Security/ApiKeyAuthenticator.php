<?php

declare(strict_types=1);

namespace App\Infrastructure\User\Security;

use App\Application\User\Security\AdminPanelAccessCheckerInterface;
use App\Application\WebApp\Api\RateLimit\ApiKeyRateLimitAttributes;
use App\Domain\User\Repository\ApiKeyRepositoryInterface;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\Exception\UserNotFoundException;
use App\Infrastructure\WebApp\Endpoint\Http\Security\EndpointAuthenticationEntryPoint;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Stateless API: Authorization Bearer → hash → api_keys → IP → UserSecurityAdapter в Token.
 */
final class ApiKeyAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private ApiKeyRepositoryInterface $apiKeyRepository,
        private UserRepositoryInterface $userRepository,
        private AdminPanelAccessCheckerInterface $adminPanelAccessChecker,
        private EndpointAuthenticationEntryPoint $authenticationEntryPoint,
    ) {}

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('Authorization');
    }

    public function authenticate(Request $request): Passport
    {
        $plainKey = $this->extractBearerToken($request);
        if ($plainKey === null) {
            throw new BadCredentialsException('Invalid API key.');
        }

        $apiKey = $this->apiKeyRepository->findActiveByKeyHash(hash('sha256', $plainKey));
        if ($apiKey === null) {
            throw new BadCredentialsException('Invalid API key.');
        }

        if (!$this->isClientIpAllowed($apiKey->getIp(), $request->getClientIp())) {
            throw new BadCredentialsException('Invalid API key.');
        }

        $request->attributes->set(ApiKeyRateLimitAttributes::API_KEY_ID, $apiKey->getId());
        $this->setRateLimitAttributeIfConfigured(
            $request,
            ApiKeyRateLimitAttributes::RATE_LIMIT_PER_MINUTE,
            $apiKey->getRateLimitPerMinute(),
        );
        $this->setRateLimitAttributeIfConfigured(
            $request,
            ApiKeyRateLimitAttributes::RATE_LIMIT_PER_HOUR,
            $apiKey->getRateLimitPerHour(),
        );
        $this->setRateLimitAttributeIfConfigured(
            $request,
            ApiKeyRateLimitAttributes::RATE_LIMIT_PER_DAY,
            $apiKey->getRateLimitPerDay(),
        );
        $this->setRateLimitAttributeIfConfigured(
            $request,
            ApiKeyRateLimitAttributes::RATE_LIMIT_PER_MONTH,
            $apiKey->getRateLimitPerMonth(),
        );

        $userId = $apiKey->getUserId();

        return new SelfValidatingPassport(
            new UserBadge(
                (string) $userId,
                fn (string $identifier): UserSecurityAdapter => $this->loadUserAdapter((int) $identifier),
            ),
        );
    }

    public function onAuthenticationSuccess(Request $request, $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return $this->authenticationEntryPoint->start($request, $exception);
    }

    private function setRateLimitAttributeIfConfigured(Request $request, string $attribute, ?int $value): void
    {
        if ($value !== null) {
            $request->attributes->set($attribute, $value);
        }
    }

    private function extractBearerToken(Request $request): ?string
    {
        $authorization = $request->headers->get('Authorization');
        if (!is_string($authorization) || !str_starts_with($authorization, 'Bearer ')) {
            return null;
        }

        $token = trim(substr($authorization, 7));

        return $token !== '' ? $token : null;
    }

    private function isClientIpAllowed(?string $allowedIp, ?string $clientIp): bool
    {
        if ($allowedIp === null || $allowedIp === '') {
            return true;
        }

        if ($clientIp === null || $clientIp === '') {
            return false;
        }

        return IpUtils::checkIp($clientIp, $allowedIp);
    }

    private function loadUserAdapter(int $userId): UserSecurityAdapter
    {
        try {
            $user = $this->userRepository->findById($userId);
        } catch (UserNotFoundException) {
            throw new BadCredentialsException('Invalid API key.');
        }

        if (!$user->isUnlocked()) {
            throw new BadCredentialsException('Invalid API key.');
        }

        if (!$user->isEmailConfirmed() && !$user->isPhoneConfirmed()) {
            throw new BadCredentialsException('Invalid API key.');
        }

        return new UserSecurityAdapter(
            $user,
            $this->adminPanelAccessChecker->hasAccess($user->getGroupIds()),
        );
    }
}
