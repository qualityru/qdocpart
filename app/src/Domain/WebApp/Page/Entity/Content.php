<?php

namespace App\Domain\WebApp\Page\Entity;

class Content
{
    private int $id;
    private ?int $count = null;
    private ?string $url = null;
    private ?int $level = null;
    private ?string $alias = null;
    private ?string $value = null;
    private ?int $parent = null;
    private ?string $description = null;
    private ?bool $isFrontend = null;
    private ?string $contentType = null;
    private ?string $content = null;
    private ?string $titleTag = null;
    private ?string $descriptionTag = null;
    private ?string $keywordsTag = null;
    private ?string $authorTag = null;
    private ?bool $mainFlag = null;
    private ?string $modulesArray = null;
    private ?string $cssJs = null;
    private ?string $robotsTag = null;
    private ?bool $systemFlag = null;
    private ?bool $publishedFlag = null;
    private ?bool $open = null;
    private ?int $timeCreated = null;
    private ?int $timeEdited = null;
    private ?int $order = null;
    private ?bool $isSymfony = null;

    public function getId(): int { return $this->id; }
    public function getCount(): ?int { return $this->count; }
    public function getUrl(): ?string { return $this->url; }
    public function getLevel(): ?int { return $this->level; }
    public function getAlias(): ?string { return $this->alias; }
    public function getValue(): ?string { return $this->value; }
    public function getParent(): ?int { return $this->parent; }
    public function getDescription(): ?string { return $this->description; }
    public function isFrontend(): ?bool { return $this->isFrontend; }
    public function getContentType(): ?string { return $this->contentType; }
    public function getContent(): ?string { return $this->content; }
    public function getTitleTag(): ?string { return $this->titleTag; }
    public function getDescriptionTag(): ?string { return $this->descriptionTag; }
    public function getKeywordsTag(): ?string { return $this->keywordsTag; }
    public function getAuthorTag(): ?string { return $this->authorTag; }
    public function isMainFlag(): ?bool { return $this->mainFlag; }
    public function getModulesArray(): ?string { return $this->modulesArray; }
    public function getCssJs(): ?string { return $this->cssJs; }
    public function getRobotsTag(): ?string { return $this->robotsTag; }
    public function isSystemFlag(): ?bool { return $this->systemFlag; }
    public function isPublishedFlag(): ?bool { return $this->publishedFlag; }
    public function getOpen(): ?bool { return $this->open; }
    public function getTimeCreated(): ?int { return $this->timeCreated; }
    public function getTimeEdited(): ?int { return $this->timeEdited; }
    public function getOrder(): ?int { return $this->order; }
    public function isSymfony(): ?bool { return $this->isSymfony; }

    public function setId(int $value): self { $this->id = $value; return $this; }
    public function setCount(?int $value): self { $this->count = $value; return $this; }
    public function setUrl(?string $value): self { $this->url = $value; return $this; }
    public function setLevel(?int $value): self { $this->level = $value; return $this; }
    public function setAlias(?string $value): self { $this->alias = $value; return $this; }
    public function setValue(?string $value): self { $this->value = $value; return $this; }
    public function setParent(?int $value): self { $this->parent = $value; return $this; }
    public function setDescription(?string $value): self { $this->description = $value; return $this; }
    public function setIsFrontend(?bool $value): self { $this->isFrontend = $value; return $this; }
    public function setContentType(?string $value): self { $this->contentType = $value; return $this; }
    public function setContent(?string $value): self { $this->content = $value; return $this; }
    public function setTitleTag(?string $value): self { $this->titleTag = $value; return $this; }
    public function setDescriptionTag(?string $value): self { $this->descriptionTag = $value; return $this; }
    public function setKeywordsTag(?string $value): self { $this->keywordsTag = $value; return $this; }
    public function setAuthorTag(?string $value): self { $this->authorTag = $value; return $this; }
    public function setMainFlag(?bool $value): self { $this->mainFlag = $value; return $this; }
    public function setModulesArray(?string $value): self { $this->modulesArray = $value; return $this; }
    public function setCssJs(?string $value): self { $this->cssJs = $value; return $this; }
    public function setRobotsTag(?string $value): self { $this->robotsTag = $value; return $this; }
    public function setSystemFlag(?bool $value): self { $this->systemFlag = $value; return $this; }
    public function setPublishedFlag(?bool $value): self { $this->publishedFlag = $value; return $this; }
    public function setOpen(?bool $value): self { $this->open = $value; return $this; }
    public function setTimeCreated(?int $value): self { $this->timeCreated = $value; return $this; }
    public function setTimeEdited(?int $value): self { $this->timeEdited = $value; return $this; }
    public function setOrder(?int $value): self { $this->order = $value; return $this; }
    public function setIsSymfony(?bool $value): self { $this->isSymfony = $value; return $this; }
}

