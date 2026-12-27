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
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Orm\Adapters\AdapterMysql;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\HelperClasses\Cache;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\HelperClasses\ProcessedEntitiesCollection;
use SismaFramework\Orm\HelperClasses\Schema\SchemaBuilder;
use SismaFramework\TestsApplication\Entities\DeletionActionSample;
use SismaFramework\TestsApplication\Entities\EntityWithEncryptedPropertyOne;
use SismaFramework\TestsApplication\Entities\IndexedSample;
use SismaFramework\TestsApplication\Entities\ReferencedSample;
use SismaFramework\TestsApplication\Enumerations\SamplePriority;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
#[RequiresPhpExtension('pdo_mysql')]
class SchemaIntegrationTest extends TestCase
{

    private const array TABLES = ['deletion_action_sample', 'indexed_sample', 'referenced_sample', 'entity_with_encrypted_property_one'];

    private AdapterMysql $adapter;
    private DataMapper $dataMapper;
    private SchemaBuilder $schemaBuilder;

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
        $this->dataMapper = new DataMapper($this->adapter, new ProcessedEntitiesCollection(), $configStub);
        $this->schemaBuilder = new SchemaBuilder($configStub);
        Cache::clearEntityCache();
        $this->dropTables();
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
            $this->dropTables();
            $this->adapter->close();
        }
    }

    private function dropTables(): void
    {
        $this->adapter->execute('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABLES as $table) {
            $this->adapter->execute('DROP TABLE IF EXISTS ' . $this->adapter->escapeIdentifier($table));
        }
        $this->adapter->execute('SET FOREIGN_KEY_CHECKS = 1');
    }

    private function createTables(string ...$entityClasses): void
    {
        $tables = array_map(fn(string $entityClass) => $this->schemaBuilder->buildTable($entityClass), $entityClasses);
        foreach ($tables as $table) {
            $this->assertTrue($this->adapter->execute($this->adapter->parseCreateTable($table)));
        }
        foreach ($tables as $table) {
            foreach ($table->foreignKeys as $foreignKey) {
                $this->assertTrue($this->adapter->execute($this->adapter->parseAddForeignKey($table->name, $foreignKey)));
            }
        }
    }

    private function findById(string $entityClass, int $id): ?BaseEntity
    {
        Cache::clearEntityCache();
        $query = $this->dataMapper->initQuery($entityClass);
        $query->setWhere();
        $query->appendCondition('id', ComparisonOperator::equal, Placeholder::placeholder);
        $query->close();
        return $this->dataMapper->findFirst($entityClass, $query, [$id], [DataType::typeInteger]);
    }

    private function createIndexedSample(string $title, ReferencedSample $referencedSample): IndexedSample
    {
        $indexedSample = new IndexedSample($this->dataMapper);
        $indexedSample->title = $title;
        $indexedSample->body = 'A long body';
        $indexedSample->price = 12.5;
        $indexedSample->publishedAt = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2026-12-25 10:30:00');
        $indexedSample->referencedSample = $referencedSample;
        return $indexedSample;
    }

    private function createReferencedSample(): ReferencedSample
    {
        $referencedSample = new ReferencedSample($this->dataMapper);
        $referencedSample->text = 'referenced';
        return $referencedSample;
    }

    public function testTableExistsReflectsCreatedTables(): void
    {
        $this->assertFalse($this->adapter->tableExists('referenced_sample'));

        $this->createTables(ReferencedSample::class);

        $this->assertTrue($this->adapter->tableExists('referenced_sample'));
    }

    public function testEntitiesAreSavedAndReadFromGeneratedTables(): void
    {
        $this->createTables(ReferencedSample::class, IndexedSample::class);
        $indexedSample = $this->createIndexedSample('First', $this->createReferencedSample());

        $this->assertTrue($this->dataMapper->save($indexedSample));
        $foundSample = $this->findById(IndexedSample::class, $indexedSample->id);

        $this->assertInstanceOf(IndexedSample::class, $foundSample);
        $this->assertSame('First', $foundSample->title);
        $this->assertSame("It's a \\sample", $foundSample->summary);
        $this->assertSame('A long body', $foundSample->body);
        $this->assertSame(12.5, $foundSample->price);
        $this->assertSame(0, $foundSample->views);
        $this->assertFalse($foundSample->published);
        $this->assertSame(SampleType::one, $foundSample->sampleType);
        $this->assertSame(SamplePriority::low, $foundSample->priority);
        $this->assertSame('2026-12-25 10:30:00', $foundSample->publishedAt->format('Y-m-d H:i:s'));
        $this->assertSame('referenced', $foundSample->referencedSample->text);
    }

    public function testUniqueIndexRejectsDuplicateValues(): void
    {
        $this->createTables(ReferencedSample::class, IndexedSample::class);
        $referencedSample = $this->createReferencedSample();
        $this->dataMapper->save($this->createIndexedSample('Duplicated', $referencedSample));

        $this->expectException(\PDOException::class);
        $this->dataMapper->save($this->createIndexedSample('Duplicated', $referencedSample));
    }

    public function testForeignKeyRestrictsDeletionOfReferencedRows(): void
    {
        $this->createTables(ReferencedSample::class, IndexedSample::class);
        $this->dataMapper->save($this->createIndexedSample('Referencing', $this->createReferencedSample()));

        $this->expectException(\PDOException::class);
        $this->adapter->execute('DELETE FROM ' . $this->adapter->escapeIdentifier('referenced_sample'));
    }

    public function testForeignKeyAppliesTheDeclaredDeletionActions(): void
    {
        $this->createTables(ReferencedSample::class, IndexedSample::class, DeletionActionSample::class);
        $indexedSample = $this->createIndexedSample('Cascading deletion', $this->createReferencedSample());
        $deletionActionSample = new DeletionActionSample($this->dataMapper);
        $deletionActionSample->title = 'Deletion actions';
        $deletionActionSample->indexedSample = $indexedSample;
        $deletionActionSample->referencedSample = $this->createReferencedSample();
        $this->dataMapper->save($deletionActionSample);

        $this->assertTrue($this->adapter->execute('DELETE FROM ' . $this->adapter->escapeIdentifier('referenced_sample') . ' WHERE ' . $this->adapter->escapeIdentifier('id') . ' = ' . $deletionActionSample->referencedSample->id));
        $this->assertNull($this->findById(DeletionActionSample::class, $deletionActionSample->id)->referencedSample);
        $this->assertTrue($this->adapter->execute('DELETE FROM ' . $this->adapter->escapeIdentifier('indexed_sample') . ' WHERE ' . $this->adapter->escapeIdentifier('id') . ' = ' . $indexedSample->id));
        $this->assertNull($this->findById(DeletionActionSample::class, $deletionActionSample->id));
    }

    public function testForeignKeyCascadesPrimaryKeyUpdates(): void
    {
        $this->createTables(ReferencedSample::class, IndexedSample::class);
        $indexedSample = $this->createIndexedSample('Cascading', $this->createReferencedSample());
        $this->dataMapper->save($indexedSample);

        $this->assertTrue($this->adapter->execute('UPDATE ' . $this->adapter->escapeIdentifier('referenced_sample') . ' SET ' . $this->adapter->escapeIdentifier('id') . ' = 100'));
        $foundSample = $this->findById(IndexedSample::class, $indexedSample->id);

        $this->assertSame(100, $foundSample->referencedSample->id);
    }

    public function testEncryptedPropertiesAreReadBackFromGeneratedColumns(): void
    {
        $this->createTables(EntityWithEncryptedPropertyOne::class);
        $entity = new EntityWithEncryptedPropertyOne($this->dataMapper);
        $entity->encryptedPropertyOne = 'first secret';
        $entity->encryptedPropertyTwo = 'second secret';

        $this->assertTrue($this->dataMapper->save($entity));
        $foundEntity = $this->findById(EntityWithEncryptedPropertyOne::class, $entity->id);

        $this->assertSame('first secret', $foundEntity->encryptedPropertyOne);
        $this->assertSame('second secret', $foundEntity->encryptedPropertyTwo);
    }
}
