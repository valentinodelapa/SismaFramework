<?php

/*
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
 */

namespace SismaFramework\Tests\Orm\Integration;

use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Schema\SchemaPlan;
use SismaFramework\Console\Services\Schema\SchemaSynchronizationPlanner;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Orm\Adapters\AdapterMysql;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Exceptions\SchemaException;
use SismaFramework\Orm\HelperClasses\Schema\ColumnDefinition;
use SismaFramework\Orm\HelperClasses\Schema\ForeignKeyDefinition;
use SismaFramework\Orm\HelperClasses\Schema\IndexDefinition;
use SismaFramework\Orm\HelperClasses\Schema\SchemaBuilder;
use SismaFramework\Orm\HelperClasses\Schema\SchemaComparator;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;

/**
 * @author Valentino de Lapa
 */
#[RequiresPhpExtension('pdo_mysql')]
class SchemaSynchronizationIntegrationTest extends TestCase
{

    private const array ENTITY_DIRECTORIES = [
        'TestsApplication' . DIRECTORY_SEPARATOR . 'Entities' => 'SismaFramework\\TestsApplication\\Entities\\',
        'Sample' . DIRECTORY_SEPARATOR . 'Entities' => 'SismaFramework\\Sample\\Entities\\',
    ];

    private AdapterMysql $adapter;
    private SchemaBuilder $schemaBuilder;
    private SchemaComparator $schemaComparator;
    private SchemaSynchronizationPlanner $planner;

    #[\Override]
    public function setUp(): void
    {
        $hostname = (string) getenv('ORM_TEST_DATABASE_HOST');
        if ($hostname === '') {
            $this->markTestSkipped('ORM_TEST_DATABASE_HOST is not set');
        }
        $configStub = $this->createConfigStub();
        Config::setInstance($configStub);
        AdapterMysql::setConnection(null);
        $this->adapter = new AdapterMysql([
            'hostname' => $hostname,
            'port' => getenv('ORM_TEST_DATABASE_PORT') ?: null,
            'database' => getenv('ORM_TEST_DATABASE_NAME') ?: 'sisma_framework_test',
            'username' => getenv('ORM_TEST_DATABASE_USERNAME') ?: 'root',
            'password' => (string) getenv('ORM_TEST_DATABASE_PASSWORD'),
            'charset' => 'utf8mb4',
        ]);
        BaseAdapter::setDefault($this->adapter);
        $this->schemaBuilder = new SchemaBuilder($configStub);
        $this->schemaComparator = new SchemaComparator($this->adapter->shortenIdentifier(...));
        $this->planner = new SchemaSynchronizationPlanner($this->adapter, $this->schemaComparator);
        $this->dropAllTables();
    }

    private function createConfigStub(): Config
    {
        $logDirectoryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('log_', true) . DIRECTORY_SEPARATOR;
        $referenceCacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('cache_', true) . DIRECTORY_SEPARATOR;
        $settings = [
            'defaultPrimaryKeyPropertyName' => 'id',
            'developmentEnvironment' => false,
            'documentNamespace' => 'TestsApplication\\Documents\\',
            'documentPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR,
            'documentReferenceCachePath' => $referenceCacheDirectory . 'documentReferenceCache.json',
            'encryptedPropertyInitializationVectorSuffix' => 'InitializationVector',
            'encryptionAlgorithm' => 'AES-256-CBC',
            'encryptionPassphrase' => 'integration-test-passphrase',
            'entityNamespace' => 'TestsApplication\\Entities\\',
            'entityPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Entities' . DIRECTORY_SEPARATOR,
            'entityReferenceCachePath' => $referenceCacheDirectory . 'entityReferenceCache.json',
            'foreignKeySuffix' => 'Collection',
            'initializationVectorBytes' => 16,
            'logDevelopmentMaxRow' => 100,
            'logDirectoryPath' => $logDirectoryPath,
            'logPath' => $logDirectoryPath . 'log.txt',
            'logProductionMaxRow' => 2,
            'logVerboseActive' => true,
            'modelNamespace' => 'TestsApplication\\Models\\',
            'moduleFolders' => ['SismaFramework'],
            'ormCache' => false,
            'ormSchemaCharacterSet' => 'utf8mb4',
            'ormSchemaCollation' => 'utf8mb4_unicode_ci',
            'ormSchemaDefaultStringLength' => 255,
            'parentPrefixPropertyName' => 'parent',
            'referenceCacheDirectory' => $referenceCacheDirectory,
            'referenceCheckChunkSize' => 1000,
            'rootPath' => dirname(__DIR__, 3) . DIRECTORY_SEPARATOR,
            'sonCollectionPropertyName' => 'sonCollection',
        ];
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnCallback(fn(string $name): mixed => $settings[$name]);
        return $configStub;
    }

