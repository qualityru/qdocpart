<?php

namespace App\Domain\User\Entity;

class UserGroup
{
    private int $id;
    private string $name; // value
    private int $count;
    private int $level;
    private int $parentId;

    private bool $unblocked;
    private bool $forGuests;
    private bool $forRegistrated;
    private bool $forBackend;
    private bool $forPercentage;

    private string $description;
    private int $order;

    // ------------------- Getters -------------------

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getCount(): ?int
    {
        return $this->count;
    }

    public function getLevel(): ?int
    {
        return $this->level;
    }

    public function getParentId(): ?int
    {
        return $this->parentId;
    }

    public function isUnblocked(): ?bool
    {
        return $this->unblocked;
    }

    public function isForGuests(): ?bool
    {
        return $this->forGuests;
    }

    public function isForRegistrated(): ?bool
    {
        return $this->forRegistrated;
    }

    public function isForBackend(): ?bool
    {
        return $this->forBackend;
    }

    public function isForPercentage(): bool
    {
        return $this->forPercentage;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getOrder(): ?int
    {
        return $this->order;
    }

    // ------------------- Setters -------------------

    public function setId(int $value): self
    {
        $this->id = $value;
        return $this;
    }

    public function setName(string $value): self
    {
        $this->name = $value;
        return $this;
    }

    public function setCount(int $value): self
    {
        $this->count = $value;
        return $this;
    }

    public function setLevel(int $value): self
    {
        $this->level = $value;
        return $this;
    }

    public function setParentId(int $value): self
    {
        $this->parentId = $value;
        return $this;
    }

    public function setUnblocked(bool $value): self
    {
        $this->unblocked = $value;
        return $this;
    }

    public function setForGuests(bool $value): self
    {
        $this->forGuests = $value;
        return $this;
    }

    public function setForRegistrated(bool $value): self
    {
        $this->forRegistrated = $value;
        return $this;
    }

    public function setForBackend(bool $value): self
    {
        $this->forBackend = $value;
        return $this;
    }

    public function setForPercentage(bool $value): self
    {
        $this->forPercentage = $value;
        return $this;
    }

    public function setDescription(?string $value): self
    {
        $this->description = $value;
        return $this;
    }

    public function setOrder(?int $value): self
    {
        $this->order = $value;
        return $this;
    }
}

?>