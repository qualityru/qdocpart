<?php

namespace App\Domain\User\Entity;

use App\Domain\Shared\ValueObject\Email;

class User
{
    private array $groupIds = [];
    public function getGroupIds(): array
    {
        return $this->groupIds;
    }
    public function addGroupId(int $groupId): self
    {
        $this->groupIds[] = $groupId;
        $this->groupIds = array_unique($this->groupIds);
        return $this;
    }
    public function removeGroupId(int $groupId)
    {
        foreach ($this->groupIds as $key => $gId) {
            if ($gId === $groupId) {
                unset($this->groupIds[$key]);
            }
        }

        $this->groupIds = array_values($this->groupIds);

        return $this;
    }
    public function hasGroupId(int $groupId): bool
    {
        foreach ($this->groupIds as $gId) {
            if ($gId === $groupId) {
                return true;
            }
        }

        return false;
    }



    //В таблице - user_id (пока)
    private int $id;
    
    //В таблтице - reg_variant (пока)
    private int $type;

    //Полностью повторяем структуру таблицы users (только имена задаем в camelCase)
    private Email $email;
    private bool $emailConfirmed;
    private string $emailNew;
    private string $emailCode;
    private int $emailCodeExpired;
    private int $emailCodeAttempts;
    private int $emailCodeSendLockExpired;

    private ?string $phone = null;
    private bool $phoneConfirmed;
    private string $phoneNew;
    private string $phoneCode;
    private int $phoneCodeExpired;
    private int $phoneCodeAttempts;
    private int $phoneCodeSendLockExpired;

    private string $password;
    private bool $unlocked;
    /** Unix timestamp (UTC): время регистрации. */
    private int $timeRegistered = 0;
    /** Unix timestamp (UTC): время последнего визита. */
    private int $timeLastVisit = 0;
    private bool $adminCreated;
    private int $forgotPasswordTime;
    private string $forgotPasswordCode;
    private string $ipAddress;
    private string $comment;


    public function __construct(){}

    // ------------------- Getters -------------------

    public function getId(): int { return $this->id; }
    public function getType(): int { return $this->type; }

    public function getEmail(): Email { return $this->email; }
    public function isEmailConfirmed(): bool { return $this->emailConfirmed; }
    public function getEmailNew(): string { return $this->emailNew; }
    public function getEmailCode(): string { return $this->emailCode; }
    public function getEmailCodeExpired(): ?int { return $this->emailCodeExpired; }
    public function getEmailCodeAttempts(): int { return $this->emailCodeAttempts; }
    public function getEmailCodeSendLockExpired(): ?int { return $this->emailCodeSendLockExpired; }

    public function getPhone(): string { return $this->phone ?? ''; }
    public function isPhoneConfirmed(): bool { return $this->phoneConfirmed; }
    public function getPhoneNew(): string { return $this->phoneNew; }
    public function getPhoneCode(): string { return $this->phoneCode; }
    public function getPhoneCodeExpired(): int { return $this->phoneCodeExpired; }
    public function getPhoneCodeAttempts(): int { return $this->phoneCodeAttempts; }
    public function getPhoneCodeSendLockExpired(): int { return $this->phoneCodeSendLockExpired; }

    public function getPassword(): string { return $this->password; }
    public function isUnlocked(): bool { return $this->unlocked; }
    public function getTimeRegistered(): int { return $this->timeRegistered; }
    public function getTimeLastVisit(): int { return $this->timeLastVisit; }
    public function isAdminCreated(): bool { return $this->adminCreated; }
    public function getForgotPasswordTime(): int { return $this->forgotPasswordTime; }
    public function getForgotPasswordCode(): string { return $this->forgotPasswordCode; }
    public function getIpAddress(): string { return $this->ipAddress; }
    public function getComment(): string { return $this->comment; }

    // ------------------- Setters -------------------

    public function setId(int $value): self { $this->id = $value; return $this; }
    public function setType(int $value): self { $this->type = $value; return $this; }

    public function setEmail(Email $value): self { $this->email = $value; return $this; }
    public function setEmailConfirmed(bool $value): self { $this->emailConfirmed = $value; return $this; }
    public function setEmailNew(string $value): self { $this->emailNew = $value; return $this; }
    public function setEmailCode(string $value): self { $this->emailCode = $value; return $this; }
    public function setEmailCodeExpired(int $value): self { $this->emailCodeExpired = $value; return $this; }
    public function setEmailCodeAttempts(int $value): self { $this->emailCodeAttempts = $value; return $this; }
    public function setEmailCodeSendLockExpired(int $value): self { $this->emailCodeSendLockExpired = $value; return $this; }

    public function setPhone(string $value): self { $this->phone = $value; return $this; }
    public function setPhoneConfirmed(bool $value): self { $this->phoneConfirmed = $value; return $this; }
    public function setPhoneNew(string $value): self { $this->phoneNew = $value; return $this; }
    public function setPhoneCode(string $value): self { $this->phoneCode = $value; return $this; }
    public function setPhoneCodeExpired(int $value): self { $this->phoneCodeExpired = $value; return $this; }
    public function setPhoneCodeAttempts(int $value): self { $this->phoneCodeAttempts = $value; return $this; }
    public function setPhoneCodeSendLockExpired(int $value): self { $this->phoneCodeSendLockExpired = $value; return $this; }

    public function setPassword(string $value): self { $this->password = $value; return $this; }
    public function setUnlocked(bool $value): self { $this->unlocked = $value; return $this; }
    public function setTimeRegistered(int $value): self { $this->timeRegistered = $value; return $this; }
    public function setTimeLastVisit(int $value): self { $this->timeLastVisit = $value; return $this; }
    public function setAdminCreated(bool $value): self { $this->adminCreated = $value; return $this; }
    public function setForgotPasswordTime(int $value): self { $this->forgotPasswordTime = $value; return $this; }
    public function setForgotPasswordCode(string $value): self { $this->forgotPasswordCode = $value; return $this; }
    public function setIpAddress(string $value): self { $this->ipAddress = $value; return $this; }
    public function setComment(string $value): self { $this->comment = $value; return $this; }
}

?>