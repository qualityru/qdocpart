<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Legacy bridge 2FA: включить плагин и заблокировать отключение через web-UI.
 */
final class Version20260924170000 extends AbstractMigration
{
    private const PLUGIN_SOURCE = '/<backend_dir>/plugins/2fa/plugin.php';

    public function getDescription(): string
    {
        return 'Enable backend 2FA legacy plugin (activated=1) and lock management (control_lock=1).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'UPDATE `plugins` SET `activated` = 1, `control_lock` = 1 WHERE `source` = :source',
            ['source' => self::PLUGIN_SOURCE],
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'UPDATE `plugins` SET `activated` = 0, `control_lock` = 0 WHERE `source` = :source',
            ['source' => self::PLUGIN_SOURCE],
        );
    }
}
