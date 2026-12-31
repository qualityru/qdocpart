<?php

namespace App\Domain\User\Entity;

/**
 * Тип учётной записи (физлицо, ИП, организация и т.д.).
 * Таблица reg_variants.
 */
class UserType
{
    private int $id;
    private string $caption = '';
    private int $order;

    public function getId(): int
    {
        return $this->id;
    }

    public function getCaption(): string
    {
        return $this->caption;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function setId(int $value): self
    {
        $this->id = $value;

        return $this;
    }

    public function setCaption(string $value): self
    {
        $this->caption = $value;

        return $this;
    }

    public function setOrder(int $value): self
    {
        $this->order = $value;

        return $this;
    }
}
