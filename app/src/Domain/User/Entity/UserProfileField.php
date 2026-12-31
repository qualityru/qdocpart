<?php

namespace App\Domain\User\Entity;

/**
 * Описание поля профиля / регистрации.
 * Таблица reg_fields.
 */
class UserProfileField
{
    private int $id;
    private bool $mainFlag;
    private string $name;
    private string $caption;
    /** @var list<int>|null */
    private ?array $showFor = null;
    /** @var list<int>|null */
    private ?array $requiredFor = null;
    private int $maxlen;
    private string $regexp;
    private string $widgetType;
    /** @var array<string, mixed>|null */
    private ?array $widgetOptions = null;
    private string $example;
    private int $order;
    private bool $toFilter;
    private bool $toUsersTable;

    public function getId(): int
    {
        return $this->id;
    }

    public function isMain(): bool
    {
        return $this->mainFlag;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCaption(): string
    {
        return $this->caption;
    }

    /**
     * @return list<int>
     */
    public function getShowFor(): array
    {
        return $this->showFor ?? [];
    }

    /**
     * @return list<int>
     */
    public function getRequiredFor(): array
    {
        return $this->requiredFor ?? [];
    }

    public function getMaxlen(): int
    {
        return $this->maxlen;
    }

    public function getRegexp(): string
    {
        return $this->regexp;
    }

    public function getWidgetType(): string
    {
        return $this->widgetType;
    }

    /**
     * @return array<string, mixed>
     */
    public function getWidgetOptions(): array
    {
        return $this->widgetOptions ?? [];
    }

    public function getExample(): string
    {
        return $this->example;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function isToFilter(): bool
    {
        return $this->toFilter;
    }

    public function isToUsersTable(): bool
    {
        return $this->toUsersTable;
    }

    public function isVisibleFor(int $userTypeId): bool
    {
        $showFor = $this->showFor ?? [];
        if ($showFor === []) {
            return true;
        }

        return in_array($userTypeId, $showFor, true);
    }

    public function isRequiredFor(int $userTypeId): bool
    {
        return in_array($userTypeId, $this->requiredFor ?? [], true);
    }

    public function setId(int $value): self
    {
        $this->id = $value;

        return $this;
    }

    public function setMainFlag(bool $value): self
    {
        $this->mainFlag = $value;

        return $this;
    }

    public function setName(string $value): self
    {
        $this->name = $value;

        return $this;
    }

    public function setCaption(string $value): self
    {
        $this->caption = $value;

        return $this;
    }

    /**
     * @param list<int> $value
     */
    public function setShowFor(array $value): self
    {
        $this->showFor = array_values(array_map('intval', $value));

        return $this;
    }

    /**
     * @param list<int> $value
     */
    public function setRequiredFor(array $value): self
    {
        $this->requiredFor = array_values(array_map('intval', $value));

        return $this;
    }

    public function setMaxlen(int $value): self
    {
        $this->maxlen = $value;

        return $this;
    }

    public function setRegexp(string $value): self
    {
        $this->regexp = $value;

        return $this;
    }

    public function setWidgetType(string $value): self
    {
        $this->widgetType = $value;

        return $this;
    }

    /**
     * @param array<string, mixed> $value
     */
    public function setWidgetOptions(array $value): self
    {
        $this->widgetOptions = $value;

        return $this;
    }

    public function setExample(string $value): self
    {
        $this->example = $value;

        return $this;
    }

    public function setOrder(int $value): self
    {
        $this->order = $value;

        return $this;
    }

    public function setToFilter(bool $value): self
    {
        $this->toFilter = $value;

        return $this;
    }

    public function setToUsersTable(bool $value): self
    {
        $this->toUsersTable = $value;

        return $this;
    }
}
