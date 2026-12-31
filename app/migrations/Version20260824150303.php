<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260824150303 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE topbar_items CHANGE state_source state_source VARCHAR(32) DEFAULT \'none\' NOT NULL COMMENT \'none|comms|counter|stock\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE topbar_items CHANGE state_source state_source VARCHAR(32) DEFAULT \'none\' NOT NULL COMMENT \'none|ssl|comms|counter|stock\'');
    }
}
