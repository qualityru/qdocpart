<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Отдельные галочки согласия: параметр show_agreement_in_login (хранится в ENV) и два материала
 * клиентской части — согласие на обработку персональных данных и согласие на рассылки —
 * с доступом для корневой группы пользователей.
 *
 * Уже существующие строки пропускаются (базы, где dev_sql/1.sql применяли вручную).
 */
final class Version20261012141200 extends AbstractMigration
{
    private const CONFIG_NAME = 'show_agreement_in_login';

    /** Имя ENV-переменной по правилу DP_Config: DOCPART_ + имя параметра в верхнем регистре. */
    private const CONFIG_ENV_NAME = 'DOCPART_SHOW_AGREEMENT_IN_LOGIN';

    private const URL_PERSONAL_DATA = 'soglasie-na-obrabotku-personalnyx-dannyx';

    private const URL_MAILING = 'soglasie-na-poluchenie-informacionnyx-rassylok';

    /** Прежний URL из dev_sql/1.sql: после «informa» стояла кириллическая «с» (U+0441). */
    private const URL_MAILING_LEGACY = "soglasie-na-poluchenie-informa\u{0441}ionnyx-rassylok";

    /** Время создания/изменения материалов (как в исходном dev_sql/1.sql). */
    private const CONTENT_TIME = 1687237200;

    public function getDescription(): string
    {
        return 'Add show_agreement_in_login config item and frontend agreement content pages (personal data, mailing).';
    }

    public function up(Schema $schema): void
    {
        $this->insertConfigItem();
        $this->renameLegacyMailingUrl();

        $this->insertContent(
            self::URL_PERSONAL_DATA,
            'Согласие на обработку и хранение персональных данных',
            'Согласие на обработку и хранение персональных данных пользователя',
        );
        $this->insertContent(
            self::URL_MAILING,
            'Согласие на получение информационных рассылок',
            'Согласие на получение информационных рассылок',
        );

        $this->grantRootGroupAccess(self::URL_PERSONAL_DATA);
        $this->grantRootGroupAccess(self::URL_MAILING);
    }

    public function down(Schema $schema): void
    {
        $urls = [self::URL_PERSONAL_DATA, self::URL_MAILING];

        $this->addSql(
            <<<'SQL'
                DELETE `ca` FROM `content_access` AS `ca`
                INNER JOIN `content` AS `c` ON `c`.`id` = `ca`.`content_id`
                WHERE `c`.`is_frontend` = 1 AND `c`.`url` IN (:urls)
            SQL,
            ['urls' => $urls],
            ['urls' => ArrayParameterType::STRING],
        );
        $this->addSql(
            'DELETE FROM `content` WHERE `is_frontend` = 1 AND `url` IN (:urls)',
            ['urls' => $urls],
            ['urls' => ArrayParameterType::STRING],
        );
        $this->addSql(
            'DELETE FROM `config_items` WHERE `name` = :name',
            ['name' => self::CONFIG_NAME],
        );
    }

