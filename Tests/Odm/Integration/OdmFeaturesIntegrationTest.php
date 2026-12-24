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

namespace SismaFramework\Tests\Odm\Integration;

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Debugger;
use SismaFramework\Odm\Adapters\AdapterMongodb;
use SismaFramework\Odm\BaseClasses\BaseAdapter;
use SismaFramework\Odm\Enumerations\ArrayOperation;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Exceptions\AdapterException;
use SismaFramework\Odm\Exceptions\ReferencedDocumentDeletionException;
use SismaFramework\Odm\HelperClasses\DocumentMapper;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\ReferenceMap;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\TestsApplication\Documents\ReferencedSampleNote;
use SismaFramework\TestsApplication\DocumentModels\ReferencedSampleNoteModel;
use SismaFramework\TestsApplication\DocumentModels\SampleDocumentModel;
use SismaFramework\TestsApplication\DocumentModels\TypedDocumentModel;
use SismaFramework\TestsApplication\Documents\SampleAddress;
use SismaFramework\TestsApplication\Documents\SampleComment;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
#[RequiresPhpExtension('mongodb')]
class OdmFeaturesIntegrationTest extends TestCase
{
    private const string DEFAULT_DATABASE_NAME = 'sisma_framework_test';
    private const array TYPE_MAP = ['root' => 'array', 'document' => 'array', 'array' => 'array'];

    private string $databaseName;
    private Client $client;
    private AdapterMongodb $adapter;
    private DocumentMapper $documentMapper;
    private TypedDocumentModel $typedModel;
    private SampleDocumentModel $sampleModel;

    #[\Override]
    public function setUp(): void
    {
        $uri = (string) getenv('ODM_TEST_DATABASE_URI');
        if ($uri === '') {
            $this->markTestSkipped('ODM_TEST_DATABASE_URI is not set');
        }
        $this->databaseName = getenv('ODM_TEST_DATABASE_NAME') ?: self::DEFAULT_DATABASE_NAME;
        $this->client = new Client($uri);
        $this->client->selectDatabase($this->databaseName)->drop();
        ReferenceMap::clearReferenceMap();
        $referenceCacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('cache_', true) . DIRECTORY_SEPARATOR;
        $settings = [
            'documentModelNamespace' => 'TestsApplication\\DocumentModels\\',
            'documentNamespace' => 'TestsApplication\\Documents\\',
            'odmDatabaseUri' => $uri,
            'odmDatabaseName' => $this->databaseName,
            'odmCache' => false,
            'documentNamespace' => 'TestsApplication\\Documents\\',
            'documentPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR,
            'documentReferenceCachePath' => $referenceCacheDirectory . 'documentReferenceCache.json',
            'entityNamespace' => 'TestsApplication\\Entities\\',
            'entityPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Entities' . DIRECTORY_SEPARATOR,
            'moduleFolders' => ['SismaFramework'],
            'referenceCacheDirectory' => $referenceCacheDirectory,
            'referenceCheckChunkSize' => 1000,
            'rootPath' => dirname(__DIR__, 4) . DIRECTORY_SEPARATOR,
        ];
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnCallback(fn(string $name): mixed => $settings[$name]);
        Config::setInstance($configStub);
        $this->adapter = new AdapterMongodb($configStub, new Debugger());
        BaseAdapter::setDefault($this->adapter);
        $this->documentMapper = new DocumentMapper($this->adapter, $configStub);
        $this->typedModel = new TypedDocumentModel($this->documentMapper, $configStub);
        $this->sampleModel = new SampleDocumentModel($this->documentMapper, $configStub);
    }

    #[\Override]
    public function tearDown(): void
    {
        if (isset($this->adapter)) {
            $this->adapter->rollbackTransaction();
            $this->adapter->close();
        }
        if (isset($this->client)) {
            $this->client->selectDatabase($this->databaseName)->drop();
        }
    }

    private function getRawDocument(string $collection, string $id): array
    {
        return (array) $this->client->selectDatabase($this->databaseName)
                        ->selectCollection($collection)
                        ->findOne(['_id' => new ObjectId($id)], ['typeMap' => self::TYPE_MAP]);
    }

    private function createSample(string $title): SampleDocument
    {
        $sample = new SampleDocument();
        $sample->title = $title;
        $this->sampleModel->save($sample);
        return $sample;
    }

