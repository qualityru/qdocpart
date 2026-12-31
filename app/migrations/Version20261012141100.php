<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Сертификаты соответствия, шаг 2: настройки прайс-листа для новых колонок —
 * номера колонок файла (shop_docpart_prices.*_col) и таблица значений по умолчанию
 * shop_docpart_prices_default_value.
 *
 * Уже существующие колонки и таблица пропускаются (базы, где dev_sql/1.sql применяли вручную).
 */
final class Version20261012141100 extends AbstractMigration
{
    private const PRICES_TABLE = 'shop_docpart_prices';

    private const DEFAULT_VALUE_TABLE = 'shop_docpart_prices_default_value';

    /** Колонка, после которой встаёт первая новая колонка. */
    private const AFTER_COLUMN = 'storage_col';

    /** Колонки номеров в файле прайса в порядке добавления: имя => название колонки для комментария. */
    private const COL_NUMBER_COLUMNS = [
        'used_col' => 'Флаг б.у. товар',
        'images_col' => 'Картинки',
        'certificate_col' => 'Сертификат',
        'dop_1_col' => 'Доп. поле №1',
        'dop_2_col' => 'Доп. поле №2',
        'dop_3_col' => 'Доп. поле №3',
        'dop_4_col' => 'Доп. поле №4',
        'dop_5_col' => 'Доп. поле №5',
    ];

    public function getDescription(): string
    {
        return 'Add used_col, images_col, certificate_col, dop_1_col..dop_5_col to shop_docpart_prices; create shop_docpart_prices_default_value.';
    }

    /**
     * DDL в MySQL фиксируется неявно, транзакция миграции его не откатит.
     */
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addColNumberColumns();

        $this->addSql(
            <<<'SQL'
                CREATE TABLE IF NOT EXISTS `shop_docpart_prices_default_value` (
                    `id` INT NOT NULL AUTO_INCREMENT,
                    `price_id` INT NOT NULL,
                    `manufacturer_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `article_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `name_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `exist_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `price_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `time_to_exe_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `storage_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `min_order_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `used_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `images_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `certificate_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `dop_1_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `dop_2_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `dop_3_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `dop_4_def` VARCHAR(255) NOT NULL DEFAULT '',
                    `dop_5_def` VARCHAR(255) NOT NULL DEFAULT '',
                    PRIMARY KEY (`id`)
                ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb3 COLLATE = utf8mb3_general_ci
                COMMENT = 'Значение по умолчанию для прайс листов'
            SQL,
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(sprintf('DROP TABLE IF EXISTS `%s`', self::DEFAULT_VALUE_TABLE));

        $existing = $this->existingColumns(self::PRICES_TABLE);
        $drops = [];
        foreach (array_keys(self::COL_NUMBER_COLUMNS) as $name) {
            if (in_array($name, $existing, true)) {
                $drops[] = sprintf('DROP `%s`', $name);
            }
        }
        if ($drops !== []) {
            $this->addSql(sprintf('ALTER TABLE `%s` %s', self::PRICES_TABLE, implode(', ', $drops)));
        }
    }

    /**
     * Добавляет отсутствующие колонки номеров одним ALTER (цепочка AFTER сохраняет порядок).
     */
    private function addColNumberColumns(): void
    {
        $existing = $this->existingColumns(self::PRICES_TABLE);
        $adds = [];
        $after = self::AFTER_COLUMN;
        foreach (self::COL_NUMBER_COLUMNS as $name => $caption) {
            if (!in_array($name, $existing, true)) {
                $adds[] = sprintf(
                    'ADD `%s` INT NULL DEFAULT NULL COMMENT %s AFTER `%s`',
                    $name,
                    $this->connection->quote(sprintf('Номер колонки "%s"', $caption)),
                    $after,
                );
            }
            $after = $name;
        }

        if ($adds === []) {
            $this->write(sprintf('Columns already exist in %s, ALTER skipped.', self::PRICES_TABLE));

            return;
        }

        $this->addSql(sprintf('ALTER TABLE `%s` %s', self::PRICES_TABLE, implode(', ', $adds)));
    }

    /**
     * Имена колонок таблицы в текущей БД.
     * Через information_schema: legacy-таблица не входит в schema_filter, поэтому её нет в $schema.
     *
     * @return list<string>
     */
    private function existingColumns(string $table): array
    {
        return $this->connection->fetchFirstColumn(
            'SELECT `COLUMN_NAME` FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = ?',
            [$table],
        );
    }
}