    #[\Override]
    public function tearDown(): void
    {
        if (isset($this->adapter)) {
            $this->dropAllTables();
            $this->adapter->close();
        }
    }

    private function dropAllTables(): void
    {
        $resultSet = $this->adapter->select('SELECT TABLE_NAME AS table_name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
        $tableNames = [];
        while (($row = $resultSet->fetch()) !== null) {
            $tableNames[] = $row->table_name;
        }
        $this->adapter->execute('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tableNames as $tableName) {
            $this->adapter->execute('DROP TABLE IF EXISTS ' . $this->adapter->escapeIdentifier($tableName));
        }
        $this->adapter->execute('SET FOREIGN_KEY_CHECKS = 1');
    }

    private function buildEntityTables(): array
    {
        $tables = [];
        foreach (self::ENTITY_DIRECTORIES as $directory => $namespace) {
            foreach (glob(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . $directory . DIRECTORY_SEPARATOR . '*.php') as $file) {
                $entityClass = $namespace . basename($file, '.php');
                try {
                    $tables[] = $this->schemaBuilder->buildTable($entityClass);
                } catch (SchemaException) {
                    continue;
                }
            }
        }
        return $tables;
    }

    private function execute(string ...$statements): void
    {
        foreach ($statements as $statement) {
            $this->assertTrue($this->adapter->execute($statement), $statement . ': ' . $this->adapter->getLastErrorMsg());
        }
    }

    private function planAndApply(array $expectedTables, bool $includeDestructiveChanges): SchemaPlan
    {
        $plan = $this->planner->plan($expectedTables, $this->readTables($expectedTables), $includeDestructiveChanges);
        $this->execute(...$plan->statements);
        return $plan;
    }

    private function readTables(array $tables): array
    {
        $actualTables = [];
        foreach ($tables as $table) {
            $actualTable = $this->adapter->readTable($table->name);
            if ($actualTable !== null) {
                $actualTables[$table->name] = $actualTable;
            }
        }
        return $actualTables;
    }

    private function assertNoDifferences(array $expectedTables): void
    {
        $plan = $this->planner->plan($expectedTables, $this->readTables($expectedTables), true);
        $this->assertSame([], $plan->statements, implode("\n", $plan->statements));
        $this->assertSame([], $plan->notices, implode("\n", $plan->notices));
    }

    private function fetchColumn(string $query): array
    {
        $resultSet = $this->adapter->select($query);
        $values = [];
        while (($row = $resultSet->fetch()) !== null) {
            $values[] = array_values(get_object_vars($row))[0];
        }
        return $values;
    }

    public function testMissingTableIsReadAsNull(): void
    {
        $this->assertNull($this->adapter->readTable('missing_table'));
    }

    public function testGeneratedTablesOfEveryEntityAreReadBackWithoutDifferences(): void
    {
        $tables = $this->buildEntityTables();
        $this->assertGreaterThan(20, count($tables));

        $plan = $this->planAndApply($tables, false);

        $this->assertCount(count($tables), $plan->createdTableNames);
        $this->assertNoDifferences($tables);
    }

    private function buildChildTable(ColumnType $type, array $foreignKeys): TableDefinition
    {
        return new TableDefinition('sync_child', 'id', [
            new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true),
            new ColumnDefinition('sync_parent_id', ColumnType::integer, unsigned: true),
            new ColumnDefinition('label', $type, length: ($type === ColumnType::string) ? 100 : null),
        ], $foreignKeys, [], 'utf8mb4', 'utf8mb4_unicode_ci');
    }

