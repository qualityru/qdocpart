<?php

namespace App\Infrastructure\WebApp\Page\ORM\Entity;

class ContentAccess
{
    private int $id;
    private ?int $contentId = null;
    private ?int $groupId = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function getContentId(): ?int
    {
        return $this->contentId;
    }

    public function getGroupId(): ?int
    {
        return $this->groupId;
    }
}
