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

namespace SismaFramework\Tests\Orm\HelperClasses\Schema;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\ForeignKeyAction;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Enumerations\SchemaChangeType;
use SismaFramework\Orm\HelperClasses\Schema\ColumnDefinition;
use SismaFramework\Orm\HelperClasses\Schema\ForeignKeyDefinition;
use SismaFramework\Orm\HelperClasses\Schema\IndexDefinition;
use SismaFramework\Orm\HelperClasses\Schema\SchemaChange;
use SismaFramework\Orm\HelperClasses\Schema\SchemaComparator;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;

/**
 * @author Valentino de Lapa
 */
class SchemaComparatorTest extends TestCase
{

    private SchemaComparator $schemaComparator;

    #[\Override]
    public function setUp(): void
    {
        $this->schemaComparator = new SchemaComparator(fn(string $identifier): string => substr($identifier, 0, 20));
    }

    private function buildTable(array $columns = [], array $foreignKeys = [], array $indexes = [], string $primaryKeyColumn = 'id', string $collation = 'utf8mb4_unicode_ci'): TableDefinition
    {
        return new TableDefinition('sample', $primaryKeyColumn, [new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true), ...$columns], $foreignKeys, $indexes, 'utf8mb4', $collation);
    }

    private function compare(TableDefinition $expected, TableDefinition $actual): array
    {
        return $this->schemaComparator->compare($expected, $actual)->changes;
    }

    private function getChangeTypes(array $changes): array
    {
        return array_map(fn(SchemaChange $change): SchemaChangeType => $change->type, $changes);
    }

    public function testIdenticalTablesHaveNoDifferences(): void
    {
        $table = $this->buildTable(
                [new ColumnDefinition('title', ColumnType::string, length: 100, hasDefault: true, default: 'x')],
                [new ForeignKeyDefinition('fk_sample_parent_id', 'parent_id', 'parent', 'id')],
                [new IndexDefinition('sample_title_index', ['title' => Indexing::asc])]);

        $difference = $this->schemaComparator->compare($table, $table);

        $this->assertSame('sample', $difference->tableName);
        $this->assertSame([], $difference->changes);
        $this->assertSame([], $difference->notices);
    }

    public function testMissingColumnIsAddedAfterThePreviousDeclaredColumn(): void
    {
        $title = new ColumnDefinition('title', ColumnType::string, length: 100);
        $body = new ColumnDefinition('body', ColumnType::text, true);

        $changes = $this->compare($this->buildTable([$title, $body]), $this->buildTable([$title]));

        $this->assertCount(1, $changes);
        $this->assertSame(SchemaChangeType::addColumn, $changes[0]->type);
        $this->assertSame($body, $changes[0]->column);
        $this->assertSame('title', $changes[0]->previousColumnName);
        $this->assertFalse($changes[0]->destructive);
    }

    public function testUndeclaredColumnIsDroppedAsDestructiveChange(): void
    {
        $legacyColumn = new ColumnDefinition('legacy', ColumnType::string, true, length: 20);

        $changes = $this->compare($this->buildTable(), $this->buildTable([$legacyColumn]));

        $this->assertSame([SchemaChangeType::dropColumn], $this->getChangeTypes($changes));
        $this->assertTrue($changes[0]->destructive);
        $this->assertSame($legacyColumn, $changes[0]->column);
    }

    #[DataProvider('columnChangeProvider')]
    public function testColumnChangesAreClassified(ColumnDefinition $expected, ColumnDefinition $actual, ?bool $destructive): void
    {
        $changes = $this->compare($this->buildTable([$expected]), $this->buildTable([$actual]));

        if ($destructive === null) {
            $this->assertSame([], $changes);
        } else {
            $this->assertSame([SchemaChangeType::modifyColumn], $this->getChangeTypes($changes));
            $this->assertSame($destructive, $changes[0]->destructive, $changes[0]->description);
            $this->assertSame($expected, $changes[0]->column);
        }
    }

    public static function columnChangeProvider(): array
    {
        return [
            'longer string' => [new ColumnDefinition('c', ColumnType::string, length: 100), new ColumnDefinition('c', ColumnType::string, length: 50), false],
            'shorter string' => [new ColumnDefinition('c', ColumnType::string, length: 50), new ColumnDefinition('c', ColumnType::string, length: 100), true],
            'string to text' => [new ColumnDefinition('c', ColumnType::text), new ColumnDefinition('c', ColumnType::string, length: 100), false],
            'text to string' => [new ColumnDefinition('c', ColumnType::string, length: 100), new ColumnDefinition('c', ColumnType::text), true],
            'enumeration with new values' => [new ColumnDefinition('c', ColumnType::enumeration, enumerationValues: ['a', 'b', 'c']), new ColumnDefinition('c', ColumnType::enumeration, enumerationValues: ['a', 'b']), false],
            'enumeration without old values' => [new ColumnDefinition('c', ColumnType::enumeration, enumerationValues: ['a']), new ColumnDefinition('c', ColumnType::enumeration, enumerationValues: ['a', 'b']), true],
            'enumeration to long enough string' => [new ColumnDefinition('c', ColumnType::string, length: 5), new ColumnDefinition('c', ColumnType::enumeration, enumerationValues: ['short', 'tiny']), false],
            'enumeration to too short string' => [new ColumnDefinition('c', ColumnType::string, length: 3), new ColumnDefinition('c', ColumnType::enumeration, enumerationValues: ['short']), true],
            'string to enumeration' => [new ColumnDefinition('c', ColumnType::enumeration, enumerationValues: ['D']), new ColumnDefinition('c', ColumnType::string, length: 1), true],
            'wider decimal' => [new ColumnDefinition('c', ColumnType::decimal, precision: 10, scale: 3), new ColumnDefinition('c', ColumnType::decimal, precision: 5, scale: 2), false],
            'decimal with fewer decimals' => [new ColumnDefinition('c', ColumnType::decimal, precision: 10, scale: 1), new ColumnDefinition('c', ColumnType::decimal, precision: 10, scale: 2), true],
            'double to decimal' => [new ColumnDefinition('c', ColumnType::decimal, precision: 10, scale: 2), new ColumnDefinition('c', ColumnType::double), true],
            'smaller integer' => [new ColumnDefinition('c', ColumnType::integer), new ColumnDefinition('c', ColumnType::integer, length: 2), false],
            'bigger integer' => [new ColumnDefinition('c', ColumnType::integer), new ColumnDefinition('c', ColumnType::integer, length: 8), null],
            'signed to unsigned integer' => [new ColumnDefinition('c', ColumnType::integer, unsigned: true), new ColumnDefinition('c', ColumnType::integer), true],
            'boolean to integer' => [new ColumnDefinition('c', ColumnType::integer), new ColumnDefinition('c', ColumnType::boolean), false],
            'integer to boolean' => [new ColumnDefinition('c', ColumnType::boolean), new ColumnDefinition('c', ColumnType::integer), true],
            'blob of another size' => [new ColumnDefinition('c', ColumnType::blob), new ColumnDefinition('c', ColumnType::blob, nativeType: 'mediumblob'), null],
            'binary to blob' => [new ColumnDefinition('c', ColumnType::blob), new ColumnDefinition('c', ColumnType::binary, length: 16), false],
            'blob to binary' => [new ColumnDefinition('c', ColumnType::binary, length: 16), new ColumnDefinition('c', ColumnType::blob, nativeType: 'tinyblob'), true],
            'boolean in a tiny integer of any width' => [new ColumnDefinition('c', ColumnType::boolean), new ColumnDefinition('c', ColumnType::integer, length: 1), null],
            'boolean in an unsigned tiny integer' => [new ColumnDefinition('c', ColumnType::boolean), new ColumnDefinition('c', ColumnType::integer, length: 1, unsigned: true), null],
            'boolean in a tiny integer with another default' => [new ColumnDefinition('c', ColumnType::boolean, hasDefault: true, default: false), new ColumnDefinition('c', ColumnType::integer, length: 1, hasDefault: true, default: 1), false],
            'date to datetime' => [new ColumnDefinition('c', ColumnType::datetime), new ColumnDefinition('c', ColumnType::date), false],
            'unsupported type' => [new ColumnDefinition('c', ColumnType::string, length: 10), new ColumnDefinition('c', null, nativeType: 'set(\'a\')'), true],
            'becomes nullable' => [new ColumnDefinition('c', ColumnType::integer, true), new ColumnDefinition('c', ColumnType::integer), false],
            'becomes not nullable' => [new ColumnDefinition('c', ColumnType::integer), new ColumnDefinition('c', ColumnType::integer, true), true],
            'new default' => [new ColumnDefinition('c', ColumnType::integer, hasDefault: true, default: 1), new ColumnDefinition('c', ColumnType::integer), false],
            'different default' => [new ColumnDefinition('c', ColumnType::string, length: 1, hasDefault: true, default: 'a'), new ColumnDefinition('c', ColumnType::string, length: 1, hasDefault: true, default: 'b'), false],
            'same numeric default' => [new ColumnDefinition('c', ColumnType::decimal, precision: 3, scale: 2, hasDefault: true, default: 0.0), new ColumnDefinition('c', ColumnType::decimal, precision: 3, scale: 2, hasDefault: true, default: 0.0), null],
            'same boolean default' => [new ColumnDefinition('c', ColumnType::boolean, hasDefault: true, default: false), new ColumnDefinition('c', ColumnType::boolean, hasDefault: true, default: false), null],
        ];
    }

    public function testColumnChangeDescriptionListsEveryDifference(): void
    {
        $expected = new ColumnDefinition('title', ColumnType::string, true, length: 100, hasDefault: true, default: 'x');
        $actual = new ColumnDefinition('title', ColumnType::string, length: 50, nativeType: 'varchar(50)');

        $changes = $this->compare($this->buildTable([$expected]), $this->buildTable([$actual]));

        $this->assertSame("modify the column sample.title: type varchar(50) becomes string(100), becomes nullable, default none becomes 'x'", $changes[0]->description);
    }

    public function testMissingForeignKeyIsAdded(): void
    {
        $foreignKey = new ForeignKeyDefinition('fk_sample_parent_id', 'parent_id', 'parent', 'id');

        $changes = $this->compare($this->buildTable(foreignKeys: [$foreignKey]), $this->buildTable());

        $this->assertSame([SchemaChangeType::addForeignKey], $this->getChangeTypes($changes));
        $this->assertSame($foreignKey, $changes[0]->foreignKey);
        $this->assertFalse($changes[0]->destructive);
    }

    public function testForeignKeyWithAnotherNameButSameDefinitionIsKept(): void
    {
        $changes = $this->compare(
                $this->buildTable(foreignKeys: [new ForeignKeyDefinition('fk_sample_parent_id', 'parent_id', 'parent', 'id')]),
                $this->buildTable(foreignKeys: [new ForeignKeyDefinition('legacy_parent', 'parent_id', 'parent', 'id')]));

        $this->assertSame([], $changes);
    }

    public function testForeignKeyWithDifferentRulesIsRecreatedSafely(): void
    {
        $actualForeignKey = new ForeignKeyDefinition('legacy_parent', 'parent_id', 'parent', 'id', ForeignKeyAction::cascade, ForeignKeyAction::cascade);
        $expectedForeignKey = new ForeignKeyDefinition('fk_sample_parent_id', 'parent_id', 'parent', 'id');

        $changes = $this->compare($this->buildTable(foreignKeys: [$expectedForeignKey]), $this->buildTable(foreignKeys: [$actualForeignKey]));

        $this->assertSame([SchemaChangeType::dropForeignKey, SchemaChangeType::addForeignKey], $this->getChangeTypes($changes));
        $this->assertSame($actualForeignKey, $changes[0]->foreignKey);
        $this->assertSame($expectedForeignKey, $changes[1]->foreignKey);
        $this->assertFalse($changes[0]->destructive || $changes[1]->destructive);
    }

    public function testUndeclaredForeignKeysAreDroppedAsDestructiveChanges(): void
    {
        $changes = $this->compare(
                $this->buildTable(foreignKeys: [new ForeignKeyDefinition('fk_sample_parent_id', 'parent_id', 'parent', 'id')]),
                $this->buildTable(foreignKeys: [
                    new ForeignKeyDefinition('legacy_parent', 'parent_id', 'parent', 'id'),
                    new ForeignKeyDefinition('duplicated_parent', 'parent_id', 'parent', 'id'),
                    new ForeignKeyDefinition('legacy_owner', 'owner_id', 'owner', 'id'),
        ]));

        $this->assertSame([SchemaChangeType::dropForeignKey, SchemaChangeType::dropForeignKey], $this->getChangeTypes($changes));
        $this->assertTrue($changes[0]->destructive && $changes[1]->destructive);
        $this->assertEqualsCanonicalizing(['duplicated_parent', 'legacy_owner'], array_map(fn(SchemaChange $change): string => $change->foreignKey->name, $changes));
    }

    public function testIndexesAreMatchedByShortenedNameOrByContent(): void
    {
        $longName = str_repeat('i', 30);
        $changes = $this->compare(
                $this->buildTable(indexes: [
                    new IndexDefinition($longName, ['title' => Indexing::asc]),
                    new IndexDefinition('sample_status_index', ['status' => Indexing::asc]),
                    new IndexDefinition('sample_body_text', ['body' => Indexing::asc], text: true),
                ]),
                $this->buildTable(indexes: [
                    new IndexDefinition(substr($longName, 0, 20), ['title' => Indexing::asc]),
                    new IndexDefinition('idx_status', ['status' => Indexing::asc]),
                    new IndexDefinition('ft_body', ['body' => Indexing::desc], text: true),
        ]));

        $this->assertSame([], $changes);
    }

    public function testIndexWithSameNameAndDifferentContentIsRecreatedSafely(): void
    {
        $expectedIndex = new IndexDefinition('sample_status_index', ['status' => Indexing::asc, 'title' => Indexing::desc]);
        $actualIndex = new IndexDefinition('sample_status_index', ['status' => Indexing::asc]);

        $changes = $this->compare($this->buildTable(indexes: [$expectedIndex]), $this->buildTable(indexes: [$actualIndex]));

        $this->assertSame([SchemaChangeType::dropIndex, SchemaChangeType::addIndex], $this->getChangeTypes($changes));
        $this->assertSame($actualIndex, $changes[0]->index);
        $this->assertSame($expectedIndex, $changes[1]->index);
        $this->assertFalse($changes[0]->destructive || $changes[1]->destructive);
    }

    public function testMissingIndexIsAddedAndUndeclaredIndexIsDropped(): void
    {
        $changes = $this->compare(
                $this->buildTable(indexes: [new IndexDefinition('sample_title_unique', ['title' => Indexing::asc], unique: true)]),
                $this->buildTable(indexes: [new IndexDefinition('idx_title', ['title' => Indexing::asc])]));

        $this->assertSame([SchemaChangeType::addIndex, SchemaChangeType::dropIndex], $this->getChangeTypes($changes));
        $this->assertFalse($changes[0]->destructive);
        $this->assertTrue($changes[1]->destructive);
    }

    public function testIndexesSupportingForeignKeysAreNotDropped(): void
    {
        $changes = $this->compare(
                $this->buildTable(foreignKeys: [new ForeignKeyDefinition('fk_sample_parent_id', 'parent_id', 'parent', 'id')]),
                $this->buildTable(
                        foreignKeys: [new ForeignKeyDefinition('fk_sample_parent_id', 'parent_id', 'parent', 'id')],
                        indexes: [new IndexDefinition('fk_sample_parent_id', ['parent_id' => Indexing::asc]), new IndexDefinition('idx_parent_title', ['parent_id' => Indexing::asc, 'title' => Indexing::asc])]));

        $this->assertSame([], $changes);
    }

    public function testPrimaryKeyAndCollationDifferencesAreOnlyReported(): void
    {
        $difference = $this->schemaComparator->compare($this->buildTable(), $this->buildTable(primaryKeyColumn: 'code', collation: 'utf8mb4_general_ci'));

        $this->assertSame([], $difference->changes);
        $this->assertCount(2, $difference->notices);
        $this->assertStringContainsString('primary key', $difference->notices[0]);
        $this->assertStringContainsString('utf8mb4_general_ci', $difference->notices[1]);
    }
}