    private function buildExpectedSampleTable(): TableDefinition
    {
        return new TableDefinition('sync_sample', 'id', [
            new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true),
            new ColumnDefinition('title', ColumnType::string, length: 100),
            new ColumnDefinition('body', ColumnType::text, true),
            new ColumnDefinition('status', ColumnType::enumeration, enumerationValues: ['a', 'b', 'c'], hasDefault: true, default: 'a'),
            new ColumnDefinition('counter', ColumnType::integer, hasDefault: true, default: 0),
            new ColumnDefinition('flag', ColumnType::boolean, hasDefault: true, default: true),
            new ColumnDefinition('price', ColumnType::decimal, precision: 10, scale: 2, hasDefault: true, default: 9.99),
            new ColumnDefinition('summary', ColumnType::text, hasDefault: true, default: "It's a \\sample"),
        ], [], [
            new IndexDefinition('sync_sample_title_index', ['title' => Indexing::asc]),
            new IndexDefinition('sync_sample_status_index', ['status' => Indexing::asc, 'counter' => Indexing::desc]),
            new IndexDefinition('sync_sample_counter_unique', ['counter' => Indexing::asc], unique: true),
        ], 'utf8mb4', 'utf8mb4_unicode_ci');
    }

    private function createLegacySampleTable(): void
    {
        $this->execute(
                'CREATE TABLE `sync_sample` (`id` INT NOT NULL AUTO_INCREMENT, `title` VARCHAR(50) NOT NULL, `status` ENUM(\'a\', \'b\') NOT NULL DEFAULT \'a\', `counter` SMALLINT NOT NULL DEFAULT 0, ' .
                '`flag` TINYINT(1) NOT NULL DEFAULT 0, `price` DECIMAL(5,2) NOT NULL DEFAULT 1.50, `legacy_note` VARCHAR(20) NULL, PRIMARY KEY (`id`), INDEX `idx_title` (`title`), INDEX `sync_sample_status_index` (`status`), INDEX `idx_legacy_note` (`legacy_note`)) ' .
                'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
                'INSERT INTO `sync_sample` (`title`, `status`, `counter`, `legacy_note`) VALUES (\'Kept title\', \'b\', 7, \'note\')');
    }

    public function testSafeChangesAreAppliedAndDestructiveChangesAreSkipped(): void
    {
        $this->createLegacySampleTable();
        $expectedTable = $this->buildExpectedSampleTable();

        $plan = $this->planAndApply([$expectedTable], false);

        $this->assertSame(['sync_sample'], $plan->alteredTableNames);
        $this->assertCount(3, $plan->skippedChanges, implode("\n", $plan->skippedChanges));
        $this->assertSame(['Kept title'], $this->fetchColumn('SELECT `title` FROM `sync_sample`'));
        $this->assertSame(['b'], $this->fetchColumn('SELECT `status` FROM `sync_sample`'));
        $this->assertSame(['note'], $this->fetchColumn('SELECT `legacy_note` FROM `sync_sample`'));
        $remainingPlan = $this->planner->plan([$expectedTable], $this->readTables([$expectedTable]), false);
        $this->assertSame([], $remainingPlan->statements, implode("\n", $remainingPlan->statements));
        $this->assertSame($plan->skippedChanges, $remainingPlan->skippedChanges);
    }

    public function testDestructiveChangesAlignTheTableCompletely(): void
    {
        $this->createLegacySampleTable();
        $expectedTable = $this->buildExpectedSampleTable();

        $this->planAndApply([$expectedTable], true);

        $this->assertNoDifferences([$expectedTable]);
        $this->assertSame(['Kept title'], $this->fetchColumn('SELECT `title` FROM `sync_sample`'));
        $this->assertSame([], $this->fetchColumn('SELECT `COLUMN_NAME` FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'sync_sample\' AND COLUMN_NAME = \'legacy_note\''));
    }

    private function createLegacyParentAndChildTables(string $foreignKeyRules): void
    {
        $this->execute(
                'CREATE TABLE `sync_parent` (`id` INT NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
                'CREATE TABLE `sync_child` (`id` INT NOT NULL AUTO_INCREMENT, `sync_parent_id` INT NOT NULL, `label` VARCHAR(50) NOT NULL, PRIMARY KEY (`id`), ' .
                'CONSTRAINT `legacy_child_parent` FOREIGN KEY (`sync_parent_id`) REFERENCES `sync_parent` (`id`) ' . $foreignKeyRules . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
                'INSERT INTO `sync_parent` (`id`) VALUES (1)',
                'INSERT INTO `sync_child` (`sync_parent_id`, `label`) VALUES (1, \'child\')');
    }

    private function buildParentTable(): TableDefinition
    {
        return new TableDefinition('sync_parent', 'id', [
            new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true),
        ], [], [], 'utf8mb4', 'utf8mb4_unicode_ci');
    }

    public function testForeignKeysOnSkippedColumnChangesAreKept(): void
    {
        $this->createLegacyParentAndChildTables('ON DELETE RESTRICT ON UPDATE RESTRICT');
        $tables = [$this->buildParentTable(), $this->buildChildTable(ColumnType::string, [new ForeignKeyDefinition('fk_sync_child_sync_parent_id', 'sync_parent_id', 'sync_parent', 'id')])];

        $plan = $this->planAndApply($tables, false);

        $this->assertNotEmpty($plan->skippedChanges);
        $this->assertSame('legacy_child_parent', $this->adapter->readTable('sync_child')->foreignKeys[0]->name);
    }

    public function testColumnsReferencedByForeignKeysAreModifiedSuspendingTheForeignKeys(): void
    {
        $this->createLegacyParentAndChildTables('ON DELETE RESTRICT ON UPDATE CASCADE');
        $tables = [$this->buildParentTable(), $this->buildChildTable(ColumnType::text, [new ForeignKeyDefinition('fk_sync_child_sync_parent_id', 'sync_parent_id', 'sync_parent', 'id')])];

        $plan = $this->planAndApply($tables, true);

        $this->assertSame([], $plan->skippedChanges);
        $this->assertNoDifferences($tables);
        $this->assertSame('legacy_child_parent', $this->adapter->readTable('sync_child')->foreignKeys[0]->name);
        $this->assertSame(['child'], $this->fetchColumn('SELECT `label` FROM `sync_child`'));
    }

    public function testForeignKeyWithDifferentRulesIsRecreated(): void
    {
        $this->createLegacyParentAndChildTables('ON DELETE CASCADE ON UPDATE CASCADE');
        $tables = [$this->buildParentTable(), $this->buildChildTable(ColumnType::string, [new ForeignKeyDefinition('fk_sync_child_sync_parent_id', 'sync_parent_id', 'sync_parent', 'id')])];

        $this->planAndApply($tables, true);

        $this->assertNoDifferences($tables);
        $this->assertSame('fk_sync_child_sync_parent_id', $this->adapter->readTable('sync_child')->foreignKeys[0]->name);
    }

    public function testMissingNotNullColumnsAreAddedToTablesWithRows(): void
    {
        $this->execute(
                'CREATE TABLE `sync_sample` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
                'INSERT INTO `sync_sample` (`id`) VALUES (1)');
        $expectedTable = new TableDefinition('sync_sample', 'id', [
            new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true),
            new ColumnDefinition('title', ColumnType::string, length: 100),
            new ColumnDefinition('body', ColumnType::text),
            new ColumnDefinition('metadata', ColumnType::json),
            new ColumnDefinition('starts_at', ColumnType::time),
            new ColumnDefinition('status', ColumnType::enumeration, enumerationValues: ['a', 'b']),
        ], [], [], 'utf8mb4', 'utf8mb4_unicode_ci');

        $this->planAndApply([$expectedTable], false);

        $this->assertNoDifferences([$expectedTable]);
    }

    public function testMissingNotNullDateColumnsAreNotAddedToTablesWithRows(): void
    {
        $this->execute(
                'CREATE TABLE `sync_sample` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
                'INSERT INTO `sync_sample` (`id`) VALUES (1)');
        $expectedTable = new TableDefinition('sync_sample', 'id', [
            new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true),
            new ColumnDefinition('created_at', ColumnType::datetime),
            new ColumnDefinition('published_at', ColumnType::datetime, true),
        ], [], [new IndexDefinition('sync_sample_created_at_index', ['created_at' => Indexing::asc])], 'utf8mb4', 'utf8mb4_unicode_ci');

        $plan = $this->planAndApply([$expectedTable], true);

        $this->assertCount(2, $plan->notices);
        $this->assertStringContainsString('created_at', $plan->notices[0]);
        $this->assertNotNull($this->findColumn('sync_sample', 'published_at'));
        $this->assertNull($this->findColumn('sync_sample', 'created_at'));
    }

    private function findColumn(string $tableName, string $columnName): ?ColumnDefinition
    {
        foreach ($this->adapter->readTable($tableName)->columns as $column) {
            if ($column->name === $columnName) {
                return $column;
            }
        }
        return null;
    }
}
