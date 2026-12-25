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

namespace SismaFramework\Console\Services\Schema;

use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\SchemaChangeType;
use SismaFramework\Orm\HelperClasses\Schema\ColumnDefinition;
use SismaFramework\Orm\HelperClasses\Schema\ForeignKeyDefinition;
use SismaFramework\Orm\HelperClasses\Schema\SchemaChange;
use SismaFramework\Orm\HelperClasses\Schema\SchemaComparator;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;
use SismaFramework\Orm\HelperClasses\Schema\TableDifference;

/**
 * @author Valentino de Lapa
 */
class SchemaSynchronizationPlanner
{

    private const array COLUMN_CHANGE_TYPES = [SchemaChangeType::addColumn, SchemaChangeType::modifyColumn, SchemaChangeType::dropColumn];

    public function __construct(private BaseAdapter $adapter, private SchemaComparator $schemaComparator)
    {
        
    }

    public function plan(array $expectedTables, array $actualTables, bool $includeDestructiveChanges): SchemaPlan
    {
        $missingTables = array_values(array_filter($expectedTables, fn(TableDefinition $table): bool => isset($actualTables[$table->name]) === false));
        $differences = $this->compareExistingTables($expectedTables, $actualTables);
        $changes = array_merge(...array_map(fn(TableDifference $difference): array => $difference->changes, $differences));
        $appliedChanges = array_values(array_filter($changes, fn(SchemaChange $change): bool => ($change->destructive === false) || $includeDestructiveChanges));
        $skippedChanges = array_values(array_filter($changes, fn(SchemaChange $change): bool => $change->destructive && ($includeDestructiveChanges === false)));
        $skippedColumnKeys = $this->getColumnKeys($skippedChanges);
        $foreignKeyAdditions = [...$this->buildForeignKeyAdditions($missingTables), ...$this->filterByType($appliedChanges, SchemaChangeType::addForeignKey)];
        $blockedForeignKeyAdditions = array_values(array_filter($foreignKeyAdditions, fn(SchemaChange $change): bool => $this->dependsOnColumns($change->tableName, $change->foreignKey, $skippedColumnKeys)));
        $foreignKeyAdditions = array_values(array_filter($foreignKeyAdditions, fn(SchemaChange $change): bool => in_array($change, $blockedForeignKeyAdditions, true) === false));
        $appliedChanges = $this->withoutRecreationDrops($appliedChanges, $blockedForeignKeyAdditions);
        $unaddableChanges = $this->findUnaddableChanges($appliedChanges);
        $appliedChanges = $this->withoutUnaddableChanges($appliedChanges, $unaddableChanges);
        $suspendedForeignKeys = $this->findForeignKeysToSuspend($actualTables, $appliedChanges);
        return new SchemaPlan(
                $this->buildStatements($missingTables, $appliedChanges, $foreignKeyAdditions, $suspendedForeignKeys),
                $this->getTableNames($missingTables),
                $this->getUnchangedTableNames($expectedTables, $missingTables, $appliedChanges, $suspendedForeignKeys),
                $this->getAlteredTableNames($appliedChanges, $suspendedForeignKeys),
                [
                    ...array_map(fn(SchemaChange $change): string => $change->description, $skippedChanges),
                    ...array_map(fn(SchemaChange $change): string => $change->description . ', which depends on a skipped column change', $blockedForeignKeyAdditions),
                ],
                [
                    ...array_merge(...array_map(fn(TableDifference $difference): array => $difference->notices, $differences)),
                    ...array_map(fn(SchemaChange $change): string => $this->describeUnaddableChange($change), $unaddableChanges),
                ]);
    }

    private function findUnaddableChanges(array $appliedChanges): array
    {
        $unaddableColumns = array_values(array_filter($this->filterByType($appliedChanges, SchemaChangeType::addColumn), fn(SchemaChange $change): bool => $this->requiresValueForExistingRows($change->column) && $this->adapter->tableHasRows($change->tableName)));
        $unaddableColumnKeys = array_map(fn(SchemaChange $change): string => $this->buildColumnKey($change->tableName, $change->column->name), $unaddableColumns);
        $dependentIndexes = array_values(array_filter($this->filterByType($appliedChanges, SchemaChangeType::addIndex), fn(SchemaChange $change): bool => $this->indexUsesColumns($change, $unaddableColumnKeys)));
        return [...$unaddableColumns, ...$dependentIndexes];
    }

