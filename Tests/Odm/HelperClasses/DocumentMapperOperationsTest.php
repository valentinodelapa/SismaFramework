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

namespace SismaFramework\Tests\Odm\HelperClasses;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Odm\Attributes\Index;
use SismaFramework\Odm\BaseClasses\BaseAdapter;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\Enumerations\AdapterCapability;
use SismaFramework\Odm\Enumerations\ArrayOperation;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Exceptions\DocumentMapperException;
use SismaFramework\Odm\Exceptions\IndexException;
use SismaFramework\Odm\HelperClasses\Cache;
use SismaFramework\Odm\HelperClasses\DocumentMapper;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\DocumentReference;
use SismaFramework\Odm\ResultSets\ResultSetMongodb;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\TestsApplication\Documents\SampleComment;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
#[AllowMockObjectsWithoutExpectations]
class DocumentMapperOperationsTest extends TestCase
{
    private BaseAdapter $adapterMock;
    private DocumentMapper $mapper;

    #[\Override]
    public function setUp(): void
    {
        Cache::clearDocumentCache();
        $this->adapterMock = $this->createMock(BaseAdapter::class);
        $this->mapper = new DocumentMapper($this->adapterMock, $this->createConfigStub(false));
    }

    private function createConfigStub(bool $odmCache): Config
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([['odmCache', $odmCache]]);
        return $configStub;
    }

    private function createPersistedDocument(string $id, array $data = []): SampleDocument
    {
        $document = new SampleDocument();
        $document->hydrate(['_id' => $id] + $data);
        return $document;
    }

    public function testSupportsDelegatesToAdapter(): void
    {
        $this->adapterMock->expects($this->once())
                ->method('supports')
                ->with(AdapterCapability::transactions)
                ->willReturn(true);

        $this->assertTrue($this->mapper->supports(AdapterCapability::transactions));
    }

    public function testSaveCollectionInsertsNewDocumentsInOneCall(): void
    {
        $first = new SampleDocument();
        $first->title = 'First';
        $second = new SampleDocument();
        $second->title = 'Second';
        $unmodified = new SampleDocument();

        $this->adapterMock->expects($this->once())
                ->method('insertMany')
                ->with('sample_document', $this->callback(fn(array $documentsData): bool => count($documentsData) === 2 && $documentsData[0]['title'] === 'First' && !array_key_exists('_id', $documentsData[0])))
                ->willReturn(['id-1', 'id-2']);
        $this->adapterMock->expects($this->never())->method('insert');

        $this->mapper->saveCollection([$first, $second, $unmodified]);

        $this->assertSame('id-1', $first->_id);
        $this->assertSame('id-2', $second->_id);
        $this->assertFalse($first->modified);
        $this->assertFalse($second->modified);
        $this->assertNull($unmodified->_id);
    }

    public function testSaveCollectionUpdatesExistingDocuments(): void
    {
        $existing = $this->createPersistedDocument('existing-id', ['title' => 'Old']);
        $existing->title = 'New';

        $this->adapterMock->expects($this->once())
                ->method('update')
                ->with('sample_document', 'existing-id', $this->arrayHasKey('title'), []);
        $this->adapterMock->expects($this->never())->method('insertMany');

        $this->mapper->saveCollection([$existing]);

        $this->assertFalse($existing->modified);
    }

    public function testSaveCollectionCachesInsertedDocuments(): void
    {
        $mapper = new DocumentMapper($this->adapterMock, $this->createConfigStub(true));
        $document = new SampleDocument();
        $document->title = 'Cached';
        $this->adapterMock->method('insertMany')->willReturn(['cached-id']);

        $mapper->saveCollection([$document]);

        $this->assertTrue(Cache::checkDocumentPresenceInCache(SampleDocument::class, 'cached-id'));
    }

    public function testSaveNormalizesSismaJsonToEmbeddedDocument(): void
    {
        $document = new TypedDocument();
        $document->metadata = new SismaJson(['color' => 'red', 'type' => SampleType::one]);

        $this->adapterMock->expects($this->once())
                ->method('insert')
                ->with('typed_document', ['metadata' => ['color' => 'red', 'type' => 'O']])
                ->willReturn('new-id');

        $this->mapper->save($document);
    }

    public function testSaveNormalizesEmbeddedDocuments(): void
    {
        $author = $this->createPersistedDocument('664f3a2c9b1e8a0012345678');
        $document = new TypedDocument();
        $document->address = ['city' => 'Roma', 'floor' => '2'];
        $comment = new SampleComment();
        $comment->text = 'First';
        $comment->author = $author;
        $document->comments = [$comment];

        $this->adapterMock->expects($this->once())
                ->method('insert')
                ->with('typed_document', [
                    'address' => ['city' => 'Roma', 'floor' => 2, 'country' => 'IT'],
                    'comments' => [['text' => 'First', 'author' => new DocumentReference('664f3a2c9b1e8a0012345678')]],
                ])
                ->willReturn('new-id');

        $this->mapper->save($document);
    }

    public function testSaveMarksDeclaredDocumentReferences(): void
    {
        $document = new TypedDocument();
        $document->title = 'Post';
        $document->sample = '664f3a2c9b1e8a0012345678';
        $document->samples = [$this->createPersistedDocument('664f3a2c9b1e8a0012345679'), '664f3a2c9b1e8a001234567a'];
        $document->notDeclared = '664f3a2c9b1e8a001234567b';

        $this->adapterMock->expects($this->once())
                ->method('insert')
                ->with('typed_document', [
                    'title' => 'Post',
                    'sample' => new DocumentReference('664f3a2c9b1e8a0012345678'),
                    'samples' => [new DocumentReference('664f3a2c9b1e8a0012345679'), new DocumentReference('664f3a2c9b1e8a001234567a')],
                    'notDeclared' => '664f3a2c9b1e8a001234567b',
                ])
                ->willReturn('new-id');

        $this->mapper->save($document);
    }

    public function testQueriesMarkValuesOfDeclaredReferenceFields(): void
    {
        $query = (new DocumentQuery())
                ->where('sample', FilterOperator::equal, '664f3a2c9b1e8a0012345678')
                ->andWhere('samples', FilterOperator::in, ['664f3a2c9b1e8a0012345679'])
                ->andWhereGroup(fn(DocumentQuery $group) => $group->where('comments.author', FilterOperator::equal, '664f3a2c9b1e8a001234567a'))
                ->andWhere('sample', FilterOperator::like, '664f%')
                ->andWhere('title', FilterOperator::equal, '664f3a2c9b1e8a001234567b');

        $this->adapterMock->expects($this->once())
                ->method('count')
                ->with('typed_document', $this->callback(function (DocumentQuery $compiledQuery): bool {
                    $conditions = $compiledQuery->getConditions();
                    $this->assertEquals(new DocumentReference('664f3a2c9b1e8a0012345678'), $conditions[0]['value']);
                    $this->assertEquals([new DocumentReference('664f3a2c9b1e8a0012345679')], $conditions[2]['value']);
                    $this->assertEquals(new DocumentReference('664f3a2c9b1e8a001234567a'), $conditions[4]['conditions'][0]['value']);
                    $this->assertSame('664f%', $conditions[6]['value']);
                    $this->assertSame('664f3a2c9b1e8a001234567b', $conditions[8]['value']);
                    return true;
                }))
                ->willReturn(1);

        $this->assertSame(1, $this->mapper->getCount(TypedDocument::class, $query));
        $this->assertSame('664f3a2c9b1e8a0012345678', $query->getConditions()[0]['value']);
    }

    public function testUpdateBatchMarksDeclaredReferencesInValuesAndConditions(): void
    {
        $query = (new DocumentQuery())->where('sample', FilterOperator::equal, '664f3a2c9b1e8a0012345678');

        $this->adapterMock->expects($this->once())
                ->method('updateMany')
                ->with(
                        'typed_document',
                        $this->callback(fn(DocumentQuery $compiledQuery): bool => $compiledQuery->getConditions()[0]['value'] == new DocumentReference('664f3a2c9b1e8a0012345678')),
                        ['sample' => new DocumentReference('664f3a2c9b1e8a0012345679'), 'title' => 'Updated'],
                        []
                )
                ->willReturn(1);

        $this->mapper->updateBatch(TypedDocument::class, $query, ['sample' => '664f3a2c9b1e8a0012345679', 'title' => 'Updated']);
    }

    public function testUpdateArrayMarksDeclaredReferences(): void
    {
        $document = new TypedDocument();
        $document->hydrate(['_id' => 'typed-id', 'samples' => ['664f3a2c9b1e8a0012345678']]);

        $this->adapterMock->expects($this->once())
                ->method('updateArray')
                ->with('typed_document', 'typed-id', ArrayOperation::addToSet, 'samples', new DocumentReference('664f3a2c9b1e8a0012345678'));

        $this->mapper->updateArray($document, ArrayOperation::addToSet, 'samples', $this->createPersistedDocument('664f3a2c9b1e8a0012345678'));

        $this->assertSame(['664f3a2c9b1e8a0012345678'], $document->toArray()['samples']);
    }

    public function testSaveWritesChangesMadeOnlyInsideEmbeddedDocuments(): void
    {
        $document = new TypedDocument();
        $document->hydrate(['_id' => 'typed-1', 'address' => ['city' => 'Roma']]);
        $document->address->city = 'Milano';

        $this->adapterMock->expects($this->once())
                ->method('update')
                ->with('typed_document', 'typed-1', ['address' => ['city' => 'Milano', 'country' => 'IT']], []);

        $this->mapper->save($document);

        $this->assertFalse($document->isModified());
    }

    public function testSaveCollectionInsertsDocumentsModifiedOnlyInsideEmbeddedDocuments(): void
    {
        $document = new TypedDocument();
        $document->hydrate(['address' => ['city' => 'Roma']]);
        $document->address->city = 'Milano';

        $this->adapterMock->expects($this->once())
                ->method('insertMany')
                ->with('typed_document', [['address' => ['city' => 'Milano', 'country' => 'IT']]])
                ->willReturn(['typed-1']);

        $this->mapper->saveCollection([$document]);

        $this->assertSame('typed-1', $document->_id);
    }

    public function testFindLoadsReferencesWithOneQueryPerField(): void
    {
        $executedQueries = [];
        $this->adapterMock->method('find')->willReturnCallback(function (string $collection, DocumentQuery $query) use (&$executedQueries): ResultSetMongodb {
            $executedQueries[] = [$collection, $query->getConditions()];
            return match ($collection) {
                'typed_document' => new ResultSetMongodb([
                    ['_id' => 't1', 'sample' => 's1', 'samples' => ['s1', 's2']],
                    ['_id' => 't2', 'sample' => 's1', 'samples' => ['s3']],
                    ['_id' => 't3'],
                ]),
                'sample_document' => new ResultSetMongodb([
                    ['_id' => 's1', 'title' => 'First'],
                    ['_id' => 's2', 'title' => 'Second'],
                    ['_id' => 's3', 'title' => 'Third'],
                ]),
            };
        });

        $documents = $this->mapper->find(TypedDocument::class, new DocumentQuery(), ['sample', 'samples']);

        $this->assertCount(3, $executedQueries);
        $this->assertSame(FilterOperator::in, $executedQueries[1][1][0]['operator']);
        $this->assertSame(['s1'], $executedQueries[1][1][0]['value']);
        $this->assertSame(['s1', 's2', 's3'], $executedQueries[2][1][0]['value']);
        $this->assertSame('First', $documents[0]->toArray()['sample']->title);
        $this->assertSame($documents[0]->toArray()['sample'], $documents[1]->toArray()['sample']);
        $this->assertSame('Third', $documents[1]->toArray()['samples'][0]->title);
        $this->assertNull($documents[2]->toArray()['sample'] ?? null);
        $this->assertFalse($documents[0]->isModified());
    }

    public function testFindKeepsTheIdentifierOfMissingReferences(): void
    {
        $this->adapterMock->method('find')->willReturnCallback(fn(string $collection): ResultSetMongodb => match ($collection) {
            'typed_document' => new ResultSetMongodb([['_id' => 't1', 'samples' => ['s1', 'missing']]]),
            'sample_document' => new ResultSetMongodb([['_id' => 's1', 'title' => 'First']]),
        });

        $documents = $this->mapper->find(TypedDocument::class, new DocumentQuery(), ['samples']);

        $this->assertInstanceOf(SampleDocument::class, $documents[0]->toArray()['samples'][0]);
        $this->assertSame('missing', $documents[0]->toArray()['samples'][1]);
    }

    public function testFindWithoutReferenceIdsDoesNotQueryTheReferencedCollection(): void
    {
        $this->adapterMock->expects($this->once())->method('find')->willReturn(new ResultSetMongodb([['_id' => 't1']]));

        $this->mapper->find(TypedDocument::class, new DocumentQuery(), ['sample']);
    }

    public static function invalidReferenceProvider(): array
    {
        return [
            'undeclared field' => ['free'],
            'enumeration field' => ['type'],
            'embedded document field' => ['address'],
        ];
    }

    #[DataProvider('invalidReferenceProvider')]
    public function testFindRejectsFieldsThatAreNotDocumentReferences(string $field): void
    {
        $this->adapterMock->method('find')->willReturn(new ResultSetMongodb([]));

        $this->expectException(DocumentMapperException::class);
        $this->mapper->find(TypedDocument::class, new DocumentQuery(), [$field]);
    }

    public function testUpdateBatchNormalizesValues(): void
    {
        $query = (new DocumentQuery())->where('status', FilterOperator::equal, 'draft');

        $this->adapterMock->expects($this->once())
                ->method('updateMany')
                ->with('typed_document', $query, ['type' => 'T'], ['obsolete'])
                ->willReturn(3);

        $this->assertSame(3, $this->mapper->updateBatch(TypedDocument::class, $query, ['type' => SampleType::two], ['obsolete']));
    }

    public function testUpdateBatchClearsCache(): void
    {
        $mapper = new DocumentMapper($this->adapterMock, $this->createConfigStub(true));
        Cache::setDocument($this->createPersistedDocument('cached-id'));

        $mapper->updateBatch(SampleDocument::class, new DocumentQuery(), ['status' => 'archived']);

        $this->assertFalse(Cache::checkDocumentPresenceInCache(SampleDocument::class, 'cached-id'));
    }

    public function testUpdateArrayPushUpdatesDatabaseAndMemory(): void
    {
        $document = $this->createPersistedDocument('doc-id', ['tags' => ['php']]);

        $this->adapterMock->expects($this->once())
                ->method('updateArray')
                ->with('sample_document', 'doc-id', ArrayOperation::push, 'tags', 'odm');

        $this->mapper->updateArray($document, ArrayOperation::push, 'tags', 'odm');

        $this->assertSame(['php', 'odm'], $document->tags);
        $this->assertFalse($document->modified);
    }

    public function testUpdateArrayAddToSetDoesNotDuplicateInMemory(): void
    {
        $document = $this->createPersistedDocument('doc-id', ['tags' => ['php']]);

        $this->mapper->updateArray($document, ArrayOperation::addToSet, 'tags', 'php');
        $this->mapper->updateArray($document, ArrayOperation::addToSet, 'tags', 'odm');

        $this->assertSame(['php', 'odm'], $document->tags);
    }

    public function testUpdateArrayPullRemovesAllOccurrencesInMemory(): void
    {
        $document = $this->createPersistedDocument('doc-id', ['tags' => ['php', 'odm', 'php']]);

        $this->mapper->updateArray($document, ArrayOperation::pull, 'tags', 'php');

        $this->assertSame(['odm'], $document->tags);
    }

    public function testUpdateArrayOnMissingFieldStartsFromEmptyArray(): void
    {
        $document = $this->createPersistedDocument('doc-id');

        $this->mapper->updateArray($document, ArrayOperation::push, 'tags', 'php');

        $this->assertSame(['php'], $document->tags);
    }

    public function testUpdateArrayNormalizesValueAndKeepsDeclaredType(): void
    {
        $document = new TypedDocument();
        $document->hydrate(['_id' => 'doc-id', 'types' => ['O']]);

        $this->adapterMock->expects($this->once())
                ->method('updateArray')
                ->with('typed_document', 'doc-id', ArrayOperation::addToSet, 'types', 'T');

        $this->mapper->updateArray($document, ArrayOperation::addToSet, 'types', SampleType::two);

        $this->assertSame([SampleType::one, SampleType::two], $document->types);
    }

    public function testUpdateArrayKeepsPendingModifications(): void
    {
        $document = $this->createPersistedDocument('doc-id');
        $document->title = 'Pending';

        $this->mapper->updateArray($document, ArrayOperation::push, 'tags', 'php');

        $this->assertTrue($document->modified);
    }

    public function testUpdateArrayWithoutIdThrows(): void
    {
        $this->expectException(DocumentMapperException::class);
        $this->mapper->updateArray(new SampleDocument(), ArrayOperation::push, 'tags', 'php');
    }

    public function testDistinctReturnsRawValuesForUndeclaredFields(): void
    {
        $this->adapterMock->expects($this->once())
                ->method('distinct')
                ->with('sample_document', 'status', $this->isInstanceOf(DocumentQuery::class))
                ->willReturn(['draft', 'published']);

        $this->assertSame(['draft', 'published'], $this->mapper->distinct(SampleDocument::class, 'status'));
    }

    public function testDistinctConvertsDeclaredFieldsAndListElements(): void
    {
        $this->adapterMock->method('distinct')->willReturn(['O', 'T']);

        $this->assertSame([SampleType::one, SampleType::two], $this->mapper->distinct(TypedDocument::class, 'type'));
        $this->assertSame([SampleType::one, SampleType::two], $this->mapper->distinct(TypedDocument::class, 'types'));
    }

    public function testAggregateNormalizesPipeline(): void
    {
        $this->adapterMock->expects($this->once())
                ->method('aggregate')
                ->with('typed_document', [['$match' => ['type' => 'O']]])
                ->willReturn([['_id' => 'O', 'total' => 2]]);

        $this->assertSame([['_id' => 'O', 'total' => 2]], $this->mapper->aggregate(TypedDocument::class, [['$match' => ['type' => SampleType::one]]]));
    }

    public function testStartTransactionDelegatesToAdapter(): void
    {
        $this->adapterMock->expects($this->once())->method('beginTransaction')->willReturn(true);

        $this->assertTrue($this->mapper->startTransaction());
    }

    public function testCommitTransactionCommitsWhenActive(): void
    {
        $this->adapterMock->method('isInTransaction')->willReturn(true);
        $this->adapterMock->expects($this->once())->method('commitTransaction')->willReturn(true);

        $this->mapper->commitTransaction();
    }

    public function testCommitTransactionIsSkippedWhenNotStartedHere(): void
    {
        $this->adapterMock->method('isInTransaction')->willReturn(true);
        $this->adapterMock->expects($this->never())->method('commitTransaction');

        $this->mapper->commitTransaction(false);
    }

    public function testCommitTransactionIsSkippedWithoutActiveTransaction(): void
    {
        $this->adapterMock->method('isInTransaction')->willReturn(false);
        $this->adapterMock->expects($this->never())->method('commitTransaction');

        $this->mapper->commitTransaction();
    }

    public function testFailedCommitThrowsAndClearsCache(): void
    {
        $mapper = new DocumentMapper($this->adapterMock, $this->createConfigStub(true));
        Cache::setDocument($this->createPersistedDocument('cached-id'));
        $this->adapterMock->method('isInTransaction')->willReturn(true);
        $this->adapterMock->method('commitTransaction')->willReturn(false);
        $this->adapterMock->method('getLastErrorMsg')->willReturn('WriteConflict');

        try {
            $mapper->commitTransaction();
            $this->fail('DocumentMapperException expected');
        } catch (DocumentMapperException $exception) {
            $this->assertStringContainsString('WriteConflict', $exception->getMessage());
        }
        $this->assertFalse(Cache::checkDocumentPresenceInCache(SampleDocument::class, 'cached-id'));
    }

    public function testRollbackTransactionClearsCache(): void
    {
        $mapper = new DocumentMapper($this->adapterMock, $this->createConfigStub(true));
        Cache::setDocument($this->createPersistedDocument('cached-id'));
        $this->adapterMock->method('isInTransaction')->willReturn(true);
        $this->adapterMock->expects($this->once())->method('rollbackTransaction')->willReturn(true);

        $mapper->rollbackTransaction();

        $this->assertFalse(Cache::checkDocumentPresenceInCache(SampleDocument::class, 'cached-id'));
    }

    public function testRollbackTransactionWithoutActiveTransactionDoesNothing(): void
    {
        $this->adapterMock->method('isInTransaction')->willReturn(false);
        $this->adapterMock->expects($this->never())->method('rollbackTransaction');

        $this->mapper->rollbackTransaction();
    }

    public function testSynchronizeIndexesCreatesOnlyMissingIndexes(): void
    {
        $this->adapterMock->method('listIndexes')->willReturn(['code_1', 'legacy_1']);
        $this->adapterMock->expects($this->exactly(2))
                ->method('createIndex')
                ->with('typed_document', $this->isInstanceOf(Index::class))
                ->willReturnCallback(fn(string $collection, Index $index): string => $index->name);
        $this->adapterMock->expects($this->never())->method('dropIndex');

        $result = $this->mapper->synchronizeIndexes(TypedDocument::class);

        $this->assertSame(['title_text_body_text', 'type_1_publishedAt_-1'], $result['created']);
        $this->assertSame([], $result['dropped']);
        $this->assertSame(['legacy_1'], $result['undeclared']);
    }

    public function testSynchronizeIndexesDropsUndeclaredIndexesOnRequest(): void
    {
        $this->adapterMock->method('listIndexes')->willReturn(['code_1', 'title_text_body_text', 'type_1_publishedAt_-1', 'legacy_1']);
        $this->adapterMock->expects($this->never())->method('createIndex');
        $this->adapterMock->expects($this->once())->method('dropIndex')->with('typed_document', 'legacy_1');

        $result = $this->mapper->synchronizeIndexes(TypedDocument::class, true);

        $this->assertSame([], $result['created']);
        $this->assertSame(['legacy_1'], $result['dropped']);
        $this->assertSame([], $result['undeclared']);
    }

    public function testSynchronizeIndexesWithoutDeclaredIndexesCreatesNothing(): void
    {
        $this->adapterMock->method('listIndexes')->willReturn([]);
        $this->adapterMock->expects($this->never())->method('createIndex');

        $result = $this->mapper->synchronizeIndexes(SampleDocument::class);

        $this->assertSame(['created' => [], 'dropped' => [], 'undeclared' => []], $result);
    }

    public function testSynchronizeIndexesIncludesIndexesDeclaredByParentClasses(): void
    {
        $this->adapterMock->method('listIndexes')->willReturn([]);
        $this->adapterMock->method('createIndex')
                ->willReturnCallback(fn(string $collection, Index $index): string => $index->name);
        $document = new #[Index(['views'])] class extends TypedDocument {
        };

        $result = $this->mapper->synchronizeIndexes($document::class);

        $this->assertSame(['views_1', 'code_1', 'title_text_body_text', 'type_1_publishedAt_-1'], $result['created']);
    }

    public function testSynchronizeIndexesRejectsInvalidDeclarations(): void
    {
        $this->adapterMock->method('listIndexes')->willReturn([]);
        $document = new #[Index(['email' => 1])] class extends BaseDocument {
            #[\Override]
            public function getCollectionName(): string
            {
                return 'invalid_indexes';
            }
        };

        $this->expectException(IndexException::class);
        $this->mapper->synchronizeIndexes($document::class);
    }
}
