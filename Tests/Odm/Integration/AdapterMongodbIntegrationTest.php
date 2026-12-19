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

use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Debugger;
use SismaFramework\Odm\Adapters\AdapterMongodb;
use SismaFramework\Odm\BaseClasses\BaseAdapter;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Enumerations\Indexing;
use SismaFramework\Odm\HelperClasses\DocumentMapper;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\ReferenceMap;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\TestsApplication\DocumentModels\SampleDocumentModel;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
#[RequiresPhpExtension('mongodb')]
class AdapterMongodbIntegrationTest extends TestCase
{
    private const string DEFAULT_DATABASE_NAME = 'sisma_framework_test';

    private string $databaseName;
    private Client $client;
    private Debugger $debugger;
    private SampleDocumentModel $model;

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
            'rootPath' => dirname(__DIR__, 4) . DIRECTORY_SEPARATOR,
        ];
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnCallback(fn(string $name): mixed => $settings[$name]);
        $this->debugger = new Debugger();
        Config::setInstance($configStub);
        $adapter = new AdapterMongodb($configStub, $this->debugger);
        BaseAdapter::setDefault($adapter);
        $this->model = new SampleDocumentModel(new DocumentMapper($adapter, $configStub), $configStub);
    }

    #[\Override]
    public function tearDown(): void
    {
        if (isset($this->client)) {
            $this->client->selectDatabase($this->databaseName)->drop();
        }
    }

    private function createDocument(array $fields): SampleDocument
    {
        $document = new SampleDocument();
        foreach ($fields as $name => $value) {
            $document->$name = $value;
        }
        $this->model->save($document);
        return $document;
    }

    private function getRawDocument(string $id): array
    {
        return (array) $this->client->selectDatabase($this->databaseName)
                        ->selectCollection('sample_document')
                        ->findOne(['_id' => new \MongoDB\BSON\ObjectId($id)], ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']]);
    }

    public function testInsertedDocumentIsReadBack(): void
    {
        $document = $this->createDocument(['title' => 'First', 'tags' => ['php', 'odm'], 'author' => ['name' => 'Valentino']]);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{24}$/', $document->_id);
        $readDocument = $this->model->getDocumentById($document->_id);
        $this->assertInstanceOf(SampleDocument::class, $readDocument);
        $this->assertSame('First', $readDocument->title);
        $this->assertSame('draft', $readDocument->status);
        $this->assertSame(0, $readDocument->count);
        $this->assertSame(['php', 'odm'], $readDocument->tags);
        $this->assertSame(['name' => 'Valentino'], $readDocument->author);
        $this->assertFalse($readDocument->modified);
    }

    public function testDateIsStoredAsUtcDateTimeAndReadBackAsSismaDateTime(): void
    {
        $publishedAt = new SismaDateTime('2024-03-15 10:30:00');
        $document = $this->createDocument(['title' => 'Dated', 'publishedAt' => $publishedAt, 'author' => ['joinedAt' => $publishedAt]]);

        $raw = $this->getRawDocument($document->_id);
        $this->assertInstanceOf(UTCDateTime::class, $raw['publishedAt']);
        $readDocument = $this->model->getDocumentById($document->_id);
        $this->assertInstanceOf(SismaDateTime::class, $readDocument->publishedAt);
        $this->assertSame('2024-03-15 10:30:00', $readDocument->publishedAt->format('Y-m-d H:i:s'));
        $this->assertSame('2024-03-15 10:30:00', $readDocument->author['joinedAt']->format('Y-m-d H:i:s'));
    }

    public function testBooleanIsStoredAsBoolean(): void
    {
        $document = $this->createDocument(['title' => 'Flag', 'published' => true, 'archived' => false]);

        $raw = $this->getRawDocument($document->_id);
        $this->assertTrue($raw['published']);
        $this->assertFalse($raw['archived']);
        $this->assertCount(1, $this->model->findByPublished(true));
        $this->assertCount(1, $this->model->findByArchived(false));
    }

    public function testUpdateChangesFieldsAndRemovesUnsetFields(): void
    {
        $document = $this->createDocument(['title' => 'Old', 'subtitle' => 'To remove']);
        $readDocument = $this->model->getDocumentById($document->_id);
        $readDocument->title = 'New';
        unset($readDocument->subtitle);
        $this->model->save($readDocument);

        $raw = $this->getRawDocument($document->_id);
        $this->assertSame('New', $raw['title']);
        $this->assertArrayNotHasKey('subtitle', $raw);
    }

    public function testFilterByEnumAndByDocumentReference(): void
    {
        $author = $this->createDocument(['title' => 'Author']);
        $this->createDocument(['title' => 'One', 'type' => SampleType::one, 'author' => $author]);
        $this->createDocument(['title' => 'Two', 'type' => SampleType::two]);

        $byType = $this->model->findByType(SampleType::one);
        $this->assertCount(1, $byType);
        $this->assertSame('O', $byType[0]->type);
        $byAuthor = $this->model->findByAuthor($author);
        $this->assertCount(1, $byAuthor);
        $this->assertSame('One', $byAuthor[0]->title);
    }

    public function testFilterByDateRange(): void
    {
        $this->createDocument(['title' => 'Old', 'publishedAt' => new SismaDateTime('2020-01-01 00:00:00')]);
        $this->createDocument(['title' => 'Recent', 'publishedAt' => new SismaDateTime('2025-01-01 00:00:00')]);

        $query = (new DocumentQuery())->where('publishedAt', FilterOperator::greater, new SismaDateTime('2024-01-01 00:00:00'));
        $result = $this->model->getDocumentCollection($query);

        $this->assertCount(1, $result);
        $this->assertSame('Recent', $result[0]->title);
    }

    public function testSortOffsetAndLimit(): void
    {
        foreach (['C', 'A', 'E', 'B', 'D'] as $title) {
            $this->createDocument(['title' => $title]);
        }

        $result = $this->model->getDocumentCollection(null, 'title', Indexing::asc, 1, 3);

        $this->assertSame(['B', 'C', 'D'], array_map(fn(SampleDocument $document): string => $document->title, iterator_to_array($result)));
    }

    public function testLikeInAndOrOperators(): void
    {
        $this->createDocument(['title' => 'Alpha', 'status' => 'draft']);
        $this->createDocument(['title' => 'Beta', 'status' => 'published']);
        $this->createDocument(['title' => 'Gamma', 'status' => 'archived']);

        $like = (new DocumentQuery())->where('title', FilterOperator::like, 'al%');
        $this->assertCount(1, $this->model->getDocumentCollection($like));
        $notLike = (new DocumentQuery())->where('title', FilterOperator::notLike, '%a');
        $this->assertCount(0, $this->model->getDocumentCollection($notLike));
        $regex = (new DocumentQuery())->where('title', FilterOperator::regex, '^(al|be)');
        $this->assertCount(2, $this->model->getDocumentCollection($regex));
        $notRegex = (new DocumentQuery())->where('title', FilterOperator::notRegex, 'mm');
        $this->assertCount(2, $this->model->getDocumentCollection($notRegex));
        $in = (new DocumentQuery())->where('status', FilterOperator::in, ['draft', 'archived']);
        $this->assertCount(2, $this->model->getDocumentCollection($in));
        $or = (new DocumentQuery())->where('title', FilterOperator::equal, 'Beta')->orWhere('status', FilterOperator::equal, 'archived');
        $this->assertSame(2, $this->model->countDocumentCollection($or));
    }

    public function testCountAndDelete(): void
    {
        $first = $this->createDocument(['title' => 'First', 'status' => 'published']);
        $this->createDocument(['title' => 'Second', 'status' => 'published']);
        $this->createDocument(['title' => 'Third', 'status' => 'draft']);

        $this->assertSame(2, $this->model->countByStatus('published'));
        $this->model->deleteDocumentById($first->_id);
        $this->assertNull($this->model->getDocumentById($first->_id));
        $this->assertSame(1, $this->model->deleteByStatus('published'));
        $this->assertSame(1, $this->model->countDocumentCollection());
    }

    public function testOperationsAreRegisteredInTheDebugger(): void
    {
        $document = $this->createDocument(['title' => 'Logged']);
        $this->model->getDocumentById($document->_id);

        $this->assertSame(2, $this->debugger->getInformations()['queryExecutedNumber']);
    }
}
