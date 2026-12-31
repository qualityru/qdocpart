<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * notifications_settings: шаблоны 2FA для клиентской зоны (client_2fa_email, client_2fa_phone).
 */
final class Version20260923140000 extends AbstractMigration
{
    private const CLIENT_2FA_EMAIL = 'client_2fa_email';
    private const CLIENT_2FA_PHONE = 'client_2fa_phone';

    public function getDescription(): string
    {
        return 'Add client zone 2FA notification templates to notifications_settings.';
    }

    public function up(Schema $schema): void
    {
        $this->insertClient2faEmail();
        $this->insertClient2faPhone();
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'DELETE FROM `notifications_settings` WHERE `name` IN (:email, :phone)',
            [
                'email' => self::CLIENT_2FA_EMAIL,
                'phone' => self::CLIENT_2FA_PHONE,
            ],
        );
    }

    private function insertClient2faEmail(): void
    {
        $this->addSql(
            <<<'SQL'
                INSERT INTO `notifications_settings` (
                    `name`,
                    `caption`,
                    `description`,
                    `event`,
                    `email_subject`,
                    `email_body`,
                    `sms_body`,
                    `email_on`,
                    `sms_on`,
                    `vars`,
                    `send_for_not_confirmed`,
                    `foreseen_email`,
                    `foreseen_sms`,
                    `default_email_subject`,
                    `default_email_body`,
                    `default_sms_body`,
                    `additional_contacts_list`,
                    `is_replace_additional_contacts`
                )
                SELECT
                    :name,
                    :caption,
                    :description,
                    :event,
                    :emailSubject,
                    :emailBody,
                    NULL,
                    1,
                    0,
                    :vars,
                    0,
                    1,
                    0,
                    :defaultEmailSubject,
                    :defaultEmailBody,
                    NULL,
                    '',
                    0
                FROM DUAL
                WHERE NOT EXISTS (
                    SELECT 1 FROM `notifications_settings` WHERE `name` = :name
                )
            SQL,
            [
                'name' => self::CLIENT_2FA_EMAIL,
                'caption' => '2FA-аутентификация в клиентской зоне по E-mail',
                'description' => 'Письмо с кодом для 2FA-аутентификации в клиентской зоне',
                'event' => '2FA-аутентификация на сайте',
                'emailSubject' => '2FA-аутентификация на сайте %site_name%',
                'emailBody' => 'Ваш код %2fa_code%',
                'vars' => '[{"name":"site_name","caption":"Название сайта из настроек","type":"text"},{"name":"2fa_code","caption":"Код для двухфакторной аутентификации","type":"text"}]',
                'defaultEmailSubject' => '2FA-аутентификация на сайте %site_name%',
                'defaultEmailBody' => 'Ваш код %2fa_code%',
            ],
        );
    }

    private function insertClient2faPhone(): void
    {
        $this->addSql(
            <<<'SQL'
                INSERT INTO `notifications_settings` (
                    `name`,
                    `caption`,
                    `description`,
                    `event`,
                    `email_subject`,
                    `email_body`,
                    `sms_body`,
                    `email_on`,
                    `sms_on`,
                    `vars`,
                    `send_for_not_confirmed`,
                    `foreseen_email`,
                    `foreseen_sms`,
                    `default_email_subject`,
                    `default_email_body`,
                    `default_sms_body`,
                    `additional_contacts_list`,
                    `is_replace_additional_contacts`
                )
                SELECT
                    :name,
                    :caption,
                    :description,
                    :event,
                    NULL,
                    NULL,
                    :smsBody,
                    0,
                    1,
                    :vars,
                    0,
                    0,
                    1,
                    NULL,
                    NULL,
                    :defaultSmsBody,
                    '',
                    0
                FROM DUAL
                WHERE NOT EXISTS (
                    SELECT 1 FROM `notifications_settings` WHERE `name` = :name
                )
            SQL,
            [
                'name' => self::CLIENT_2FA_PHONE,
                'caption' => '2FA-аутентификация в клиентской зоне по Телефону',
                'description' => 'SMS с кодом для 2FA-аутентификации в клиентской зоне',
                'event' => '2FA-аутентификация на сайте',
                'smsBody' => 'Ваш код %2fa_code%',
                'vars' => '[{"name":"2fa_code","caption":"Код для двухфакторной аутентификации","type":"text"}]',
                'defaultSmsBody' => 'Ваш код %2fa_code%',
            ],
        );
    }
}
