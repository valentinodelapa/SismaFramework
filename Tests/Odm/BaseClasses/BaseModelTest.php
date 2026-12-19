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

namespace SismaFramework\Tests\Odm\BaseClasses;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Odm\Enumerations\AdapterCapability;
use SismaFramework\Odm\Enumerations\ArrayOperation;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Enumerations\Indexing;
use SismaFramework\Odm\Exceptions\DocumentMapperException;
use SismaFramework\Odm\Exceptions\ReferencedDocumentDeletionException;
use SismaFramework\Odm\HelperClasses\Cache;
use SismaFramework\Odm\HelperClasses\DocumentMapper;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\ReferenceMap;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\TestsApplication\DocumentModels\SampleDocumentModel;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;

/**
 * @author Valentino de Lapa
 */
#[AllowMockObjectsWithoutExpectations]
class BaseModelTest extends TestCase
{
    private DocumentMapper $mapperMock;
    private Config $configStub;
    private SampleDocumentModel $model;

    #[\Override]
    public function setUp(): void
    {
        Cache::clearDocumentCache();
        ReferenceMap::clearReferenceMap();
        $this->mapperMock = $this->createMock(DocumentMapper::class);
        $this->configStub = $this->createReferenceMapConfigStub([]);
        Config::setInstance($this->configStub);
        $this->model = new SampleDocumentModel($this->mapperMock, $this->configStub);
    }

    #[\Override]
    public function tearDown(): void
    {
        ReferenceMap::clearReferenceMap();
    }

    private function createReferenceMapConfigStub(array $moduleFolders): Config
    {
        $referenceCacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('cache_', true) . DIRECTORY_SEPARATOR;
        $settings = [
            'documentNamespace' => 'TestsApplication\\Documents\\',
            'documentPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR,
            'documentReferenceCachePath' => $referenceCacheDirectory . 'documentReferenceCache.json',
            'entityNamespace' => 'TestsApplication\\Entities\\',
            'entityPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Entities' . DIRECTORY_SEPARATOR,
            'moduleFolders' => $moduleFolders,
            'odmCache' => false,
            'referenceCacheDirectory' => $referenceCacheDirectory,
            'referenceCheckChunkSize' => 1000,
            'rootPath' => dirname(__DIR__, 4) . DIRECTORY_SEPARATOR,
        ];
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnCallback(fn(string $name): mixed => $settings[$name] ?? null);
        return $configStub;
    }

    public function testGetDocumentNameReturnsSampleDocument(): void
    {
        $this->assertEquals(SampleDocument::class, $this->model->getDocumentName());
    }

    public function testGetDocumentCollectionDelegatesToMapper(): void
    {
        $expectedCollection = new SismaCollection(SampleDocument::class);

        $this->mapperMock->expects($this->once())
            ->method('find')
            ->with(SampleDocument::class, $this->isInstanceOf(DocumentQuery::class))
            ->willReturn($expectedCollection);

        $this->assertSame($expectedCollection, $this->model->getDocumentCollection());
    }

    public function testGetDocumentCollectionWithOrderAppliesSort(): void
    {
        $capturedQuery = null;
        $this->mapperMock->method('find')
            ->willReturnCallback(function (string $class, DocumentQuery $query) use (&$capturedQuery) {
                $capturedQuery = $query;
                return new SismaCollection($class);
            });

        $this->model->getDocumentCollection(null, 'createdAt', Indexing::desc);

        $this->assertArrayHasKey('createdAt', $capturedQuery->getSort());
        $this->assertSame(Indexing::desc, $capturedQuery->getSort()['createdAt']);
    }

    public function testGetDocumentCollectionWithLimitAppliesLimit(): void
    {
        $capturedQuery = null;
        $this->mapperMock->method('find')
            ->willReturnCallback(function (string $class, DocumentQuery $query) use (&$capturedQuery) {
                $capturedQuery = $query;
                return new SismaCollection($class);
            });

        $this->model->getDocumentCollection(null, null, Indexing::asc, null, 10);

        $this->assertEquals(10, $capturedQuery->getLimit());
    }

