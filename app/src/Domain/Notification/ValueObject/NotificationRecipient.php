<?php

declare(strict_types=1);

namespace App\Domain\Notification\ValueObject;

/**
 * Получатель системного уведомления.
 */
final readonly class NotificationRecipient
{
    public const TYPE_USER = 'user';
    public const TYPE_EMAIL = 'email';
    public const TYPE_PHONE = 'phone';

    public function __construct(
        public string $type,
        public ?int $userId = null,
        public ?string $address = null,
        public bool $confirmed = false,
    ) {}

    public static function user(int $userId): self
    {
        return new self(self::TYPE_USER, userId: $userId);
    }

    public static function email(string $email, bool $confirmed = false): self
    {
        return new self(self::TYPE_EMAIL, address: trim($email), confirmed: $confirmed);
    }

    public static function phone(string $phone, bool $confirmed = false): self
    {
        return new self(self::TYPE_PHONE, address: trim($phone), confirmed: $confirmed);
    }
}
