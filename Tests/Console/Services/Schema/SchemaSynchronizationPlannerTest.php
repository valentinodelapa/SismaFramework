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
use SismaFramework\Console\Services\Schema\SchemaSynchronizationPlanner;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\ForeignKeyAction;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\HelperClasses\Schema\ColumnDefinition;
use SismaFramework\Orm\HelperClasses\Schema\ForeignKeyDefinition;
use SismaFramework\Orm\HelperClasses\Schema\IndexDefinition;
use SismaFramework\Orm\HelperClasses\Schema\SchemaComparator;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;

/**
 * @author Valentino de Lapa
 */
class SchemaSynchronizationPlannerTest extends TestCase
{

    private function createPlanner(bool $tablesHaveRows = false): SchemaSynchronizationPlanner
    {
        $adapterStub = $this->createStub(BaseAdapter::class);
        $adapterStub->method('parseCreateTable')->willReturnCallback(fn(TableDefinition $table): string => 'CREATE ' . $table->name);
        $adapterStub->method('parseAddColumn')->willReturnCallback(fn(string $table, ColumnDefinition $column, ?string $previous): string => 'ADD COLUMN ' . $table . '.' . $column->name . ' AFTER ' . ($previous ?? '-'));
        $adapterStub->method('parseModifyColumn')->willReturnCallback(fn(string $table, ColumnDefinition $column): string => 'MODIFY ' . $table . '.' . $column->name);
        $adapterStub->method('parseDropColumn')->willReturnCallback(fn(string $table, string $column): string => 'DROP COLUMN ' . $table . '.' . $column);
        $adapterStub->method('parseAddIndex')->willReturnCallback(fn(string $table, IndexDefinition $index): string => 'ADD INDEX ' . $table . '.' . $index->name);
        $adapterStub->method('parseDropIndex')->willReturnCallback(fn(string $table, string $index): string => 'DROP INDEX ' . $table . '.' . $index);
        $adapterStub->method('parseAddForeignKey')->willReturnCallback(fn(string $table, ForeignKeyDefinition $foreignKey): string => 'ADD FOREIGN KEY ' . $table . '.' . $foreignKey->name);
        $adapterStub->method('parseDropForeignKey')->willReturnCallback(fn(string $table, string $foreignKey): string => 'DROP FOREIGN KEY ' . $table . '.' . $foreignKey);
        $adapterStub->method('tableHasRows')->willReturn($tablesHaveRows);
        return new SchemaSynchronizationPlanner($adapterStub, new SchemaComparator(fn(string $identifier): string => $identifier));
    }

    private function buildTable(string $name, array $columns, array $foreignKeys = [], array $indexes = []): TableDefinition
    {
        return new TableDefinition($name, 'id', $columns, $foreignKeys, $indexes, 'utf8mb4', 'utf8mb4_unicode_ci');
    }

