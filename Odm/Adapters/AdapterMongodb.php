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

namespace SismaFramework\Odm\Adapters;

use MongoDB\Client;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Driver\Session;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Debugger;
use SismaFramework\Odm\BaseClasses\BaseAdapter;
use SismaFramework\Odm\BaseClasses\BaseResultSet;
use SismaFramework\Odm\Enumerations\AdapterCapability;
use SismaFramework\Odm\Enumerations\AdapterType;
use SismaFramework\Odm\Enumerations\ArrayOperation;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Enumerations\LogicalOperator;
use SismaFramework\Odm\Exceptions\AdapterException;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\DocumentReference;
use SismaFramework\Odm\HelperClasses\Index;
use SismaFramework\Odm\ResultSets\ResultSetMongodb;
use SismaFramework\Orm\CustomTypes\SismaDateTime;

/**
 * @author Valentino de Lapa
 */
class AdapterMongodb extends BaseAdapter
{
    private const string PRIMARY_INDEX_NAME = '_id_';
    private const array TYPE_MAP = ['root' => 'array', 'document' => 'array', 'array' => 'array'];
    private const string OBJECT_ID_PATTERN = '/^[0-9a-f]{24}$/i';

    private ?Client $client = null;
    private ?Session $session = null;
    private string $databaseName = '';
    private string $lastErrorMsg = '';
    private string $lastErrorCode = '';
    private Config $config;
    private Debugger $debugger;

    public function __construct(?Config $config = null, ?Debugger $debugger = null)
    {
        $this->config = $config ?? Config::getInstance();
        $this->debugger = $debugger ?? Debugger::getInstance();
    }

    #[\Override]
    protected function connect(): void
    {
        if (!extension_loaded('mongodb')) {
            throw new AdapterException('The ext-mongodb PHP extension is required by AdapterMongodb');
        }
        $this->databaseName = $this->config->odmDatabaseName;
        if ($this->databaseName === '') {
            throw new AdapterException('MongoDB: the database name is not configured');
        }
        $this->client = $this->createClient($this->buildConnectionUri());
    }

