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

namespace SismaFramework\Odm\HelperClasses;

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\NotationManager;
use SismaFramework\Odm\Attributes\Index;
use SismaFramework\Odm\BaseClasses\BaseAdapter;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\Enumerations\AdapterCapability;
use SismaFramework\Odm\Enumerations\ArrayOperation;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Exceptions\DocumentMapperException;
use SismaFramework\Odm\Permissions\ReferencedDocumentDeletionPermission;
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Security\Enumerations\AccessControlEntry;

/**
 * @author Valentino de Lapa
 */
class DocumentMapper
{
    private const array PATTERN_OPERATORS = [FilterOperator::like, FilterOperator::notLike, FilterOperator::regex, FilterOperator::notRegex];

    private Config $config;

    public function __construct(
        protected ?BaseAdapter $adapter = null,
        ?Config $config = null
    ) {
        $this->config = $config ?? Config::getInstance();
    }

    private function getAdapter(): BaseAdapter
    {
        return $this->adapter ??= BaseAdapter::getDefault();
    }

    public function supports(AdapterCapability $capability): bool
    {
        return $this->getAdapter()->supports($capability);
    }

    public function save(BaseDocument $document): void
    {
        if (!$document->isModified()) {
            return;
        }
        $this->getAdapter()->ensureConnected();
        $data = $this->extractData($document);
        if ($this->hasId($document)) {
            $this->getAdapter()->update(NotationManager::convertDocumentNameToCollectionName($document::class), (string) $document->_id, $data, $document->getRemovedFields());
        } else {
            $document->_id = $this->getAdapter()->insert(NotationManager::convertDocumentNameToCollectionName($document::class), $data);
        }
        $this->markAsPersisted($document);
    }

    public function saveCollection(iterable $documents): void
    {
        $newDocumentsByCollection = [];
        foreach ($documents as $document) {
            if ($this->hasId($document)) {
                $this->save($document);
            } elseif ($document->isModified()) {
                $newDocumentsByCollection[NotationManager::convertDocumentNameToCollectionName($document::class)][] = $document;
            }
        }
        foreach ($newDocumentsByCollection as $collection => $newDocuments) {
            $this->getAdapter()->ensureConnected();
            $documentsData = array_map(fn(BaseDocument $document): array => $this->extractData($document), $newDocuments);
            $insertedIds = $this->getAdapter()->insertMany($collection, $documentsData);
            foreach ($newDocuments as $index => $document) {
                $document->_id = $insertedIds[$index];
                $this->markAsPersisted($document);
            }
        }
    }

    private function hasId(BaseDocument $document): bool
    {
        return $document->_id !== null && $document->_id !== '';
    }

    private function extractData(BaseDocument $document): array
    {
        $data = ValueNormalizer::normalizeFields($document);
        unset($data['_id']);
        return $data;
    }

    private function markAsPersisted(BaseDocument $document): void
    {
        $document->clearModifications();
        if ($this->config->odmCache) {
            Cache::setDocument($document);
        }
    }

    public function updateArray(BaseDocument $document, ArrayOperation $operation, string $field, mixed $value): void
    {
        if (!$this->hasId($document)) {
            throw new DocumentMapperException('Cannot update an array field of a document without an ID.');
        }
        $this->getAdapter()->ensureConnected();
        $elementType = $this->getElementFieldType($document, $field);
        $this->getAdapter()->updateArray(NotationManager::convertDocumentNameToCollectionName($document::class), (string) $document->_id, $operation, $field, ValueNormalizer::normalize($value, $elementType));
        $wasModified = $document->modified;
        $currentItems = $document->toArray()[$field] ?? null;
        $document->$field = $this->applyArrayOperation(is_array($currentItems) ? $currentItems : [], $operation, $value, $elementType);
        $document->modified = $wasModified;
    }

    private function getElementFieldType(BaseDocument $document, string $field): ?string
    {
        $fieldType = $document->getFieldType($field);
        return $fieldType === null ? null : FieldTypeConverter::getElementType($fieldType);
    }

    private function applyArrayOperation(array $items, ArrayOperation $operation, mixed $value, ?string $elementType): array
    {
        $normalizedValue = ValueNormalizer::normalize($value, $elementType);
        $matchesValue = fn(mixed $item): bool => $this->areEquivalent(ValueNormalizer::normalize($item, $elementType), $normalizedValue);
        return match ($operation) {
            ArrayOperation::push => [...$items, $value],
            ArrayOperation::addToSet => empty(array_filter($items, $matchesValue)) ? [...$items, $value] : $items,
            ArrayOperation::pull => array_values(array_filter($items, fn(mixed $item): bool => !$matchesValue($item))),
        };
    }