    public function testGetDocumentCollectionWithOffsetAppliesOffset(): void
    {
        $capturedQuery = null;
        $this->mapperMock->method('find')
            ->willReturnCallback(function (string $class, DocumentQuery $query) use (&$capturedQuery) {
                $capturedQuery = $query;
                return new SismaCollection($class);
            });

        $this->model->getDocumentCollection(null, null, Indexing::asc, 20);

        $this->assertEquals(20, $capturedQuery->getOffset());
    }

    public function testGetDocumentCollectionWithReferencesPassesTheReferences(): void
    {
        $expectedCollection = new SismaCollection(SampleDocument::class);
        $this->mapperMock->expects($this->once())
            ->method('find')
            ->with(SampleDocument::class, $this->callback(fn(DocumentQuery $query): bool => $query->getLimit() === 5), ['author'])
            ->willReturn($expectedCollection);

        $this->assertSame($expectedCollection, $this->model->getDocumentCollectionWithReferences(['author'], null, null, Indexing::asc, null, 5));
    }

    public function testGetDocumentByIdWithReferencesPassesTheReferences(): void
    {
        $document = new SampleDocument();
        $this->mapperMock->expects($this->once())
            ->method('findFirst')
            ->with(SampleDocument::class, $this->callback(fn(DocumentQuery $query): bool => $query->getConditions()[0]['value'] === 'doc-1'), ['author'])
            ->willReturn($document);

        $this->assertSame($document, $this->model->getDocumentByIdWithReferences('doc-1', ['author']));
    }

    public function testGetDocumentCollectionDoesNotChangeTheGivenQuery(): void
    {
        $query = new DocumentQuery();
        $this->mapperMock->method('find')->willReturnCallback(fn(string $class): SismaCollection => new SismaCollection($class));

        $this->model->getDocumentCollection($query, 'title', Indexing::asc, 5, 10);

        $this->assertSame([], $query->getSort());
        $this->assertNull($query->getOffset());
        $this->assertNull($query->getLimit());
    }

    public function testGetDocumentByIdDelegatesToFindFirst(): void
    {
        $document = new SampleDocument();
        $document->hydrate(['_id' => 'abc', 'title' => 'Test']);

        $this->mapperMock->expects($this->once())
            ->method('findFirst')
            ->with(SampleDocument::class, $this->isInstanceOf(DocumentQuery::class))
            ->willReturn($document);

        $this->assertSame($document, $this->model->getDocumentById('abc'));
    }

    public function testGetDocumentByIdBuildsCorrectFilter(): void
    {
        $capturedQuery = null;
        $this->mapperMock->method('findFirst')
            ->willReturnCallback(function (string $class, DocumentQuery $query) use (&$capturedQuery) {
                $capturedQuery = $query;
                return null;
            });

        $this->model->getDocumentById('test-id');

        $conditions = $capturedQuery->getConditions();
        $this->assertCount(1, $conditions);
        $this->assertEquals('_id', $conditions[0]['field']);
        $this->assertSame(FilterOperator::equal, $conditions[0]['operator']);
        $this->assertEquals('test-id', $conditions[0]['value']);
    }

    public function testCountDocumentCollectionDelegatesToMapper(): void
    {
        $this->mapperMock->expects($this->once())
            ->method('getCount')
            ->with(SampleDocument::class, $this->isInstanceOf(DocumentQuery::class))
            ->willReturn(7);

        $this->assertEquals(7, $this->model->countDocumentCollection());
    }

    public function testSaveDelegatesToMapper(): void
    {
        $document = new SampleDocument();
        $document->title = 'New';

        $this->mapperMock->expects($this->once())->method('save')->with($document);

        $this->model->save($document);
    }

    public function testDeleteDocumentByIdCallsDeleteWhenFound(): void
    {
        $document = new SampleDocument();
        $document->hydrate(['_id' => 'del-id']);

        $this->mapperMock->method('findFirst')->willReturn($document);
        $this->mapperMock->expects($this->once())->method('delete')->with($document);

        $this->model->deleteDocumentById('del-id');
    }

    public function testDeleteDocumentByIdDoesNothingWhenNotFound(): void
    {
        $this->mapperMock->method('findFirst')->willReturn(null);
        $this->mapperMock->expects($this->never())->method('delete');

        $this->model->deleteDocumentById('nonexistent');
    }

