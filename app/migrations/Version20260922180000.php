<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * sms_api: оператор Docpart SMS Эмулятор (отправка SMS-сообщений на e-mail).
 */
final class Version20260922180000 extends AbstractMigration
{
    private const HANDLER = 'docpart_sms_emulator';

    public function getDescription(): string
    {
        return 'Add Docpart SMS emulator operator to sms_api.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'INSERT INTO `sms_api` (`name`, `parameters`, `parameters_values`, `description`, `active`, `handler`) VALUES (:name, :parameters, :parametersValues, :description, 0, :handler)',
            [
                'name' => 'Docpart SMS Эмулятор',
                'parameters' => '[{"name":"email","type":"text","caption":"E-mail для отправки SMS"}]',
                'parametersValues' => '',
                'description' => 'Эмулятор СМС оператора. Отправляет сообщения на указанную в настройках почту',
                'handler' => self::HANDLER,
            ],
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'DELETE FROM `sms_api` WHERE `handler` = :handler',
            ['handler' => self::HANDLER],
        );
    }
}
