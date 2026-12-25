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

namespace SismaFramework\Tests\Orm\HelperClasses;

use PHPUnit\Framework\TestCase;
use SismaFramework\Odm\HelperClasses\ReferenceMap;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Orm\Adapters\AdapterMysql;
use SismaFramework\Orm\Enumerations\AdapterType;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\Enumerations\Statement;
use SismaFramework\Orm\Exceptions\ReferencedEntityDeletionException;
use SismaFramework\Orm\HelperClasses\Cache;
use SismaFramework\Odm\HelperClasses\ReferenceChecker;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\HelperClasses\Query;
use SismaFramework\Orm\HelperClasses\ReferencedEntitiesDeletionChecker;
use SismaFramework\TestsApplication\Entities\ExtendedReferencedSample;
use SismaFramework\TestsApplication\Entities\NotDependentEntity;
use SismaFramework\TestsApplication\Entities\ReferencedSample;
use SismaFramework\TestsApplication\Entities\SelfReferencedSample;

/**
 * @author Valentino de Lapa
 */
class ReferencedEntitiesDeletionCheckerTest extends TestCase
{

    private Config $configStub;
    private AdapterMysql $adapter;
    private array $countedQueries = [];

    #[\Override]
    public function setUp(): void
    {
        $logDirectoryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('log_', true) . DIRECTORY_SEPARATOR;
        $referenceCacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('cache_', true) . DIRECTORY_SEPARATOR;
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')
                ->willReturnMap([
                    ['ormDatabaseHost', ''],
                    ['ormDatabaseName', ''],
                    ['ormDatabasePassword', ''],
                    ['ormDatabasePort', ''],
                    ['ormDatabaseUsername', ''],
                    ['defaultOrmAdapterType', AdapterType::mysql],
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['developmentEnvironment', false],
                    ['documentNamespace', 'TestsApplication\\Documents\\'],
                    ['documentPath', 'TestsApplication' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR],
                    ['documentReferenceCachePath', $referenceCacheDirectory . 'documentReferenceCache.json'],
                    ['entityNamespace', 'TestsApplication\\Entities\\'],
                    ['entityPath', 'TestsApplication' . DIRECTORY_SEPARATOR . 'Entities' . DIRECTORY_SEPARATOR],
                    ['foreignKeySuffix', 'Collection'],
                    ['logDevelopmentMaxRow', 100],
                    ['logDirectoryPath', $logDirectoryPath],
                    ['logPath', $logDirectoryPath . 'log.txt'],
                    ['logProductionMaxRow', 2],
                    ['logVerboseActive', true],
                    ['moduleFolders', ['SismaFramework']],
                    ['ormCache', true],
                    ['parentPrefixPropertyName', 'parent'],
                    ['referenceCacheDirectory', $referenceCacheDirectory],
                    ['entityReferenceCachePath', $referenceCacheDirectory . 'entityReferenceCache.json'],
                    ['rootPath', dirname(__DIR__, 4) . DIRECTORY_SEPARATOR],
                    ['sonCollectionPropertyName', 'sonCollection'],
        ]);
        Config::setInstance($this->configStub);
        ReferenceMap::clearReferenceMap();
        Cache::clearForeighKeyDataCache();
        $this->adapter = new AdapterMysql();
        $this->countedQueries = [];
    }

    #[\Override]
    public function tearDown(): void
    {
        Cache::clearForeighKeyDataCache();
    }

    public function testEntitiesThatCannotBeReferencedAreNotChecked()
    {
        $dataMapperMock = $this->createMock(DataMapper::class);
        $dataMapperMock->expects($this->never())
                ->method('getCount');
        $checker = new ReferencedEntitiesDeletionChecker($dataMapperMock, $this->configStub);

        $checker->check(NotDependentEntity::class, $this->buildDeletionQuery(NotDependentEntity::class, 'text'), ['value'], [DataType::typeString]);
    }

    public function testEveryReferencingForeignKeyIsCountedOnceOnTheDeletedSet()
    {
        $checker = new ReferencedEntitiesDeletionChecker($this->buildDataMapperMock(0), $this->configStub);

        $checker->check(ReferencedSample::class, $this->buildDeletionQuery(ReferencedSample::class, 'text'), ['value'], [DataType::typeString]);

        $referencingForeignKeyCount = array_sum(array_map('count', Cache::getForeignKeyData(ReferencedSample::class)));
        $this->assertCount($referencingForeignKeyCount, $this->countedQueries);
        $this->assertContains([
            'SELECT COUNT(*) as _numrows FROM `base_sample` WHERE `base_sample`.`referenced_entity_without_initialization_id` IN (SELECT `id` FROM `referenced_sample` WHERE `referenced_sample`.`text` = ?)',
            ['value'],
            [DataType::typeString],
                ], $this->countedQueries);
    }

    public function testForeignKeysInheritedFromTheParentEntityAreCounted()
    {
        $checker = new ReferencedEntitiesDeletionChecker($this->buildDataMapperMock(0), $this->configStub);

        $checker->check(ExtendedReferencedSample::class, $this->buildDeletionQuery(ExtendedReferencedSample::class, 'text'), ['value'], [DataType::typeString]);

        $countedCommands = array_column($this->countedQueries, 0);
        $this->assertCount(5, $countedCommands);
        $this->assertContains('SELECT COUNT(*) as _numrows FROM `indexed_sample` WHERE `indexed_sample`.`referenced_sample_id` IN (SELECT `id` FROM `extended_referenced_sample` WHERE `extended_referenced_sample`.`text` = ?)', $countedCommands);
        $this->assertContains('SELECT COUNT(*) as _numrows FROM `other_base_sample` WHERE `other_base_sample`.`extended_referenced_sample_id` IN (SELECT `id` FROM `extended_referenced_sample` WHERE `extended_referenced_sample`.`text` = ?)', $countedCommands);
        $this->assertContains('SELECT COUNT(*) as _numrows FROM `base_sample` WHERE `base_sample`.`referenced_entity_with_initialization_id` IN (SELECT `id` FROM `extended_referenced_sample` WHERE `extended_referenced_sample`.`text` = ?)', $countedCommands);
    }

