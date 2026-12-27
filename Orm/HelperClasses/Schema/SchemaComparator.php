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

namespace SismaFramework\Orm\HelperClasses\Schema;

use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\SchemaChangeType;

/**
 * @author Valentino de Lapa
 */
class SchemaComparator
{

    private const int INTEGER_BYTES = 4;

    public function __construct(private \Closure $identifierNormalizer)
    {
        
    }

    public function compare(TableDefinition $expected, TableDefinition $actual): TableDifference
    {
        return new TableDifference(
                $expected->name,
                [
                    ...$this->compareColumns($expected, $actual),
                    ...$this->compareForeignKeys($expected, $actual),
                    ...$this->compareIndexes($expected, $actual),
                ],
                $this->buildNotices($expected, $actual));
    }

    private function buildNotices(TableDefinition $expected, TableDefinition $actual): array
    {
        $notices = [];
        if ($expected->primaryKeyColumn !== $actual->primaryKeyColumn) {
            $notices[] = 'the primary key of the table ' . $expected->name . ' is (' . $actual->primaryKeyColumn . ') instead of (' . $expected->primaryKeyColumn . ') and is not modified';
        }
        if (($expected->characterSet !== $actual->characterSet) || ($expected->collation !== $actual->collation)) {
            $notices[] = 'the table ' . $expected->name . ' uses ' . $actual->characterSet . '/' . $actual->collation . ' instead of ' . $expected->characterSet . '/' . $expected->collation . ' and is not modified';
        }
        return $notices;
    }

    private function compareColumns(TableDefinition $expected, TableDefinition $actual): array
    {
        $actualColumns = $this->indexByName($actual->columns);
        $changes = [];
        $previousColumnName = null;
        foreach ($expected->columns as $expectedColumn) {
            if (isset($actualColumns[$expectedColumn->name]) === false) {
                $changes[] = new SchemaChange(SchemaChangeType::addColumn, $expected->name, false, 'add the column ' . $this->describeColumn($expected->name, $expectedColumn->name), column: $expectedColumn, previousColumnName: $previousColumnName);
            } elseif (($modification = $this->compareColumn($expected->name, $expectedColumn, $actualColumns[$expectedColumn->name])) !== null) {
                $changes[] = $modification;
            }
            $previousColumnName = $expectedColumn->name;
        }
        $expectedColumns = $this->indexByName($expected->columns);
        foreach ($actual->columns as $actualColumn) {
            if (isset($expectedColumns[$actualColumn->name]) === false) {
                $changes[] = new SchemaChange(SchemaChangeType::dropColumn, $expected->name, true, 'drop the undeclared column ' . $this->describeColumn($expected->name, $actualColumn->name), column: $actualColumn);
            }
        }
        return $changes;
    }

    private function indexByName(array $columns): array
    {
        $indexedColumns = [];
        foreach ($columns as $column) {
            $indexedColumns[$column->name] = $column;
        }
        return $indexedColumns;
    }

    private function describeColumn(string $tableName, string $columnName): string
    {
        return $tableName . '.' . $columnName;
    }

    private function compareColumn(string $tableName, ColumnDefinition $expected, ColumnDefinition $actual): ?SchemaChange
    {
        $differences = [];
        $destructive = false;
        $typeComparison = $this->compareType($expected, $actual);
        if ($typeComparison !== null) {
            $differences[] = 'type ' . $this->describeType($actual) . ' becomes ' . $this->describeType($expected);
            $destructive = $typeComparison;
        }
        if ($expected->nullable !== $actual->nullable) {
            $differences[] = $expected->nullable ? 'becomes nullable' : 'becomes not nullable';
            $destructive = $destructive || ($expected->nullable === false);
        }
        if ($expected->autoIncrement !== $actual->autoIncrement) {
            $differences[] = $expected->autoIncrement ? 'becomes auto increment' : 'is no longer auto increment';
        }
        if ($this->defaultsDiffer($expected, $actual)) {
            $differences[] = 'default ' . $this->describeDefault($actual) . ' becomes ' . $this->describeDefault($expected);
        }
        if (empty($differences)) {
            return null;
        }
        return new SchemaChange(SchemaChangeType::modifyColumn, $tableName, $destructive, 'modify the column ' . $this->describeColumn($tableName, $expected->name) . ': ' . implode(', ', $differences), column: $expected);
    }

    private function compareType(ColumnDefinition $expected, ColumnDefinition $actual): ?bool
    {
        if ($this->typesAreEquivalent($expected, $actual)) {
            return null;
        }
        return $this->isWidening($expected, $actual) === false;
    }

