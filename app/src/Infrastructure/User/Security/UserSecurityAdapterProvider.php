<?php

declare(strict_types=1);

namespace App\Infrastructure\User\Security;

use App\Application\Auth\TwoFactor\TwoFactorRequirementResolver;
use App\Application\Auth\TwoFactor\TwoFactorSessionStateInterface;
use App\Application\Auth\TwoFactor\TwoFactorZoneConfig;
use App\Domain\Shared\ValueObject\Email;
use App\Domain\User\Entity\User;
use App\Domain\User\Exception\UserNotFoundException;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Application\User\Security\AdminPanelAccessCheckerInterface;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class UserSecurityAdapterProvider implements UserProviderInterface
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private AdminPanelAccessCheckerInterface $adminPanelAccessChecker,
        private TwoFactorRequirementResolver $twoFactorRequirementResolver,
        private TwoFactorSessionStateInterface $twoFactorSessionState,
        private TwoFactorZoneConfig $twoFactorZoneConfig,
        private RequestStack $requestStack,
        private WebPageAreaResolverInterface $webPageAreaResolver,
    ) {}

    public function loadUserByIdentifier(string $identifier): UserSecurityAdapter
    {
        try {
            $user = $this->findUser($identifier);
        } catch (UserNotFoundException $e) {
            throw new AuthenticationException('Неверный логин или пароль');
        }

        return $this->createAdapter($user);
    }

    public function refreshUser(UserInterface $user): UserSecurityAdapter
    {
        if (!$user instanceof UserSecurityAdapter) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', get_class($user)));
        }

        // Сначала обновляем пользователя (из БД)
        $domainUser = $this->userRepository->findById(
            $user->getDomainUser()->getId()
        );

        if (!$domainUser->isUnlocked()) {
            throw new CustomUserMessageAccountStatusException('Пользователь заблокирован');
        }

        if (!$domainUser->isEmailConfirmed() && !$domainUser->isPhoneConfirmed()) {
            throw new CustomUserMessageAccountStatusException('Контактные данные не подтверждены');
        }

        return $this->createAdapter($domainUser);
    }

    public function supportsClass(string $class): bool
    {
        return $class === UserSecurityAdapter::class;
    }

    private function findUser(string $identifier): User
    {
        // определяем email или телефон
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {

            $user = $this->userRepository->findByEmail(new Email($identifier));
            if (!$user->isEmailConfirmed()) {
                throw new CustomUserMessageAccountStatusException('E-mail не подтвержден');
            }

            return $user;
        }

        $user = $this->userRepository->findByPhone($identifier);
        if (!$user->isPhoneConfirmed()) {
            throw new CustomUserMessageAccountStatusException('Телефон не подтвержден');
        }

        return $user;
    }

    private function createAdapter(User $user): UserSecurityAdapter
    {
        $hasAdminAccess = $this->adminPanelAccessChecker->hasAccess($user->getGroupIds());
        $twoFactorPending = false;

        $area = $this->resolveArea();
        if ($area !== null && $hasAdminAccess) {
            if ($this->twoFactorRequirementResolver->isRequired($area, $user)
                && !$this->twoFactorSessionState->isVerified($area)) {
                $twoFactorPending = true;
            }
        }

        return new UserSecurityAdapter(
            $user,
            $hasAdminAccess,
            $twoFactorPending,
            $this->twoFactorZoneConfig->getLevel(WebPageArea::ADMIN),
            $this->twoFactorZoneConfig->getLevel(WebPageArea::CLIENT),
        );
    }

    private function resolveArea(): ?WebPageArea
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return null;
        }

        if (str_starts_with($request->getPathInfo(), '/api/')) {
            return null;
        }

        return $this->webPageAreaResolver->resolveFromPath($request->getPathInfo());
    }
}
