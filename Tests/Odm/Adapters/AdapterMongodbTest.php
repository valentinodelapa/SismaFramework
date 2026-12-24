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

namespace SismaFramework\Tests\Odm\Adapters;

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Debugger;
use SismaFramework\Odm\Adapters\AdapterMongodb;
use SismaFramework\Odm\Enumerations\AdapterCapability;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Enumerations\Indexing;
use SismaFramework\Odm\Exceptions\AdapterException;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\DocumentReference;
use SismaFramework\Orm\CustomTypes\SismaDateTime;

/**
 * @author Valentino de Lapa
 */
#[RequiresPhpExtension('mongodb')]
class AdapterMongodbTest extends TestCase
{
    private AdapterMongodb $adapter;

    #[\Override]
    public function setUp(): void
    {
        $this->adapter = new AdapterMongodb($this->createStub(Config::class), $this->createStub(Debugger::class));
    }

    private function createAdapterWithConnectionSettings(array $settings, ?Debugger $debugger = null): AdapterMongodb
    {
        $settings += [
            'odmDatabaseUri' => '',
            'odmDatabaseHost' => '',
            'odmDatabasePort' => '',
            'odmDatabaseUsername' => '',
            'odmDatabasePassword' => '',
            'odmDatabaseName' => 'sisma',
        ];
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnCallback(fn(string $name): mixed => $settings[$name]);
        return new AdapterMongodb($configStub, $debugger ?? $this->createStub(Debugger::class));
    }

    public function testConnectionUriIsUsedAsIs(): void
    {
        $uri = 'mongodb+srv://user:secret@cluster.example.net/?retryWrites=true';
        $adapter = $this->createAdapterWithConnectionSettings(['odmDatabaseUri' => $uri, 'odmDatabaseHost' => 'ignored']);

        $this->assertSame($uri, $this->invokePrivateOn($adapter, 'buildConnectionUri'));
    }

    public function testConnectionUriWithCredentialsAndPort(): void
    {
        $adapter = $this->createAdapterWithConnectionSettings([
            'odmDatabaseHost' => 'localhost',
            'odmDatabasePort' => '27017',
            'odmDatabaseUsername' => 'user name',
            'odmDatabasePassword' => 'p@ss:word',
        ]);

        $this->assertSame('mongodb://user%20name:p%40ss%3Aword@localhost:27017', $this->invokePrivateOn($adapter, 'buildConnectionUri'));
    }

    public function testConnectionUriWithoutCredentials(): void
    {
        $adapter = $this->createAdapterWithConnectionSettings(['odmDatabaseHost' => 'localhost', 'odmDatabasePort' => '27017']);

        $this->assertSame('mongodb://localhost:27017', $this->invokePrivateOn($adapter, 'buildConnectionUri'));
    }

    public function testConnectionUriWithoutPort(): void
    {
        $adapter = $this->createAdapterWithConnectionSettings(['odmDatabaseHost' => 'mongo']);

        $this->assertSame('mongodb://mongo', $this->invokePrivateOn($adapter, 'buildConnectionUri'));
    }

    public function testConnectionUriWithoutHostThrows(): void
    {
        $adapter = $this->createAdapterWithConnectionSettings([]);

        $this->expectException(AdapterException::class);
        $this->invokePrivateOn($adapter, 'buildConnectionUri');
    }

    public function testConnectWithoutDatabaseNameThrows(): void
    {
        $adapter = $this->createAdapterWithConnectionSettings(['odmDatabaseHost' => 'localhost', 'odmDatabaseName' => '']);

        $this->expectException(AdapterException::class);
        $adapter->ensureConnected();
    }

    public function testFailedConnectionDoesNotExposeCredentials(): void
    {
        ini_set('zend.exception_ignore_args', '0');
        $adapter = $this->createAdapterWithConnectionSettings(['odmDatabaseUri' => 'mongodb://admin:S3cr3tPassword@localhost:notaport']);

        try {
            $adapter->ensureConnected();
            $this->fail('Expected AdapterException');
        } catch (AdapterException $exception) {
            $this->assertNull($exception->getPrevious());
            $this->assertStringNotContainsString('S3cr3tPassword', $exception->getMessage());
            $this->assertStringNotContainsString('S3cr3tPassword', $exception->getTraceAsString());
            foreach ($exception->getTrace() as $frame) {
                foreach (array_filter($frame['args'] ?? [], is_string(...)) as $argument) {
                    $this->assertStringNotContainsString('S3cr3tPassword', $argument);
                }
            }
        }
    }

