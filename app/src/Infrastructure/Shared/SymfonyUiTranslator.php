<?php

namespace App\Infrastructure\Shared;

use App\Application\Shared\UiTranslatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class SymfonyUiTranslator implements UiTranslatorInterface
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {}

    public function getLocale(): string
    {
        return $this->translator->getLocale();
    }

    public function trans(string $id, array $parameters = [], ?string $domain = null): string
    {
        return $this->translator->trans($id, $parameters, $domain);
    }
}
