<?php

/*
 * Questo file contiene codice derivato dalla libreria SimpleORM
 * (https://github.com/davideairaghi/php) rilasciata sotto licenza Apache License 2.0
 * (fare riferimento alla licenza in third-party-licenses/SimpleOrm/LICENSE).
 *
 * Copyright (c) 2015-present Davide Airaghi.
 *
 * The MIT License
 *
 * Copyright (c) 2020-present Valentino de Lapa.
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 * 
 * MODIFICHE APPORTATE A QUESTO FILE RISPETTO AL CODICE ORIGINALE DI SIMPLEORM\ADAPTERS\ADAPTERMYSQL:
 * - Modifica del namespace per l'integrazione nel SismaFramework.
 * - Implementazione della forte tipizzazione per proprietà e parametri.
 * - Utilizzo degli enum (PHP 8.1+) per le parole chiave e gli operatori SQL nella costruzione delle query.
 * - Implementazione del metodo translateDataType() per mappatura tra DataType enum e tipi PDO.
 * - Implementazione del metodo parseBind() per elaborazione automatica dei parametri di binding.
 * - Implementazione del metodo parseGenericBindType() per rilevamento automatico del tipo di dato.
 * - Aggiunta del supporto fulltext search con opFulltextIndex() e fulltextConditionSintax().
 * - Aggiunta del supporto per decrittazione AES con opDecryptFunction(), opBase64DecodeFunction(), opConvertBlobToHex().
 * - Aggiunta del supporto alle query su colonne JSON con opJsonExtract(), opJsonContains(), opJsonContainsPath(), opJsonIsNull().
 * - Utilizzo dell'attributo #[\Override] per esplicitare i metodi sovrascritti (PHP 8.3+).
 * - Spostamento della parte comune agli adapter basati su PDO in BasePdoAdapter, connessione separata da quella degli
 *   altri adapter e rimozione della registrazione come adapter di default in connect() (v12.22.0).
 */

namespace SismaFramework\Orm\Adapters;

use SismaFramework\Orm\BaseClasses\BasePdoAdapter;
use SismaFramework\Orm\Enumerations\AdapterType;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\ForeignKeyAction;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Enumerations\JsonValueType;
use SismaFramework\Orm\Enumerations\Keyword;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\Enumerations\TextSearchMode;
use SismaFramework\Orm\ExtendedClasses\StandardEntity;
use SismaFramework\Orm\HelperClasses\Schema\ColumnDefinition;
use SismaFramework\Orm\HelperClasses\Schema\ForeignKeyDefinition;
use SismaFramework\Orm\HelperClasses\Schema\IndexDefinition;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;
use SismaFramework\Orm\ResultSets\ResultSetMysql;

/**
 * @internal
 * @author Valentino de Lapa
 */
class AdapterMysql extends BasePdoAdapter
{

    private const int MAXIMUM_IDENTIFIER_LENGTH = 64;

    protected static mixed $connection = null;
    protected string $backtick = "`";
    private ?bool $serverIsMariaDb = null;

