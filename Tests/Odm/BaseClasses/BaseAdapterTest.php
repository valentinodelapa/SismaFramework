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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Odm\BaseClasses\BaseAdapter;
use SismaFramework\Odm\BaseClasses\BaseResultSet;
use SismaFramework\Odm\Enumerations\AdapterCapability;
use SismaFramework\Odm\Enumerations\AdapterType;
use SismaFramework\Odm\Enumerations\ArrayOperation;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Exceptions\UnsupportedOperationException;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\Index;
use SismaFramework\Odm\ResultSets\ResultSetMongodb;

/**
 * @author Valentino de Lapa
 */
class BaseAdapterTest extends TestCase
{
    private function createAdapter(array $supportedCapabilities): BaseAdapter
    {
        return new class($supportedCapabilities) extends BaseAdapter {
            public array $delegatedCalls = [];

            public function __construct(private array $supportedCapabilities)
            {
            }

            #[\Override]
            protected function connect(): void
            {
            }

            #[\Override]
            public function close(): void
            {
            }

            #[\Override]
            public function getAdapterType(): AdapterType
            {
                return AdapterType::mongodb;
            }

            #[\Override]
            public function supports(AdapterCapability $capability): bool
            {
                return in_array($capability, $this->supportedCapabilities, true);
            }

            #[\Override]
            protected function compileQueryToDelegateAdapter(DocumentQuery $query): mixed
            {
                $this->delegatedCalls[] = 'compileQuery';
                return [];
            }

            #[\Override]
            protected function findToDelegateAdapter(string $collection, DocumentQuery $query): BaseResultSet
            {
                $this->delegatedCalls[] = 'find';
                return new ResultSetMongodb([]);
            }

            #[\Override]
            protected function distinctToDelegateAdapter(string $collection, string $field, DocumentQuery $query): array
            {
                $this->delegatedCalls[] = 'distinct';
                return [];
            }

            #[\Override]
            protected function aggregateToDelegateAdapter(string $collection, array $pipeline): array
            {
                $this->delegatedCalls[] = 'aggregate';
                return [];
            }

            #[\Override]
            protected function countToDelegateAdapter(string $collection, DocumentQuery $query): int
            {
                $this->delegatedCalls[] = 'count';
                return 0;
            }

            #[\Override]
            public function insert(string $collection, array $data): string
            {
                return 'id';
            }

            #[\Override]
            public function insertMany(string $collection, array $documentsData): array
            {
                return [];
            }

            #[\Override]
            public function update(string $collection, string $id, array $data, array $removedFields = []): void
            {
            }

            #[\Override]
            protected function updateManyToDelegateAdapter(string $collection, DocumentQuery $query, array $data, array $removedFields): int
            {
                $this->delegatedCalls[] = 'updateMany';
                return 0;
            }

            #[\Override]
            protected function updateArrayToDelegateAdapter(string $collection, string $id, ArrayOperation $operation, string $field, mixed $value): void
            {
                $this->delegatedCalls[] = 'updateArray';
            }

            #[\Override]
            public function delete(string $collection, string $id): void
            {
            }

            #[\Override]
            protected function deleteManyToDelegateAdapter(string $collection, DocumentQuery $query): int
            {
                $this->delegatedCalls[] = 'deleteMany';
                return 0;
            }

            #[\Override]
            protected function createIndexToDelegateAdapter(string $collection, Index $index): string
            {
                $this->delegatedCalls[] = 'createIndex';
                return $index->name;
            }

            #[\Override]
            protected function dropIndexToDelegateAdapter(string $collection, string $indexName): void
            {
                $this->delegatedCalls[] = 'dropIndex';
            }

            #[\Override]
            protected function listIndexesToDelegateAdapter(string $collection): array
            {
                $this->delegatedCalls[] = 'listIndexes';
                return [];
            }

            #[\Override]
            protected function beginTransactionToDelegateAdapter(): bool
            {
                $this->delegatedCalls[] = 'beginTransaction';
                return true;
            }

            #[\Override]
            protected function commitTransactionToDelegateAdapter(): bool
            {
                $this->delegatedCalls[] = 'commitTransaction';
                return true;
            }

            #[\Override]
            protected function rollbackTransactionToDelegateAdapter(): bool
            {
                $this->delegatedCalls[] = 'rollbackTransaction';
                return true;
            }

            #[\Override]
            public function getLastErrorMsg(): string
            {
                return '';
            }

            #[\Override]
            public function getLastErrorCode(): string
            {
                return '';
            }
        };
    }