    private function typesAreEquivalent(ColumnDefinition $expected, ColumnDefinition $actual): bool
    {
        if ($this->isBooleanStoredAsTinyInteger($expected, $actual)) {
            return true;
        } elseif ($expected->type !== $actual->type) {
            return false;
        }
        return match ($expected->type) {
            ColumnType::string, ColumnType::binary => $expected->length === $actual->length,
            ColumnType::decimal => ($expected->precision === $actual->precision) && (($expected->scale ?? 0) === ($actual->scale ?? 0)),
            ColumnType::enumeration => $expected->enumerationValues === $actual->enumerationValues,
            ColumnType::integer => ($expected->unsigned === $actual->unsigned) && ($this->getIntegerBytes($actual) >= $this->getIntegerBytes($expected)),
            default => true,
        };
    }

    private function isBooleanStoredAsTinyInteger(ColumnDefinition $expected, ColumnDefinition $actual): bool
    {
        return ($expected->type === ColumnType::boolean) && ($actual->type === ColumnType::integer) && ($actual->length === 1);
    }

    private function getIntegerBytes(ColumnDefinition $column): int
    {
        return $column->length ?? self::INTEGER_BYTES;
    }

    private function isWidening(ColumnDefinition $expected, ColumnDefinition $actual): bool
    {
        return match (true) {
            $actual->type === null => false,
            $expected->type === $actual->type => $this->isWideningOfSameType($expected, $actual),
            $actual->type === ColumnType::string => $expected->type === ColumnType::text,
            $actual->type === ColumnType::binary => $expected->type === ColumnType::blob,
            $actual->type === ColumnType::boolean => ($expected->type === ColumnType::integer) && ($expected->unsigned === false),
            $actual->type === ColumnType::date => $expected->type === ColumnType::datetime,
            $actual->type === ColumnType::enumeration => ($expected->type === ColumnType::text) || (($expected->type === ColumnType::string) && ($expected->length >= $this->getLongestValueLength($actual))),
            default => false,
        };
    }

    private function isWideningOfSameType(ColumnDefinition $expected, ColumnDefinition $actual): bool
    {
        return match ($expected->type) {
            ColumnType::string, ColumnType::binary => $expected->length >= $actual->length,
            ColumnType::decimal => (($expected->scale ?? 0) >= ($actual->scale ?? 0)) && (($expected->precision - ($expected->scale ?? 0)) >= ($actual->precision - ($actual->scale ?? 0))),
            ColumnType::enumeration => array_diff($actual->enumerationValues, $expected->enumerationValues) === [],
            ColumnType::integer => $expected->unsigned === $actual->unsigned,
            default => false,
        };
    }

    private function getLongestValueLength(ColumnDefinition $column): int
    {
        return max(array_map(mb_strlen(...), $column->enumerationValues ?: ['']));
    }

    private function describeType(ColumnDefinition $column): string
    {
        if ($column->nativeType !== null) {
            return $column->nativeType;
        }
        return match ($column->type) {
            ColumnType::string, ColumnType::binary => $column->type->name . '(' . $column->length . ')',
            ColumnType::decimal => 'decimal(' . $column->precision . ',' . ($column->scale ?? 0) . ')',
            ColumnType::enumeration => 'enumeration(' . implode(',', $column->enumerationValues) . ')',
            ColumnType::integer => $column->unsigned ? 'unsigned integer' : 'integer',
            default => $column->type->name,
        };
    }

    private function defaultsDiffer(ColumnDefinition $expected, ColumnDefinition $actual): bool
    {
        if ($expected->hasDefault !== $actual->hasDefault) {
            return true;
        } elseif ($expected->hasDefault === false) {
            return false;
        }
        return $this->normalizeDefault($expected) !== $this->normalizeDefault($actual);
    }

    private function normalizeDefault(ColumnDefinition $column): string
    {
        return match (true) {
            is_bool($column->default) => (string) (int) $column->default,
            in_array($column->type, [ColumnType::boolean, ColumnType::integer, ColumnType::double, ColumnType::decimal], true) && is_numeric($column->default) => (string) (float) $column->default,
            default => (string) $column->default,
        };
    }

    private function describeDefault(ColumnDefinition $column): string
    {
        return $column->hasDefault ? var_export($column->default, true) : 'none';
    }

    private function compareForeignKeys(TableDefinition $expected, TableDefinition $actual): array
    {
        $actualForeignKeys = $this->indexForeignKeysByColumn($actual->foreignKeys);
        $changes = [];
        foreach ($expected->foreignKeys as $expectedForeignKey) {
            $actualForeignKey = $actualForeignKeys[$expectedForeignKey->column] ?? null;
            unset($actualForeignKeys[$expectedForeignKey->column]);
            if ($actualForeignKey === null) {
                $changes[] = new SchemaChange(SchemaChangeType::addForeignKey, $expected->name, false, 'add the foreign key on ' . $this->describeColumn($expected->name, $expectedForeignKey->column), foreignKey: $expectedForeignKey);
            } elseif ($this->foreignKeysAreEquivalent($expectedForeignKey, $actualForeignKey) === false) {
                $changes[] = new SchemaChange(SchemaChangeType::dropForeignKey, $expected->name, false, 'drop the foreign key ' . $actualForeignKey->name . ' to recreate it', foreignKey: $actualForeignKey);
                $changes[] = new SchemaChange(SchemaChangeType::addForeignKey, $expected->name, false, 'recreate the foreign key on ' . $this->describeColumn($expected->name, $expectedForeignKey->column), foreignKey: $expectedForeignKey);
            }
        }
        foreach ($actualForeignKeys as $undeclaredForeignKey) {
            $changes[] = new SchemaChange(SchemaChangeType::dropForeignKey, $expected->name, true, 'drop the undeclared foreign key ' . $undeclaredForeignKey->name . ' of the table ' . $expected->name, foreignKey: $undeclaredForeignKey);
        }
        return $changes;
    }