    public function testSelfReferencesInsideTheDeletedSetAreExcluded()
    {
        $checker = new ReferencedEntitiesDeletionChecker($this->buildDataMapperMock(0), $this->configStub);

        $checker->check(SelfReferencedSample::class, $this->buildDeletionQuery(SelfReferencedSample::class, 'text'), ['value'], [DataType::typeString]);

        $this->assertContains([
            'SELECT COUNT(*) as _numrows FROM `self_referenced_sample` WHERE `self_referenced_sample`.`parent_self_referenced_sample_id` IN (SELECT `id` FROM `self_referenced_sample` WHERE `self_referenced_sample`.`text` = ?) AND `self_referenced_sample`.`id` NOT IN (SELECT `id` FROM `self_referenced_sample` WHERE `self_referenced_sample`.`text` = ?)',
            ['value', 'value'],
            [DataType::typeString, DataType::typeString],
                ], $this->countedQueries);
    }

    public function testReferencedSetThrowsExceptionAtTheFirstReference()
    {
        $checker = new ReferencedEntitiesDeletionChecker($this->buildDataMapperMock(1), $this->configStub);

        try {
            $checker->check(ReferencedSample::class, $this->buildDeletionQuery(ReferencedSample::class, 'text'), ['value'], [DataType::typeString]);
            $this->fail('ReferencedEntityDeletionException was not thrown');
        } catch (ReferencedEntityDeletionException) {
            $this->assertCount(1, $this->countedQueries);
        }
    }

    public function testDeletionQueryIsNotModified()
    {
        $deletionQuery = $this->buildDeletionQuery(ReferencedSample::class, 'text');
        $deleteCommand = $deletionQuery->getCommandToExecute(Statement::delete);
        $checker = new ReferencedEntitiesDeletionChecker($this->buildDataMapperMock(0), $this->configStub);

        $checker->check(ReferencedSample::class, $deletionQuery, ['value'], [DataType::typeString]);

        $this->assertSame($deleteCommand, $deletionQuery->getCommandToExecute(Statement::delete));
    }

    public function testEntitiesReferencedByDocumentsAreDetectedOnTheDeletedIds()
    {
        $dataMapperMock = $this->buildDataMapperMock(0);
        $dataMapperMock->method('findColumnValues')
                ->willReturnCallback(function (Query $query, string $column, array $bindValues, array $bindTypes): array {
                    $this->assertSame('id', $column);
                    $this->assertSame('SELECT `id` FROM `referenced_sample` WHERE `referenced_sample`.`text` = ?', trim(preg_replace(['/\s+/', '/ \)/'], [' ', ')'], $query->getCommandToExecute())));
                    $this->assertSame(['value'], $bindValues);
                    return ['3', '4'];
                });
        $referenceCheckerMock = $this->createMock(ReferenceChecker::class);
        $referenceCheckerMock->method('hasDocumentReferences')->willReturn(true);
        $referenceCheckerMock->expects($this->once())
                ->method('areEntitiesReferencedByDocuments')
                ->with(ReferencedSample::class, [3, 4])
                ->willReturn(true);
        $checker = new ReferencedEntitiesDeletionChecker($dataMapperMock, $this->configStub, $referenceCheckerMock);

        $this->expectException(ReferencedEntityDeletionException::class);
        $checker->check(ReferencedSample::class, $this->buildDeletionQuery(ReferencedSample::class, 'text'), ['value'], [DataType::typeString]);
    }

    public function testEntitiesWithoutDocumentReferencesDoNotReadTheDeletedIds()
    {
        $dataMapperMock = $this->buildDataMapperMock(0);
        $referenceCheckerMock = $this->createMock(ReferenceChecker::class);
        $referenceCheckerMock->method('hasDocumentReferences')->willReturn(false);
        $referenceCheckerMock->expects($this->never())->method('areEntitiesReferencedByDocuments');
        $checker = new ReferencedEntitiesDeletionChecker($dataMapperMock, $this->configStub, $referenceCheckerMock);

        $checker->check(ReferencedSample::class, $this->buildDeletionQuery(ReferencedSample::class, 'text'), ['value'], [DataType::typeString]);
    }

    private function buildDeletionQuery(string $entityName, string $column): Query
    {
        $query = new Query($this->adapter);
        $query->setTable($entityName);
        $query->setWhere();
        $query->appendCondition($column, ComparisonOperator::equal, Placeholder::placeholder);
        $query->close();
        return $query;
    }

    private function buildDataMapperMock(int $referenceCount): DataMapper
    {
        $dataMapperStub = $this->createStub(DataMapper::class);
        $dataMapperStub->method('initQuery')
                ->willReturnCallback(fn(string $entityName) => (new Query($this->adapter))->setTable($entityName));
        $dataMapperStub->method('getCount')
                ->willReturnCallback(function (Query $query, array $bindValues, array $bindTypes) use ($referenceCount) {
                    $query->setCount('');
                    $this->countedQueries[] = [trim(preg_replace(['/\s+/', '/ \)/'], [' ', ')'], $query->getCommandToExecute())), $bindValues, $bindTypes];
                    return $referenceCount;
                });
        return $dataMapperStub;
    }
}
