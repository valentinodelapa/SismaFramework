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

namespace SismaFramework\Odm\BaseClasses;

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Odm\Enumerations\AdapterCapability;
use SismaFramework\Odm\Enumerations\AdapterType;
use SismaFramework\Odm\Enumerations\ArrayOperation;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Exceptions\UnsupportedOperationException;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\Index;

/**
 * @author Valentino de Lapa
 */
abstract class BaseAdapter
{
    protected static ?BaseAdapter $adapter = null;
    protected static mixed $connection = null;
    protected bool $isConnected = false;
    private bool $inTransaction = false;

    public static function setDefault(BaseAdapter $adapter): void
    {
        static::$adapter = $adapter;
    }

    public static function getDefault(?Config $config = null): static
    {
        if (static::$adapter === null) {
            $config ??= Config::getInstance();
            $adapterClass = $config->defaultOdmAdapterType->getAdapterClass();
            static::$adapter = new $adapterClass();
        }
        return static::$adapter;
    }

    final public function ensureConnected(): void
    {
        if (!$this->isConnected) {
            $this->connect();
            $this->isConnected = true;
        }
    }

    abstract protected function connect(): void;

    abstract public function close(): void;

    abstract public function getAdapterType(): AdapterType;

    abstract public function supports(AdapterCapability $capability): bool;

    final protected function assertSupports(AdapterCapability $capability): void
    {
        if (!$this->supports($capability)) {
            throw new UnsupportedOperationException('The ' . $this->getAdapterType()->value . ' adapter does not support the capability: ' . $capability->name);
        }
    }

    final protected function assertQuerySupported(DocumentQuery $query): void
    {
        if ($query->getSearch() !== null) {
            $this->assertSupports(AdapterCapability::textSearch);
        }
        if ($query->getOffset() !== null) {
            $this->assertSupports(AdapterCapability::offset);
        }
        $this->assertConditionsSupported($query->getConditions());
    }

    private function assertConditionsSupported(array $conditions): void
    {
        foreach ($conditions as $node) {
            if ($node['type'] === 'group') {
                $this->assertConditionsSupported($node['conditions']);
            } elseif ($node['type'] === 'condition') {
                $this->assertOperatorSupported($node['operator']);
            }
        }
    }

    private function assertOperatorSupported(FilterOperator $operator): void
    {
        match ($operator) {
            FilterOperator::like, FilterOperator::notLike => $this->assertSupports(AdapterCapability::patternMatching),
            FilterOperator::regex, FilterOperator::notRegex => $this->assertSupports(AdapterCapability::regex),
            default => null,
        };
    }

    public function compileQuery(DocumentQuery $query): mixed
    {
        $this->assertQuerySupported($query);
        return $this->compileQueryToDelegateAdapter($query);
    }

    abstract protected function compileQueryToDelegateAdapter(DocumentQuery $query): mixed;

    public function find(string $collection, DocumentQuery $query): BaseResultSet
    {
        $this->assertQuerySupported($query);
        return $this->findToDelegateAdapter($collection, $query);
    }

    abstract protected function findToDelegateAdapter(string $collection, DocumentQuery $query): BaseResultSet;

    public function distinct(string $collection, string $field, DocumentQuery $query): array
    {
        $this->assertSupports(AdapterCapability::distinct);
        $this->assertQuerySupported($query);
        return $this->distinctToDelegateAdapter($collection, $field, $query);
    }

    abstract protected function distinctToDelegateAdapter(string $collection, string $field, DocumentQuery $query): array;

    public function aggregate(string $collection, array $pipeline): array
    {
        $this->assertSupports(AdapterCapability::aggregation);
        return $this->aggregateToDelegateAdapter($collection, $pipeline);
    }

    abstract protected function aggregateToDelegateAdapter(string $collection, array $pipeline): array;

    public function count(string $collection, DocumentQuery $query): int
    {
        $this->assertQuerySupported($query);
        return $this->countToDelegateAdapter($collection, $query);
    }

    abstract protected function countToDelegateAdapter(string $collection, DocumentQuery $query): int;

    abstract public function insert(string $collection, array $data): string;

    abstract public function insertMany(string $collection, array $documentsData): array;

    abstract public function update(string $collection, string $id, array $data, array $removedFields = []): void;

    public function updateMany(string $collection, DocumentQuery $query, array $data, array $removedFields = []): int
    {
        $this->assertQuerySupported($query);
        return $this->updateManyToDelegateAdapter($collection, $query, $data, $removedFields);
    }

    abstract protected function updateManyToDelegateAdapter(string $collection, DocumentQuery $query, array $data, array $removedFields): int;

    public function updateArray(string $collection, string $id, ArrayOperation $operation, string $field, mixed $value): void
    {
        $this->assertSupports(AdapterCapability::arrayOperations);
        $this->updateArrayToDelegateAdapter($collection, $id, $operation, $field, $value);
    }

    abstract protected function updateArrayToDelegateAdapter(string $collection, string $id, ArrayOperation $operation, string $field, mixed $value): void;

    abstract public function delete(string $collection, string $id): void;

    public function deleteMany(string $collection, DocumentQuery $query): int
    {
        $this->assertQuerySupported($query);
        return $this->deleteManyToDelegateAdapter($collection, $query);
    }

    abstract protected function deleteManyToDelegateAdapter(string $collection, DocumentQuery $query): int;

    public function createIndex(string $collection, Index $index): string
    {
        $this->assertSupports(AdapterCapability::indexes);
        if ($index->text) {
            $this->assertSupports(AdapterCapability::textSearch);
        }
        return $this->createIndexToDelegateAdapter($collection, $index);
    }

    abstract protected function createIndexToDelegateAdapter(string $collection, Index $index): string;

    public function dropIndex(string $collection, string $indexName): void
    {
        $this->assertSupports(AdapterCapability::indexes);
        $this->dropIndexToDelegateAdapter($collection, $indexName);
    }

    abstract protected function dropIndexToDelegateAdapter(string $collection, string $indexName): void;

    public function listIndexes(string $collection): array
    {
        $this->assertSupports(AdapterCapability::indexes);
        return $this->listIndexesToDelegateAdapter($collection);
    }

    abstract protected function listIndexesToDelegateAdapter(string $collection): array;

    public function isInTransaction(): bool
    {
        return $this->inTransaction;
    }

    public function beginTransaction(): bool
    {
        $this->assertSupports(AdapterCapability::transactions);
        $this->ensureConnected();
        if ($this->inTransaction === false && $this->beginTransactionToDelegateAdapter()) {
            $this->inTransaction = true;
            return true;
        }
        return false;
    }

    abstract protected function beginTransactionToDelegateAdapter(): bool;

    public function commitTransaction(): bool
    {
        if ($this->inTransaction === false) {
            return false;
        }
        $this->inTransaction = false;
        return $this->commitTransactionToDelegateAdapter();
    }

    abstract protected function commitTransactionToDelegateAdapter(): bool;

    public function rollbackTransaction(): bool
    {
        if ($this->inTransaction === false) {
            return false;
        }
        $this->inTransaction = false;
        return $this->rollbackTransactionToDelegateAdapter();
    }

    abstract protected function rollbackTransactionToDelegateAdapter(): bool;

    abstract public function getLastErrorMsg(): string;

    abstract public function getLastErrorCode(): string;
}
