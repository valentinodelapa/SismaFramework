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
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\HelperClasses\DataMapper;

/**
 * @internal
 *
 * @author Valentino de Lapa
 */
class ReferenceChecker
{
    public function __construct(
        private ?DocumentMapper $documentMapper = null,
        private ?DataMapper $dataMapper = null,
        private ?Config $config = null
    ) {
    }

    public function isDocumentReferenced(BaseDocument $document): bool
    {
        $documentId = (string) $document->_id;
        return $this->isReferencedByDocuments(ReferenceMap::getDocumentReferences($document::class, $this->config), $documentId) ||
                $this->isReferencedByEntities(ReferenceMap::getEntityReferences($document::class, $this->config), $documentId);
    }

    public function isEntityReferencedByDocuments(BaseEntity $entity): bool
    {
        return $this->isReferencedByDocuments(ReferenceMap::getDocumentReferences($entity::class, $this->config), $entity->id);
    }

    private function isReferencedByDocuments(array $documentReferences, string|int $referencedId): bool
    {
        foreach ($documentReferences as $documentClass => $fields) {
            foreach ($fields as $field) {
                if ($this->getDocumentMapper()->getCount($documentClass, (new DocumentQuery())->where($field, FilterOperator::equal, $referencedId)) > 0) {
                    return true;
                }
            }
        }
        return false;
    }

    private function isReferencedByEntities(array $entityReferences, string $documentId): bool
    {
        foreach ($entityReferences as $entityClass => $properties) {
            foreach ($properties as $property) {
                if ($this->countReferencingEntities($entityClass, $property, $documentId) > 0) {
                    return true;
                }
            }
        }
        return false;
    }

    private function countReferencingEntities(string $entityClass, string $property, string $documentId): int
    {
        $query = $this->getDataMapper()->initQuery($entityClass);
        $query->setWhere();
        $query->appendCondition($property, ComparisonOperator::equal, Placeholder::placeholder);
        $query->close();
        return $this->getDataMapper()->getCount($query, [$documentId], [DataType::typeString]);
    }

    private function getDocumentMapper(): DocumentMapper
    {
        return $this->documentMapper ??= new DocumentMapper(null, $this->config);
    }

    private function getDataMapper(): DataMapper
    {
        return $this->dataMapper ??= new DataMapper(config: $this->config);
    }
}