    private function withoutUnaddableChanges(array $appliedChanges, array $unaddableChanges): array
    {
        $previousColumnNames = [];
        foreach ($this->filterByType($unaddableChanges, SchemaChangeType::addColumn) as $change) {
            $previousColumnNames[$this->buildColumnKey($change->tableName, $change->column->name)] = $change->previousColumnName;
        }
        $remainingChanges = [];
        foreach ($appliedChanges as $change) {
            if (in_array($change, $unaddableChanges, true)) {
                continue;
            }
            $remainingChanges[] = ($change->type === SchemaChangeType::addColumn) ? $this->withAddedPreviousColumn($change, $previousColumnNames) : $change;
        }
        return $remainingChanges;
    }

    private function withAddedPreviousColumn(SchemaChange $change, array $previousColumnNames): SchemaChange
    {
        $previousColumnName = $change->previousColumnName;
        while (($previousColumnName !== null) && array_key_exists($this->buildColumnKey($change->tableName, $previousColumnName), $previousColumnNames)) {
            $previousColumnName = $previousColumnNames[$this->buildColumnKey($change->tableName, $previousColumnName)];
        }
        return new SchemaChange($change->type, $change->tableName, $change->destructive, $change->description, column: $change->column, previousColumnName: $previousColumnName);
    }

    private function requiresValueForExistingRows(ColumnDefinition $column): bool
    {
        return ($column->nullable === false) && ($column->hasDefault === false) && in_array($column->type, [ColumnType::date, ColumnType::datetime], true);
    }

    private function indexUsesColumns(SchemaChange $change, array $columnKeys): bool
    {
        foreach (array_keys($change->index->columns) as $columnName) {
            if (in_array($this->buildColumnKey($change->tableName, $columnName), $columnKeys, true)) {
                return true;
            }
        }
        return false;
    }

    private function describeUnaddableChange(SchemaChange $change): string
    {
        if ($change->type === SchemaChangeType::addIndex) {
            return $change->description . ' is not applied, because it uses a column that is not added';
        }
        return $change->description . ' is not applied: the table already contains rows, and a date column that is not nullable and has no default needs a value for them; add the column by hand or make the property nullable';
    }

    private function compareExistingTables(array $expectedTables, array $actualTables): array
    {
        $differences = [];
        foreach ($expectedTables as $expectedTable) {
            if (isset($actualTables[$expectedTable->name])) {
                $differences[] = $this->schemaComparator->compare($expectedTable, $actualTables[$expectedTable->name]);
            }
        }
        return $differences;
    }

    private function getColumnKeys(array $changes): array
    {
        $columnKeys = [];
        foreach ($this->filterByType($changes, SchemaChangeType::modifyColumn) as $change) {
            $columnKeys[] = $this->buildColumnKey($change->tableName, $change->column->name);
        }
        return $columnKeys;
    }

    private function buildColumnKey(string $tableName, string $columnName): string
    {
        return $tableName . '.' . $columnName;
    }

    private function filterByType(array $changes, SchemaChangeType ...$types): array
    {
        return array_values(array_filter($changes, fn(SchemaChange $change): bool => in_array($change->type, $types, true)));
    }

    private function buildForeignKeyAdditions(array $tables): array
    {
        $foreignKeyAdditions = [];
        foreach ($tables as $table) {
            foreach ($table->foreignKeys as $foreignKey) {
                $foreignKeyAdditions[] = new SchemaChange(SchemaChangeType::addForeignKey, $table->name, false, 'add the foreign key on ' . $table->name . '.' . $foreignKey->column, foreignKey: $foreignKey);
            }
        }
        return $foreignKeyAdditions;
    }

    private function dependsOnColumns(string $tableName, ForeignKeyDefinition $foreignKey, array $columnKeys): bool
    {
        return in_array($this->buildColumnKey($tableName, $foreignKey->column), $columnKeys, true) ||
                in_array($this->buildColumnKey($foreignKey->referencedTable, $foreignKey->referencedColumn), $columnKeys, true);
    }

