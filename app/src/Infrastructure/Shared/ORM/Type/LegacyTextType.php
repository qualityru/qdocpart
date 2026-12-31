<?php

namespace App\Infrastructure\Shared\ORM\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\TextType;

/**
 * Legacy MySQL TEXT (не LONGTEXT, который даёт стандартный doctrine text).
 */
class LegacyTextType extends TextType
{
    public const NAME = 'legacy_text';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'TEXT';
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
