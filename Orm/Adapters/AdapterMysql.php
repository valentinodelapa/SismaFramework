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
use SismaFramework\Orm\Enumerations\JsonValueType;
use SismaFramework\Orm\Enumerations\Keyword;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\Enumerations\TextSearchMode;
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
        return $indexKeyword . ' ' . $this->escapeIdentifier($this->limitIdentifierLength($index->name)) . ' (' . implode(', ', $indexColumns) . ')';
    }

    private function limitIdentifierLength(string $identifier): string
    {
        if (strlen($identifier) <= self::MAXIMUM_IDENTIFIER_LENGTH) {
            return $identifier;
        }
        $hash = substr(md5($identifier), 0, 8);
        return substr($identifier, 0, self::MAXIMUM_IDENTIFIER_LENGTH - strlen($hash) - 1) . '_' . $hash;
    }

    #[\Override]
    public function parseAddForeignKey(TableDefinition $table, ForeignKeyDefinition $foreignKey): string
    {
        return 'ALTER TABLE ' . $this->escapeIdentifier($table->name) .
                ' ADD CONSTRAINT ' . $this->escapeIdentifier($this->limitIdentifierLength($foreignKey->name)) .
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
    public function tableExists(string $table): bool
    {
        $resultSet = $this->select('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . Placeholder::placeholder->getAdapterVersion($this->adapterType), [$table], [DataType::typeString]);
        return ($resultSet !== null) && ($resultSet->numRows() > 0);
    }
}