    public static function unsupportedOperationProvider(): array
    {
        return [
            'distinct' => [fn(BaseAdapter $adapter) => $adapter->distinct('items', 'status', new DocumentQuery()), AdapterCapability::distinct],
            'aggregate' => [fn(BaseAdapter $adapter) => $adapter->aggregate('items', []), AdapterCapability::aggregation],
            'updateArray' => [fn(BaseAdapter $adapter) => $adapter->updateArray('items', 'id', ArrayOperation::push, 'tags', 'php'), AdapterCapability::arrayOperations],
            'createIndex' => [fn(BaseAdapter $adapter) => $adapter->createIndex('items', new Index(['code'])), AdapterCapability::indexes],
            'dropIndex' => [fn(BaseAdapter $adapter) => $adapter->dropIndex('items', 'code_1'), AdapterCapability::indexes],
            'listIndexes' => [fn(BaseAdapter $adapter) => $adapter->listIndexes('items'), AdapterCapability::indexes],
            'beginTransaction' => [fn(BaseAdapter $adapter) => $adapter->beginTransaction(), AdapterCapability::transactions],
            'textSearch' => [fn(BaseAdapter $adapter) => $adapter->find('items', (new DocumentQuery())->search('php')), AdapterCapability::textSearch],
            'offset' => [fn(BaseAdapter $adapter) => $adapter->count('items', (new DocumentQuery())->offset(10)), AdapterCapability::offset],
            'like' => [fn(BaseAdapter $adapter) => $adapter->deleteMany('items', (new DocumentQuery())->where('title', FilterOperator::like, 'a%')), AdapterCapability::patternMatching],
            'notLike' => [fn(BaseAdapter $adapter) => $adapter->updateMany('items', (new DocumentQuery())->where('title', FilterOperator::notLike, 'a%'), ['status' => 'x']), AdapterCapability::patternMatching],
            'regex' => [fn(BaseAdapter $adapter) => $adapter->find('items', (new DocumentQuery())->where('title', FilterOperator::regex, '^a')), AdapterCapability::regex],
            'notRegex' => [fn(BaseAdapter $adapter) => $adapter->count('items', (new DocumentQuery())->where('title', FilterOperator::notRegex, '^a')), AdapterCapability::regex],
            'regex in group' => [fn(BaseAdapter $adapter) => $adapter->find('items', (new DocumentQuery())->where('status', FilterOperator::equal, 'x')->andWhereGroup(fn(DocumentQuery $group) => $group->where('title', FilterOperator::regex, '^a'))), AdapterCapability::regex],
            'like in nested group' => [fn(BaseAdapter $adapter) => $adapter->find('items', (new DocumentQuery())->whereGroup(fn(DocumentQuery $group) => $group->where('a', FilterOperator::equal, 1)->orWhereGroup(fn(DocumentQuery $inner) => $inner->where('title', FilterOperator::like, 'a%')))), AdapterCapability::patternMatching],
            'compileQuery' => [fn(BaseAdapter $adapter) => $adapter->compileQuery((new DocumentQuery())->search('php')), AdapterCapability::textSearch],
        ];
    }

    #[DataProvider('unsupportedOperationProvider')]
    public function testUnsupportedOperationThrowsBeforeReachingTheAdapter(\Closure $operation, AdapterCapability $capability): void
    {
        $adapter = $this->createAdapter([]);

        try {
            $operation($adapter);
            $this->fail('UnsupportedOperationException expected');
        } catch (UnsupportedOperationException $exception) {
            $this->assertStringContainsString($capability->name, $exception->getMessage());
        }
        $this->assertSame([], $adapter->delegatedCalls);
        $this->assertFalse($adapter->isInTransaction());
    }

    public function testTextIndexRequiresTextSearch(): void
    {
        $adapter = $this->createAdapter([AdapterCapability::indexes]);

        $this->expectException(UnsupportedOperationException::class);
        $adapter->createIndex('items', new Index(['title'], text: true));
    }

    public function testPlainQueriesNeedNoCapability(): void
    {
        $adapter = $this->createAdapter([]);
        $query = (new DocumentQuery())
                ->where('status', FilterOperator::equal, 'published')
                ->orWhere('views', FilterOperator::greater, 10)
                ->orderBy('title')
                ->limit(5);

        $adapter->find('items', $query);
        $adapter->count('items', $query);
        $adapter->updateMany('items', $query, ['status' => 'archived']);
        $adapter->deleteMany('items', $query);

        $this->assertSame(['find', 'count', 'updateMany', 'deleteMany'], $adapter->delegatedCalls);
    }

    public function testSupportedOperationsAreDelegated(): void
    {
        $adapter = $this->createAdapter(AdapterCapability::cases());
        $query = (new DocumentQuery())->where('title', FilterOperator::like, 'a%')->andWhere('code', FilterOperator::regex, '^[A-Z]')->search('php')->offset(5);

        $adapter->find('items', $query);
        $adapter->distinct('items', 'status', $query);
        $adapter->aggregate('items', []);
        $adapter->updateArray('items', 'id', ArrayOperation::addToSet, 'tags', 'php');
        $adapter->createIndex('items', new Index(['title'], text: true));
        $adapter->dropIndex('items', 'title_text');
        $adapter->listIndexes('items');

        $this->assertSame(['find', 'distinct', 'aggregate', 'updateArray', 'createIndex', 'dropIndex', 'listIndexes'], $adapter->delegatedCalls);
    }

    public function testTransactionLifecycle(): void
    {
        $adapter = $this->createAdapter([AdapterCapability::transactions]);

        $this->assertTrue($adapter->beginTransaction());
        $this->assertFalse($adapter->beginTransaction());
        $this->assertTrue($adapter->isInTransaction());
        $this->assertTrue($adapter->commitTransaction());
        $this->assertFalse($adapter->isInTransaction());
        $this->assertFalse($adapter->rollbackTransaction());
        $this->assertSame(['beginTransaction', 'commitTransaction'], $adapter->delegatedCalls);
    }
}
