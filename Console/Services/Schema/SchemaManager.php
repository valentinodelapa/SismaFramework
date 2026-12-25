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

namespace SismaFramework\Console\Services\Schema;

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\ModuleManager;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\Exceptions\SchemaException;
use SismaFramework\Orm\HelperClasses\Schema\SchemaBuilder;
use SismaFramework\Orm\HelperClasses\Schema\SchemaComparator;
use SismaFramework\Orm\HelperClasses\Schema\TableDefinition;

/**
 * @author Valentino de Lapa
 */
class SchemaManager
{

    private Config $config;

    public function __construct(
            private SchemaBuilder $schemaBuilder = new SchemaBuilder(),
            private ?BaseAdapter $adapter = null,
            ?Config $customConfig = null)
    {
        $this->config = $customConfig ?? Config::getInstance();
    }

    public function generateEmptyDatabaseStatements(?string $module = null): array
    {
        return $this->buildStatements($this->buildTables($module));
    }

    public function plan(?string $module = null): SchemaPlan
    {
        $tables = $this->buildTables($module);
        $missingTables = array_values(array_filter($tables, fn(TableDefinition $table): bool => $this->getAdapter()->tableExists($table->name) === false));
        $missingTableNames = $this->getTableNames($missingTables);
        return new SchemaPlan(
                $this->buildStatements($missingTables),
                $missingTableNames,
                array_values(array_diff($this->getTableNames($tables), $missingTableNames)));
    }

    public function planSynchronization(?string $module = null, bool $includeDestructiveChanges = false): SchemaPlan
    {
        $tables = $this->buildTables($module);
        $actualTables = [];
        foreach ($tables as $table) {
            $actualTable = $this->getAdapter()->readTable($table->name);
            if ($actualTable !== null) {
                $actualTables[$table->name] = $actualTable;
            }
        }
        $schemaComparator = new SchemaComparator($this->getAdapter()->shortenIdentifier(...));
        return (new SchemaSynchronizationPlanner($this->getAdapter(), $schemaComparator))->plan($tables, $actualTables, $includeDestructiveChanges);
    }

    public function apply(SchemaPlan $plan): void
    {
        foreach ($plan->statements as $executedStatementsCount => $statement) {
            $this->executeStatement($statement, $executedStatementsCount);
        }
    }

    private function buildTables(?string $module): array
    {
        $tables = [];
        foreach ($this->getEntityClasses($module) as $entityClass) {
            $table = $this->schemaBuilder->buildTable($entityClass);
            $this->checkTableNameIsUnique($tables, $table, $entityClass);
            $tables[$table->name] = $table;
        }
        return array_values($tables);
    }

    private function getEntityClasses(?string $module): array
    {
        $entityClasses = [];
        foreach ($this->getModules($module) as $currentModule) {
            foreach (ModuleManager::getModuleClassNames($currentModule, $this->config->entityPath, $this->config->entityNamespace, $this->config) as $entityClass) {
                if ($this->isConcreteEntity($entityClass)) {
                    $entityClasses[] = $entityClass;
                }
            }
        }
        return $entityClasses;
    }

    private function getModules(?string $module): array
    {
        $modules = ModuleManager::getModuleList($this->config);
        if ($module === null) {
            return $modules;
        } elseif (in_array($module, $modules, true) === false) {
            throw new SchemaException('The module ' . $module . ' is not configured in MODULE_FOLDERS');
        }
        return [$module];
    }

    private function isConcreteEntity(string $entityClass): bool
    {
        return class_exists($entityClass) &&
                is_subclass_of($entityClass, BaseEntity::class) &&
                (new \ReflectionClass($entityClass))->isAbstract() === false;
    }

    private function checkTableNameIsUnique(array $tables, TableDefinition $table, string $entityClass): void
    {
        if (isset($tables[$table->name])) {
            throw new SchemaException($entityClass . ' would be stored in the table ' . $table->name . ', already used by another entity');
        }
    }

    private function buildStatements(array $tables): array
    {
        $createTableStatements = array_map(fn(TableDefinition $table): string => $this->getAdapter()->parseCreateTable($table), $tables);
        $foreignKeyStatements = [];
        foreach ($tables as $table) {
            foreach ($table->foreignKeys as $foreignKey) {
                $foreignKeyStatements[] = $this->getAdapter()->parseAddForeignKey($table->name, $foreignKey);
            }
        }
        return [...$createTableStatements, ...$foreignKeyStatements];
    }

    private function executeStatement(string $statement, int $executedStatementsCount): void
    {
        if ($this->getAdapter()->execute($statement) === false) {
            throw new SchemaException('Unable to execute the statement ' . $statement . ': ' . $this->getAdapter()->getLastErrorMsg() . ' (statements already executed: ' . $executedStatementsCount . ')');
        }
    }

    private function getTableNames(array $tables): array
    {
        return array_map(fn(TableDefinition $table): string => $table->name, $tables);
    }

    private function getAdapter(): BaseAdapter
    {
        return $this->adapter ??= BaseAdapter::getDefault($this->config);
    }
}