    private function areEquivalent(mixed $first, mixed $second): bool
    {
        if (is_object($first) && is_object($second)) {
            return $first == $second;
        }
        return $first === $second;
    }

    public function updateBatch(string $documentClass, DocumentQuery $query, array $values, array $removedFields = []): int
    {
        $this->getAdapter()->ensureConnected();
        $modifiedCount = $this->getAdapter()->updateMany(NotationManager::convertDocumentNameToCollectionName($documentClass), $this->applyFieldTypes($documentClass, $query), ValueNormalizer::normalizeFieldValues($documentClass, $values), $removedFields);
        $this->clearCache();
        return $modifiedCount;
    }

    public function delete(BaseDocument $document): void
    {
        if (!$this->hasId($document)) {
            throw new DocumentMapperException('Cannot delete a document without an ID.');
        }
        ReferencedDocumentDeletionPermission::isAllowed($document, AccessControlEntry::allow);
        $this->getAdapter()->ensureConnected();
        $this->getAdapter()->delete(NotationManager::convertDocumentNameToCollectionName($document::class), (string) $document->_id);
        $document->_id = null;
        $document->modified = false;
        $this->clearCache();
    }

    public function deleteBatch(string $documentClass, DocumentQuery $query): int
    {
        $this->getAdapter()->ensureConnected();
        $deletedCount = $this->getAdapter()->deleteMany(NotationManager::convertDocumentNameToCollectionName($documentClass), $this->applyFieldTypes($documentClass, $query));
        $this->clearCache();
        return $deletedCount;
    }

    public function find(string $documentClass, DocumentQuery $query, array $references = []): SismaCollection
    {
        $this->getAdapter()->ensureConnected();
        $resultSet = $this->getAdapter()->find(NotationManager::convertDocumentNameToCollectionName($documentClass), $this->applyFieldTypes($documentClass, $query));
        $resultSet->setReturnType($documentClass);

        $collection = new SismaCollection($documentClass);
        foreach ($resultSet as $document) {
            $collection->append($this->selectCachedDocument($document));
        }
        $resultSet->release();
        foreach ($references as $field) {
            $this->loadReference($documentClass, $collection, $field);
        }
        return $collection;
    }

    private function loadReference(string $documentClass, SismaCollection $documents, string $field): void
    {
        $referencedDocuments = $this->findReferencedDocuments($this->getReferencedDocumentClass($documentClass, $field), $this->collectReferenceIds($documents, $field));
        foreach ($documents as $document) {
            $value = $document->toArray()[$field] ?? null;
            if (is_array($value)) {
                $document->setResolvedReference($field, array_map(fn(mixed $item): mixed => $this->resolveReference($item, $referencedDocuments), $value));
            } elseif ($value !== null) {
                $document->setResolvedReference($field, $this->resolveReference($value, $referencedDocuments));
            }
        }
    }

    private function getReferencedDocumentClass(string $documentClass, string $field): string
    {
        $fieldType = (new $documentClass())->getFieldType($field);
        $referencedClass = $fieldType === null ? null : FieldTypeConverter::getElementType($fieldType);
        if (($referencedClass === null) || !is_subclass_of($referencedClass, BaseDocument::class)) {
            throw new DocumentMapperException('The field ' . $field . ' of ' . $documentClass . ' is not declared as a reference to a document');
        }
        return $referencedClass;
    }

    private function collectReferenceIds(SismaCollection $documents, string $field): array
    {
        $referenceIds = [];
        foreach ($documents as $document) {
            $value = $document->toArray()[$field] ?? null;
            foreach (is_array($value) ? $value : [$value] as $item) {
                if (is_string($item)) {
                    $referenceIds[$item] = $item;
                }
            }
        }
        return array_values($referenceIds);
    }

    private function findReferencedDocuments(string $referencedClass, array $referenceIds): array
    {
        if (empty($referenceIds)) {
            return [];
        }
        $referencedDocuments = [];
        foreach ($this->find($referencedClass, (new DocumentQuery())->where('_id', FilterOperator::in, $referenceIds)) as $referencedDocument) {
            $referencedDocuments[(string) $referencedDocument->_id] = $referencedDocument;
        }
        return $referencedDocuments;
    }

    private function resolveReference(mixed $value, array $referencedDocuments): mixed
    {
        return is_string($value) && isset($referencedDocuments[$value]) ? $referencedDocuments[$value] : $value;
    }

    private function selectCachedDocument(BaseDocument $document): BaseDocument
    {
        if ($this->config->odmCache && Cache::checkDocumentPresenceInCache($document::class, (string) $document->_id)) {
            return Cache::getDocumentById($document::class, (string) $document->_id);
        } elseif ($this->config->odmCache) {
            Cache::setDocument($document);
        }
        return $document;
    }