    private function isReplicaSet(): bool
    {
        $hello = $this->client->selectDatabase('admin')->command(['hello' => 1], ['typeMap' => self::TYPE_MAP])->toArray()[0];
        return isset($hello['setName']);
    }

    public function testDeclaredFieldsAreStoredAsBsonAndReadBackTyped(): void
    {
        $document = new TypedDocument();
        $document->type = SampleType::one;
        $document->types = [SampleType::one, SampleType::two];
        $document->publishedOn = new SismaDate('2024-03-15');
        $document->publishedAt = new SismaDateTime('2024-03-15 10:30:00');
        $document->startTime = SismaTime::createFromStandardTimeFormat('10:30:15');
        $document->metadata = new SismaJson(['color' => 'red', 'sizes' => [1, 2]]);
        $document->free = 'O';
        $this->typedModel->save($document);

        $raw = $this->getRawDocument('typed_document', $document->_id);
        $this->assertSame('O', $raw['type']);
        $this->assertSame(['O', 'T'], $raw['types']);
        $this->assertInstanceOf(UTCDateTime::class, $raw['publishedOn']);
        $this->assertInstanceOf(UTCDateTime::class, $raw['publishedAt']);
        $this->assertSame('10:30:15', $raw['startTime']);
        $this->assertSame(['color' => 'red', 'sizes' => [1, 2]], $raw['metadata']);

        $readDocument = $this->typedModel->getDocumentById($document->_id);
        $this->assertSame(SampleType::one, $readDocument->type);
        $this->assertSame([SampleType::one, SampleType::two], $readDocument->types);
        $this->assertInstanceOf(SismaDate::class, $readDocument->publishedOn);
        $this->assertSame('2024-03-15', $readDocument->publishedOn->format('Y-m-d'));
        $this->assertSame('2024-03-15 10:30:00', $readDocument->publishedAt->format('Y-m-d H:i:s'));
        $this->assertSame('10:30:15', $readDocument->startTime->formatToStandardTimeFormat());
        $this->assertSame(['color' => 'red', 'sizes' => [1, 2]], $readDocument->metadata->toArray());
        $this->assertSame('O', $readDocument->free);
    }

    public function testDocumentReferencesAreResolvedLazily(): void
    {
        $first = $this->createSample('First');
        $second = $this->createSample('Second');
        $document = new TypedDocument();
        $document->sample = $first;
        $document->samples = [$first, $second];
        $this->typedModel->save($document);

        $raw = $this->getRawDocument('typed_document', $document->_id);
        $this->assertEquals(new ObjectId($first->_id), $raw['sample']);
        $this->assertEquals([new ObjectId($first->_id), new ObjectId($second->_id)], $raw['samples']);

        $readDocument = $this->typedModel->getDocumentById($document->_id);
        $this->assertSame($first->_id, $readDocument->toArray()['sample']);
        $this->assertSame('First', $readDocument->sample->title);
        $this->assertSame(['First', 'Second'], array_map(fn(SampleDocument $sample): string => $sample->title, $readDocument->samples));
        $this->assertCount(1, $this->typedModel->findBySample($first));
        $this->assertSame(1, $this->typedModel->countDocumentCollection((new DocumentQuery())->where('sample', FilterOperator::equal, $first->_id)));
        $this->assertSame(1, $this->typedModel->countDocumentCollection((new DocumentQuery())->where('samples', FilterOperator::equal, $second->_id)));
    }

    public function testReferencesAreLoadedInAdvance(): void
    {
        $first = $this->createSample('First');
        $second = $this->createSample('Second');
        foreach ([[$first, [$first, $second]], [$second, [$second]]] as [$sample, $samples]) {
            $document = new TypedDocument();
            $document->sample = $sample;
            $document->samples = $samples;
            $this->typedModel->save($document);
        }

        $documents = $this->typedModel->getDocumentCollectionWithReferences(['sample', 'samples'], null, 'sample');

        $this->assertInstanceOf(SampleDocument::class, $documents[0]->toArray()['sample']);
        $this->assertSame('First', $documents[0]->sample->title);
        $this->assertSame(['First', 'Second'], array_map(fn(SampleDocument $sample): string => $sample->title, $documents[0]->toArray()['samples']));
        $this->assertSame('Second', $documents[1]->sample->title);
        $this->assertFalse($documents[0]->isModified());
    }

