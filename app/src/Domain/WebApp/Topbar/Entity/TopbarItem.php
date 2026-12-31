<?php

namespace App\Domain\WebApp\Topbar\Entity;

use App\Domain\WebApp\Topbar\Enum\TopbarLinkType;
use App\Domain\WebApp\Topbar\Enum\TopbarStateSource;
use App\Domain\WebApp\Topbar\Enum\TopbarVisibleFrom;

class TopbarItem
{
    private int $id;
    private string $code;
    private int $sortOrder;
    private bool $enabled;
    private string $iconClass;
    private string $iconStyle = 'fa-thin';
    private ?string $iconColor = null;
    private bool $hasLink = true;
    private TopbarLinkType $linkType = TopbarLinkType::None;
    private ?string $linkRef = null;
    private string $linkTarget = '';
    private bool $hasText = false;
    private ?string $textKey = null;
    private ?string $titleKey = null;
    private bool $backgroundEnabled = false;
    private bool $hasCounter = false;
    private bool $showWhenCounterZero = true;
    private bool $hasWarningSign = false;
    private TopbarStateSource $stateSource = TopbarStateSource::None;
    private bool $showAnyway = false;
    private TopbarVisibleFrom $visibleFrom = TopbarVisibleFrom::Xl;
    private bool $debugShow = false;

    public function getId(): int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getIconClass(): string
    {
        return $this->iconClass;
    }

    public function getIconStyle(): string
    {
        return $this->iconStyle;
    }

    public function getIconColor(): ?string
    {
        return $this->iconColor;
    }

    public function hasLink(): bool
    {
        return $this->hasLink;
    }

    public function getLinkType(): TopbarLinkType
    {
        return $this->linkType;
    }

    public function getLinkRef(): ?string
    {
        return $this->linkRef;
    }

    public function getLinkTarget(): string
    {
        return $this->linkTarget;
    }

    public function hasText(): bool
    {
        return $this->hasText;
    }

    public function getTextKey(): ?string
    {
        return $this->textKey;
    }

    public function getTitleKey(): ?string
    {
        return $this->titleKey;
    }

    public function isBackgroundEnabled(): bool
    {
        return $this->backgroundEnabled;
    }

    public function hasCounter(): bool
    {
        return $this->hasCounter;
    }

    public function isShowWhenCounterZero(): bool
    {
        return $this->showWhenCounterZero;
    }

    public function hasWarningSign(): bool
    {
        return $this->hasWarningSign;
    }

    public function getStateSource(): TopbarStateSource
    {
        return $this->stateSource;
    }

    public function isShowAnyway(): bool
    {
        return $this->showAnyway;
    }

    public function getVisibleFrom(): TopbarVisibleFrom
    {
        return $this->visibleFrom;
    }

    public function isDebugShow(): bool
    {
        return $this->debugShow;
    }
}
