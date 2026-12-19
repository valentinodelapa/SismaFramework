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

use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\Enumerations\LogicalOperator;
use SismaFramework\Odm\Enumerations\Indexing;

/**
 * @author Valentino de Lapa
 */
class DocumentQuery
{
    private array $conditions = [];
    private array $sort = [];
    private ?int $limitValue = null;
    private ?int $offsetValue = null;
    private ?string $searchText = null;

    public function where(string $field, FilterOperator $operator, mixed $value = null): static
    {
        $this->conditions = [];
        $this->conditions[] = $this->buildConditionNode($field, $operator, $value);
        return $this;
    }

    public function andWhere(string $field, FilterOperator $operator, mixed $value = null): static
    {
        $this->conditions[] = ['type' => 'logical_separator', 'operator' => LogicalOperator::and];
        $this->conditions[] = $this->buildConditionNode($field, $operator, $value);
        return $this;
    }

    public function orWhere(string $field, FilterOperator $operator, mixed $value = null): static
    {
        $this->conditions[] = ['type' => 'logical_separator', 'operator' => LogicalOperator::or];
        $this->conditions[] = $this->buildConditionNode($field, $operator, $value);
        return $this;
    }

    public function whereGroup(callable $groupBuilder): static
    {
        $this->conditions = [];
        return $this->appendGroup(null, $groupBuilder);
    }

    public function andWhereGroup(callable $groupBuilder): static
    {
        return $this->appendGroup(LogicalOperator::and, $groupBuilder);
    }

    public function orWhereGroup(callable $groupBuilder): static
    {
        return $this->appendGroup(LogicalOperator::or, $groupBuilder);
    }

    private function appendGroup(?LogicalOperator $logicalOperator, callable $groupBuilder): static
    {
        $group = new DocumentQuery();
        $groupBuilder($group);
        if (!empty($group->getConditions())) {
            if ($logicalOperator !== null) {
                $this->conditions[] = ['type' => 'logical_separator', 'operator' => $logicalOperator];
            }
            $this->conditions[] = ['type' => 'group', 'conditions' => $group->getConditions()];
        }
        return $this;
    }

    public function search(string $text): static
    {
        $this->searchText = $text;
        return $this;
    }

    public function orderBy(string $field, Indexing $direction = Indexing::asc): static
    {
        $this->sort[$field] = $direction;
        return $this;
    }

    public function limit(int $limit): static
    {
        $this->limitValue = $limit;
        return $this;
    }

    public function offset(int $offset): static
    {
        $this->offsetValue = $offset;
        return $this;
    }

    public function getConditions(): array
    {
        return $this->conditions;
    }

    public function withMappedConditions(callable $conditionMapper): static
    {
        $mappedQuery = clone $this;
        $mappedQuery->conditions = self::mapConditionNodes($this->conditions, $conditionMapper);
        return $mappedQuery;
    }

    private static function mapConditionNodes(array $nodes, callable $conditionMapper): array
    {
        return array_map(fn(array $node): array => match ($node['type']) {
            'condition' => $conditionMapper($node),
            'group' => ['type' => 'group', 'conditions' => self::mapConditionNodes($node['conditions'], $conditionMapper)],
            default => $node,
        }, $nodes);
    }

    public function getSearch(): ?string
    {
        return $this->searchText;
    }

    public function getSort(): array
    {
        return $this->sort;
    }

    public function getLimit(): ?int
    {
        return $this->limitValue;
    }

    public function getOffset(): ?int
    {
        return $this->offsetValue;
    }

    private function buildConditionNode(string $field, FilterOperator $operator, mixed $value): array
    {
        return [
            'type'     => 'condition',
            'field'    => $field,
            'operator' => $operator,
            'value'    => ValueNormalizer::normalize($value),
        ];
    }
}