    #[\Override]
    protected function createConnection(#[\SensitiveParameter] array $options): \PDO
    {
        $hostname = $options['hostname'] ?? 'localhost';
        $port = $options['port'] ?? null;
        $username = $options['username'] ?? 'root';
        $password = $options['password'] ?? '';
        $database = $options['database'] ?? '';
        $charset = $options['charset'] ?? 'utf8';

        $dsn = 'mysql:' . 'host=' . $hostname . ';' . ($port !== null ? 'port=' . $port . ';' : '') . 'dbname=' . $database . ';' . 'charset=' . $charset;
        $connection = new \PDO($dsn, $username, $password, $this->extractDriverOptions($options));
        $connection->exec('SET names ' . $charset);
        return $connection;
    }

    #[\Override]
    protected function setAdapterType(): AdapterType
    {
        return AdapterType::mysql;
    }

    #[\Override]
    protected function createResultSet(\PDOStatement $statement): ResultSetMysql
    {
        return new ResultSetMysql($statement);
    }

    #[\Override]
    public function escapeIdentifier(string $name): string
    {
        if ($name == '*' || preg_match('#^([0-9]+)$#', $name) || preg_match('#^([0-9]+)\.([0-9]+)$#', $name)) {
            return $name;
        }
        $parts = explode('.', $name);
        foreach ($parts as $key => $value) {
            $parts[$key] = $this->backtick . str_replace($this->backtick, "", parent::escapeIdentifier($value)) . $this->backtick;
        }
        $parsedName = implode('.', $parts);
        return $parsedName;
    }

    #[\Override]
    public function opFulltextIndex(array $columns, Placeholder|string $value, TextSearchMode $textSearchMode, ?string $columnAlias): string
    {
        return $this->fulltextConditionSintax($columns, $value, $textSearchMode) . ' as ' . ($columnAlias ?? '_relevance');
    }

    #[\Override]
    public function fulltextConditionSintax(array $columns, Placeholder|string $value, TextSearchMode $textSearchMode): string
    {
        foreach ($columns as &$column) {
            $column = $this->escapeColumn($column);
        }
        $escapedValue = $this->escapeValue($value, ComparisonOperator::against);
        $condition = Keyword::match->getAdapterVersion($this->adapterType) . ' ' . Keyword::openBlock->getAdapterVersion($this->adapterType) . implode(',', $columns) . Keyword::closeBlock->getAdapterVersion($this->adapterType) . ' ' . ComparisonOperator::against->getAdapterVersion($this->adapterType) . ' ' . Keyword::openBlock->getAdapterVersion($this->adapterType) . $escapedValue . ' ' . $textSearchMode->getAdapterVersion($this->adapterType) . Keyword::closeBlock->getAdapterVersion($this->adapterType);
        return $condition;
    }

    #[\Override]
    public function opDecryptFunction(string $column, string $initializationVectorColumn): string
    {
        return 'AES_DECRYPT' . $this->openBlock() . $this->opBase64DecodeFunction($column) . ', ' . Placeholder::placeholder->getAdapterVersion($this->adapterType) . ', ' . $this->opConvertBlobToHex($initializationVectorColumn) . $this->closeBlock();
    }

    private function opBase64DecodeFunction(string $column): string
    {
        $escapedColumn = $this->escapeColumn($column);
        return 'FROM_BASE64' . $this->openBlock() . $escapedColumn . $this->closeBlock();
    }

    private function opConvertBlobToHex(string $column): string
    {
        $escapedColumn = $this->escapeColumn($column);
        return 'UNHEX' . $this->openBlock() . 'HEX' . $this->openBlock() . $escapedColumn . $this->closeBlock() . $this->closeBlock();
    }

    #[\Override]
    public function opJsonExtract(string $column, Placeholder|string $path, JsonValueType $jsonValueType, ?string $columnAlias = null): string
    {
        $extraction = $this->opJsonExtractFunction($column, $path);
        $typedExtraction = match ($jsonValueType) {
            JsonValueType::json => $extraction,
            JsonValueType::string => $this->opJsonUnquoteFunction($extraction),
            JsonValueType::integer => 'CAST' . $this->openBlock() . $this->opJsonUnquoteFunction($extraction) . ' AS SIGNED' . $this->closeBlock(),
            JsonValueType::decimal => 'CAST' . $this->openBlock() . $this->opJsonUnquoteFunction($extraction) . ' AS DECIMAL(65,30)' . $this->closeBlock(),
            JsonValueType::boolean => $this->openBlock() . $this->opJsonUnquoteFunction($extraction) . " = 'true'" . $this->closeBlock(),
        };
        if ($columnAlias !== null) {
            $typedExtraction .= ' as ' . $this->escapeColumn($columnAlias);
        }
        return $typedExtraction;
    }

    private function opJsonExtractFunction(string $column, Placeholder|string $path): string
    {
        return 'JSON_EXTRACT' . $this->openBlock() . $this->escapeColumn($column) . ', ' . $this->escapeJsonPath($path) . $this->closeBlock();
    }

    private function opJsonUnquoteFunction(string $expression): string
    {
        return 'JSON_UNQUOTE' . $this->openBlock() . $expression . $this->closeBlock();
    }

    #[\Override]
    public function opJsonContains(string $column, Placeholder|string $value, JsonValueType $jsonValueType, Placeholder|string|null $path = null): string
    {
        $escapedValue = $this->escapeValue($value);
        $candidate = match ($jsonValueType) {
            JsonValueType::json => $escapedValue,
            JsonValueType::string => 'JSON_QUOTE' . $this->openBlock() . $escapedValue . $this->closeBlock(),
            JsonValueType::integer, JsonValueType::decimal => 'CAST' . $this->openBlock() . $escapedValue . ' AS CHAR' . $this->closeBlock(),
            JsonValueType::boolean => 'IF' . $this->openBlock() . $escapedValue . ", 'true', 'false'" . $this->closeBlock(),
        };
        $arguments = $this->escapeColumn($column) . ', ' . $candidate;
        if ($path !== null) {
            $arguments .= ', ' . $this->escapeJsonPath($path);
        }
        return 'JSON_CONTAINS' . $this->openBlock() . $arguments . $this->closeBlock();
    }

    #[\Override]
    public function opJsonContainsPath(string $column, Placeholder|string $path): string
    {
        return 'JSON_CONTAINS_PATH' . $this->openBlock() . $this->escapeColumn($column) . ", 'one', " . $this->escapeJsonPath($path) . $this->closeBlock();
    }

    #[\Override]
    public function opJsonIsNull(string $column, Placeholder|string $path): string
    {
        return 'CAST' . $this->openBlock() . 'JSON_TYPE' . $this->openBlock() . $this->opJsonExtractFunction($column, $path) . $this->closeBlock() . ' AS BINARY' . $this->closeBlock() . " = 'NULL'";
    }

    #[\Override]
    public function parseCreateTable(TableDefinition $table): string
    {
        $definitions = array_map(fn(ColumnDefinition $column): string => $this->parseColumnDefinition($column), $table->columns);
        $definitions[] = 'PRIMARY KEY (' . $this->escapeIdentifier($table->primaryKeyColumn) . ')';
        foreach ($table->indexes as $index) {
            $definitions[] = $this->parseIndexDefinition($index);
        }
        return 'CREATE TABLE IF NOT EXISTS ' . $this->escapeIdentifier($table->name) . ' ' . "(\n    " . implode(",\n    ", $definitions) . "\n)" .
                ' ENGINE=InnoDB DEFAULT CHARSET=' . parent::escapeIdentifier($table->characterSet) . ' COLLATE=' . parent::escapeIdentifier($table->collation);
    }

    private function parseColumnDefinition(ColumnDefinition $column): string
    {
        $definition = $this->escapeIdentifier($column->name) . ' ' . $this->parseColumnType($column) . ($column->nullable ? ' NULL' : ' NOT NULL');
        if ($column->autoIncrement) {
            $definition .= ' AUTO_INCREMENT';
        }
        if ($column->hasDefault) {
            $definition .= ' DEFAULT ' . $this->parseDefaultValue($column);
        }
        return $definition;
    }

    private function parseColumnType(ColumnDefinition $column): string
    {
        return match ($column->type) {
            ColumnType::binary => 'VARBINARY(' . $column->length . ')',
            ColumnType::blob => 'LONGBLOB',
            ColumnType::boolean => 'TINYINT(1)',
            ColumnType::date => 'DATE',
            ColumnType::datetime => 'DATETIME',
            ColumnType::decimal => 'DECIMAL(' . $column->precision . ',' . ($column->scale ?? 0) . ')',
            ColumnType::double => 'DOUBLE',
            ColumnType::enumeration => 'ENUM(' . implode(', ', array_map(fn(string $value): string => $this->quoteLiteral($value), $column->enumerationValues)) . ')',
            ColumnType::integer => $column->unsigned ? 'INT UNSIGNED' : 'INT',
            ColumnType::json => 'JSON',
            ColumnType::string => 'VARCHAR(' . $column->length . ')',
            ColumnType::text => 'TEXT',
            ColumnType::time => 'TIME',
        };
    }

    private function parseDefaultValue(ColumnDefinition $column): string
    {
        $literal = match (true) {
            is_bool($column->default) => $column->default ? '1' : '0',
            is_string($column->default) => $this->quoteLiteral($column->default),
            default => (string) $column->default,
        };
        $requiresExpression = in_array($column->type, [ColumnType::blob, ColumnType::text, ColumnType::json], true);
        return $requiresExpression ? '(' . $literal . ')' : $literal;
    }

    private function quoteLiteral(string $value): string
    {
        return "'" . str_replace(['\\', "'"], ['\\\\', "''"], $value) . "'";
    }

    private function parseIndexDefinition(IndexDefinition $index): string
    {
        $indexKeyword = match (true) {
            $index->unique => 'UNIQUE INDEX',
            $index->text => 'FULLTEXT INDEX',
            default => 'INDEX',
        };
        $indexColumns = [];
        foreach ($index->columns as $columnName => $direction) {
            $indexColumns[] = $this->escapeIdentifier($columnName) . ($index->text ? '' : ' ' . $direction->getAdapterVersion($this->adapterType));
        }
        return $indexKeyword . ' ' . $this->escapeIdentifier($this->shortenIdentifier($index->name)) . ' (' . implode(', ', $indexColumns) . ')';
    }

    #[\Override]
    public function shortenIdentifier(string $identifier): string
    {
        if (strlen($identifier) <= self::MAXIMUM_IDENTIFIER_LENGTH) {
            return $identifier;
        }
        $hash = substr(md5($identifier), 0, 8);
        return substr($identifier, 0, self::MAXIMUM_IDENTIFIER_LENGTH - strlen($hash) - 1) . '_' . $hash;
    }

    #[\Override]
    public function parseAddForeignKey(string $tableName, ForeignKeyDefinition $foreignKey): string
    {
        return 'ALTER TABLE ' . $this->escapeIdentifier($tableName) .
                ' ADD CONSTRAINT ' . $this->escapeIdentifier($this->shortenIdentifier($foreignKey->name)) .
                ' FOREIGN KEY (' . $this->escapeIdentifier($foreignKey->column) . ')' .
                ' REFERENCES ' . $this->escapeIdentifier($foreignKey->referencedTable) . ' (' . $this->escapeIdentifier($foreignKey->referencedColumn) . ')' .
                ' ON DELETE ' . $this->parseForeignKeyAction($foreignKey->onDelete) .
                ' ON UPDATE ' . $this->parseForeignKeyAction($foreignKey->onUpdate);
    }

    private function parseForeignKeyAction(ForeignKeyAction $action): string
    {
        return match ($action) {
            ForeignKeyAction::cascade => 'CASCADE',
            ForeignKeyAction::noAction => 'NO ACTION',
            ForeignKeyAction::restrict => 'RESTRICT',
            ForeignKeyAction::setDefault => 'SET DEFAULT',
            ForeignKeyAction::setNull => 'SET NULL',
        };
    }

    #[\Override]
    public function parseDropForeignKey(string $tableName, string $foreignKeyName): string
    {
        return 'ALTER TABLE ' . $this->escapeIdentifier($tableName) . ' DROP FOREIGN KEY ' . $this->escapeIdentifier($foreignKeyName);
    }

    #[\Override]
    public function parseAddColumn(string $tableName, ColumnDefinition $column, ?string $previousColumnName): string
    {
        $position = ($previousColumnName === null) ? ' FIRST' : ' AFTER ' . $this->escapeIdentifier($previousColumnName);
        return 'ALTER TABLE ' . $this->escapeIdentifier($tableName) . ' ADD COLUMN ' . $this->parseColumnDefinition($column) . $position;
    }

    #[\Override]
    public function parseModifyColumn(string $tableName, ColumnDefinition $column): string
    {
        return 'ALTER TABLE ' . $this->escapeIdentifier($tableName) . ' MODIFY COLUMN ' . $this->parseColumnDefinition($column);
    }

    #[\Override]
    public function parseDropColumn(string $tableName, string $columnName): string
    {
        return 'ALTER TABLE ' . $this->escapeIdentifier($tableName) . ' DROP COLUMN ' . $this->escapeIdentifier($columnName);
    }

    #[\Override]
    public function parseAddIndex(string $tableName, IndexDefinition $index): string
    {
        return 'ALTER TABLE ' . $this->escapeIdentifier($tableName) . ' ADD ' . $this->parseIndexDefinition($index);
    }

    #[\Override]
    public function parseDropIndex(string $tableName, string $indexName): string
    {
        return 'ALTER TABLE ' . $this->escapeIdentifier($tableName) . ' DROP INDEX ' . $this->escapeIdentifier($indexName);
    }

    #[\Override]
    public function tableExists(string $table): bool
    {
        $resultSet = $this->select('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . Placeholder::placeholder->getAdapterVersion($this->adapterType), [$table], [DataType::typeString]);
        return ($resultSet !== null) && ($resultSet->numRows() > 0);
    }

    #[\Override]
    public function readTable(string $table): ?TableDefinition
    {
        $tableRows = $this->selectInformationSchema('SELECT TABLE_COLLATION AS table_collation FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ', $table);
        if (empty($tableRows)) {
            return null;
        }
        $indexRows = $this->selectInformationSchema('SELECT INDEX_NAME AS index_name, NON_UNIQUE AS non_unique, COLUMN_NAME AS column_name, COLLATION AS column_order, INDEX_TYPE AS index_type, SUB_PART AS sub_part FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ', $table, ' ORDER BY INDEX_NAME, SEQ_IN_INDEX');
        return new TableDefinition(
                $table,
                implode(',', $this->getIndexColumnNames($indexRows, 'PRIMARY')),
                $this->readColumns($table),
                $this->readForeignKeys($table),
                $this->buildIndexes($indexRows),
                $this->getCharacterSetOfCollation($tableRows[0]->table_collation),
                $tableRows[0]->table_collation);
    }

    private function getCharacterSetOfCollation(string $collation): string
    {
        return explode('_', $collation, 2)[0];
    }

    private function selectInformationSchema(string $query, string $table, string $orderBy = ''): array
    {
        $resultSet = $this->select($query . Placeholder::placeholder->getAdapterVersion($this->adapterType) . $orderBy, [$table], [DataType::typeString]);
        $rows = [];
        while (($resultSet !== null) && ($row = $resultSet->fetch()) !== null) {
            $rows[] = $row;
        }
        return $rows;
    }

    private function getIndexColumnNames(array $indexRows, string $indexName): array
    {
        $indexColumnNames = [];
        foreach ($indexRows as $indexRow) {
            if ($indexRow->index_name === $indexName) {
                $indexColumnNames[] = $indexRow->column_name;
            }
        }
        return $indexColumnNames;
    }

    private function readColumns(string $table): array
    {
        $jsonColumnNames = $this->readJsonValidatedColumnNames($table);
        $columnRows = $this->selectInformationSchema('SELECT COLUMN_NAME AS column_name, DATA_TYPE AS data_type, COLUMN_TYPE AS column_type, IS_NULLABLE AS is_nullable, COLUMN_DEFAULT AS column_default, EXTRA AS extra, CHARACTER_MAXIMUM_LENGTH AS character_maximum_length, NUMERIC_PRECISION AS numeric_precision, NUMERIC_SCALE AS numeric_scale FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ', $table, ' ORDER BY ORDINAL_POSITION');
        return array_map(fn(StandardEntity $columnRow): ColumnDefinition => $this->buildColumn($columnRow, in_array($columnRow->column_name, $jsonColumnNames, true)), $columnRows);
    }

    private function readJsonValidatedColumnNames(string $table): array
    {
        if ($this->serverIsMariaDb() === false) {
            return [];
        }
        $checkRows = $this->selectInformationSchema('SELECT c.CHECK_CLAUSE AS check_clause FROM information_schema.TABLE_CONSTRAINTS t JOIN information_schema.CHECK_CONSTRAINTS c ON c.CONSTRAINT_SCHEMA = t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME = t.CONSTRAINT_NAME AND c.TABLE_NAME = t.TABLE_NAME WHERE t.CONSTRAINT_TYPE = \'CHECK\' AND t.TABLE_SCHEMA = DATABASE() AND t.TABLE_NAME = ', $table);
        $jsonColumnNames = [];
        foreach ($checkRows as $checkRow) {
            if (preg_match('/^json_valid\(`((?:[^`]|``)+)`\)$/i', trim($checkRow->check_clause), $matches) === 1) {
                $jsonColumnNames[] = str_replace('``', '`', $matches[1]);
            }
        }
        return $jsonColumnNames;
    }

    private function serverIsMariaDb(): bool
    {
        if ($this->serverIsMariaDb === null) {
            $resultSet = $this->select('SELECT VERSION() AS version');
            $versionRow = ($resultSet !== null) ? $resultSet->fetch() : null;
            $this->serverIsMariaDb = ($versionRow !== null) && str_contains(strtolower((string) $versionRow->version), 'mariadb');
        }
        return $this->serverIsMariaDb;
    }

    private function buildColumn(StandardEntity $columnRow, bool $jsonValidated): ColumnDefinition
    {
        $dataType = strtolower($columnRow->data_type);
        $columnType = strtolower($columnRow->column_type);
        $type = $jsonValidated ? ColumnType::json : $this->convertToColumnType($dataType, $columnType);
        $default = $this->parseColumnDefault($columnRow, $type);
        return new ColumnDefinition(
                $columnRow->column_name,
                $type,
                $columnRow->is_nullable === 'YES',
                str_contains(strtolower((string) $columnRow->extra), 'auto_increment'),
                str_contains($columnType, 'unsigned'),
                $this->getColumnLength($type, $dataType, $columnRow),
                ($type === ColumnType::decimal) ? (int) $columnRow->numeric_precision : null,
                ($type === ColumnType::decimal) ? (int) $columnRow->numeric_scale : null,
                ($type === ColumnType::enumeration) ? $this->parseEnumerationValues($columnRow->column_type) : [],
                $default !== null,
                $default,
                $columnType);
    }

    private function convertToColumnType(string $dataType, string $columnType): ?ColumnType
    {
        return match (true) {
            str_starts_with($columnType, 'tinyint(1)') => ColumnType::boolean,
            in_array($dataType, ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint'], true) => ColumnType::integer,
            in_array($dataType, ['char', 'varchar', 'tinytext'], true) => ColumnType::string,
            in_array($dataType, ['text', 'mediumtext', 'longtext'], true) => ColumnType::text,
            in_array($dataType, ['binary', 'varbinary'], true) => ColumnType::binary,
            in_array($dataType, ['tinyblob', 'blob', 'mediumblob', 'longblob'], true) => ColumnType::blob,
            in_array($dataType, ['double', 'float', 'real'], true) => ColumnType::double,
            in_array($dataType, ['datetime', 'timestamp'], true) => ColumnType::datetime,
            $dataType === 'decimal' => ColumnType::decimal,
            $dataType === 'enum' => ColumnType::enumeration,
            $dataType === 'date' => ColumnType::date,
            $dataType === 'time' => ColumnType::time,
            $dataType === 'json' => ColumnType::json,
            default => null,
        };
    }

    private function getColumnLength(?ColumnType $type, string $dataType, StandardEntity $columnRow): ?int
    {
        return match (true) {
            in_array($type, [ColumnType::string, ColumnType::binary], true) => (int) $columnRow->character_maximum_length,
            $type === ColumnType::integer => match ($dataType) {
                'tinyint' => 1,
                'smallint' => 2,
                'mediumint' => 3,
                'bigint' => 8,
                default => null,
            },
            default => null,
        };
    }

    private function parseEnumerationValues(string $columnType): array
    {
        preg_match_all("/'((?:[^']|'')*)'/", $columnType, $matches);
        return array_map(fn(string $value): string => str_replace(["''", '\\\\'], ["'", '\\'], $value), $matches[1]);
    }

    private function parseColumnDefault(StandardEntity $columnRow, ?ColumnType $type): bool|int|float|string|null
    {
        $default = $columnRow->column_default;
        if (($default === null) || ($this->serverIsMariaDb() && ($default === 'NULL'))) {
            return null;
        } elseif ($this->serverIsMariaDb()) {
            $default = $this->parseQuotedLiteral($default);
        } elseif (str_contains(strtolower((string) $columnRow->extra), 'default_generated')) {
            $default = $this->parseQuotedLiteral(stripslashes($default));
        }
        return match ($type) {
            ColumnType::boolean => (bool) (int) $default,
            ColumnType::integer => (int) $default,
            ColumnType::double, ColumnType::decimal => (float) $default,
            default => (string) $default,
        };
    }

    private function parseQuotedLiteral(string $expression): string
    {
        if (preg_match("/^(?:_[a-z0-9]+)?'(.*)'$/s", $expression, $matches) === 1) {
            return preg_replace_callback("/\\\\(.)|''/s", fn(array $escape): string => ($escape[0] === "''") ? "'" : $escape[1], $matches[1]);
        }
        return $expression;
    }

    #[\Override]
    public function tableHasRows(string $table): bool
    {
        $resultSet = $this->select('SELECT 1 FROM ' . $this->escapeIdentifier($table) . ' LIMIT 1');
        return ($resultSet !== null) && ($resultSet->numRows() > 0);
    }

    private function readForeignKeys(string $table): array
    {
        $foreignKeyRows = $this->selectInformationSchema('SELECT k.CONSTRAINT_NAME AS constraint_name, k.COLUMN_NAME AS column_name, k.REFERENCED_TABLE_NAME AS referenced_table_name, k.REFERENCED_COLUMN_NAME AS referenced_column_name, r.UPDATE_RULE AS update_rule, r.DELETE_RULE AS delete_rule FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME WHERE k.REFERENCED_TABLE_NAME IS NOT NULL AND k.TABLE_SCHEMA = DATABASE() AND k.TABLE_NAME = ', $table, ' ORDER BY k.CONSTRAINT_NAME, k.ORDINAL_POSITION');
        $groupedRows = [];
        foreach ($foreignKeyRows as $foreignKeyRow) {
            $groupedRows[$foreignKeyRow->constraint_name][] = $foreignKeyRow;
        }
        $foreignKeys = [];
        foreach ($groupedRows as $constraintName => $rows) {
            $foreignKeys[] = new ForeignKeyDefinition(
                    (string) $constraintName,
                    implode(',', array_map(fn(StandardEntity $row): string => $row->column_name, $rows)),
                    $rows[0]->referenced_table_name,
                    implode(',', array_map(fn(StandardEntity $row): string => $row->referenced_column_name, $rows)),
                    $this->convertToForeignKeyAction($rows[0]->delete_rule),
                    $this->convertToForeignKeyAction($rows[0]->update_rule));
        }
        return $foreignKeys;
    }

    private function convertToForeignKeyAction(string $rule): ForeignKeyAction
    {
        return match (strtoupper($rule)) {
            'CASCADE' => ForeignKeyAction::cascade,
            'SET NULL' => ForeignKeyAction::setNull,
            'SET DEFAULT' => ForeignKeyAction::setDefault,
            'NO ACTION' => ForeignKeyAction::noAction,
            default => ForeignKeyAction::restrict,
        };
    }

    private function buildIndexes(array $indexRows): array
    {
        $groupedRows = [];
        foreach ($indexRows as $indexRow) {
            if ($indexRow->index_name !== 'PRIMARY') {
                $groupedRows[$indexRow->index_name][] = $indexRow;
            }
        }
        $indexes = [];
        foreach ($groupedRows as $indexName => $rows) {
            $columns = [];
            foreach ($rows as $row) {
                $columnKey = ($row->column_name ?? '(expression)') . (($row->sub_part !== null) ? '(' . $row->sub_part . ')' : '');
                $columns[$columnKey] = ($row->column_order === 'D') ? Indexing::desc : Indexing::asc;
            }
            $indexes[] = new IndexDefinition((string) $indexName, $columns, (int) $rows[0]->non_unique === 0, strtoupper($rows[0]->index_type) === 'FULLTEXT');
        }
        return $indexes;
    }
}