    public function testEmbeddedDocumentsAreStoredAsNestedDocuments(): void
    {
        $author = $this->createSample('Author');
        $document = new TypedDocument();
        $document->address = ['city' => 'Roma', 'floor' => '2'];
        $comment = new SampleComment();
        $comment->text = 'First';
        $comment->approved = 'yes';
        $comment->postedAt = new SismaDateTime('2024-03-15 10:30:00');
        $comment->author = $author;
        $document->comments = [$comment];
        $this->typedModel->save($document);

        $raw = $this->getRawDocument('typed_document', $document->_id);
        $this->assertSame(['city' => 'Roma', 'floor' => 2, 'country' => 'IT'], $raw['address']);
        $this->assertTrue($raw['comments'][0]['approved']);
        $this->assertInstanceOf(UTCDateTime::class, $raw['comments'][0]['postedAt']);
        $this->assertEquals(new ObjectId($author->_id), $raw['comments'][0]['author']);
        $this->assertSame(1, $this->typedModel->countDocumentCollection((new DocumentQuery())->where('comments.author', FilterOperator::equal, $author->_id)));

        $readDocument = $this->typedModel->getDocumentById($document->_id);
        $this->assertInstanceOf(SampleAddress::class, $readDocument->address);
        $this->assertSame(2, $readDocument->address->floor);
        $readComment = $readDocument->comments[0];
        $this->assertInstanceOf(SismaDateTime::class, $readComment->postedAt);
        $this->assertSame('Author', $readComment->author->title);

        $readDocument->address->city = 'Milano';
        $this->typedModel->save($readDocument);
        $this->assertSame('Milano', $this->getRawDocument('typed_document', $document->_id)['address']['city']);
    }

    public function testGroupedConditions(): void
    {
        foreach ([['Alpha', 'published', 10], ['Beta', 'published', 500], ['Gamma', 'draft', 1000], ['Delta', 'draft', 5]] as [$title, $status, $count]) {
            $sample = new SampleDocument();
            $sample->title = $title;
            $sample->status = $status;
            $sample->count = $count;
            $this->sampleModel->save($sample);
        }
        $query = (new DocumentQuery())
                ->where('status', FilterOperator::equal, 'published')
                ->andWhereGroup(fn(DocumentQuery $group) => $group
                        ->where('count', FilterOperator::greater, 100)
                        ->orWhere('title', FilterOperator::like, 'a%'));

        $titles = array_map(fn(SampleDocument $sample): string => $sample->title, iterator_to_array($this->sampleModel->getDocumentCollection($query, 'title')));

        $this->assertSame(['Alpha', 'Beta'], $titles);
    }

    public function testSaveCollectionInsertsAllDocumentsAtOnce(): void
    {
        $documents = [];
        foreach (['A', 'B', 'C'] as $title) {
            $document = new SampleDocument();
            $document->title = $title;
            $documents[] = $document;
        }

        $this->sampleModel->saveCollection($documents);

        $this->assertSame(3, $this->sampleModel->countDocumentCollection());
        foreach ($documents as $document) {
            $this->assertSame($document->title, $this->getRawDocument('sample_document', $document->_id)['title']);
        }
    }

    public function testUpdateDocumentCollectionSetsAndUnsetsFields(): void
    {
        foreach (['draft', 'draft', 'published'] as $status) {
            $document = new SampleDocument();
            $document->status = $status;
            $document->note = 'obsolete';
            $this->sampleModel->save($document);
        }

        $query = (new DocumentQuery())->where('status', FilterOperator::equal, 'draft');
        $modifiedCount = $this->sampleModel->updateDocumentCollection($query, ['status' => 'archived'], ['note']);

        $this->assertSame(2, $modifiedCount);
        $this->assertSame(2, $this->sampleModel->countByStatus('archived'));
        $this->assertSame(2, $this->sampleModel->countByNote(null));
    }

