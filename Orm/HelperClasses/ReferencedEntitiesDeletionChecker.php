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

namespace SismaFramework\Orm\HelperClasses;

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\NotationManager;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Exceptions\ReferencedEntityDeletionException;
use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;

/**
 * @internal
 *
 * @author Valentino de Lapa
 */
class ReferencedEntitiesDeletionChecker
{

    private DataMapper $dataMapper;
    private Config $config;

    public function __construct(DataMapper $dataMapper, ?Config $config = null)
    {
        $this->dataMapper = $dataMapper;
        $this->config = $config ?? Config::getInstance();
    }

    public function check(string $entityName, Query $deletionQuery, array $bindValues = [], array $bindTypes = []): void
    {
        if (is_subclass_of($entityName, ReferencedEntity::class) === false) {
            return;
        }
        foreach (Cache::getForeignKeyData($entityName) as $references) {
            foreach ($references as $foreignKeyProperty => $referencingEntityName) {
                if ($this->countReferences($entityName, $deletionQuery, $foreignKeyProperty, $referencingEntityName, $bindValues, $bindTypes) > 0) {
                    throw new ReferencedEntityDeletionException(null, 'The entities are still referenced');
                }
            }
        }
    }

    private function countReferences(string $entityName, Query $deletionQuery, string $foreignKeyProperty, string $referencingEntityName, array $bindValues, array $bindTypes): int
    {
        $countQuery = $this->dataMapper->initQuery($referencingEntityName);
        $adapter = $countQuery->getAdapter();
        $referencingTableName = NotationManager::convertEntityNameToTableName($referencingEntityName);
        $condition = $this->buildSubqueryCondition($adapter, $referencingTableName . '.' . $foreignKeyProperty, true, ComparisonOperator::in, $deletionQuery);
        $countBindValues = $bindValues;
        $countBindTypes = $bindTypes;
        if ($this->isSameTable($entityName, $referencingEntityName)) {
            $condition .= ' ' . $adapter->opAND() . ' ' . $this->buildSubqueryCondition($adapter, $referencingTableName . '.' . $this->config->defaultPrimaryKeyPropertyName, false, ComparisonOperator::notIn, $deletionQuery);
            $countBindValues = array_merge($bindValues, $bindValues);
            $countBindTypes = array_merge($bindTypes, $bindTypes);
        }
        $countQuery->setWhere($condition);
        $countQuery->close();
        return $this->dataMapper->getCount($countQuery, $countBindValues, $countBindTypes);
    }

    private function buildSubqueryCondition(BaseAdapter $adapter, string $column, bool $foreignKey, ComparisonOperator $operator, Query $deletionQuery): string
    {
        return $adapter->escapeColumn($column, $foreignKey) . ' ' . $adapter->parseComparisonOperator($operator) . ' ' . $adapter->opSubquery($this->buildDeletedIdsQuery($deletionQuery));
    }

    private function buildDeletedIdsQuery(Query $deletionQuery): Query
    {
        $deletedIdsQuery = clone $deletionQuery;
        $deletedIdsQuery->setColumn($this->config->defaultPrimaryKeyPropertyName);
        $deletedIdsQuery->close();
        return $deletedIdsQuery;
    }

    private function isSameTable(string $entityName, string $referencingEntityName): bool
    {
        return NotationManager::convertEntityNameToTableName($entityName) === NotationManager::convertEntityNameToTableName($referencingEntityName);
    }
}
