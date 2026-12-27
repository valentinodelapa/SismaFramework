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
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Orm\Attributes\Column;
use SismaFramework\Orm\Attributes\ForeignKey;
use SismaFramework\Orm\Attributes\Index;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\ForeignKeyAction;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Exceptions\SchemaException;
use SismaFramework\Orm\HelperClasses\Schema\ColumnDefinition;
use SismaFramework\Orm\HelperClasses\Schema\ForeignKeyDefinition;
use SismaFramework\Orm\HelperClasses\Schema\IndexDefinition;
use SismaFramework\Orm\HelperClasses\Schema\SchemaBuilder;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Entities\DeletionActionSample;
use SismaFramework\TestsApplication\Entities\EntityWithDocumentReference;
use SismaFramework\TestsApplication\Entities\EntityWithEncryptedPropertyOne;
use SismaFramework\TestsApplication\Entities\IndexedSample;
use SismaFramework\TestsApplication\Entities\Password;
use SismaFramework\TestsApplication\Entities\ReferencedSample;
use SismaFramework\TestsApplication\Entities\RememberMe;
use SismaFramework\TestsApplication\Entities\SelfReferencedSample;

/**
 * @author Valentino de Lapa
 */
class SchemaBuilderTest extends TestCase
{

    private SchemaBuilder $schemaBuilder;

    #[\Override]
    public function setUp(): void
    {
        $logDirectoryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('log_', true) . DIRECTORY_SEPARATOR;
        $settings = [
            'defaultPrimaryKeyPropertyName' => 'id',
            'developmentEnvironment' => false,
            'encryptedPropertyInitializationVectorSuffix' => 'InitializationVector',
            'encryptionPassphrase' => '',
            'initializationVectorBytes' => 16,
            'logDevelopmentMaxRow' => 100,
            'logDirectoryPath' => $logDirectoryPath,
            'logPath' => $logDirectoryPath . 'log.txt',
            'logProductionMaxRow' => 2,
            'logVerboseActive' => true,
            'ormCache' => false,
            'ormSchemaCharacterSet' => 'utf8mb4',
            'ormSchemaCollation' => 'utf8mb4_unicode_ci',
            'ormSchemaDefaultStringLength' => 255,
        ];
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnCallback(fn(string $name): mixed => $settings[$name]);
        Config::setInstance($configStub);
        $this->schemaBuilder = new SchemaBuilder($configStub);
    }

    private function getColumn(TableDefinition $table, string $columnName): ColumnDefinition
    {
        foreach ($table->columns as $column) {
            if ($column->name === $columnName) {
                return $column;
            }
        }
        $this->fail('The column ' . $columnName . ' does not exist in the table ' . $table->name);
    }

    public function testTableNameAndCharacterSetFollowConventionAndConfiguration(): void
    {
        $table = $this->schemaBuilder->buildTable(BaseSample::class);

        $this->assertSame('base_sample', $table->name);
        $this->assertSame('id', $table->primaryKeyColumn);
        $this->assertSame('utf8mb4', $table->characterSet);
        $this->assertSame('utf8mb4_unicode_ci', $table->collation);
    }

    public function testPrimaryKeyIsAutoIncrementInteger(): void
    {
        $table = $this->schemaBuilder->buildTable(ReferencedSample::class);

        $this->assertEquals(new ColumnDefinition('id', ColumnType::integer, autoIncrement: true, unsigned: true), $this->getColumn($table, 'id'));
    }

    public function testPropertyTypesAreMappedToColumnTypes(): void
    {
        $table = $this->schemaBuilder->buildTable(BaseSample::class);

        $this->assertSame(ColumnType::datetime, $this->getColumn($table, 'datetime_without_initialization')->type);
        $this->assertSame(ColumnType::date, $this->getColumn($table, 'date_without_initialization')->type);
        $this->assertSame(ColumnType::time, $this->getColumn($table, 'time_without_initialization')->type);
        $this->assertSame(ColumnType::json, $this->getColumn($table, 'json_without_initialization')->type);
        $this->assertSame(ColumnType::boolean, $this->getColumn($table, 'boolean')->type);
        $this->assertEquals(new ColumnDefinition('string_without_initialization', ColumnType::string, length: 255), $this->getColumn($table, 'string_without_initialization'));
        $this->assertEquals(new ColumnDefinition('enum_without_initialization', ColumnType::enumeration, enumerationValues: ['O', 'T']), $this->getColumn($table, 'enum_without_initialization'));
        $this->assertEquals(new ColumnDefinition('referenced_entity_without_initialization_id', ColumnType::integer, unsigned: true), $this->getColumn($table, 'referenced_entity_without_initialization_id'));
    }

    public function testNullabilityFollowsDeclaredType(): void
    {
        $table = $this->schemaBuilder->buildTable(BaseSample::class);

        $this->assertFalse($this->getColumn($table, 'datetime_with_initialization')->nullable);
        $this->assertTrue($this->getColumn($table, 'datetime_nullable_with_initialization')->nullable);
        $this->assertTrue($this->getColumn($table, 'nullable_referenced_entity_with_initialization_id')->nullable);
    }