    public function testArrayOperationsAreAtomicAndKeepTheDocumentInSync(): void
    {
        $document = new TypedDocument();
        $document->types = [SampleType::one];
        $document->tags = ['php'];
        $this->typedModel->save($document);

        $this->typedModel->updateArray($document, ArrayOperation::push, 'tags', 'odm');
        $this->typedModel->updateArray($document, ArrayOperation::addToSet, 'tags', 'php');
        $this->typedModel->updateArray($document, ArrayOperation::addToSet, 'types', SampleType::two);
        $this->typedModel->updateArray($document, ArrayOperation::pull, 'types', SampleType::one);

        $raw = $this->getRawDocument('typed_document', $document->_id);
        $this->assertSame(['php', 'odm'], $raw['tags']);
        $this->assertSame(['T'], $raw['types']);
        $this->assertSame(['php', 'odm'], $document->tags);
        $this->assertSame([SampleType::two], $document->types);
        $this->assertFalse($document->modified);
    }

    public function testDistinctValuesAreConvertedToDeclaredTypes(): void
    {
        foreach ([SampleType::one, SampleType::two, SampleType::one] as $type) {
            $document = new TypedDocument();
            $document->type = $type;
            $document->category = $type->value . '-category';
            $this->typedModel->save($document);
        }

        $types = $this->typedModel->getDistinctValues('type');
        $this->assertCount(2, $types);
        $this->assertContains(SampleType::one, $types);
        $this->assertContains(SampleType::two, $types);
        $this->assertEqualsCanonicalizing(['O-category', 'T-category'], $this->typedModel->getDistinctValues('category'));
        $query = (new DocumentQuery())->where('type', FilterOperator::equal, SampleType::two);
        $this->assertSame(['T-category'], $this->typedModel->getDistinctValues('category', $query));
    }

    public function testAggregatePipeline(): void
    {
        foreach (['draft', 'draft', 'published'] as $status) {
            $document = new SampleDocument();
            $document->title = 'Aggregated';
            $document->status = $status;
            $this->sampleModel->save($document);
        }

        $result = $this->sampleModel->aggregate([
            ['$group' => ['_id' => '$status', 'total' => ['$sum' => 1]]],
            ['$sort' => ['_id' => 1]],
        ]);

        $this->assertSame([['_id' => 'draft', 'total' => 2], ['_id' => 'published', 'total' => 1]], $result);
    }

    public function testIndexesAreSynchronizedAndEnforced(): void
    {
        $firstResult = $this->documentMapper->synchronizeIndexes(TypedDocument::class);
        $this->assertSame(['code_1', 'title_text_body_text', 'type_1_publishedAt_-1'], $firstResult['created']);
        $this->assertEqualsCanonicalizing(['code_1', 'title_text_body_text', 'type_1_publishedAt_-1'], $this->adapter->listIndexes('typed_document'));

        $secondResult = $this->documentMapper->synchronizeIndexes(TypedDocument::class);
        $this->assertSame([], $secondResult['created']);

        $first = new TypedDocument();
        $first->code = 'UNIQUE';
        $this->typedModel->save($first);
        $duplicate = new TypedDocument();
        $duplicate->code = 'UNIQUE';
        $this->expectException(AdapterException::class);
        $this->typedModel->save($duplicate);
    }

    public function testUndeclaredIndexesAreReportedAndDroppedOnRequest(): void
    {
        $this->client->selectDatabase($this->databaseName)->selectCollection('typed_document')->createIndex(['legacy' => 1]);

        $reportResult = $this->documentMapper->synchronizeIndexes(TypedDocument::class);
        $this->assertSame(['legacy_1'], $reportResult['undeclared']);

        $dropResult = $this->documentMapper->synchronizeIndexes(TypedDocument::class, true);
        $this->assertSame(['legacy_1'], $dropResult['dropped']);
        $this->assertNotContains('legacy_1', $this->adapter->listIndexes('typed_document'));
    }

    public function testTextSearchUsesTheTextIndex(): void
    {
        $this->documentMapper->synchronizeIndexes(TypedDocument::class);
        foreach ([['MongoDB guide', 'documents and collections'], ['PHP basics', 'variables'], ['Framework', 'mongodb adapter']] as [$title, $body]) {
            $document = new TypedDocument();
            $document->title = $title;
            $document->body = $body;
            $document->type = SampleType::one;
            $this->typedModel->save($document);
        }

        $search = (new DocumentQuery())->search('mongodb');
        $this->assertSame(2, $this->typedModel->countDocumentCollection($search));
        $searchWithCondition = (new DocumentQuery())->where('title', FilterOperator::equal, 'Framework')->search('mongodb');
        $this->assertCount(1, $this->typedModel->getDocumentCollection($searchWithCondition));
    }