    private function buildPrimaryKey(bool $unsigned = true): ColumnDefinition
    {
        return new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: $unsigned);
    }

    private function buildReference(bool $unsigned = true): ColumnDefinition
    {
        return new ColumnDefinition('parent_id', ColumnType::integer, unsigned: $unsigned);
    }

    private function buildParentForeignKey(string $name = 'fk_child_parent_id', ForeignKeyAction $onUpdate = ForeignKeyAction::cascade): ForeignKeyDefinition
    {
        return new ForeignKeyDefinition($name, 'parent_id', 'parent', 'id', onUpdate: $onUpdate);
    }

    public function testStatementsAreOrderedSoThatDependenciesExist(): void
    {
        $expectedTables = [
            $this->buildTable('parent', [$this->buildPrimaryKey()]),
            $this->buildTable('child', [$this->buildPrimaryKey(), $this->buildReference(), new ColumnDefinition('title', ColumnType::string, length: 100)],
                    [$this->buildParentForeignKey()], [new IndexDefinition('child_title_index', ['title' => Indexing::asc, 'id' => Indexing::asc])]),
            $this->buildTable('orphan', [$this->buildPrimaryKey(), $this->buildReference()], [new ForeignKeyDefinition('fk_orphan_parent_id', 'parent_id', 'parent', 'id')]),
        ];
        $actualTables = [
            'child' => $this->buildTable('child', [$this->buildPrimaryKey(), $this->buildReference(), new ColumnDefinition('title', ColumnType::string, length: 50)],
                    [$this->buildParentForeignKey('legacy_parent', ForeignKeyAction::restrict)], [new IndexDefinition('child_title_index', ['title' => Indexing::asc])]),
            'parent' => $this->buildTable('parent', [$this->buildPrimaryKey()]),
        ];

        $plan = $this->createPlanner()->plan($expectedTables, $actualTables, false);

        $this->assertSame([
            'DROP FOREIGN KEY child.legacy_parent',
            'DROP INDEX child.child_title_index',
            'CREATE orphan',
            'MODIFY child.title',
            'ADD INDEX child.child_title_index',
            'ADD FOREIGN KEY orphan.fk_orphan_parent_id',
            'ADD FOREIGN KEY child.fk_child_parent_id',
                ], $plan->statements);
        $this->assertSame(['orphan'], $plan->createdTableNames);
        $this->assertSame(['child'], $plan->alteredTableNames);
        $this->assertSame(['parent'], $plan->existingTableNames);
        $this->assertSame([], $plan->skippedChanges);
    }

    public function testDestructiveChangesAreSkippedUnlessIncluded(): void
    {
        $expectedTables = [$this->buildTable('sample', [$this->buildPrimaryKey()])];
        $actualTables = ['sample' => $this->buildTable('sample', [$this->buildPrimaryKey(), new ColumnDefinition('legacy', ColumnType::string, true, length: 10)])];

        $safePlan = $this->createPlanner()->plan($expectedTables, $actualTables, false);
        $destructivePlan = $this->createPlanner()->plan($expectedTables, $actualTables, true);

        $this->assertSame([], $safePlan->statements);
        $this->assertSame(['drop the undeclared column sample.legacy'], $safePlan->skippedChanges);
        $this->assertSame(['sample'], $safePlan->existingTableNames);
        $this->assertSame(['DROP COLUMN sample.legacy'], $destructivePlan->statements);
        $this->assertSame([], $destructivePlan->skippedChanges);
        $this->assertSame(['sample'], $destructivePlan->alteredTableNames);
    }

    public function testForeignKeysDependingOnSkippedColumnChangesAreNotRecreated(): void
    {
        $expectedTables = [
            $this->buildTable('parent', [$this->buildPrimaryKey()]),
            $this->buildTable('child', [$this->buildPrimaryKey(), $this->buildReference()], [$this->buildParentForeignKey()]),
        ];
        $actualTables = [
            'parent' => $this->buildTable('parent', [$this->buildPrimaryKey(false)]),
            'child' => $this->buildTable('child', [$this->buildPrimaryKey(), $this->buildReference(false)], [$this->buildParentForeignKey('legacy_parent', ForeignKeyAction::restrict)]),
        ];

        $plan = $this->createPlanner()->plan($expectedTables, $actualTables, false);

        $this->assertSame([], $plan->statements);
        $this->assertCount(3, $plan->skippedChanges);
        $this->assertStringContainsString('depends on a skipped column change', $plan->skippedChanges[2]);
    }

    public function testForeignKeysOnModifiedColumnsAreSuspendedAndRestored(): void
    {
        $expectedTables = [
            $this->buildTable('parent', [$this->buildPrimaryKey()]),
            $this->buildTable('child', [$this->buildPrimaryKey(), $this->buildReference()], [$this->buildParentForeignKey()]),
        ];
        $actualTables = [
            'parent' => $this->buildTable('parent', [$this->buildPrimaryKey(false)]),
            'child' => $this->buildTable('child', [$this->buildPrimaryKey(), $this->buildReference(false)], [$this->buildParentForeignKey('legacy_parent')]),
        ];

        $plan = $this->createPlanner()->plan($expectedTables, $actualTables, true);

        $this->assertSame([
            'DROP FOREIGN KEY child.legacy_parent',
            'MODIFY parent.id',
            'MODIFY child.parent_id',
            'ADD FOREIGN KEY child.legacy_parent',
                ], $plan->statements);
        $this->assertEqualsCanonicalizing(['parent', 'child'], $plan->alteredTableNames);
    }

    public function testRequiredDateColumnsAreNotAddedToTablesWithRows(): void
    {
        $expectedTables = [$this->buildTable('sample', [
                $this->buildPrimaryKey(),
                new ColumnDefinition('created_at', ColumnType::datetime),
                new ColumnDefinition('title', ColumnType::string, length: 10),
                    ], indexes: [new IndexDefinition('sample_created_at_index', ['created_at' => Indexing::asc])])];
        $actualTables = ['sample' => $this->buildTable('sample', [$this->buildPrimaryKey()])];

        $emptyTablePlan = $this->createPlanner()->plan($expectedTables, $actualTables, false);
        $tableWithRowsPlan = $this->createPlanner(true)->plan($expectedTables, $actualTables, false);

        $this->assertCount(3, $emptyTablePlan->statements);
        $this->assertSame(['ADD COLUMN sample.title AFTER id'], $tableWithRowsPlan->statements);
        $this->assertCount(2, $tableWithRowsPlan->notices);
        $this->assertStringContainsString('needs a value', $tableWithRowsPlan->notices[0]);
        $this->assertStringContainsString('uses a column that is not added', $tableWithRowsPlan->notices[1]);
    }

    public function testComparisonNoticesAreCollected(): void
    {
        $expectedTables = [$this->buildTable('sample', [$this->buildPrimaryKey()])];
        $actualTables = ['sample' => new TableDefinition('sample', 'id', [$this->buildPrimaryKey()], [], [], 'latin1', 'latin1_swedish_ci')];

        $plan = $this->createPlanner()->plan($expectedTables, $actualTables, false);

        $this->assertCount(1, $plan->notices);
        $this->assertStringContainsString('latin1_swedish_ci', $plan->notices[0]);
    }
}