    private function indexForeignKeysByColumn(array $foreignKeys): array
    {
        $indexedForeignKeys = [];
        foreach ($foreignKeys as $foreignKey) {
            $indexedForeignKeys[$foreignKey->column] ??= $foreignKey;
        }
        $unindexedForeignKeys = array_filter($foreignKeys, fn(ForeignKeyDefinition $foreignKey): bool => in_array($foreignKey, $indexedForeignKeys, true) === false);
        foreach ($unindexedForeignKeys as $foreignKey) {
            $indexedForeignKeys[$foreignKey->name . '#' . $foreignKey->column] = $foreignKey;
        }
        return $indexedForeignKeys;
    }

    private function foreignKeysAreEquivalent(ForeignKeyDefinition $expected, ForeignKeyDefinition $actual): bool
    {
        return ($expected->referencedTable === $actual->referencedTable) &&
                ($expected->referencedColumn === $actual->referencedColumn) &&
                ($expected->onDelete === $actual->onDelete) &&
                ($expected->onUpdate === $actual->onUpdate);
    }

    private function compareIndexes(TableDefinition $expected, TableDefinition $actual): array
    {
        $unmatchedActualIndexes = $actual->indexes;
        $changes = [];
        foreach ($expected->indexes as $expectedIndex) {
            $sameNameKey = $this->findIndexKey($unmatchedActualIndexes, fn(IndexDefinition $actualIndex): bool => $actualIndex->name === ($this->identifierNormalizer)($expectedIndex->name));
            $sameContentKey = $this->findIndexKey($unmatchedActualIndexes, fn(IndexDefinition $actualIndex): bool => $this->indexesHaveSameContent($expectedIndex, $actualIndex));
            if ($sameNameKey !== null) {
                $changes = [...$changes, ...$this->compareIndexWithSameName($expected->name, $expectedIndex, $unmatchedActualIndexes[$sameNameKey])];
                unset($unmatchedActualIndexes[$sameNameKey]);
            } elseif ($sameContentKey !== null) {
                unset($unmatchedActualIndexes[$sameContentKey]);
            } else {
                $changes[] = new SchemaChange(SchemaChangeType::addIndex, $expected->name, false, 'add the index ' . $expectedIndex->name . ' of the table ' . $expected->name, index: $expectedIndex);
            }
        }
        foreach ($unmatchedActualIndexes as $undeclaredIndex) {
            if ($this->supportsForeignKey($undeclaredIndex, $actual) === false) {
                $changes[] = new SchemaChange(SchemaChangeType::dropIndex, $expected->name, true, 'drop the undeclared index ' . $undeclaredIndex->name . ' of the table ' . $expected->name, index: $undeclaredIndex);
            }
        }
        return $changes;
    }

    private function findIndexKey(array $indexes, \Closure $matches): int|string|null
    {
        foreach ($indexes as $key => $index) {
            if ($matches($index)) {
                return $key;
            }
        }
        return null;
    }

    private function compareIndexWithSameName(string $tableName, IndexDefinition $expectedIndex, IndexDefinition $actualIndex): array
    {
        if ($this->indexesHaveSameContent($expectedIndex, $actualIndex)) {
            return [];
        }
        return [
            new SchemaChange(SchemaChangeType::dropIndex, $tableName, false, 'drop the index ' . $actualIndex->name . ' of the table ' . $tableName . ' to recreate it', index: $actualIndex),
            new SchemaChange(SchemaChangeType::addIndex, $tableName, false, 'recreate the index ' . $expectedIndex->name . ' of the table ' . $tableName, index: $expectedIndex),
        ];
    }

    private function indexesHaveSameContent(IndexDefinition $expected, IndexDefinition $actual): bool
    {
        if (($expected->unique !== $actual->unique) || ($expected->text !== $actual->text)) {
            return false;
        } elseif ($expected->text) {
            return array_keys($expected->columns) === array_keys($actual->columns);
        }
        return $expected->columns === $actual->columns;
    }

    private function supportsForeignKey(IndexDefinition $index, TableDefinition $actual): bool
    {
        if ($index->unique || $index->text) {
            return false;
        }
        $firstColumnName = array_key_first($index->columns);
        foreach ($actual->foreignKeys as $foreignKey) {
            if ($foreignKey->column === $firstColumnName) {
                return true;
            }
        }
        return false;
    }
}
