<?php

namespace App\Application\User\UserProfile;

use App\Domain\User\Entity\UserProfileField;
use App\Domain\User\Exception\UserProfileValidationException;

final class UserProfileValidator
{
    /**
     * @param UserProfileField[] $fields
     * @param array<string, string> $values
     */
    public function validate(int $userTypeId, array $values, array $fields): void
    {
        $errors = [];

        foreach ($fields as $field) {
            if (!$field->isVisibleFor($userTypeId)) {
                continue;
            }

            $name = $field->getName();
            $value = $values[$name] ?? '';

            if ($field->isRequiredFor($userTypeId) && $value === '') {
                $errors[$name] = sprintf('Поле «%s» обязательно для заполнения', $field->getCaption());
                continue;
            }

            if ($value === '') {
                continue;
            }

            if ($field->getMaxlen() > 0 && strlen($value) > $field->getMaxlen()) {
                $errors[$name] = sprintf('Поле «%s» превышает допустимую длину', $field->getCaption());
                continue;
            }

            if (!$this->matchesRegexp($field->getRegexp(), $value)) {
                $errors[$name] = sprintf('Поле «%s» заполнено некорректно', $field->getCaption());
            }
        }

        if ($errors !== []) {
            throw new UserProfileValidationException($errors);
        }
    }

    private function matchesRegexp(string $regexp, string $value): bool
    {
        if ($regexp === '') {
            return true;
        }

        $matches = [];
        if (@preg_match('/'.$regexp.'/', $value, $matches) !== 1) {
            return false;
        }

        return count($matches) === 1 && $matches[0] === $value;
    }
}