    public function testReferencedDocumentCannotBeDeleted(): void
    {
        $sample = $this->createSample('Referenced');
        $comment = new SampleComment();
        $comment->author = $sample;
        $document = new TypedDocument();
        $document->comments = [$comment];
        $this->typedModel->save($document);

        try {
            $this->sampleModel->deleteDocumentById($sample->_id);
            $this->fail('The deletion of a referenced document must be refused');
        } catch (ReferencedDocumentDeletionException) {
            $this->assertSame(1, $this->sampleModel->countDocumentCollection());
        }

        $document->comments = [];
        $this->typedModel->save($document);
        $this->sampleModel->deleteDocumentById($sample->_id);
        $this->assertSame(0, $this->sampleModel->countDocumentCollection());
    }

    public function testBulkDeletionOfReferencedDocumentsIsRefused(): void
    {
        $this->createSample('First');
        $referencedSample = $this->createSample('Second');
        $this->sampleModel->updateDocumentCollection((new DocumentQuery())->where('status', FilterOperator::equal, 'draft'), ['status' => 'archived']);
        $document = new TypedDocument();
        $document->samples = [$referencedSample];
        $this->typedModel->save($document);

        try {
            $this->sampleModel->deleteByStatus('archived');
            $this->fail('The bulk deletion of referenced documents must be refused');
        } catch (ReferencedDocumentDeletionException) {
            $this->assertSame(2, $this->sampleModel->countDocumentCollection());
        }

        $document->samples = [];
        $this->typedModel->save($document);
        $this->assertSame(2, $this->sampleModel->deleteByStatus('archived'));
        $this->assertSame(0, $this->sampleModel->countDocumentCollection());
    }

    public function testBulkDeletionIgnoresReferencesInsideTheDeletedSet(): void
    {
        $noteModel = new ReferencedSampleNoteModel($this->documentMapper, Config::getInstance());
        $firstNote = $this->createNote('removed', null);
        $secondNote = $this->createNote('removed', $firstNote);
        $thirdNote = $this->createNote('kept', $secondNote);

        try {
            $noteModel->deleteByGroup('removed');
            $this->fail('The bulk deletion of a note referenced from outside the deleted set must be refused');
        } catch (ReferencedDocumentDeletionException) {
            $this->assertSame(3, $noteModel->countDocumentCollection());
        }

        $thirdNote->group = 'removed';
        $noteModel->save($thirdNote);
        $this->assertSame(3, $noteModel->deleteByGroup('removed'));
        $this->assertSame(0, $noteModel->countDocumentCollection());
    }

    private function createNote(string $group, ?ReferencedSampleNote $previousNote): ReferencedSampleNote
    {
        $note = new ReferencedSampleNote();
        $note->group = $group;
        $note->previousNote = $previousNote;
        (new ReferencedSampleNoteModel($this->documentMapper, Config::getInstance()))->save($note);
        return $note;
    }

    public function testCommittedTransactionPersistsChanges(): void
    {
        if (!$this->isReplicaSet()) {
            $this->markTestSkipped('MongoDB transactions require a replica set');
        }
        $this->createSample('Existing');

        $this->assertTrue($this->documentMapper->startTransaction());
        $this->assertFalse($this->documentMapper->startTransaction());
        $this->createSample('Inside transaction');
        $this->documentMapper->commitTransaction();

        $this->assertFalse($this->adapter->isInTransaction());
        $this->assertSame(2, $this->sampleModel->countDocumentCollection());
    }

    public function testRolledBackTransactionDiscardsChanges(): void
    {
        if (!$this->isReplicaSet()) {
            $this->markTestSkipped('MongoDB transactions require a replica set');
        }
        $this->createSample('Existing');

        $this->documentMapper->startTransaction();
        $this->createSample('Discarded');
        $this->assertSame(2, $this->sampleModel->countDocumentCollection());
        $this->documentMapper->rollbackTransaction();

        $this->assertSame(1, $this->sampleModel->countDocumentCollection());
    }
}