    /**
     * Параметр «Отображать чекбоксы согласия в форме авторизации» (группа настроек 1).
     * storage/env_name выставляются и для строки, добавленной ранее вручную.
     */
    private function insertConfigItem(): void
    {
        $this->addSql(
            <<<'SQL'
                INSERT INTO `config_items` (
                    `config_group`,
                    `name`,
                    `caption`,
                    `type`,
                    `options`,
                    `order`,
                    `hint`,
                    `visible`,
                    `default_value`,
                    `htmlentities`,
                    `storage`,
                    `env_name`
                )
                SELECT 1, :name, :caption, 'checkbox', '', 130, :hint, 1, '1', 0, 'env', :envName
                FROM DUAL
                WHERE NOT EXISTS (
                    SELECT 1 FROM `config_items` WHERE `name` = :name
                )
            SQL,
            [
                'name' => self::CONFIG_NAME,
                'caption' => 'Отображать чекбоксы согласия в форме авторизации',
                'hint' => 'Включение этой опции добавляет предусмотренные на сайте чекбоксы согласия с пользовательским соглашением и другими разрешениями в форму входа на сайт. Клиент будет должен сначала принять все предусмотренные разрешения прежде чем сможет войти. При отключении этой опции предусмотренный блок с чекбоксами убирается только из формы авторизации, на странице регистрации он остается.',
                'envName' => self::CONFIG_ENV_NAME,
            ],
        );

        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = :envName WHERE `name` = :name",
            [
                'name' => self::CONFIG_NAME,
                'envName' => self::CONFIG_ENV_NAME,
            ],
        );
    }

    /**
     * Если dev_sql/1.sql уже применяли вручную, материал рассылок есть под URL с кириллической «с»:
     * переводим его на латинский URL, чтобы не создать второй такой же материал.
     */
    private function renameLegacyMailingUrl(): void
    {
        $this->addSql(
            <<<'SQL'
                UPDATE `content`
                SET `url` = :url, `alias` = :url
                WHERE `is_frontend` = 1
                    AND `url` = :legacyUrl
                    AND NOT EXISTS (
                        SELECT 1 FROM (
                            SELECT `id` FROM `content` WHERE `is_frontend` = 1 AND `url` = :url
                        ) AS `existing`
                    )
            SQL,
            [
                'url' => self::URL_MAILING,
                'legacyUrl' => self::URL_MAILING_LEGACY,
            ],
        );
    }

    /**
     * Текстовый материал клиентской части первого уровня; title/description/keywords совпадают с заголовком.
     */
    private function insertContent(string $url, string $title, string $body): void
    {
        $this->addSql(
            <<<'SQL'
                INSERT INTO `content` (
                    `count`,
                    `url`,
                    `level`,
                    `alias`,
                    `value`,
                    `parent`,
                    `description`,
                    `is_frontend`,
                    `content_type`,
                    `content`,
                    `title_tag`,
                    `description_tag`,
                    `keywords_tag`,
                    `author_tag`,
                    `main_flag`,
                    `modules_array`,
                    `css_js`,
                    `robots_tag`,
                    `system_flag`,
                    `published_flag`,
                    `open`,
                    `time_created`,
                    `time_edited`,
                    `order`
                )
                SELECT
                    0,
                    :url,
                    1,
                    :url,
                    :title,
                    0,
                    :title,
                    1,
                    'text',
                    :body,
                    :title,
                    :title,
                    :title,
                    '',
                    0,
                    '[]',
                    '',
                    '',
                    0,
                    1,
                    0,
                    :time,
                    :time,
                    1
                FROM DUAL
                WHERE NOT EXISTS (
                    SELECT 1 FROM `content` WHERE `is_frontend` = 1 AND `url` = :url
                )
            SQL,
            [
                'url' => $url,
                'title' => $title,
                'body' => $body,
                'time' => self::CONTENT_TIME,
            ],
        );
    }

    /**
     * Доступ к материалу для корневой группы («Все пользователи», parent = 0), как у пользовательского соглашения.
     */
    private function grantRootGroupAccess(string $url): void
    {
        $this->addSql(
            <<<'SQL'
                INSERT INTO `content_access` (`content_id`, `group_id`)
                SELECT `c`.`id`, `g`.`id`
                FROM `content` AS `c`
                CROSS JOIN (
                    SELECT `id` FROM `groups` WHERE `parent` = 0 ORDER BY `id` LIMIT 1
                ) AS `g`
                WHERE `c`.`is_frontend` = 1
                    AND `c`.`url` = :url
                    AND NOT EXISTS (
                        SELECT 1 FROM `content_access` AS `ca`
                        WHERE `ca`.`content_id` = `c`.`id` AND `ca`.`group_id` = `g`.`id`
                    )
            SQL,
            ['url' => $url],
        );
    }
}
