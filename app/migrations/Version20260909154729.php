<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260909154729 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_keys ADD rate_limit_per_minute INT DEFAULT NULL COMMENT \'NULL — default; 0 — без лимита; N — запросов/мин\', ADD rate_limit_per_hour INT DEFAULT NULL COMMENT \'NULL — default; 0 — без лимита; N — запросов/час\', ADD rate_limit_per_day INT DEFAULT NULL COMMENT \'NULL — default; 0 — без лимита; N — запросов/сутки\', ADD rate_limit_per_month INT DEFAULT NULL COMMENT \'NULL — default; 0 — без лимита; N — запросов/календарный месяц (timezone сайта)\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_keys DROP rate_limit_per_minute, DROP rate_limit_per_hour, DROP rate_limit_per_day, DROP rate_limit_per_month');
    }
}
