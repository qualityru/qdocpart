<?php

namespace App\Application\User\Security;

final class CurrentActor
{
    /**
     * @param list<int> $groupIds Прямые группы actor'а (для гостя - гостевая группа).
     */
    public function __construct(
        private int $id,
        private array $groupIds,
        private bool $authenticated,
        private ?string $displayName = null,
    ) {}

    /**
     * Id пользователя. 0 - для неаутентифицированного (гостя).
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @return list<int>
     */
    public function getGroupIds(): array
    {
        return $this->groupIds;
    }

    public function isAuthenticated(): bool
    {
        return $this->authenticated;
    }

    public function isGuest(): bool
    {
        return !$this->authenticated;
    }

    /**
     * Имя для приветствия в UI. null — для гостя или если не удалось определить.
     */
    public function getDisplayName(): ?string
    {
        return $this->displayName;
    }
}