    public function testScalarAndEnumDefaultValuesAreKept(): void
    {
        $table = $this->schemaBuilder->buildTable(IndexedSample::class);

        $this->assertSame("It's a \\sample", $this->getColumn($table, 'summary')->default);
        $this->assertSame(9.99, $this->getColumn($table, 'price')->default);
        $this->assertFalse($this->getColumn($table, 'published')->default);
        $this->assertSame('O', $this->getColumn($table, 'sample_type')->default);
        $this->assertSame(1, $this->getColumn($table, 'priority')->default);
        $this->assertTrue($this->getColumn($table, 'published')->hasDefault);
        $this->assertFalse($this->getColumn($table, 'body')->hasDefault);
        $this->assertFalse($this->getColumn($table, 'title')->hasDefault);
    }

    public function testIntegerBackedEnumIsStoredAsInteger(): void
    {
        $table = $this->schemaBuilder->buildTable(IndexedSample::class);

        $this->assertSame(ColumnType::integer, $this->getColumn($table, 'priority')->type);
        $this->assertFalse($this->getColumn($table, 'priority')->unsigned);
    }

    public function testIntegerIsSignedUnlessDeclaredUnsigned(): void
    {
        $entity = new class extends BaseEntity {
            protected int $id;
            protected int $balance = -1;
        };

        $table = $this->schemaBuilder->buildTable($entity::class);

        $this->assertEquals(new ColumnDefinition('balance', ColumnType::integer, hasDefault: true, default: -1), $this->getColumn($table, 'balance'));
    }

    public function testBlobColumnAttributeStoresBinaryContent(): void
    {
        $entity = new class extends BaseEntity {
            protected int $id;
            #[Column(type: ColumnType::blob)]
            protected ?string $file = null;
        };

        $column = $this->getColumn($this->schemaBuilder->buildTable($entity::class), 'file');

        $this->assertSame(ColumnType::blob, $column->type);
        $this->assertTrue($column->nullable);
        $this->assertNull($column->length);
    }

    public function testColumnAttributeCustomizesColumns(): void
    {
        $table = $this->schemaBuilder->buildTable(IndexedSample::class);

        $this->assertSame(100, $this->getColumn($table, 'title')->length);
        $this->assertSame(ColumnType::text, $this->getColumn($table, 'body')->type);
        $this->assertNull($this->getColumn($table, 'body')->length);
        $this->assertSame(ColumnType::decimal, $this->getColumn($table, 'price')->type);
        $this->assertSame(10, $this->getColumn($table, 'price')->precision);
        $this->assertSame(2, $this->getColumn($table, 'price')->scale);
        $this->assertSame(ColumnType::double, $this->getColumn($table, 'rating')->type);
        $this->assertTrue($this->getColumn($table, 'views')->unsigned);
        $this->assertSame(0, $this->getColumn($table, 'views')->default);
    }

    public function testForeignKeysReferenceTheTablesOfReferencedEntities(): void
    {
        $table = $this->schemaBuilder->buildTable(SelfReferencedSample::class);

        $this->assertEquals([
            new ForeignKeyDefinition('fk_self_referenced_sample_parent_self_referenced_sample_id', 'parent_self_referenced_sample_id', 'self_referenced_sample', 'id'),
            new ForeignKeyDefinition('fk_self_referenced_sample_base_sample_id', 'base_sample_id', 'base_sample', 'id'),
                ], $table->foreignKeys);
    }

    public function testForeignKeysUseTheDeletionActionDeclaredByTheAttribute(): void
    {
        $table = $this->schemaBuilder->buildTable(DeletionActionSample::class);

        $this->assertEquals([
            new ForeignKeyDefinition('fk_deletion_action_sample_indexed_sample_id', 'indexed_sample_id', 'indexed_sample', 'id', ForeignKeyAction::cascade),
            new ForeignKeyDefinition('fk_deletion_action_sample_referenced_sample_id', 'referenced_sample_id', 'referenced_sample', 'id', ForeignKeyAction::setNull),
                ], $table->foreignKeys);
    }

    public function testDocumentReferenceIsStoredAsStringWithoutForeignKey(): void
    {
        $table = $this->schemaBuilder->buildTable(EntityWithDocumentReference::class);

        $this->assertEquals(new ColumnDefinition('typed_document', ColumnType::string, length: 255), $this->getColumn($table, 'typed_document'));
        $this->assertSame([], $table->foreignKeys);
    }

    public function testEncryptedPropertiesAreStoredAsTextWithBinaryInitializationVectors(): void
    {
        $table = $this->schemaBuilder->buildTable(EntityWithEncryptedPropertyOne::class);

        $this->assertEquals(new ColumnDefinition('encrypted_property_one', ColumnType::text), $this->getColumn($table, 'encrypted_property_one'));
        $this->assertEquals(new ColumnDefinition('encrypted_property_one_initialization_vector', ColumnType::binary, true, length: 16), $this->getColumn($table, 'encrypted_property_one_initialization_vector'));
    }

