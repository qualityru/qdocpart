<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260528142800 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create system_access table with indexes and FK to groups.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE system_access (id INT AUTO_INCREMENT NOT NULL, route_name VARCHAR(255) NOT NULL, group_id INT NOT NULL, INDEX IDX_SYSTEM_ACCESS_ROUTE_NAME (route_name), INDEX IDX_SYSTEM_ACCESS_GROUP_ID (group_id), UNIQUE INDEX UNIQ_SYSTEM_ACCESS_ROUTE_GROUP (route_name, group_id), PRIMARY KEY(id), CONSTRAINT FK_SYSTEM_ACCESS_GROUP_ID FOREIGN KEY (group_id) REFERENCES `groups` (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE system_access');
    }
}