    private function createClient(#[\SensitiveParameter] string $connectionUri): Client
    {
        try {
            return new Client($connectionUri);
        } catch (\Exception $exception) {
            $this->recordError($exception);
            throw new AdapterException('MongoDB: connect failed: ' . $exception->getMessage(), (int) $exception->getCode());
        }
    }

    private function buildConnectionUri(): string
    {
        if ($this->config->odmDatabaseUri !== '') {
            return $this->config->odmDatabaseUri;
        }
        if ($this->config->odmDatabaseHost === '') {
            throw new AdapterException('MongoDB: neither the connection URI nor the host is configured');
        }
        $credentials = '';
        if ($this->config->odmDatabaseUsername !== '') {
            $credentials = rawurlencode($this->config->odmDatabaseUsername) . ':' . rawurlencode($this->config->odmDatabasePassword) . '@';
        }
        $port = $this->config->odmDatabasePort !== '' ? ':' . $this->config->odmDatabasePort : '';
        return 'mongodb://' . $credentials . $this->config->odmDatabaseHost . $port;
    }

    private function runOperation(string $operationName, callable $operation): mixed
    {
        try {
            return $operation();
        } catch (AdapterException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->recordError($e);
            throw new AdapterException('MongoDB: ' . $operationName . ' failed: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function recordError(\Exception $exception): void
    {
        $this->lastErrorMsg = $exception->getMessage();
        $this->lastErrorCode = (string) $exception->getCode();
    }

    private function getCollection(string $collection): Collection
    {
        return $this->client->selectDatabase($this->databaseName)->selectCollection($collection);
    }

    private function buildOptions(array $options = []): array
    {
        if ($this->session !== null) {
            $options['session'] = $this->session;
        }
        return $options;
    }

    private function logOperation(string $collection, string $operation, array $arguments, string $modifiers = ''): void
    {
        $maskedArguments = array_map(fn(array $argument): string => $this->encodeForLog($this->maskValues($argument)), $arguments);
        $this->debugger->addQueryExecuted('db.' . $collection . '.' . $operation . '(' . implode(', ', $maskedArguments) . ')' . $modifiers);
    }

    private function encodeForLog(array|object $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function buildFindModifiersForLog(DocumentQuery $query): string
    {
        $modifiers = '';
        $sort = $this->compileSortOptions($query);
        if (!empty($sort)) {
            $modifiers .= '.sort(' . $this->encodeForLog($sort) . ')';
        }
        if ($query->getOffset() !== null) {
            $modifiers .= '.skip(' . $query->getOffset() . ')';
        }
        if ($query->getLimit() !== null) {
            $modifiers .= '.limit(' . $query->getLimit() . ')';
        }
        return $modifiers;
    }

    private function maskValues(array $values): array|object
    {
        if (empty($values)) {
            return new \stdClass();
        }
        $masked = [];
        foreach ($values as $key => $value) {
            $masked[$key] = is_array($value) && !empty($value) ? $this->maskValues($value) : '?';
        }
        return $masked;
    }

    #[\Override]
    public function supports(AdapterCapability $capability): bool
    {
        return true;
    }

    #[\Override]
    public function close(): void
    {
        $this->session?->endSession();
        $this->session = null;
        $this->client = null;
        $this->isConnected = false;
    }

    #[\Override]
    public function getAdapterType(): AdapterType
    {
        return AdapterType::mongodb;
    }

    #[\Override]
    protected function compileQueryToDelegateAdapter(DocumentQuery $query): array
    {
        $conditions = $query->getConditions();
        $filter = empty($conditions) ? [] : $this->compileConditions($conditions);
        if ($query->getSearch() !== null) {
            $filter = ['$text' => ['$search' => $query->getSearch()]] + $filter;
        }
        return $filter;
    }

    private function compileConditions(array $conditions): array
    {
        $orGroups = $this->splitByOr($conditions);
        $compiledGroups = array_map(fn(array $group): array => $this->compileAndGroup($group), $orGroups);

        if (count($compiledGroups) === 1) {
            return $compiledGroups[0];
        }

        return [LogicalOperator::or->getAdapterVersion(AdapterType::mongodb) => $compiledGroups];
    }

    private function splitByOr(array $conditions): array
    {
        $groups = [];
        $currentGroup = [];

        foreach ($conditions as $node) {
            if ($node['type'] === 'logical_separator' && $node['operator'] === LogicalOperator::or) {
                $groups[] = $currentGroup;
                $currentGroup = [];
            } elseif ($node['type'] !== 'logical_separator') {
                $currentGroup[] = $node;
            }
        }
        $groups[] = $currentGroup;

        return $groups;
    }

    private function compileAndGroup(array $group): array
    {
        $compiledConditions = array_map(fn(array $node): array => $this->compileNode($node), $group);

        if (count($compiledConditions) === 1) {
            return $compiledConditions[0];
        }

        return [LogicalOperator::and->getAdapterVersion(AdapterType::mongodb) => $compiledConditions];
    }

    private function compileNode(array $node): array
    {
        if ($node['type'] === 'group') {
            return $this->compileConditions($node['conditions']);
        }
        return $this->compileSingleCondition($node);
    }

    private function compileSingleCondition(array $node): array
    {
        $field    = $node['field'];
        $operator = $node['operator'];
        $this->assertSafeField($field);
        $this->assertSafeValue($operator, $node['value']);
        $value    = $this->convertFieldValue($field, $node['value']);
        $mongoOp  = $operator->getAdapterVersion(AdapterType::mongodb);

        return match ($operator) {
            FilterOperator::isNull    => [$field => null],
            FilterOperator::isNotNull => [$field => [$mongoOp => null]],
            FilterOperator::like      => [$field => [$mongoOp => $this->convertLikePattern((string) $value), '$options' => 'is']],
            FilterOperator::notLike   => [$field => [$mongoOp => ['$regex' => $this->convertLikePattern((string) $value), '$options' => 'is']]],
            FilterOperator::regex     => [$field => [$mongoOp => (string) $value, '$options' => 'i']],
            FilterOperator::notRegex  => [$field => [$mongoOp => ['$regex' => (string) $value, '$options' => 'i']]],
            default                   => [$field => [$mongoOp => $value]],
        };
    }

    private function convertLikePattern(string $pattern): string
    {
        $characters = preg_split('//u', $pattern, -1, PREG_SPLIT_NO_EMPTY);
        $regex = '';
        for ($position = 0; $position < count($characters); $position++) {
            if (($characters[$position] === '\\') && isset($characters[$position + 1])) {
                $regex .= preg_quote($characters[++$position]);
            } else {
                $regex .= $this->convertLikeCharacter($characters[$position]);
            }
        }
        return '^' . $regex . '$';
    }

    private function convertLikeCharacter(string $character): string
    {
        return match ($character) {
            '%' => '.*',
            '_' => '.',
            default => preg_quote($character),
        };
    }

    private function assertSafeField(string $field): void
    {
        if ($field === '' || $field[0] === '$') {
            throw new AdapterException('Invalid field name: ' . $field);
        }
    }

    private function assertSafeValue(FilterOperator $operator, mixed $value): void
    {
        if ($operator === FilterOperator::isNull || $operator === FilterOperator::isNotNull) {
            return;
        }
        if ($operator === FilterOperator::in || $operator === FilterOperator::notIn) {
            if (!is_array($value)) {
                throw new AdapterException('The value of the in and notIn operators must be an array');
            }
            foreach ($value as $item) {
                $this->assertAllowedFilterValue($item);
            }
            return;
        }
        $this->assertAllowedFilterValue($value);
    }

    private function assertAllowedFilterValue(mixed $value): void
    {
        if ($value !== null && !is_scalar($value) && !($value instanceof ObjectId) && !($value instanceof \DateTimeInterface) && !($value instanceof DocumentReference)) {
            throw new AdapterException('Invalid filter value: only scalars, null, dates, ObjectId and document references are allowed');
        }
    }

    private function convertFieldValue(string $field, mixed $value): mixed
    {
        if ($field !== '_id' || $value === null) {
            return $this->toBsonValue($value);
        }
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->toObjectId($item), $value);
        }
        return $this->toObjectId($value);
    }

    private function toObjectId(mixed $value): ObjectId
    {
        if ($value instanceof ObjectId) {
            return $value;
        }
        $id = $value instanceof DocumentReference ? $value->id : (string) $value;
        try {
            return new ObjectId($id);
        } catch (\Exception $e) {
            throw new AdapterException('Invalid ObjectId: ' . $id, (int) $e->getCode(), $e);
        }
    }

    private function toReferenceValue(DocumentReference $reference): ObjectId|string
    {
        return preg_match(self::OBJECT_ID_PATTERN, $reference->id) === 1 ? new ObjectId($reference->id) : $reference->id;
    }

    private function compileSortOptions(DocumentQuery $query): array
    {
        $sort = [];
        foreach ($query->getSort() as $field => $direction) {
            $sort[$field] = $direction->value;
        }
        return $sort;
    }

    #[\Override]
    protected function findToDelegateAdapter(string $collection, DocumentQuery $query): BaseResultSet
    {
        return $this->runOperation('find', function () use ($collection, $query): BaseResultSet {
            $filter = $this->compileQuery($query);
            $options = ['sort' => $this->compileSortOptions($query), 'typeMap' => self::TYPE_MAP];
            if ($query->getLimit() !== null) {
                $options['limit'] = $query->getLimit();
            }
            if ($query->getOffset() !== null) {
                $options['skip'] = $query->getOffset();
            }
            $this->logOperation($collection, 'find', [$filter], $this->buildFindModifiersForLog($query));
            $rows = [];
            foreach ($this->getCollection($collection)->find($filter, $this->buildOptions($options)) as $bsonDocument) {
                $rows[] = $this->bsonToArray($bsonDocument);
            }
            return new ResultSetMongodb($rows);
        });
    }

    #[\Override]
    protected function distinctToDelegateAdapter(string $collection, string $field, DocumentQuery $query): array
    {
        $this->assertSafeField($field);
        return $this->runOperation('distinct', function () use ($collection, $field, $query): array {
            $filter = $this->compileQuery($query);
            $this->logOperation($collection, 'distinct', [[$field], $filter]);
            $values = $this->getCollection($collection)->distinct($field, $filter, $this->buildOptions(['typeMap' => self::TYPE_MAP]));
            return array_map(fn(mixed $value): mixed => $this->convertBsonValue($value), $values);
        });
    }

    #[\Override]
    protected function aggregateToDelegateAdapter(string $collection, array $pipeline): array
    {
        return $this->runOperation('aggregate', function () use ($collection, $pipeline): array {
            $this->logOperation($collection, 'aggregate', [$pipeline]);
            $rows = [];
            foreach ($this->getCollection($collection)->aggregate($this->toBsonValue($pipeline), $this->buildOptions(['typeMap' => self::TYPE_MAP])) as $bsonDocument) {
                $rows[] = $this->bsonToArray($bsonDocument);
            }
            return $rows;
        });
    }

    #[\Override]
    protected function countToDelegateAdapter(string $collection, DocumentQuery $query): int
    {
        return $this->runOperation('count', function () use ($collection, $query): int {
            $filter = $this->compileQuery($query);
            $this->logOperation($collection, 'countDocuments', [$filter]);
            return (int) $this->getCollection($collection)->countDocuments($filter, $this->buildOptions());
        });
    }

    #[\Override]
    public function insert(string $collection, array $data): string
    {
        return $this->runOperation('insert', function () use ($collection, $data): string {
            $this->logOperation($collection, 'insertOne', [$data]);
            $result = $this->getCollection($collection)->insertOne($this->toBsonValue($data), $this->buildOptions());
            return (string) $result->getInsertedId();
        });
    }

    #[\Override]
    public function insertMany(string $collection, array $documentsData): array
    {
        if (empty($documentsData)) {
            return [];
        }
        return $this->runOperation('insertMany', function () use ($collection, $documentsData): array {
            $this->logOperation($collection, 'insertMany', [$documentsData]);
            $result = $this->getCollection($collection)->insertMany(array_values($this->toBsonValue($documentsData)), $this->buildOptions());
            return array_map(fn(mixed $id): string => (string) $id, array_values($result->getInsertedIds()));
        });
    }

    #[\Override]
    public function update(string $collection, string $id, array $data, array $removedFields = []): void
    {
        $operations = $this->buildUpdateOperations($data, $removedFields);
        if (empty($operations)) {
            return;
        }
        $objectId = $this->toObjectId($id);
        $this->runOperation('update', function () use ($collection, $id, $objectId, $operations): void {
            $this->logOperation($collection, 'updateOne', [['_id' => $id], $operations]);
            $this->getCollection($collection)->updateOne(['_id' => $objectId], $operations, $this->buildOptions());
        });
    }

    #[\Override]
    protected function updateManyToDelegateAdapter(string $collection, DocumentQuery $query, array $data, array $removedFields): int
    {
        $operations = $this->buildUpdateOperations($data, $removedFields);
        if (empty($operations)) {
            return 0;
        }
        return $this->runOperation('updateMany', function () use ($collection, $query, $operations): int {
            $filter = $this->compileQuery($query);
            $this->logOperation($collection, 'updateMany', [$filter, $operations]);
            return (int) $this->getCollection($collection)->updateMany($filter, $operations, $this->buildOptions())->getModifiedCount();
        });
    }

    private function buildUpdateOperations(array $data, array $removedFields): array
    {
        foreach (array_merge(array_keys($data), $removedFields) as $field) {
            $this->assertSafeField((string) $field);
        }
        $operations = [];
        if (!empty($data)) {
            $operations['$set'] = $this->toBsonValue($data);
        }
        if (!empty($removedFields)) {
            $operations['$unset'] = array_fill_keys($removedFields, '');
        }
        return $operations;
    }

    #[\Override]
    protected function updateArrayToDelegateAdapter(string $collection, string $id, ArrayOperation $operation, string $field, mixed $value): void
    {
        $this->assertSafeField($field);
        $objectId = $this->toObjectId($id);
        $operations = [$operation->getAdapterVersion(AdapterType::mongodb) => [$field => $this->toBsonValue($value)]];
        $this->runOperation('updateArray', function () use ($collection, $id, $objectId, $operations): void {
            $this->logOperation($collection, 'updateOne', [['_id' => $id], $operations]);
            $this->getCollection($collection)->updateOne(['_id' => $objectId], $operations, $this->buildOptions());
        });
    }

    #[\Override]
    public function delete(string $collection, string $id): void
    {
        $objectId = $this->toObjectId($id);
        $this->runOperation('delete', function () use ($collection, $id, $objectId): void {
            $this->logOperation($collection, 'deleteOne', [['_id' => $id]]);
            $this->getCollection($collection)->deleteOne(['_id' => $objectId], $this->buildOptions());
        });
    }

    #[\Override]
    protected function deleteManyToDelegateAdapter(string $collection, DocumentQuery $query): int
    {
        return $this->runOperation('deleteMany', function () use ($collection, $query): int {
            $filter = $this->compileQuery($query);
            $this->logOperation($collection, 'deleteMany', [$filter]);
            return (int) $this->getCollection($collection)->deleteMany($filter, $this->buildOptions())->getDeletedCount();
        });
    }

    #[\Override]
    protected function createIndexToDelegateAdapter(string $collection, Index $index): string
    {
        foreach (array_keys($index->fields) as $field) {
            $this->assertSafeField($field);
        }
        $keys = [];
        foreach ($index->fields as $field => $direction) {
            $keys[$field] = $index->text ? 'text' : $direction->value;
        }
        $options = ['name' => $index->name];
        if ($index->unique) {
            $options['unique'] = true;
        }
        if ($index->sparse) {
            $options['sparse'] = true;
        }
        if ($index->expireAfterSeconds !== null) {
            $options['expireAfterSeconds'] = $index->expireAfterSeconds;
        }
        return $this->runOperation('createIndex', function () use ($collection, $keys, $options): string {
            $this->debugger->addQueryExecuted('db.' . $collection . '.createIndex(' . $this->encodeForLog($keys) . ', ' . $this->encodeForLog($options) . ')');
            return $this->getCollection($collection)->createIndex($keys, $options);
        });
    }

    #[\Override]
    protected function dropIndexToDelegateAdapter(string $collection, string $indexName): void
    {
        $this->runOperation('dropIndex', function () use ($collection, $indexName): void {
            $this->debugger->addQueryExecuted('db.' . $collection . '.dropIndex(' . $this->encodeForLog([$indexName]) . ')');
            $this->getCollection($collection)->dropIndex($indexName);
        });
    }

    #[\Override]
    protected function listIndexesToDelegateAdapter(string $collection): array
    {
        return $this->runOperation('listIndexes', function () use ($collection): array {
            $this->debugger->addQueryExecuted('db.' . $collection . '.getIndexes()');
            $indexNames = [];
            foreach ($this->getCollection($collection)->listIndexes() as $indexInfo) {
                if ($indexInfo->getName() !== self::PRIMARY_INDEX_NAME) {
                    $indexNames[] = $indexInfo->getName();
                }
            }
            return $indexNames;
        });
    }

    #[\Override]
    protected function beginTransactionToDelegateAdapter(): bool
    {
        try {
            $this->session = $this->client->startSession();
            $this->session->startTransaction();
            $this->debugger->addQueryExecuted('session.startTransaction()');
            return true;
        } catch (\Exception $e) {
            $this->recordError($e);
            $this->session = null;
            return false;
        }
    }

    #[\Override]
    protected function commitTransactionToDelegateAdapter(): bool
    {
        return $this->endTransaction('commitTransaction');
    }

    #[\Override]
    protected function rollbackTransactionToDelegateAdapter(): bool
    {
        return $this->endTransaction('abortTransaction');
    }

    private function endTransaction(string $sessionMethod): bool
    {
        if ($this->session === null) {
            return false;
        }
        try {
            $this->session->$sessionMethod();
            $this->debugger->addQueryExecuted('session.' . $sessionMethod . '()');
            return true;
        } catch (\Exception $e) {
            $this->recordError($e);
            return false;
        } finally {
            $this->session->endSession();
            $this->session = null;
        }
    }

    #[\Override]
    public function getLastErrorMsg(): string
    {
        return $this->lastErrorMsg;
    }

    #[\Override]
    public function getLastErrorCode(): string
    {
        return $this->lastErrorCode;
    }

    private function bsonToArray(array $bsonDocument): array
    {
        foreach ($bsonDocument as $key => $value) {
            $bsonDocument[$key] = $this->convertBsonValue($value);
        }
        return $bsonDocument;
    }

    private function convertBsonValue(mixed $value): mixed
    {
        if ($value instanceof ObjectId) {
            return (string) $value;
        }
        if ($value instanceof UTCDateTime) {
            return SismaDateTime::createFromInterface($value->toDateTime()->setTimezone(new \DateTimeZone(date_default_timezone_get())));
        }
        if (is_array($value)) {
            return $this->bsonToArray($value);
        }
        return $value;
    }

    private function toBsonValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => $this->toBsonValue($item), $value);
        } elseif ($value instanceof \DateTimeInterface) {
            return new UTCDateTime($value);
        } elseif ($value instanceof DocumentReference) {
            return $this->toReferenceValue($value);
        } else {
            return $value;
        }
    }
}
