<?php

/*
 * The MIT License
 *
 * Copyright (c) 2023-present Valentino de Lapa.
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
 */

namespace SismaFramework\Tests\Orm\Adapters;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Orm\Adapters\AdapterMysql;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\BaseClasses\BaseResultSet;
use SismaFramework\Orm\Enumerations\AdapterType;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\ForeignKeyAction;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\ExtendedClasses\StandardEntity;
use SismaFramework\Orm\HelperClasses\Schema\ColumnDefinition;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;

/**
 * @author Valentino de Lapa
 */
class AdapterMysqlSchemaReadingTest extends TestCase
{

    private array $tableRows;
    private array $indexRows;
    private array $columnRows;
    private array $foreignKeyRows;
    private array $checkRows;
    private string $serverVersion;
    private array $selectedQueries;

    #[\Override]
    public function setUp(): void
    {
        $logDirectoryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('log_', true) . DIRECTORY_SEPARATOR;
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['defaultOrmAdapterType', AdapterType::mysql],
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['developmentEnvironment', false],
                    ['logDevelopmentMaxRow', 100],
                    ['logDirectoryPath', $logDirectoryPath],
                    ['logPath', $logDirectoryPath . 'log.txt'],
                    ['logProductionMaxRow', 2],
                    ['logVerboseActive', true],
                    ['ormCache', true],
        ]);
        Config::setInstance($configStub);
        $baseAdapterStub = $this->createStub(BaseAdapter::class);
        BaseAdapter::setDefault($baseAdapterStub);
        AdapterMysql::setConnection($this->createStub(\PDO::class));
        $this->tableRows = [['table_collation' => 'utf8mb4_unicode_ci']];
        $this->indexRows = [$this->buildIndexRow('PRIMARY', 'id', nonUnique: 0)];
        $this->columnRows = [$this->buildColumnRow('id', 'int', 'int unsigned', extra: 'auto_increment')];
        $this->foreignKeyRows = [];
        $this->checkRows = [];
        $this->serverVersion = '8.4.11';
        $this->selectedQueries = [];
    }

    public function testReadTableReturnsNullWhenTheTableDoesNotExist(): void
    {
        $this->tableRows = [];
        $this->assertNull($this->readTable());
        $this->assertCount(1, $this->selectedQueries);
    }

    public function testReadTableBindsTheTableNameToEveryInformationSchemaQuery(): void
    {
        $this->serverVersion = '12.2.2-MariaDB-ubu2404';
        $this->readTable();
        $informationSchemaQueries = array_filter($this->selectedQueries, fn(array $selectedQuery): bool => str_contains($selectedQuery['query'], 'information_schema'));
        $this->assertCount(5, $informationSchemaQueries);
        foreach ($informationSchemaQueries as $selectedQuery) {
            $this->assertStringContainsString('TABLE_SCHEMA = DATABASE()', $selectedQuery['query']);
            $this->assertStringEndsNotWith('= ', $selectedQuery['query']);
            $this->assertSame(['sample_table'], $selectedQuery['bindValues']);
            $this->assertSame([DataType::typeString], $selectedQuery['bindTypes']);
        }
    }

    public function testReadTableReadsCharacterSetCollationAndPrimaryKey(): void
    {
        $table = $this->readTable();
        $this->assertInstanceOf(TableDefinition::class, $table);
        $this->assertSame('sample_table', $table->name);
        $this->assertSame('id', $table->primaryKeyColumn);
        $this->assertSame('utf8mb4', $table->characterSet);
        $this->assertSame('utf8mb4_unicode_ci', $table->collation);
        $this->assertSame([], $table->indexes);
        $this->assertSame([], $table->foreignKeys);
    }

    #[DataProvider('collationProvider')]
    public function testReadTableDerivesTheCharacterSetFromTheCollation(string $collation, string $expectedCharacterSet): void
    {
        $this->tableRows = [['table_collation' => $collation]];
        $table = $this->readTable();
        $this->assertSame($expectedCharacterSet, $table->characterSet);
        $this->assertSame($collation, $table->collation);
    }

    public static function collationProvider(): array
    {
        return [
            'MariaDB default collation' => ['utf8mb4_uca1400_ai_ci', 'utf8mb4'],
            'MySQL default collation' => ['utf8mb4_0900_ai_ci', 'utf8mb4'],
            'legacy collation' => ['utf8mb3_general_ci', 'utf8mb3'],
            'binary collation' => ['binary', 'binary'],
        ];
    }

    public function testReadTableDoesNotJoinTheCollationApplicability(): void
    {
        $this->readTable();
        $this->assertStringNotContainsString('COLLATION_CHARACTER_SET_APPLICABILITY', $this->selectedQueries[0]['query']);
    }

    public function testReadTableJoinsTheColumnsOfACompositePrimaryKey(): void
    {
        $this->indexRows = [
            $this->buildIndexRow('PRIMARY', 'first_id', nonUnique: 0),
            $this->buildIndexRow('PRIMARY', 'second_id', nonUnique: 0),
        ];
        $this->assertSame('first_id,second_id', $this->readTable()->primaryKeyColumn);
    }

    public function testReadTableReadsThePrimaryKeyColumn(): void
    {
        $column = $this->readTable()->columns[0];
        $this->assertSame('id', $column->name);
        $this->assertSame(ColumnType::integer, $column->type);
        $this->assertTrue($column->unsigned);
        $this->assertTrue($column->autoIncrement);
        $this->assertFalse($column->nullable);
        $this->assertNull($column->length);
        $this->assertFalse($column->hasDefault);
        $this->assertSame('int unsigned', $column->nativeType);
    }

    #[DataProvider('columnTypeProvider')]
    public function testReadTableConvertsTheColumnType(string $dataType, string $columnType, ?int $characterMaximumLength, ?ColumnType $expectedType, ?int $expectedLength, bool $expectedUnsigned): void
    {
        $this->columnRows = [$this->buildColumnRow('sample_column', $dataType, $columnType, characterMaximumLength: $characterMaximumLength)];
        $column = $this->readTable()->columns[0];
        $this->assertSame($expectedType, $column->type);
        $this->assertSame($expectedLength, $column->length);
        $this->assertSame($expectedUnsigned, $column->unsigned);
        $this->assertSame(strtolower($columnType), $column->nativeType);
    }

    public static function columnTypeProvider(): array
    {
        return [
            'boolean' => ['tinyint', 'tinyint(1)', null, ColumnType::boolean, null, false],
            'tinyblob' => ['tinyblob', 'tinyblob', 255, ColumnType::blob, null, false],
            'blob' => ['blob', 'blob', 65535, ColumnType::blob, null, false],
            'mediumblob' => ['mediumblob', 'mediumblob', 16777215, ColumnType::blob, null, false],
            'longblob' => ['longblob', 'longblob', 4294967295, ColumnType::blob, null, false],
            'tinyint' => ['tinyint', 'tinyint unsigned', null, ColumnType::integer, 1, true],
            'smallint' => ['smallint', 'smallint', null, ColumnType::integer, 2, false],
            'mediumint' => ['mediumint', 'mediumint', null, ColumnType::integer, 3, false],
            'int' => ['int', 'int', null, ColumnType::integer, null, false],
            'bigint' => ['bigint', 'bigint unsigned', null, ColumnType::integer, 8, true],
            'char' => ['char', 'char(1)', 1, ColumnType::string, 1, false],
            'varchar' => ['varchar', 'varchar(100)', 100, ColumnType::string, 100, false],
            'tinytext' => ['tinytext', 'tinytext', 255, ColumnType::string, 255, false],
            'text' => ['text', 'text', 65535, ColumnType::text, null, false],
            'mediumtext' => ['mediumtext', 'mediumtext', 16777215, ColumnType::text, null, false],
            'longtext' => ['longtext', 'longtext', 4294967295, ColumnType::text, null, false],
            'binary' => ['binary', 'binary(16)', 16, ColumnType::binary, 16, false],
            'varbinary' => ['varbinary', 'varbinary(255)', 255, ColumnType::binary, 255, false],
            'double' => ['double', 'double', null, ColumnType::double, null, false],
            'float' => ['float', 'float', null, ColumnType::double, null, false],
            'datetime' => ['datetime', 'datetime', null, ColumnType::datetime, null, false],
            'timestamp' => ['timestamp', 'timestamp', null, ColumnType::datetime, null, false],
            'date' => ['date', 'date', null, ColumnType::date, null, false],
            'time' => ['time', 'time', null, ColumnType::time, null, false],
            'json' => ['json', 'json', null, ColumnType::json, null, false],
            'uppercase' => ['DATETIME', 'DATETIME', null, ColumnType::datetime, null, false],
            'unsupported' => ['geometry', 'geometry', null, null, null, false],
        ];
    }

    public function testReadTableReadsNullableColumns(): void
    {
        $this->columnRows = [$this->buildColumnRow('description', 'varchar', 'varchar(255)', isNullable: 'YES', characterMaximumLength: 255)];
        $this->assertTrue($this->readTable()->columns[0]->nullable);
    }

    public function testReadTableReadsPrecisionAndScaleOfDecimalColumns(): void
    {
        $this->columnRows = [$this->buildColumnRow('price', 'decimal', 'decimal(10,2)', numericPrecision: 10, numericScale: 2)];
        $column = $this->readTable()->columns[0];
        $this->assertSame(ColumnType::decimal, $column->type);
        $this->assertSame(10, $column->precision);
        $this->assertSame(2, $column->scale);
    }

    public function testReadTableIgnoresPrecisionAndScaleOfNotDecimalColumns(): void
    {
        $this->columnRows = [$this->buildColumnRow('amount', 'int', 'int', numericPrecision: 10, numericScale: 0)];
        $column = $this->readTable()->columns[0];
        $this->assertNull($column->precision);
        $this->assertNull($column->scale);
    }

    public function testReadTableReadsEnumerationValuesPreservingTheirCase(): void
    {
        $this->columnRows = [$this->buildColumnRow('status', 'enum', <<<'COLUMN_TYPE'
                enum('Active','It''s','back\\slash','')
                COLUMN_TYPE)];
        $column = $this->readTable()->columns[0];
        $this->assertSame(ColumnType::enumeration, $column->type);
        $this->assertSame(['Active', "It's", 'back\slash', ''], $column->enumerationValues);
    }

    #[DataProvider('columnDefaultProvider')]
    public function testReadTableConvertsTheColumnDefault(string $dataType, string $columnType, string $columnDefault, string $extra, bool|int|float|string $expectedDefault): void
    {
        $this->columnRows = [$this->buildColumnRow('sample_column', $dataType, $columnType, columnDefault: $columnDefault, extra: $extra)];
        $column = $this->readTable()->columns[0];
        $this->assertTrue($column->hasDefault);
        $this->assertSame($expectedDefault, $column->default);
    }

    public static function columnDefaultProvider(): array
    {
        return [
            'integer' => ['int', 'int', '5', '', 5],
            'true boolean' => ['tinyint', 'tinyint(1)', '1', '', true],
            'false boolean' => ['tinyint', 'tinyint(1)', '0', '', false],
            'double' => ['double', 'double', '1.5', '', 1.5],
            'decimal' => ['decimal', 'decimal(10,2)', '0.00', '', 0.0],
            'string' => ['varchar', 'varchar(255)', 'base sample', '', 'base sample'],
            'enumeration' => ['enum', "enum('A','B')", 'B', '', 'B'],
            'text expression' => ['text', 'text', <<<'DEFAULT'
                    _utf8mb4\'It\\\'s a \\\\sample\'
                    DEFAULT, 'DEFAULT_GENERATED', 'It\'s a \sample'],
            'json expression' => ['json', 'json', <<<'DEFAULT'
                    _utf8mb4\'{\\"key\\": 1}\'
                    DEFAULT, 'DEFAULT_GENERATED', '{"key": 1}'],
            'expression without character set' => ['text', 'text', <<<'DEFAULT'
                    \'plain\'
                    DEFAULT, 'DEFAULT_GENERATED', 'plain'],
            'function expression' => ['datetime', 'datetime', 'CURRENT_TIMESTAMP', 'DEFAULT_GENERATED', 'CURRENT_TIMESTAMP'],
        ];
    }

    #[DataProvider('mariaDbColumnDefaultProvider')]
    public function testReadTableConvertsTheMariaDbColumnDefault(string $dataType, string $columnType, string $columnDefault, bool|int|float|string $expectedDefault): void
    {
        $this->serverVersion = '12.2.2-MariaDB-ubu2404';
        $this->columnRows = [$this->buildColumnRow('sample_column', $dataType, $columnType, columnDefault: $columnDefault)];
        $column = $this->readTable()->columns[0];
        $this->assertTrue($column->hasDefault);
        $this->assertSame($expectedDefault, $column->default);
    }

    public static function mariaDbColumnDefaultProvider(): array
    {
        return [
            'integer' => ['int', 'int(11)', '5', 5],
            'boolean' => ['tinyint', 'tinyint(1)', '1', true],
            'decimal' => ['decimal', 'decimal(10,2)', '0.00', 0.0],
            'double' => ['double', 'double', '1.5', 1.5],
            'string with doubled quote' => ['varchar', 'varchar(255)', <<<'DEFAULT'
                    'It''s a \\sample'
                    DEFAULT, 'It\'s a \sample'],
            'text with escaped quote' => ['text', 'text', <<<'DEFAULT'
                    'It\'s a \\sample'
                    DEFAULT, 'It\'s a \sample'],
            'string null' => ['varchar', 'varchar(10)', "'NULL'", 'NULL'],
            'enumeration' => ['enum', "enum('O','T')", "'O'", 'O'],
            'function expression' => ['datetime', 'datetime', 'current_timestamp()', 'current_timestamp()'],
        ];
    }

    public function testReadTableReadsTheMariaDbNullDefaultAsMissing(): void
    {
        $this->serverVersion = '12.2.2-MariaDB-ubu2404';
        $this->columnRows = [$this->buildColumnRow('description', 'varchar', 'varchar(255)', isNullable: 'YES', columnDefault: 'NULL', characterMaximumLength: 255)];
        $column = $this->readTable()->columns[0];
        $this->assertFalse($column->hasDefault);
        $this->assertNull($column->default);
    }

    public function testReadTableKeepsTheMySqlNullStringDefault(): void
    {
        $this->columnRows = [$this->buildColumnRow('code', 'varchar', 'varchar(10)', columnDefault: 'NULL', characterMaximumLength: 10)];
        $this->assertSame('NULL', $this->readTable()->columns[0]->default);
    }

    public function testReadTableReadsMariaDbJsonValidatedColumnsAsJson(): void
    {
        $this->serverVersion = '12.2.2-MariaDB-ubu2404';
        $this->columnRows = [
            $this->buildColumnRow('payload', 'longtext', 'longtext', characterMaximumLength: 4294967295),
            $this->buildColumnRow('notes', 'longtext', 'longtext', characterMaximumLength: 4294967295),
            $this->buildColumnRow('quoted`name', 'longtext', 'longtext', characterMaximumLength: 4294967295),
        ];
        $this->checkRows = [
            ['check_clause' => 'json_valid(`payload`)'],
            ['check_clause' => '`notes` <> \'\''],
            ['check_clause' => 'json_valid(`quoted``name`)'],
        ];
        $columns = $this->readTable()->columns;
        $this->assertSame(ColumnType::json, $columns[0]->type);
        $this->assertSame(ColumnType::text, $columns[1]->type);
        $this->assertSame(ColumnType::json, $columns[2]->type);
    }

    public function testReadTableDoesNotReadCheckConstraintsOnMySql(): void
    {
        $this->checkRows = [['check_clause' => 'json_valid(`id`)']];
        $this->assertSame(ColumnType::integer, $this->readTable()->columns[0]->type);
        $this->assertSame([], array_filter($this->selectedQueries, fn(array $selectedQuery): bool => str_contains($selectedQuery['query'], 'CHECK_CONSTRAINTS')));
    }

    public function testReadTableQueriesTheServerVersionOnce(): void
    {
        $this->serverVersion = '12.2.2-MariaDB-ubu2404';
        $this->columnRows[] = $this->buildColumnRow('title', 'varchar', 'varchar(255)', columnDefault: "'title'", characterMaximumLength: 255);
        $this->columnRows[] = $this->buildColumnRow('views', 'int', 'int(11)', columnDefault: '0');
        $this->readTable();
        $this->assertCount(1, array_filter($this->selectedQueries, fn(array $selectedQuery): bool => str_contains($selectedQuery['query'], 'VERSION()')));
    }

    public function testReadTableReadsAMissingDefault(): void
    {
        $this->columnRows = [$this->buildColumnRow('title', 'varchar', 'varchar(255)', characterMaximumLength: 255)];
        $column = $this->readTable()->columns[0];
        $this->assertFalse($column->hasDefault);
        $this->assertNull($column->default);
    }

    public function testReadTableKeepsTheColumnOrder(): void
    {
        $this->columnRows[] = $this->buildColumnRow('title', 'varchar', 'varchar(255)', characterMaximumLength: 255);
        $this->columnRows[] = $this->buildColumnRow('body', 'text', 'text');
        $this->assertSame(['id', 'title', 'body'], array_map(fn(ColumnDefinition $column): string => $column->name, $this->readTable()->columns));
    }

    public function testReadTableGroupsTheColumnsOfEachForeignKey(): void
    {
        $this->foreignKeyRows = [
            $this->buildForeignKeyRow('fk_composite', 'first_id', 'referenced_table', 'id_one'),
            $this->buildForeignKeyRow('fk_composite', 'second_id', 'referenced_table', 'id_two'),
            $this->buildForeignKeyRow('fk_single', 'parent_id', 'parent_table', 'id'),
        ];
        $foreignKeys = $this->readTable()->foreignKeys;
        $this->assertCount(2, $foreignKeys);
        $this->assertSame('fk_composite', $foreignKeys[0]->name);
        $this->assertSame('first_id,second_id', $foreignKeys[0]->column);
        $this->assertSame('referenced_table', $foreignKeys[0]->referencedTable);
        $this->assertSame('id_one,id_two', $foreignKeys[0]->referencedColumn);
        $this->assertSame('fk_single', $foreignKeys[1]->name);
        $this->assertSame('parent_id', $foreignKeys[1]->column);
        $this->assertSame('parent_table', $foreignKeys[1]->referencedTable);
        $this->assertSame('id', $foreignKeys[1]->referencedColumn);
    }

    #[DataProvider('foreignKeyRuleProvider')]
    public function testReadTableConvertsTheForeignKeyRules(string $rule, ForeignKeyAction $expectedAction): void
    {
        $this->foreignKeyRows = [
            $this->buildForeignKeyRow('fk_delete', 'parent_id', 'parent_table', 'id', deleteRule: $rule),
            $this->buildForeignKeyRow('fk_update', 'other_id', 'other_table', 'id', updateRule: $rule),
        ];
        $foreignKeys = $this->readTable()->foreignKeys;
        $this->assertSame($expectedAction, $foreignKeys[0]->onDelete);
        $this->assertSame(ForeignKeyAction::cascade, $foreignKeys[0]->onUpdate);
        $this->assertSame(ForeignKeyAction::restrict, $foreignKeys[1]->onDelete);
        $this->assertSame($expectedAction, $foreignKeys[1]->onUpdate);
    }

    public static function foreignKeyRuleProvider(): array
    {
        return [
            'cascade' => ['CASCADE', ForeignKeyAction::cascade],
            'set null' => ['SET NULL', ForeignKeyAction::setNull],
            'set default' => ['SET DEFAULT', ForeignKeyAction::setDefault],
            'no action' => ['NO ACTION', ForeignKeyAction::noAction],
            'restrict' => ['RESTRICT', ForeignKeyAction::restrict],
            'lowercase' => ['cascade', ForeignKeyAction::cascade],
        ];
    }

    public function testReadTableBuildsTheIndexesExcludingThePrimaryKey(): void
    {
        $this->indexRows = [
            $this->buildIndexRow('PRIMARY', 'id', nonUnique: 0),
            $this->buildIndexRow('idx_status', 'status'),
            $this->buildIndexRow('uq_code_name', 'code', nonUnique: 0),
            $this->buildIndexRow('uq_code_name', 'name', nonUnique: 0, columnOrder: 'D'),
            $this->buildIndexRow('ft_title_body', 'title', columnOrder: null, indexType: 'FULLTEXT'),
            $this->buildIndexRow('ft_title_body', 'body', columnOrder: null, indexType: 'FULLTEXT'),
        ];
        $indexes = $this->readTable()->indexes;
        $this->assertCount(3, $indexes);
        $this->assertSame('idx_status', $indexes[0]->name);
        $this->assertSame(['status' => Indexing::asc], $indexes[0]->columns);
        $this->assertFalse($indexes[0]->unique);
        $this->assertFalse($indexes[0]->text);
        $this->assertSame('uq_code_name', $indexes[1]->name);
        $this->assertSame(['code' => Indexing::asc, 'name' => Indexing::desc], $indexes[1]->columns);
        $this->assertTrue($indexes[1]->unique);
        $this->assertFalse($indexes[1]->text);
        $this->assertSame('ft_title_body', $indexes[2]->name);
        $this->assertSame(['title' => Indexing::asc, 'body' => Indexing::asc], $indexes[2]->columns);
        $this->assertFalse($indexes[2]->unique);
        $this->assertTrue($indexes[2]->text);
    }

    public function testReadTableMarksPrefixAndExpressionIndexColumns(): void
    {
        $this->indexRows = [
            $this->buildIndexRow('idx_prefix', 'title', subPart: 10),
            $this->buildIndexRow('idx_expression', null),
        ];
        $indexes = $this->readTable()->indexes;
        $this->assertSame(['title(10)' => Indexing::asc], $indexes[0]->columns);
        $this->assertSame(['(expression)' => Indexing::asc], $indexes[1]->columns);
        $this->assertSame('', $this->readTable()->primaryKeyColumn);
    }

    public function testTableHasRows(): void
    {
        $this->assertTrue($this->buildAdapterSelectingRows([['1' => 1]])->tableHasRows('sample_table'));
        $this->assertFalse($this->buildAdapterSelectingRows([])->tableHasRows('sample_table'));
    }

    public function testTableHasRowsSelectsOneRowOfTheEscapedTable(): void
    {
        $this->buildAdapter(function (string $query): ?BaseResultSet {
            $this->selectedQueries[] = $query;
            return null;
        })->tableHasRows('sample_table');
        $this->assertSame(['SELECT 1 FROM `sample_table` LIMIT 1'], $this->selectedQueries);
    }

    private function readTable(): ?TableDefinition
    {
        return $this->buildAdapter(function (string $query, array $bindValues, array $bindTypes): BaseResultSet {
            $this->selectedQueries[] = ['query' => $query, 'bindValues' => $bindValues, 'bindTypes' => $bindTypes];
            return $this->buildResultSet($this->getInformationSchemaRows($query));
        })->readTable('sample_table');
    }

    private function getInformationSchemaRows(string $query): array
    {
        return match (true) {
            str_contains($query, 'VERSION()') => [['version' => $this->serverVersion]],
            str_contains($query, 'information_schema.CHECK_CONSTRAINTS') => $this->checkRows,
            str_contains($query, 'information_schema.KEY_COLUMN_USAGE') => $this->foreignKeyRows,
            str_contains($query, 'information_schema.STATISTICS') => $this->indexRows,
            str_contains($query, 'information_schema.COLUMNS') => $this->columnRows,
            str_contains($query, 'information_schema.TABLES') => $this->tableRows,
        };
    }

    private function buildAdapterSelectingRows(array $rows): AdapterMysql
    {
        return $this->buildAdapter(fn(): BaseResultSet => $this->buildResultSet($rows));
    }

    private function buildAdapter(\Closure $selector): AdapterMysql
    {
        return new class($selector) extends AdapterMysql {

            public function __construct(private \Closure $selector)
            {
                parent::__construct();
            }

            #[\Override]
            public function select(string $cmd, array $bindValues = [], array $bindTypes = []): ?BaseResultSet
            {
                return ($this->selector)($cmd, $bindValues, $bindTypes);
            }
        };
    }

    private function buildResultSet(array $rows): BaseResultSet
    {
        $standardEntities = array_map(fn(array $row): StandardEntity => $this->buildStandardEntity($row), $rows);
        $resultSet = $this->createStub(BaseResultSet::class);
        $resultSet->method('numRows')
                ->willReturn(count($standardEntities));
        $resultSet->method('fetch')
                ->willReturn(...[...$standardEntities, null]);
        return $resultSet;
    }

    private function buildStandardEntity(array $row): StandardEntity
    {
        $standardEntity = new StandardEntity();
        foreach ($row as $propertyName => $value) {
            $standardEntity->$propertyName = $value;
        }
        return $standardEntity;
    }

    private function buildColumnRow(string $columnName, string $dataType, string $columnType, string $isNullable = 'NO', ?string $columnDefault = null, string $extra = '', ?int $characterMaximumLength = null, ?int $numericPrecision = null, ?int $numericScale = null): array
    {
        return [
            'column_name' => $columnName,
            'data_type' => $dataType,
            'column_type' => $columnType,
            'is_nullable' => $isNullable,
            'column_default' => $columnDefault,
            'extra' => $extra,
            'character_maximum_length' => $characterMaximumLength,
            'numeric_precision' => $numericPrecision,
            'numeric_scale' => $numericScale,
        ];
    }

    private function buildIndexRow(string $indexName, ?string $columnName, int $nonUnique = 1, ?string $columnOrder = 'A', string $indexType = 'BTREE', ?int $subPart = null): array
    {
        return [
            'index_name' => $indexName,
            'non_unique' => $nonUnique,
            'column_name' => $columnName,
            'column_order' => $columnOrder,
            'index_type' => $indexType,
            'sub_part' => $subPart,
        ];
    }

    private function buildForeignKeyRow(string $constraintName, string $columnName, string $referencedTableName, string $referencedColumnName, string $deleteRule = 'RESTRICT', string $updateRule = 'CASCADE'): array
    {
        return [
            'constraint_name' => $constraintName,
            'column_name' => $columnName,
            'referenced_table_name' => $referencedTableName,
            'referenced_column_name' => $referencedColumnName,
            'update_rule' => $updateRule,
            'delete_rule' => $deleteRule,
        ];
    }
}