    private function withoutRecreationDrops(array $appliedChanges, array $blockedForeignKeyAdditions): array
    {
        $blockedColumnKeys = array_map(fn(SchemaChange $change): string => $this->buildColumnKey($change->tableName, $change->foreignKey->column), $blockedForeignKeyAdditions);
        return array_values(array_filter($appliedChanges, fn(SchemaChange $change): bool => ($change->type !== SchemaChangeType::dropForeignKey) ||
                        $change->destructive ||
                        (in_array($this->buildColumnKey($change->tableName, $change->foreignKey->column), $blockedColumnKeys, true) === false)));
    }

    private function findForeignKeysToSuspend(array $actualTables, array $appliedChanges): array
    {
        $modifiedColumnKeys = $this->getColumnKeys($appliedChanges);
        $droppedForeignKeyNames = array_map(fn(SchemaChange $change): string => $change->tableName . '.' . $change->foreignKey->name, $this->filterByType($appliedChanges, SchemaChangeType::dropForeignKey));
        $suspendedForeignKeys = [];
        foreach ($actualTables as $actualTable) {
            foreach ($actualTable->foreignKeys as $foreignKey) {
                $isDropped = in_array($actualTable->name . '.' . $foreignKey->name, $droppedForeignKeyNames, true);
                if (($isDropped === false) && $this->dependsOnColumns($actualTable->name, $foreignKey, $modifiedColumnKeys)) {
                    $suspendedForeignKeys[] = new SchemaChange(SchemaChangeType::dropForeignKey, $actualTable->name, false, 'suspend the foreign key ' . $foreignKey->name, foreignKey: $foreignKey);
                }
            }
        }
        return $suspendedForeignKeys;
    }

    private function buildStatements(array $missingTables, array $appliedChanges, array $foreignKeyAdditions, array $suspendedForeignKeys): array
    {
        return [
            ...$this->parseChanges([...$this->filterByType($appliedChanges, SchemaChangeType::dropForeignKey), ...$suspendedForeignKeys]),
            ...$this->parseChanges($this->filterByType($appliedChanges, SchemaChangeType::dropIndex)),
            ...array_map(fn(TableDefinition $table): string => $this->adapter->parseCreateTable($table), $missingTables),
            ...$this->parseChanges($this->filterByType($appliedChanges, ...self::COLUMN_CHANGE_TYPES)),
            ...$this->parseChanges($this->filterByType($appliedChanges, SchemaChangeType::addIndex)),
            ...$this->parseChanges($foreignKeyAdditions),
            ...array_map(fn(SchemaChange $change): string => $this->adapter->parseAddForeignKey($change->tableName, $change->foreignKey), $suspendedForeignKeys),
        ];
    }

    private function parseChanges(array $changes): array
    {
        return array_map(fn(SchemaChange $change): string => $this->parseChange($change), $changes);
    }

    private function parseChange(SchemaChange $change): string
    {
        return match ($change->type) {
            SchemaChangeType::addColumn => $this->adapter->parseAddColumn($change->tableName, $change->column, $change->previousColumnName),
            SchemaChangeType::modifyColumn => $this->adapter->parseModifyColumn($change->tableName, $change->column),
            SchemaChangeType::dropColumn => $this->adapter->parseDropColumn($change->tableName, $change->column->name),
            SchemaChangeType::addIndex => $this->adapter->parseAddIndex($change->tableName, $change->index),
            SchemaChangeType::dropIndex => $this->adapter->parseDropIndex($change->tableName, $change->index->name),
            SchemaChangeType::addForeignKey => $this->adapter->parseAddForeignKey($change->tableName, $change->foreignKey),
            SchemaChangeType::dropForeignKey => $this->adapter->parseDropForeignKey($change->tableName, $change->foreignKey->name),
        };
    }

    private function getTableNames(array $tables): array
    {
        return array_map(fn(TableDefinition $table): string => $table->name, $tables);
    }

    private function getAlteredTableNames(array $appliedChanges, array $suspendedForeignKeys): array
    {
        return array_values(array_unique(array_map(fn(SchemaChange $change): string => $change->tableName, [...$appliedChanges, ...$suspendedForeignKeys])));
    }

    private function getUnchangedTableNames(array $expectedTables, array $missingTables, array $appliedChanges, array $suspendedForeignKeys): array
    {
        $changedTableNames = [...$this->getTableNames($missingTables), ...$this->getAlteredTableNames($appliedChanges, $suspendedForeignKeys)];
        return array_values(array_diff($this->getTableNames($expectedTables), $changedTableNames));
    }
}
