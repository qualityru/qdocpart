<?php

namespace App\Infrastructure\User\ORM\Entity;

class UserProfileEntry
{
    private ?int $id = null;
    private int $userId;
    private string $dataKey;
    private string $dataValue;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getDataKey(): string
    {
        return $this->dataKey;
    }

    public function getDataValue(): string
    {
        return $this->dataValue;
    }

    public function setUserId(int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function setDataKey(string $dataKey): self
    {
        $this->dataKey = $dataKey;

        return $this;
    }

    public function setDataValue(string $dataValue): self
    {
        $this->dataValue = $dataValue;

        return $this;
    }
}