    public function testGetDocumentByIdReturnsCachedDocumentWithoutCallingMapper(): void
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([['odmCache', true]]);
        $model = new SampleDocumentModel($this->mapperMock, $configStub);

        $document = new SampleDocument();
        $document->hydrate(['_id' => 'cached-id', 'title' => 'Cached']);
        Cache::setDocument($document);

        $this->mapperMock->expects($this->never())->method('findFirst');

        $this->assertSame($document, $model->getDocumentById('cached-id'));
    }

    public function testGetDocumentByIdFallsBackToMapperWhenCacheDisabled(): void
    {
        $document = new SampleDocument();
        $document->hydrate(['_id' => 'some-id', 'title' => 'Fresh']);
        Cache::setDocument($document);

        $this->mapperMock->expects($this->once())->method('findFirst')->willReturn($document);

        $this->model->getDocumentById('some-id');
    }

    public function testCallFindByPropertyBuildsCorrectQuery(): void
    {
        $capturedQuery = null;
        $this->mapperMock->method('find')
            ->willReturnCallback(function (string $class, DocumentQuery $query) use (&$capturedQuery) {
                $capturedQuery = $query;
                return new SismaCollection($class);
            });

        $this->model->findByStatus('published');

        $conditions = $capturedQuery->getConditions();
        $this->assertCount(1, $conditions);
        $this->assertEquals('status', $conditions[0]['field']);
        $this->assertSame(FilterOperator::equal, $conditions[0]['operator']);
        $this->assertEquals('published', $conditions[0]['value']);
    }

    public function testCallGetByPropertyIsAliasForFind(): void
    {
        $expectedCollection = new SismaCollection(SampleDocument::class);
        $this->mapperMock->expects($this->once())->method('find')->willReturn($expectedCollection);

        $this->assertSame($expectedCollection, $this->model->getByStatus('draft'));
    }

    public function testCallCountByPropertyDelegatesToMapper(): void
    {
        $this->mapperMock->expects($this->once())
            ->method('getCount')
            ->with(SampleDocument::class, $this->isInstanceOf(DocumentQuery::class))
            ->willReturn(5);

        $this->assertEquals(5, $this->model->countByStatus('draft'));
    }

    public function testCallDeleteByPropertyDelegatesToMapper(): void
    {
        $this->mapperMock->expects($this->once())
            ->method('deleteBatch')
            ->with(SampleDocument::class, $this->isInstanceOf(DocumentQuery::class))
            ->willReturn(2);

        $this->assertEquals(2, $this->model->deleteByStatus('archived'));
    }

    public function testCallDeleteByPropertyOfStillReferencedDocumentsThrowsException(): void
    {
        $this->useModulesWithReferences();
        $this->mapperMock->expects($this->once())
            ->method('distinct')
            ->with(SampleDocument::class, '_id', $this->isInstanceOf(DocumentQuery::class))
            ->willReturn(['665f1c000000000000000001', '665f1c000000000000000002']);
        $this->mapperMock->method('getCount')
            ->willReturn(1);
        $this->mapperMock->expects($this->never())
            ->method('deleteBatch');

        $this->expectException(ReferencedDocumentDeletionException::class);
        $this->model->deleteByStatus('archived');
    }

    public function testCallDeleteByPropertyCountsEveryReferencingFieldOnTheDeletedSet(): void
    {
        $this->useModulesWithReferences();
        $deletedIds = ['665f1c000000000000000001', '665f1c000000000000000002'];
        $countedConditions = [];
        $this->mapperMock->method('distinct')
            ->willReturn($deletedIds);
        $this->mapperMock->method('getCount')
            ->willReturnCallback(function (string $documentClass, DocumentQuery $query) use (&$countedConditions): int {
                $countedConditions[] = [$documentClass, $query->getConditions()];
                return 0;
            });
        $this->mapperMock->expects($this->once())
            ->method('deleteBatch')
            ->willReturn(2);

        $this->assertEquals(2, $this->model->deleteByStatus('archived'));
        $countedFields = array_map(fn(array $counted): string => $counted[0] . '.' . $counted[1][0]['field'], $countedConditions);
        $this->assertEqualsCanonicalizing([
            TypedDocument::class . '.sample',
            TypedDocument::class . '.samples',
            TypedDocument::class . '.comments.author',
        ], $countedFields);
        foreach ($countedConditions as [, $conditions]) {
            $this->assertSame(FilterOperator::in, $conditions[0]['operator']);
            $this->assertSame($deletedIds, $conditions[0]['value']);
            $this->assertCount(1, $conditions);
        }
    }

    public function testCallDeleteByPropertyWithoutDeletedDocumentsDoesNotCountReferences(): void
    {
        $this->useModulesWithReferences();
        $this->mapperMock->method('distinct')
            ->willReturn([]);
        $this->mapperMock->expects($this->never())
            ->method('getCount');
        $this->mapperMock->expects($this->once())
            ->method('deleteBatch')
            ->willReturn(0);

        $this->assertEquals(0, $this->model->deleteByStatus('archived'));
    }

    private function useModulesWithReferences(): void
    {
        $this->configStub = $this->createReferenceMapConfigStub(['SismaFramework']);
        Config::setInstance($this->configStub);
        $this->model = new SampleDocumentModel($this->mapperMock, $this->configStub);
    }

    public function testCallByMultiplePropertiesJoinedWithAnd(): void
    {
        $capturedQuery = null;
        $this->mapperMock->method('find')
            ->willReturnCallback(function (string $class, DocumentQuery $query) use (&$capturedQuery) {
                $capturedQuery = $query;
                return new SismaCollection($class);
            });

        $this->model->findByStatusAndCount('published', 3);

        $conditions = $capturedQuery->getConditions();
        $this->assertCount(3, $conditions);
        $this->assertEquals('status', $conditions[0]['field']);
        $this->assertEquals('count', $conditions[2]['field']);
    }

    public function testCallWithUnknownActionThrowsException(): void
    {
        $this->expectException(DocumentMapperException::class);

        $this->model->frobnicateByStatus('draft');
    }

    public function testCallWithoutByThrowsException(): void
    {
        $this->expectException(DocumentMapperException::class);

        $this->model->findAllDocuments();
    }

    public function testCallWithMismatchedArgumentCountThrowsException(): void
    {
        $this->expectException(DocumentMapperException::class);

        $this->model->findByStatusAndCount('draft');
    }

    public function testSupportsDelegatesToMapper(): void
    {
        $this->mapperMock->expects($this->once())
            ->method('supports')
            ->with(AdapterCapability::textSearch)
            ->willReturn(false);

        $this->assertFalse($this->model->supports(AdapterCapability::textSearch));
    }

    public function testSaveCollectionDelegatesToMapper(): void
    {
        $documents = [new SampleDocument(), new SampleDocument()];

        $this->mapperMock->expects($this->once())
            ->method('saveCollection')
            ->with($documents);

        $this->model->saveCollection($documents);
    }

    public function testUpdateDocumentCollectionDelegatesToMapper(): void
    {
        $query = (new DocumentQuery())->where('status', FilterOperator::equal, 'draft');

        $this->mapperMock->expects($this->once())
            ->method('updateBatch')
            ->with(SampleDocument::class, $query, ['status' => 'archived'], ['obsolete'])
            ->willReturn(2);

        $this->assertSame(2, $this->model->updateDocumentCollection($query, ['status' => 'archived'], ['obsolete']));
    }

    public function testUpdateArrayDelegatesToMapper(): void
    {
        $document = new SampleDocument();

        $this->mapperMock->expects($this->once())
            ->method('updateArray')
            ->with($document, ArrayOperation::push, 'tags', 'php');

        $this->model->updateArray($document, ArrayOperation::push, 'tags', 'php');
    }

    public function testGetDistinctValuesDelegatesToMapper(): void
    {
        $this->mapperMock->expects($this->once())
            ->method('distinct')
            ->with(SampleDocument::class, 'status', $this->isInstanceOf(DocumentQuery::class))
            ->willReturn(['draft']);

        $this->assertSame(['draft'], $this->model->getDistinctValues('status'));
    }

    public function testAggregateDelegatesToMapper(): void
    {
        $pipeline = [['$group' => ['_id' => '$status']]];

        $this->mapperMock->expects($this->once())
            ->method('aggregate')
            ->with(SampleDocument::class, $pipeline)
            ->willReturn([['_id' => 'draft']]);

        $this->assertSame([['_id' => 'draft']], $this->model->aggregate($pipeline));
    }
}
