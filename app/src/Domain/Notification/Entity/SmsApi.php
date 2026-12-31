<?php

declare(strict_types=1);

namespace App\Domain\Notification\Entity;

/**
 * SMS-оператор из sms_api (handler, credentials, active).
 */
class SmsApi
{
    private int $id;
    private ?string $name = null;
    /** @var list<array<string, mixed>>|null */
    private ?array $parameters = null;
    /** @var array<string, mixed>|null */
    private ?array $parametersValues = null;
    private ?string $description = null;
    private ?bool $active = null;
    private ?string $handler = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getParameters(): array
    {
        return $this->parameters ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getParametersValues(): array
    {
        return $this->parametersValues ?? [];
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function isActive(): bool
    {
        return $this->active === true;
    }

    public function getHandler(): ?string
    {
        return $this->handler;
    }
}
