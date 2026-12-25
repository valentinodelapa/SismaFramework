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

namespace SismaFramework\Tests\Console\Services\Schema;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Schema\SchemaManager;
use SismaFramework\Console\Services\Schema\SchemaPlan;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\NotationManager;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\Exceptions\SchemaException;
use SismaFramework\Orm\HelperClasses\Schema\ForeignKeyDefinition;
use SismaFramework\Orm\HelperClasses\Schema\SchemaBuilder;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Entities\ReferencedSample;

/**
 * @author Valentino de Lapa
 */
class SchemaManagerTest extends TestCase
{

    private function createConfigStub(string $entityPath = 'TestsApplication' . DIRECTORY_SEPARATOR . 'Entities' . DIRECTORY_SEPARATOR): Config
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['entityNamespace', 'TestsApplication\\Entities\\'],
                    ['entityPath', $entityPath],
                    ['moduleFolders', ['SismaFramework']],
                    ['rootPath', dirname(__DIR__, 5) . DIRECTORY_SEPARATOR],
        ]);
        return $configStub;
    }

    private function createSchemaBuilderStub(): SchemaBuilder
    {
        $schemaBuilderStub = $this->createStub(SchemaBuilder::class);
        $schemaBuilderStub->method('buildTable')
                ->willReturnCallback(fn(string $entityClass): TableDefinition => $this->createTable($entityClass));
        return $schemaBuilderStub;
    }

    private function createTable(string $entityClass): TableDefinition
    {
        $tableName = NotationManager::convertEntityNameToTableName($entityClass);
        $foreignKeys = ($entityClass === BaseSample::class) ? [new ForeignKeyDefinition('fk_base_sample_referenced_sample_id', 'referenced_sample_id', 'referenced_sample', 'id')] : [];
        return new TableDefinition($tableName, 'id', [], $foreignKeys, [], 'utf8mb4', 'utf8mb4_unicode_ci');
    }

    private function createAdapterStub(array $existingTables = []): BaseAdapter
    {
        $adapterStub = $this->createStub(BaseAdapter::class);
        $adapterStub->method('parseCreateTable')
                ->willReturnCallback(fn(TableDefinition $table): string => 'CREATE ' . $table->name);
        $adapterStub->method('parseAddForeignKey')
                ->willReturnCallback(fn(string $tableName, ForeignKeyDefinition $foreignKey): string => 'FOREIGN KEY ' . $foreignKey->name);
        $adapterStub->method('tableExists')
                ->willReturnCallback(fn(string $table): bool => in_array($table, $existingTables, true));
        return $adapterStub;
    }

    public function testEmptyDatabaseStatementsCreateEveryTableBeforeForeignKeys(): void
    {
        $schemaManager = new SchemaManager($this->createSchemaBuilderStub(), $this->createAdapterStub(), $this->createConfigStub());

        $statements = $schemaManager->generateEmptyDatabaseStatements();

        $this->assertContains('CREATE base_sample', $statements);
        $this->assertContains('CREATE referenced_sample', $statements);
        $this->assertNotContains('CREATE base_entity', $statements);
        $this->assertSame('FOREIGN KEY fk_base_sample_referenced_sample_id', end($statements));
        $this->assertCount(1, array_filter($statements, fn(string $statement): bool => str_starts_with($statement, 'FOREIGN KEY')));
    }

    public function testPlanContainsOnlyStatementsOfMissingTables(): void
    {
        $adapterStub = $this->createStub(BaseAdapter::class);
        $adapterStub->method('parseCreateTable')
                ->willReturnCallback(fn(TableDefinition $table): string => 'CREATE ' . $table->name);
        $adapterStub->method('parseAddForeignKey')
                ->willReturnCallback(fn(string $tableName, ForeignKeyDefinition $foreignKey): string => 'FOREIGN KEY ' . $foreignKey->name);
        $adapterStub->method('tableExists')
                ->willReturnCallback(fn(string $table): bool => $table !== 'base_sample');
        $schemaManager = new SchemaManager($this->createSchemaBuilderStub(), $adapterStub, $this->createConfigStub());

        $plan = $schemaManager->plan();

        $this->assertSame(['CREATE base_sample', 'FOREIGN KEY fk_base_sample_referenced_sample_id'], $plan->statements);
        $this->assertSame(['base_sample'], $plan->createdTableNames);
        $this->assertContains('referenced_sample', $plan->existingTableNames);
        $this->assertNotContains('base_sample', $plan->existingTableNames);
    }

    public function testApplyExecutesThePlannedStatementsInOrder(): void
    {
        $adapterMock = $this->createMock(BaseAdapter::class);
        $executedStatements = [];
        $adapterMock->expects($this->exactly(2))
                ->method('execute')
                ->willReturnCallback(function (string $statement) use (&$executedStatements): bool {
                    $executedStatements[] = $statement;
                    return true;
                });
        $schemaManager = new SchemaManager($this->createSchemaBuilderStub(), $adapterMock, $this->createConfigStub());

        $schemaManager->apply(new SchemaPlan(['CREATE a', 'FOREIGN KEY b'], ['a'], []));

        $this->assertSame(['CREATE a', 'FOREIGN KEY b'], $executedStatements);
    }

    public function testPlanSynchronizationComparesExistingTablesAndCreatesMissingOnes(): void
    {
        $adapterStub = $this->createAdapterStub();
        $adapterStub->method('shortenIdentifier')->willReturnArgument(0);
        $adapterStub->method('readTable')->willReturnCallback(fn(string $table): ?TableDefinition => ($table === 'base_sample') ? null : $this->createTable('SismaFramework\\TestsApplication\\Entities\\' . NotationManager::convertToStudlyCaps($table)));
        $schemaManager = new SchemaManager($this->createSchemaBuilderStub(), $adapterStub, $this->createConfigStub());

        $plan = $schemaManager->planSynchronization();

        $this->assertSame(['CREATE base_sample', 'FOREIGN KEY fk_base_sample_referenced_sample_id'], $plan->statements);
        $this->assertSame(['base_sample'], $plan->createdTableNames);
        $this->assertContains('referenced_sample', $plan->existingTableNames);
        $this->assertSame([], $plan->alteredTableNames);
    }

    public function testFailedStatementIsReported(): void
    {
        $adapterStub = $this->createAdapterStub();
        $adapterStub->method('execute')->willReturn(false);
        $adapterStub->method('getLastErrorMsg')->willReturn('access denied');
        $schemaManager = new SchemaManager($this->createSchemaBuilderStub(), $adapterStub, $this->createConfigStub());

        $this->expectException(SchemaException::class);
        $this->expectExceptionMessage('access denied (statements already executed: 0)');
        $schemaManager->apply(new SchemaPlan(['CREATE a'], ['a'], []));
    }

    public function testModuleFilterAcceptsOnlyConfiguredModules(): void
    {
        $schemaManager = new SchemaManager($this->createSchemaBuilderStub(), $this->createAdapterStub(), $this->createConfigStub());

        $this->assertNotEmpty($schemaManager->generateEmptyDatabaseStatements('SismaFramework'));
        $this->expectException(SchemaException::class);
        $schemaManager->generateEmptyDatabaseStatements('MissingModule');
    }

    public function testModulesWithoutEntityDirectoryAreSkipped(): void
    {
        $schemaManager = new SchemaManager($this->createSchemaBuilderStub(), $this->createAdapterStub(), $this->createConfigStub('Missing' . DIRECTORY_SEPARATOR . 'Entities' . DIRECTORY_SEPARATOR));

        $this->assertSame([], $schemaManager->generateEmptyDatabaseStatements());
        $this->assertTrue($schemaManager->plan()->isEmpty());
    }

    public function testEntitiesSharingTheSameTableAreRejected(): void
    {
        $schemaBuilderStub = $this->createStub(SchemaBuilder::class);
        $schemaBuilderStub->method('buildTable')
                ->willReturn($this->createTable(ReferencedSample::class));
        $schemaManager = new SchemaManager($schemaBuilderStub, $this->createAdapterStub(), $this->createConfigStub());

        $this->expectException(SchemaException::class);
        $this->expectExceptionMessage('already used by another entity');
        $schemaManager->generateEmptyDatabaseStatements();
    }
}
