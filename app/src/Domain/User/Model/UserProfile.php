<?php

namespace App\Domain\User\Model;

/**
 * Значения дополнительных полей профиля пользователя (EAV users_profiles).
 */
class UserProfile
{
    /**
     * @param array<string, string> $values
     */
    public function __construct(
        private int $userId,
        private array $values = [],
    ) {}

    public static function empty(int $userId): self
    {
        return new self($userId);
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    /**
     * @return array<string, string>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    public function getValue(string $name): ?string
    {
        return $this->values[$name] ?? null;
    }

    public function setValue(string $name, string $value): self
    {
        $this->values[$name] = $value;

        return $this;
    }

    /**
     * @param array<string, string> $values
     */
    public function replaceValues(array $values): self
    {
        $this->values = $values;

        return $this;
    }
}
