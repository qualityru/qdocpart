<?php

namespace App\Domain\User\Model;

/**
 * Технические имена стандартных полей профиля (reg_fields.name).
 */
final class StandardProfileField
{
    public const NAME = 'name';
    public const SURNAME = 'surname';
    public const PATRONYMIC = 'patronymic';

    private function __construct()
    {
    }
}