    public function testLogOperationMasksValues(): void
    {
        $debuggerMock = $this->createMock(Debugger::class);
        $debuggerMock->expects($this->once())
            ->method('addQueryExecuted')
            ->with('db.articles.updateOne({"_id":"?"}, {"$set":{"title":"?","tags":["?","?"]},"$unset":{"subtitle":"?"}})');
        $adapter = $this->createAdapterWithConnectionSettings([], $debuggerMock);

        $this->invokePrivateOn($adapter, 'logOperation', 'articles', 'updateOne', [
            ['_id' => '507f1f77bcf86cd799439011'],
            ['$set' => ['title' => 'Secret', 'tags' => ['a', 'b']], '$unset' => ['subtitle' => '']],
        ]);
    }

    public function testLogOperationWithEmptyFilter(): void
    {
        $debuggerMock = $this->createMock(Debugger::class);
        $debuggerMock->expects($this->once())->method('addQueryExecuted')->with('db.articles.countDocuments({})');
        $adapter = $this->createAdapterWithConnectionSettings([], $debuggerMock);

        $this->invokePrivateOn($adapter, 'logOperation', 'articles', 'countDocuments', [[]]);
    }

    public function testFindModifiersForLogShowSortSkipAndLimit(): void
    {
        $query = (new DocumentQuery())->orderBy('publishedAt', Indexing::desc)->offset(20)->limit(10);

        $this->assertSame('.sort({"publishedAt":-1}).skip(20).limit(10)', $this->invokePrivate('buildFindModifiersForLog', $query));
    }

    public function testFindModifiersForLogAreEmptyWithoutOptions(): void
    {
        $this->assertSame('', $this->invokePrivate('buildFindModifiersForLog', new DocumentQuery()));
    }

    public function testCompileQueryConvertsIdEqualToObjectId(): void
    {
        $id = '507f1f77bcf86cd799439011';
        $query = (new DocumentQuery())->where('_id', FilterOperator::equal, $id);

        $filter = $this->adapter->compileQuery($query);

        $this->assertInstanceOf(ObjectId::class, $filter['_id']['$eq']);
        $this->assertEquals($id, (string) $filter['_id']['$eq']);
    }

    public function testCompileQueryConvertsIdInArrayToObjectIds(): void
    {
        $ids = ['507f1f77bcf86cd799439011', '507f191e810c19729de860ea'];
        $query = (new DocumentQuery())->where('_id', FilterOperator::in, $ids);

        $filter = $this->adapter->compileQuery($query);

        $this->assertCount(2, $filter['_id']['$in']);
        foreach ($filter['_id']['$in'] as $index => $objectId) {
            $this->assertInstanceOf(ObjectId::class, $objectId);
            $this->assertEquals($ids[$index], (string) $objectId);
        }
    }

    public function testCompileQueryLeavesExistingObjectIdUnchanged(): void
    {
        $objectId = new ObjectId();
        $query = (new DocumentQuery())->where('_id', FilterOperator::equal, $objectId);

        $filter = $this->adapter->compileQuery($query);

        $this->assertSame($objectId, $filter['_id']['$eq']);
    }

    public function testCompileQueryDoesNotConvertNonIdFields(): void
    {
        $query = (new DocumentQuery())->where('status', FilterOperator::equal, 'published');

        $filter = $this->adapter->compileQuery($query);

        $this->assertSame('published', $filter['status']['$eq']);
    }

    public function testCompileQueryThrowsOnInvalidIdFormat(): void
    {
        $this->expectException(AdapterException::class);
        $query = (new DocumentQuery())->where('_id', FilterOperator::equal, 'not-a-valid-object-id');
        $this->adapter->compileQuery($query);
    }

