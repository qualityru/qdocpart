<?php

declare(strict_types=1);

namespace App\Domain\Notification\Entity;

/**
 * Запись системного уведомления из notifications_settings.
 */
class NotificationSetting
{
    private int $id;
    private ?string $name = null;
    private ?string $caption = null;
    private ?string $description = null;
    private ?string $event = null;
    private ?string $emailSubject = null;
    private ?string $emailBody = null;
    private ?string $smsBody = null;
    private ?bool $emailOn = null;
    private ?bool $smsOn = null;
    /** @var list<array{name: string, type: string, caption?: string}>|null */
    private ?array $variableDefinitions = null;
    private ?bool $sendForNotConfirmed = null;
    private ?bool $foreseenEmail = null;
    private ?bool $foreseenSms = null;
    private ?string $defaultEmailSubject = null;
    private ?string $defaultEmailBody = null;
    private ?string $defaultSmsBody = null;
    private string $additionalContactsList = '';
    private bool $isReplaceAdditionalContacts = false;

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getCaption(): ?string
    {
        return $this->caption;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getEvent(): ?string
    {
        return $this->event;
    }

    public function getEmailSubject(): ?string
    {
        return $this->emailSubject;
    }

    public function getEmailBody(): ?string
    {
        return $this->emailBody;
    }

    public function getSmsBody(): ?string
    {
        return $this->smsBody;
    }

    public function isEmailOn(): bool
    {
        return $this->emailOn === true;
    }

    public function isSmsOn(): bool
    {
        return $this->smsOn === true;
    }

    /**
     * @return list<array{name: string, type: string, caption?: string}>
     */
    public function getVariableDefinitions(): array
    {
        return $this->variableDefinitions ?? [];
    }

    public function isSendForNotConfirmed(): bool
    {
        return $this->sendForNotConfirmed === true;
    }

    public function isForeseenEmail(): bool
    {
        return $this->foreseenEmail === true;
    }

    public function isForeseenSms(): bool
    {
        return $this->foreseenSms === true;
    }

    public function getDefaultEmailSubject(): ?string
    {
        return $this->defaultEmailSubject;
    }

    public function getDefaultEmailBody(): ?string
    {
        return $this->defaultEmailBody;
    }

    public function getDefaultSmsBody(): ?string
    {
        return $this->defaultSmsBody;
    }

    public function getAdditionalContactsList(): string
    {
        return $this->additionalContactsList;
    }

    public function isReplaceAdditionalContacts(): bool
    {
        return $this->isReplaceAdditionalContacts;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function setEmailSubject(?string $emailSubject): self
    {
        $this->emailSubject = $emailSubject;

        return $this;
    }

    public function setEmailBody(?string $emailBody): self
    {
        $this->emailBody = $emailBody;

        return $this;
    }

    public function setSmsBody(?string $smsBody): self
    {
        $this->smsBody = $smsBody;

        return $this;
    }

    public function setEmailOn(?bool $emailOn): self
    {
        $this->emailOn = $emailOn;

        return $this;
    }

    public function setSmsOn(?bool $smsOn): self
    {
        $this->smsOn = $smsOn;

        return $this;
    }

    /**
     * @param list<array{name: string, type: string, caption?: string}>|null $variableDefinitions
     */
    public function setVariableDefinitions(?array $variableDefinitions): self
    {
        $this->variableDefinitions = $variableDefinitions;

        return $this;
    }

    public function setSendForNotConfirmed(?bool $sendForNotConfirmed): self
    {
        $this->sendForNotConfirmed = $sendForNotConfirmed;

        return $this;
    }

    public function setAdditionalContactsList(string $additionalContactsList): self
    {
        $this->additionalContactsList = $additionalContactsList;

        return $this;
    }

    public function setIsReplaceAdditionalContacts(bool $isReplaceAdditionalContacts): self
    {
        $this->isReplaceAdditionalContacts = $isReplaceAdditionalContacts;

        return $this;
    }
}
