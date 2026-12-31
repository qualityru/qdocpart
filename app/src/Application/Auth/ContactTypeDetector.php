<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\Auth\Enum\ContactType;
use App\Domain\Shared\ValueObject\Email;

/**
 * Определяет email или телефон по строке contact (как на форме входа).
 */
final class ContactTypeDetector
{
    public function detect(string $contact): ?ContactType
    {
        $contact = trim($contact);
        if ($contact === '') {
            return null;
        }

        if (str_contains($contact, '@')) {
            try {
                new Email($contact);

                return ContactType::EMAIL;
            } catch (\InvalidArgumentException) {
                return null;
            }
        }

        $digits = preg_replace('/\D/', '', $contact) ?? '';
        if ($digits === '') {
            return null;
        }

        return ContactType::PHONE;
    }
}