    public function testCompileQueryDoesNotConvertNullIdValue(): void
    {
        $query = (new DocumentQuery())->where('_id', FilterOperator::isNull);

        $filter = $this->adapter->compileQuery($query);

        $this->assertNull($filter['_id']);
    }

    public function testCompileQuerySingleConditionIsNotWrapped(): void
    {
        $query = (new DocumentQuery())->where('status', FilterOperator::equal, 'published');

        $filter = $this->adapter->compileQuery($query);

        $this->assertSame(['status' => ['$eq' => 'published']], $filter);
    }

    public function testCompileQueryAllAndIsWrappedInAnd(): void
    {
        $query = (new DocumentQuery())
            ->where('a', FilterOperator::equal, 1)
            ->andWhere('b', FilterOperator::equal, 2)
            ->andWhere('c', FilterOperator::equal, 3);

        $filter = $this->adapter->compileQuery($query);

        $this->assertSame([
            '$and' => [
                ['a' => ['$eq' => 1]],
                ['b' => ['$eq' => 2]],
                ['c' => ['$eq' => 3]],
            ],
        ], $filter);
    }

    public function testCompileQueryAllOrIsWrappedInOr(): void
    {
        $query = (new DocumentQuery())
            ->where('a', FilterOperator::equal, 1)
            ->orWhere('b', FilterOperator::equal, 2)
            ->orWhere('c', FilterOperator::equal, 3);

        $filter = $this->adapter->compileQuery($query);

        $this->assertSame([
            '$or' => [
                ['a' => ['$eq' => 1]],
                ['b' => ['$eq' => 2]],
                ['c' => ['$eq' => 3]],
            ],
        ], $filter);
    }

    public function testCompileQueryAndBindsTighterThanOr(): void
    {
        $query = (new DocumentQuery())
            ->where('a', FilterOperator::equal, 1)
            ->andWhere('b', FilterOperator::equal, 2)
            ->orWhere('c', FilterOperator::equal, 3);

        $filter = $this->adapter->compileQuery($query);

        $this->assertSame([
            '$or' => [
                ['$and' => [
                    ['a' => ['$eq' => 1]],
                    ['b' => ['$eq' => 2]],
                ]],
                ['c' => ['$eq' => 3]],
            ],
        ], $filter);
    }

    public function testCompileQueryMultipleOrGroupsWithAnd(): void
    {
        $query = (new DocumentQuery())
            ->where('a', FilterOperator::equal, 1)
            ->andWhere('b', FilterOperator::equal, 2)
            ->orWhere('c', FilterOperator::equal, 3)
            ->andWhere('d', FilterOperator::equal, 4);

        $filter = $this->adapter->compileQuery($query);

        $this->assertSame([
            '$or' => [
                ['$and' => [
                    ['a' => ['$eq' => 1]],
                    ['b' => ['$eq' => 2]],
                ]],
                ['$and' => [
                    ['c' => ['$eq' => 3]],
                    ['d' => ['$eq' => 4]],
                ]],
            ],
        ], $filter);
    }

    public function testCompileQueryRejectsFieldStartingWithDollar(): void
    {
        $this->expectException(AdapterException::class);
        $query = (new DocumentQuery())->where('$where', FilterOperator::equal, '1==1');
        $this->adapter->compileQuery($query);
    }

    public function testCompileQueryRejectsArrayValueForEqual(): void
    {
        $this->expectException(AdapterException::class);
        $query = (new DocumentQuery())->where('status', FilterOperator::equal, ['$ne' => null]);
        $this->adapter->compileQuery($query);
    }

    public function testCompileQueryAllowsScalarArrayForIn(): void
    {
        $query = (new DocumentQuery())->where('status', FilterOperator::in, ['draft', 'published']);

        $filter = $this->adapter->compileQuery($query);

        $this->assertSame(['status' => ['$in' => ['draft', 'published']]], $filter);
    }

    public function testCompileQueryRejectsNonScalarInArrayForIn(): void
    {
        $this->expectException(AdapterException::class);
        $query = (new DocumentQuery())->where('status', FilterOperator::in, [['$gt' => '']]);
        $this->adapter->compileQuery($query);
    }

