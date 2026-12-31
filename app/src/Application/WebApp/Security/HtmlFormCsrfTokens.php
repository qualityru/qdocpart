<?php

declare(strict_types=1);

namespace App\Application\WebApp\Security;

/**
 * Имена CSRF token id и полей для HTML-форм Symfony-части (см. doc/CSRF_AND_FORMS.md).
 */
final class HtmlFormCsrfTokens
{
    /** Mutating HTML-формы (raw Twig + Symfony Form по умолчанию). */
    public const SUBMIT_TOKEN_ID = 'submit';

    public const SUBMIT_FIELD_NAME = '_token';

    /** Login / logout через Security (отдельная проверка, не HtmlFormCsrfSubscriber). */
    public const AUTHENTICATE_TOKEN_ID = 'authenticate';

    public const LOGOUT_TOKEN_ID = 'logout';

    public const AUTHENTICATE_FIELD_NAME = '_csrf_token';

    /** Mutating AJAX: заголовок fetch/XHR (token id — тот же submit). */
    public const AJAX_CSRF_HEADER = 'X-CSRF-Token';

    private function __construct()
    {
    }
}
