<?php

namespace App\Domain\WebApp\Topbar\DTO;

use App\Domain\WebApp\Topbar\Enum\TopbarVisibleFrom;
use App\Domain\WebApp\Topbar\Enum\TopbarWarningSign;

/** Элемент snapshot для AJAX / будущего WebSocket push. */
final class TopbarSnapshotItemView
{
    public function __construct(
        public string $code,
        public string $iconClass,
        public string $iconStyle,
        public ?string $iconColor,
        public ?string $url,
        public string $linkTarget,
        public bool $clickable,
        public bool $hasText,
        public ?string $text,
        public ?string $title,
        public ?string $titleKey,
        public ?string $textKey,
        public ?string $background,
        public ?int $counter,
        public ?TopbarWarningSign $warningSign,
        public TopbarVisibleFrom $visibleFrom,
        public bool $debugShow,
    ) {}

    /**
     * Для кэша: только ключи i18n, без готовых UI-строк.
     *
     * @return array<string, mixed>
     */
    public function toCacheArray(): array
    {
        return [
            'code' => $this->code,
            'iconClass' => $this->iconClass,
            'iconStyle' => $this->iconStyle,
            'iconColor' => $this->iconColor,
            'url' => $this->url,
            'linkTarget' => $this->linkTarget,
            'clickable' => $this->clickable,
            'hasText' => $this->hasText,
            'titleKey' => $this->titleKey,
            'textKey' => $this->textKey,
            'background' => $this->background,
            'counter' => $this->counter,
            'warningSign' => $this->warningSign?->value,
            'visibleFrom' => $this->visibleFrom->value,
            'debugShow' => $this->debugShow,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'iconClass' => $this->iconClass,
            'iconStyle' => $this->iconStyle,
            'iconColor' => $this->iconColor,
            'url' => $this->url,
            'linkTarget' => $this->linkTarget,
            'clickable' => $this->clickable,
            'hasText' => $this->hasText,
            'text' => $this->text,
            'title' => $this->title,
            'background' => $this->background,
            'counter' => $this->counter,
            'warningSign' => $this->warningSign?->value,
            'visibleFrom' => $this->visibleFrom->value,
            'debugShow' => $this->debugShow,
        ];
    }
}