    public function testCompileQueryConvertsDateToUtcDateTime(): void
    {
        $date = new SismaDateTime('2024-03-15 10:30:00');
        $query = (new DocumentQuery())->where('publishedAt', FilterOperator::greater, $date);

        $filter = $this->adapter->compileQuery($query);

        $this->assertInstanceOf(UTCDateTime::class, $filter['publishedAt']['$gt']);
        $this->assertSame($date->getTimestamp(), $filter['publishedAt']['$gt']->toDateTime()->getTimestamp());
    }

    public function testCompileQueryKeepsBooleanValue(): void
    {
        $query = (new DocumentQuery())->where('published', FilterOperator::equal, true);

        $this->assertSame(['published' => ['$eq' => true]], $this->adapter->compileQuery($query));
    }

    public function testToBsonValueConvertsNestedDates(): void
    {
        $date = new SismaDateTime('2024-01-01 00:00:00');

        $result = $this->invokePrivate('toBsonValue', ['title' => 'Test', 'author' => ['joinedAt' => $date]]);

        $this->assertSame('Test', $result['title']);
        $this->assertInstanceOf(UTCDateTime::class, $result['author']['joinedAt']);
        $this->assertSame($date->getTimestamp(), $result['author']['joinedAt']->toDateTime()->getTimestamp());
    }

    public function testToBsonValueConvertsDocumentReferencesToObjectIds(): void
    {
        $result = $this->invokePrivate('toBsonValue', [
            'author' => new DocumentReference('507f1f77bcf86cd799439011'),
            'reviewers' => [new DocumentReference('507f191e810c19729de860ea')],
            'legacy' => new DocumentReference('custom-identifier'),
        ]);

        $this->assertEquals(new ObjectId('507f1f77bcf86cd799439011'), $result['author']);
        $this->assertEquals([new ObjectId('507f191e810c19729de860ea')], $result['reviewers']);
        $this->assertSame('custom-identifier', $result['legacy']);
    }

    public function testCompileQueryConvertsDocumentReferencesToObjectIds(): void
    {
        $query = (new DocumentQuery())
                ->where('author', FilterOperator::equal, new DocumentReference('507f1f77bcf86cd799439011'))
                ->andWhere('reviewers', FilterOperator::in, [new DocumentReference('507f191e810c19729de860ea')]);

        $filter = $this->adapter->compileQuery($query);

        $this->assertEquals(new ObjectId('507f1f77bcf86cd799439011'), $filter['$and'][0]['author']['$eq']);
        $this->assertEquals([new ObjectId('507f191e810c19729de860ea')], $filter['$and'][1]['reviewers']['$in']);
    }

    public function testCompileQueryConvertsDocumentReferenceOnIdToObjectId(): void
    {
        $query = (new DocumentQuery())->where('_id', FilterOperator::equal, new DocumentReference('507f1f77bcf86cd799439011'));

        $filter = $this->adapter->compileQuery($query);

        $this->assertEquals(new ObjectId('507f1f77bcf86cd799439011'), $filter['_id']['$eq']);
    }

    public function testDateRoundTripKeepsTheSameValue(): void
    {
        $date = new SismaDateTime('2024-03-15 10:30:00');

        $stored = $this->invokePrivate('toBsonValue', ['publishedAt' => $date]);
        $result = $this->invokeBsonToArray($stored);

        $this->assertInstanceOf(SismaDateTime::class, $result['publishedAt']);
        $this->assertSame('2024-03-15 10:30:00', $result['publishedAt']->format('Y-m-d H:i:s'));
    }

    public function testBuildUpdateOperationsSetsDataAndUnsetsRemovedFields(): void
    {
        $operations = $this->invokePrivate('buildUpdateOperations', ['title' => 'Test'], ['subtitle', 'tags']);

        $this->assertSame(['$set' => ['title' => 'Test'], '$unset' => ['subtitle' => '', 'tags' => '']], $operations);
    }

    public function testBuildUpdateOperationsWithoutRemovedFieldsHasNoUnset(): void
    {
        $operations = $this->invokePrivate('buildUpdateOperations', ['title' => 'Test'], []);

        $this->assertSame(['$set' => ['title' => 'Test']], $operations);
    }

