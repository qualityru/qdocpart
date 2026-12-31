<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * config_items: secret_succession → ENV DOCPART_SECRET_SUCCESSION.
 */
final class Version20260915200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migrate config_items secret_succession to ENV with DOCPART_SECRET_SUCCESSION env_name.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_SECRET_SUCCESSION' WHERE `name` = 'secret_succession'"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'php', `env_name` = NULL WHERE `name` = 'secret_succession'"
        );
    }
}
