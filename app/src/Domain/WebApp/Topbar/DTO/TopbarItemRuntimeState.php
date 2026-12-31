<?php

namespace App\Domain\WebApp\Topbar\DTO;

use App\Domain\WebApp\Topbar\Enum\TopbarWarningSign;

/** Runtime-состояние элемента (счётчик, фон, видимость). */
final class TopbarItemRuntimeState
{
    public function __construct(
        public bool $visible = true,
        public ?int $counter = null,
        public ?string $background = null,
        public ?string $textKey = null,
        public ?TopbarWarningSign $warningSign = null,
        public ?string $urlQuery = null,
    ) {}
}