    public function findFirst(string $documentClass, DocumentQuery $query, array $references = []): ?BaseDocument
    {
        $collection = $this->find($documentClass, (clone $query)->limit(1), $references);
        return count($collection) > 0 ? $collection[0] : null;
    }

    public function getCount(string $documentClass, DocumentQuery $query): int
    {
        $this->getAdapter()->ensureConnected();
        return $this->getAdapter()->count(NotationManager::convertDocumentNameToCollectionName($documentClass), $this->applyFieldTypes($documentClass, $query));
    }

    private function applyFieldTypes(string $documentClass, DocumentQuery $query): DocumentQuery
    {
        return $query->withMappedConditions(fn(array $condition): array => $this->applyFieldType($documentClass, $condition));
    }

    private function applyFieldType(string $documentClass, array $condition): array
    {
        if (!in_array($condition['operator'], self::PATTERN_OPERATORS, true)) {
            $condition['value'] = ValueNormalizer::normalize($condition['value'], FieldTypeConverter::getFieldTypeByPath($documentClass, $condition['field']));
        }
        return $condition;
    }

    public function distinct(string $documentClass, string $field, DocumentQuery $query = new DocumentQuery()): array
    {
        $this->getAdapter()->ensureConnected();
        $prototype = new $documentClass();
        $values = $this->getAdapter()->distinct(NotationManager::convertDocumentNameToCollectionName($documentClass), $field, $this->applyFieldTypes($documentClass, $query));
        $fieldType = $prototype->getFieldType($field);
        if ($fieldType === null || $fieldType === FieldTypeConverter::ARRAY_TYPE) {
            return $values;
        }
        $elementType = FieldTypeConverter::getElementType($fieldType);
        return array_map(fn(mixed $value): mixed => FieldTypeConverter::convert($elementType, $value, false), $values);
    }

    public function aggregate(string $documentClass, array $pipeline): array
    {
        $this->getAdapter()->ensureConnected();
        return $this->getAdapter()->aggregate(NotationManager::convertDocumentNameToCollectionName($documentClass), ValueNormalizer::normalize($pipeline));
    }

    public function synchronizeIndexes(string $documentClass, bool $dropUndeclared = false): array
    {
        $this->getAdapter()->ensureConnected();
        $collection = NotationManager::convertDocumentNameToCollectionName($documentClass);
        $existingIndexNames = $this->getAdapter()->listIndexes($collection);
        $declaredIndexNames = [];
        $result = ['created' => [], 'dropped' => [], 'undeclared' => []];
        foreach ($this->getDeclaredIndexes($documentClass) as $index) {
            $declaredIndexNames[] = $index->name;
            if (!in_array($index->name, $existingIndexNames, true)) {
                $result['created'][] = $this->getAdapter()->createIndex($collection, $index);
            }
        }
        foreach (array_diff($existingIndexNames, $declaredIndexNames) as $undeclaredIndexName) {
            if ($dropUndeclared) {
                $this->getAdapter()->dropIndex($collection, $undeclaredIndexName);
                $result['dropped'][] = $undeclaredIndexName;
            } else {
                $result['undeclared'][] = $undeclaredIndexName;
            }
        }
        return $result;
    }

    private function getDeclaredIndexes(string $documentClass): array
    {
        $declaredIndexes = [];
        for ($reflectionClass = new \ReflectionClass($documentClass); $reflectionClass !== false; $reflectionClass = $reflectionClass->getParentClass()) {
            foreach ($reflectionClass->getAttributes(Index::class) as $indexAttribute) {
                $declaredIndexes[] = $indexAttribute->newInstance();
            }
        }
        return $declaredIndexes;
    }

    public function startTransaction(): bool
    {
        return $this->getAdapter()->beginTransaction();
    }

    public function commitTransaction(bool $checkAnnidation = true): void
    {
        if ($checkAnnidation && $this->getAdapter()->isInTransaction()) {
            if ($this->getAdapter()->commitTransaction() === false) {
                $this->clearCache();
                throw new DocumentMapperException('Unable to commit the transaction: ' . $this->getAdapter()->getLastErrorMsg());
            }
        }
    }

    public function rollbackTransaction(): void
    {
        if ($this->getAdapter()->isInTransaction()) {
            $this->getAdapter()->rollbackTransaction();
            $this->clearCache();
        }
    }

    private function clearCache(): void
    {
        if ($this->config->odmCache) {
            Cache::clearDocumentCache();
        }
    }
}