    public function testBuildUpdateOperationsWithoutDataHasNoSet(): void
    {
        $operations = $this->invokePrivate('buildUpdateOperations', [], ['subtitle']);

        $this->assertSame(['$unset' => ['subtitle' => '']], $operations);
    }

    public function testBsonToArrayConvertsObjectIdToString(): void
    {
        $id = new ObjectId();

        $result = $this->invokeBsonToArray(['_id' => $id, 'title' => 'Test']);

        $this->assertSame((string) $id, $result['_id']);
    }

    public function testBsonToArrayConvertsUtcDateTimeToSismaDateTime(): void
    {
        $utcDateTime = new UTCDateTime(new \DateTimeImmutable('2024-03-15 10:30:00', new \DateTimeZone('UTC')));

        $result = $this->invokeBsonToArray(['publishedAt' => $utcDateTime]);

        $this->assertInstanceOf(SismaDateTime::class, $result['publishedAt']);
        $this->assertSame($utcDateTime->toDateTime()->getTimestamp(), $result['publishedAt']->getTimestamp());
        $this->assertSame(date_default_timezone_get(), $result['publishedAt']->getTimezone()->getName());
    }

    public function testBsonToArrayConvertsNestedArraysRecursively(): void
    {
        $id = new ObjectId();

        $result = $this->invokeBsonToArray(['author' => ['ref' => $id, 'name' => 'Valentino']]);

        $this->assertSame((string) $id, $result['author']['ref']);
        $this->assertSame('Valentino', $result['author']['name']);
    }

    public function testBsonToArrayLeavesPlainScalarsUnchanged(): void
    {
        $result = $this->invokeBsonToArray(['title' => 'Hello', 'count' => 5]);

        $this->assertSame(['title' => 'Hello', 'count' => 5], $result);
    }

    public function testBuildUpdateOperationsRejectsFieldStartingWithDollar(): void
    {
        $this->expectException(AdapterException::class);
        $this->invokePrivate('buildUpdateOperations', ['$where' => 'x'], []);
    }

    public function testCompileQueryWithSearchOnly(): void
    {
        $query = (new DocumentQuery())->search('mongo php');

        $this->assertSame(['$text' => ['$search' => 'mongo php']], $this->adapter->compileQuery($query));
    }

    public function testCompileQueryCombinesSearchWithConditions(): void
    {
        $query = (new DocumentQuery())
                ->where('status', FilterOperator::equal, 'published')
                ->search('mongo');

        $this->assertSame(['$text' => ['$search' => 'mongo'], 'status' => ['$eq' => 'published']], $this->adapter->compileQuery($query));
    }

    public function testMongodbSupportsEveryCapability(): void
    {
        foreach (AdapterCapability::cases() as $capability) {
            $this->assertTrue($this->adapter->supports($capability), $capability->name);
        }
    }

    public function testLastErrorIsEmptyStringsByDefault(): void
    {
        $this->assertSame('', $this->adapter->getLastErrorMsg());
        $this->assertSame('', $this->adapter->getLastErrorCode());
    }

    public function testCommitAndRollbackWithoutTransactionReturnFalse(): void
    {
        $this->assertFalse($this->adapter->isInTransaction());
        $this->assertFalse($this->adapter->commitTransaction());
        $this->assertFalse($this->adapter->rollbackTransaction());
    }

    public function testInsertManyWithoutDocumentsDoesNothing(): void
    {
        $this->assertSame([], $this->adapter->insertMany('sample_document', []));
    }

    public function testUpdateManyWithoutOperationsDoesNothing(): void
    {
        $this->assertSame(0, $this->adapter->updateMany('sample_document', new DocumentQuery(), []));
    }

    private function invokeBsonToArray(array $raw): array
    {
        return $this->invokePrivate('bsonToArray', $raw);
    }

    private function invokePrivate(string $methodName, mixed ...$arguments): mixed
    {
        return $this->invokePrivateOn($this->adapter, $methodName, ...$arguments);
    }

    private function invokePrivateOn(AdapterMongodb $adapter, string $methodName, mixed ...$arguments): mixed
    {
        $method = new \ReflectionMethod(AdapterMongodb::class, $methodName);
        return $method->invoke($adapter, ...$arguments);
    }
}
