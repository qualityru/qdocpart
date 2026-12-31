<?php

declare(strict_types=1);

namespace App\Infrastructure\Twig;

use App\Application\WebApp\Security\HtmlFormCsrfTokens;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Глобальная Twig-функция csrf_field(): hidden input для POST-форм без {% import %} в каждом шаблоне.
 */
final class CsrfFieldTwigExtension extends AbstractExtension
{
    public function __construct(
        private Environment $twig,
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'csrf_field',
                [$this, 'renderCsrfField'],
                ['is_safe' => ['html']],
            ),
        ];
    }

    public function renderCsrfField(
        string $tokenId = HtmlFormCsrfTokens::SUBMIT_TOKEN_ID,
        string $fieldName = HtmlFormCsrfTokens::SUBMIT_FIELD_NAME,
    ): string {
        return $this->renderCsrfFieldInternal($tokenId, $fieldName);
    }

    private function renderCsrfFieldInternal(string $tokenId, string $fieldName): string
    {
        return $this->twig->render('_partials/csrf_field.html.twig', [
            'tokenId' => $tokenId,
            'fieldName' => $fieldName,
        ]);
    }
}
