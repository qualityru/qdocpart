<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Сертификаты соответствия, шаг 1: новые колонки данных прайс-листов в shop_docpart_prices_data
 * (флаг б.у., картинки, сертификат, доп. поля 1–5) и их регистрация в shop_docpart_prices_cols_types.
 *
 * Отдельная миграция: таблица данных прайсов большая, ALTER может выполняться долго.
 * Уже существующие колонки и строки пропускаются (базы, где dev_sql/1.sql применяли вручную).
 */
final class Version20261012141000 extends AbstractMigration
{
    private const DATA_TABLE = 'shop_docpart_prices_data';

    /** Колонка, после которой встаёт первая новая колонка. */
    private const AFTER_COLUMN = 'min_order';

    /** Тип колонок для shop_docpart_prices_cols_types.alter_sql_text (как у существующих текстовых колонок). */
    private const ALTER_SQL_TEXT = 'TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NULL';

    /**
     * Новые колонки в порядке добавления: имя => [комментарий колонки, название в shop_docpart_prices_cols_types].
     */
    private const COLUMNS = [
        'used' => ['Флаг б.у. товар', 'Флаг б.у. товар'],
        'images' => ['Картинки через запятую', 'Картинки'],
        'certificate' => ['Ссылка на сертификат', 'Сертификат'],
        'dop_1' => ['Доп. поле', 'Доп. поле №1'],
        'dop_2' => ['Доп. поле', 'Доп. поле №2'],
        'dop_3' => ['Доп. поле', 'Доп. поле №3'],
        'dop_4' => ['Доп. поле', 'Доп. поле №4'],
        'dop_5' => ['Доп. поле', 'Доп. поле №5'],
    ];

    public function getDescription(): string
    {
        return 'Add used, images, certificate, dop_1..dop_5 columns to shop_docpart_prices_data and register them in shop_docpart_prices_cols_types.';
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
        $this->addDataColumns();

        foreach (self::COLUMNS as $name => [, $caption]) {
            $this->addSql(
                <<<'SQL'
                    INSERT INTO `shop_docpart_prices_cols_types` (`caption`, `name`, `type`, `alter_sql_text`)
                    SELECT :caption, :name, 'text', :alterSqlText
                    FROM DUAL
                    WHERE NOT EXISTS (
                        SELECT 1 FROM `shop_docpart_prices_cols_types` WHERE `name` = :name
                    )
                SQL,
                [
                    'caption' => $caption,
                    'name' => $name,
                    'alterSqlText' => self::ALTER_SQL_TEXT,
                ],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'DELETE FROM `shop_docpart_prices_cols_types` WHERE `name` IN (:names)',
            ['names' => array_keys(self::COLUMNS)],
            ['names' => ArrayParameterType::STRING],
        );

        $existing = $this->existingColumns(self::DATA_TABLE);
        $drops = [];
        foreach (array_keys(self::COLUMNS) as $name) {
            if (in_array($name, $existing, true)) {
                $drops[] = sprintf('DROP `%s`', $name);
            }
        }
        if ($drops !== []) {
            $this->addSql(sprintf('ALTER TABLE `%s` %s', self::DATA_TABLE, implode(', ', $drops)));
        }
    }

    /**
     * Добавляет отсутствующие колонки одним ALTER (цепочка AFTER сохраняет порядок из COLUMNS).
     */
    private function addDataColumns(): void
    {
        $existing = $this->existingColumns(self::DATA_TABLE);
        $adds = [];
        $after = self::AFTER_COLUMN;
        foreach (self::COLUMNS as $name => [$comment]) {
            if (!in_array($name, $existing, true)) {
                $adds[] = sprintf(
                    'ADD `%s` TEXT CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NULL DEFAULT NULL COMMENT %s AFTER `%s`',
                    $name,
                    $this->connection->quote($comment),
                    $after,
                );
            }
            $after = $name;
        }

        if ($adds === []) {
            $this->write(sprintf('Columns already exist in %s, ALTER skipped.', self::DATA_TABLE));

            return;
        }

        $this->addSql(sprintf('ALTER TABLE `%s` %s', self::DATA_TABLE, implode(', ', $adds)));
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
