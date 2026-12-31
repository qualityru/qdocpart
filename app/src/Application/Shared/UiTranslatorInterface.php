<?php

namespace App\Application\Shared;

interface UiTranslatorInterface
{
    public function getLocale(): string;

    /**
     * @param array<string, mixed> $parameters
     */
    public function trans(string $id, array $parameters = [], ?string $domain = null): string;
}