    public function testIndexesAreBuiltFromAttributes(): void
    {
        $table = $this->schemaBuilder->buildTable(IndexedSample::class);

        $this->assertEquals([
            new IndexDefinition('indexed_sample_title_unique', ['title' => Indexing::asc], unique: true),
            new IndexDefinition('indexed_sample_sample_type_published_at_index', ['sample_type' => Indexing::asc, 'published_at' => Indexing::desc]),
            new IndexDefinition('indexed_sample_summary_body_text', ['summary' => Indexing::asc, 'body' => Indexing::asc], text: true),
            new IndexDefinition('indexed_sample_reference', ['referenced_sample_id' => Indexing::asc, 'priority' => Indexing::asc]),
                ], $table->indexes);
    }

    public function testIndexesDeclaredByParentClassesAreInherited(): void
    {
        $entity = new #[Index(['nullableInteger'])] class extends ReferencedSample {
        };

        $table = $this->schemaBuilder->buildTable($entity::class);

        $this->assertSame(['nullable_integer' => Indexing::asc], $table->indexes[0]->columns);
    }

    public function testEntityWithoutPrimaryKeyIsRejected(): void
    {
        $this->expectException(SchemaException::class);
        $this->expectExceptionMessage('primary key');
        $this->schemaBuilder->buildTable(Password::class);
    }

    public function testPropertyWithUnsupportedTypeIsRejected(): void
    {
        $this->expectException(SchemaException::class);
        $this->expectExceptionMessage('cannot be stored in a column');
        $this->schemaBuilder->buildTable(RememberMe::class);
    }

    #[DataProvider('invalidEntityProvider')]
    public function testInvalidDeclarationsAreRejected(\Closure $createEntity, string $expectedMessage): void
    {
        $entity = $createEntity();

        $this->expectException(SchemaException::class);
        $this->expectExceptionMessage($expectedMessage);
        $this->schemaBuilder->buildTable($entity::class);
    }

    public static function invalidEntityProvider(): array
    {
        return [
            'primary key not integer' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected string $id;
                }, 'must be declared as int'],
            'length on integer' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(length: 10)]
                    protected int $counter;
                }, 'declares a length'],
            'text type on integer' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::text)]
                    protected int $counter;
                }, 'cannot be stored as text'],
            'unsigned string' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(unsigned: true)]
                    protected string $content;
                }, 'applies only to integer columns'],
            'column attribute on boolean' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(unsigned: true)]
                    protected bool $active;
                }, 'cannot be customized'],
            'text type on float' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::text)]
                    protected float $amount;
                }, 'cannot be stored as text'],
            'length on text' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::text, length: 10)]
                    protected string $content;
                }, 'declares a length'],
            'length on blob' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::blob, length: 10)]
                    protected string $file;
                }, 'declares a length'],
            'blob type on integer' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::blob)]
                    protected int $counter;
                }, 'cannot be stored as blob'],
            'index on blob column' => [fn(): BaseEntity => new #[Index(['file'])] class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::blob)]
                    protected string $file;
                }, 'can be indexed only by a text index'],
            'text index on blob column' => [fn(): BaseEntity => new #[Index(['file'], text: true)] class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::blob)]
                    protected string $file;
                }, 'does not contain text'],
            'precision on string' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(precision: 10)]
                    protected string $content;
                }, 'precision or scale'],
            'decimal without precision' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::decimal)]
                    protected float $amount;
                }, 'must declare its precision'],
            'column attribute on entity reference' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[Column(length: 10)]
                    protected ReferencedSample $referencedSample;
                }, 'defined by the framework'],
            'pure enum' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    protected ColumnType $columnType;
                }, 'backed enum'],
            'index on missing property' => [fn(): BaseEntity => new #[Index(['missing'])] class extends BaseEntity {
                    protected int $id;
                }, 'not a property stored in a column'],
            'index on text column' => [fn(): BaseEntity => new #[Index(['content'])] class extends BaseEntity {
                    protected int $id;
                    #[Column(type: ColumnType::text)]
                    protected string $content;
                }, 'can be indexed only by a text index'],
            'text index on integer column' => [fn(): BaseEntity => new #[Index(['counter'], text: true)] class extends BaseEntity {
                    protected int $id;
                    protected int $counter;
                }, 'does not contain text'],
            'foreign key attribute on scalar' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[ForeignKey(onDelete: ForeignKeyAction::cascade)]
                    protected int $counter;
                }, 'does not reference an entity'],
            'set null on not nullable reference' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[ForeignKey(onDelete: ForeignKeyAction::setNull)]
                    protected ReferencedSample $referencedSample;
                }, 'must be nullable'],
            'no action deletion' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[ForeignKey(onDelete: ForeignKeyAction::noAction)]
                    protected ReferencedSample $referencedSample;
                }, 'only restrict, cascade and setNull'],
            'set default deletion' => [fn(): BaseEntity => new class extends BaseEntity {
                    protected int $id;
                    #[ForeignKey(onDelete: ForeignKeyAction::setDefault)]
                    protected ?ReferencedSample $referencedSample = null;
                }, 'only restrict, cascade and setNull'],
        ];
    }
}
