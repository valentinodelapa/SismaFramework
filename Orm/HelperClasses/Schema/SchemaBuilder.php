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

namespace SismaFramework\Orm\HelperClasses\Schema;

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\NotationManager;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Orm\Attributes\Column;
use SismaFramework\Orm\Attributes\Encrypted;
use SismaFramework\Orm\Attributes\ForeignKey;
use SismaFramework\Orm\Attributes\Index;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\ForeignKeyAction;
use SismaFramework\Orm\Exceptions\SchemaException;
use SismaFramework\Orm\HelperClasses\PropertyAttributeReader;

/**
 * @author Valentino de Lapa
 */
class SchemaBuilder
{

    private Config $config;

    public function __construct(?Config $customConfig = null)
    {
        $this->config = $customConfig ?? Config::getInstance();
    }

    public function buildTable(string $entityClass): TableDefinition
    {
        $tableName = NotationManager::convertEntityNameToTableName($entityClass);
        $persistedProperties = $this->getPersistedProperties($entityClass);
        $this->checkPrimaryKey($entityClass, $persistedProperties);
        $initializationVectorPropertyNames = $this->getInitializationVectorPropertyNames($persistedProperties);
        $columns = [];
        $foreignKeys = [];
        foreach ($persistedProperties as $propertyName => $reflectionProperty) {
            $columns[$propertyName] = $this->buildColumn($reflectionProperty, $initializationVectorPropertyNames);
            if ($this->isEntityReference($reflectionProperty)) {
                $foreignKeys[] = $this->buildForeignKey($tableName, $columns[$propertyName], $reflectionProperty);
            } else {
                $this->checkForeignKeyAttributeIsAbsent($reflectionProperty);
            }
        }
        return new TableDefinition(
                $tableName,
                $columns[$this->config->defaultPrimaryKeyPropertyName]->name,
                array_values($columns),
                $foreignKeys,
                $this->buildIndexes($entityClass, $tableName, $columns),
                $this->config->ormSchemaCharacterSet,
                $this->config->ormSchemaCollation);
    }

    private function getPersistedProperties(string $entityClass): array
    {
        return array_filter(BaseEntity::getFinalClassReflectionProperties($entityClass), fn(\ReflectionProperty $reflectionProperty): bool => $reflectionProperty->isStatic() === false);
    }

    private function checkPrimaryKey(string $entityClass, array $persistedProperties): void
    {
        $primaryKeyPropertyName = $this->config->defaultPrimaryKeyPropertyName;
        if (isset($persistedProperties[$primaryKeyPropertyName]) === false) {
            throw new SchemaException($entityClass . ' does not declare the primary key property $' . $primaryKeyPropertyName);
        } elseif ($this->getTypeName($persistedProperties[$primaryKeyPropertyName]) !== 'int') {
            throw new SchemaException(PropertyAttributeReader::getPropertyReference($persistedProperties[$primaryKeyPropertyName]) . ' is the primary key and must be declared as int');
        }
    }

    private function getTypeName(\ReflectionProperty $reflectionProperty): string
    {
        $declaredType = $reflectionProperty->getType();
        if (($declaredType instanceof \ReflectionNamedType) === false) {
            throw new SchemaException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' must declare a single type to be stored in a column');
        }
        return $declaredType->getName();
    }

    private function getInitializationVectorPropertyNames(array $persistedProperties): array
    {
        $initializationVectorPropertyNames = [];
        foreach ($persistedProperties as $propertyName => $reflectionProperty) {
            if ($this->isEncrypted($reflectionProperty)) {
                $initializationVectorPropertyNames[] = $propertyName . $this->config->encryptedPropertyInitializationVectorSuffix;
            }
        }
        return $initializationVectorPropertyNames;
    }

    private function isEncrypted(\ReflectionProperty $reflectionProperty): bool
    {
        return empty($reflectionProperty->getAttributes(Encrypted::class)) === false;
    }

    private function isPrimaryKey(\ReflectionProperty $reflectionProperty): bool
    {
        return $reflectionProperty->getName() === $this->config->defaultPrimaryKeyPropertyName;
    }

    private function isEntityReference(\ReflectionProperty $reflectionProperty): bool
    {
        return is_subclass_of($this->getTypeName($reflectionProperty), BaseEntity::class);
    }

    private function isDocumentReference(\ReflectionProperty $reflectionProperty): bool
    {
        return is_subclass_of($this->getTypeName($reflectionProperty), BaseDocument::class);
    }

    private function buildColumn(\ReflectionProperty $reflectionProperty, array $initializationVectorPropertyNames): ColumnDefinition
    {
        $columnName = NotationManager::convertPropertyNameToColumnName($reflectionProperty->getName(), $this->isEntityReference($reflectionProperty));
        $nullable = $reflectionProperty->getType()->allowsNull();
        $isInitializationVector = in_array($reflectionProperty->getName(), $initializationVectorPropertyNames, true);
        if ($isInitializationVector || $this->isManagedByFramework($reflectionProperty)) {
            $this->checkColumnAttributeIsAbsent($reflectionProperty);
            return $this->buildManagedColumn($reflectionProperty, $columnName, $nullable, $isInitializationVector);
        }
        $columnAttribute = ($reflectionProperty->getAttributes(Column::class)[0] ?? null)?->newInstance();
        return $this->buildDeclaredColumn($reflectionProperty, $columnName, $nullable, $columnAttribute);
    }

    private function isManagedByFramework(\ReflectionProperty $reflectionProperty): bool
    {
        return $this->isPrimaryKey($reflectionProperty) ||
                $this->isEncrypted($reflectionProperty) ||
                $this->isEntityReference($reflectionProperty) ||
                $this->isDocumentReference($reflectionProperty);
    }

    private function checkColumnAttributeIsAbsent(\ReflectionProperty $reflectionProperty): void
    {
        if (empty($reflectionProperty->getAttributes(Column::class)) === false) {
            throw new SchemaException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' is stored in a column defined by the framework and cannot declare #[' . Column::class . ']');
        }
    }

    private function buildManagedColumn(\ReflectionProperty $reflectionProperty, string $columnName, bool $nullable, bool $isInitializationVector): ColumnDefinition
    {
        return match (true) {
            $this->isPrimaryKey($reflectionProperty) => new ColumnDefinition($columnName, ColumnType::integer, autoIncrement: true, unsigned: true),
            $isInitializationVector => new ColumnDefinition($columnName, ColumnType::binary, true, length: $this->config->initializationVectorBytes),
            $this->isEncrypted($reflectionProperty) => new ColumnDefinition($columnName, ColumnType::text, $nullable),
            $this->isEntityReference($reflectionProperty) => new ColumnDefinition($columnName, ColumnType::integer, $nullable, unsigned: true),
            default => new ColumnDefinition($columnName, ColumnType::string, $nullable, length: $this->config->ormSchemaDefaultStringLength),
        };
    }

    private function buildDeclaredColumn(\ReflectionProperty $reflectionProperty, string $columnName, bool $nullable, ?Column $columnAttribute): ColumnDefinition
    {
        return match ($this->getTypeName($reflectionProperty)) {
            'int' => $this->buildIntegerColumn($reflectionProperty, $columnName, $nullable, $columnAttribute),
            'string' => $this->buildStringColumn($reflectionProperty, $columnName, $nullable, $columnAttribute),
            'float' => $this->buildFloatColumn($reflectionProperty, $columnName, $nullable, $columnAttribute),
            default => $this->buildFixedTypeColumn($reflectionProperty, $columnName, $nullable, $columnAttribute),
        };
    }

    private function buildIntegerColumn(\ReflectionProperty $reflectionProperty, string $columnName, bool $nullable, ?Column $columnAttribute): ColumnDefinition
    {
        $this->checkColumnAttribute($reflectionProperty, $columnAttribute, [ColumnType::integer], false, false, true);
        return new ColumnDefinition($columnName, ColumnType::integer, $nullable, unsigned: $columnAttribute?->unsigned ?? false, hasDefault: $this->hasDefaultValue($reflectionProperty), default: $this->getDefaultValue($reflectionProperty));
    }

    private function buildStringColumn(\ReflectionProperty $reflectionProperty, string $columnName, bool $nullable, ?Column $columnAttribute): ColumnDefinition
    {
        $columnType = $columnAttribute?->type ?? ColumnType::string;
        $this->checkColumnAttribute($reflectionProperty, $columnAttribute, [ColumnType::string, ColumnType::text, ColumnType::blob], $columnType === ColumnType::string, false, false);
        $length = ($columnType === ColumnType::string) ? ($columnAttribute?->length ?? $this->config->ormSchemaDefaultStringLength) : null;
        return new ColumnDefinition($columnName, $columnType, $nullable, length: $length, hasDefault: $this->hasDefaultValue($reflectionProperty), default: $this->getDefaultValue($reflectionProperty));
    }

    private function buildFloatColumn(\ReflectionProperty $reflectionProperty, string $columnName, bool $nullable, ?Column $columnAttribute): ColumnDefinition
    {
        $columnType = $columnAttribute?->type ?? (($columnAttribute?->precision !== null) ? ColumnType::decimal : ColumnType::double);
        $this->checkColumnAttribute($reflectionProperty, $columnAttribute, [ColumnType::double, ColumnType::decimal], false, $columnType === ColumnType::decimal, false);
        if (($columnType === ColumnType::decimal) && ($columnAttribute?->precision === null)) {
            throw new SchemaException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' is stored as decimal and must declare its precision in #[' . Column::class . ']');
        }
        return new ColumnDefinition($columnName, $columnType, $nullable, precision: $columnAttribute?->precision, scale: $columnAttribute?->scale, hasDefault: $this->hasDefaultValue($reflectionProperty), default: $this->getDefaultValue($reflectionProperty));
    }

    private function checkColumnAttribute(\ReflectionProperty $reflectionProperty, ?Column $columnAttribute, array $allowedColumnTypes, bool $allowsLength, bool $allowsPrecision, bool $allowsUnsigned): void
    {
        $propertyReference = PropertyAttributeReader::getPropertyReference($reflectionProperty);
        if (($columnAttribute?->type !== null) && (in_array($columnAttribute->type, $allowedColumnTypes, true) === false)) {
            throw new SchemaException($propertyReference . ' cannot be stored as ' . $columnAttribute->type->name);
        } elseif (($columnAttribute?->length !== null) && ($allowsLength === false)) {
            throw new SchemaException($propertyReference . ' declares a length, which applies only to string columns');
        } elseif ((($columnAttribute?->precision !== null) || ($columnAttribute?->scale !== null)) && ($allowsPrecision === false)) {
            throw new SchemaException($propertyReference . ' declares precision or scale, which apply only to decimal columns');
        } elseif (($columnAttribute?->unsigned === true) && ($allowsUnsigned === false)) {
            throw new SchemaException($propertyReference . ' is declared unsigned, which applies only to integer columns');
        }
    }

    private function buildFixedTypeColumn(\ReflectionProperty $reflectionProperty, string $columnName, bool $nullable, ?Column $columnAttribute): ColumnDefinition
    {
        if ($columnAttribute !== null) {
            throw new SchemaException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' has a type whose column cannot be customized with #[' . Column::class . ']');
        }
        $typeName = $this->getTypeName($reflectionProperty);
        if (enum_exists($typeName)) {
            return $this->buildEnumerationColumn($reflectionProperty, $columnName, $nullable, $typeName);
        }
        return new ColumnDefinition($columnName, $this->getFixedColumnType($reflectionProperty, $typeName), $nullable, hasDefault: $this->hasDefaultValue($reflectionProperty), default: $this->getDefaultValue($reflectionProperty));
    }

    private function getFixedColumnType(\ReflectionProperty $reflectionProperty, string $typeName): ColumnType
    {
        return match (true) {
            $typeName === 'bool' => ColumnType::boolean,
            is_a($typeName, SismaDateTime::class, true) => ColumnType::datetime,
            is_a($typeName, SismaDate::class, true) => ColumnType::date,
            is_a($typeName, SismaTime::class, true) => ColumnType::time,
            is_a($typeName, SismaJson::class, true) => ColumnType::json,
            default => throw new SchemaException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' has the type ' . $typeName . ', which cannot be stored in a column'),
        };
    }

    private function buildEnumerationColumn(\ReflectionProperty $reflectionProperty, string $columnName, bool $nullable, string $enumerationName): ColumnDefinition
    {
        $backingType = (new \ReflectionEnum($enumerationName))->getBackingType()?->getName();
        if ($backingType === null) {
            throw new SchemaException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' must be typed with a backed enum to be stored in a column');
        } elseif ($backingType === 'int') {
            return new ColumnDefinition($columnName, ColumnType::integer, $nullable, hasDefault: $this->hasDefaultValue($reflectionProperty), default: $this->getDefaultValue($reflectionProperty));
        }
        $enumerationValues = array_map(fn(\BackedEnum $case): string => $case->value, $enumerationName::cases());
        return new ColumnDefinition($columnName, ColumnType::enumeration, $nullable, enumerationValues: $enumerationValues, hasDefault: $this->hasDefaultValue($reflectionProperty), default: $this->getDefaultValue($reflectionProperty));
    }

    private function hasDefaultValue(\ReflectionProperty $reflectionProperty): bool
    {
        return $reflectionProperty->hasDefaultValue() && ($reflectionProperty->getDefaultValue() !== null);
    }

    private function getDefaultValue(\ReflectionProperty $reflectionProperty): bool|int|float|string|null
    {
        $defaultValue = $reflectionProperty->hasDefaultValue() ? $reflectionProperty->getDefaultValue() : null;
        return ($defaultValue instanceof \BackedEnum) ? $defaultValue->value : $defaultValue;
    }

    private function buildForeignKey(string $tableName, ColumnDefinition $column, \ReflectionProperty $reflectionProperty): ForeignKeyDefinition
    {
        return new ForeignKeyDefinition(
                'fk_' . $tableName . '_' . $column->name,
                $column->name,
                NotationManager::convertEntityNameToTableName($this->getTypeName($reflectionProperty)),
                NotationManager::convertPropertyNameToColumnName($this->config->defaultPrimaryKeyPropertyName),
                $this->getDeletionAction($reflectionProperty));
    }

    private function getDeletionAction(\ReflectionProperty $reflectionProperty): ForeignKeyAction
    {
        $foreignKeyAttribute = ($reflectionProperty->getAttributes(ForeignKey::class)[0] ?? null)?->newInstance();
        $deletionAction = $foreignKeyAttribute?->onDelete ?? ForeignKeyAction::restrict;
        $this->checkDeletionAction($reflectionProperty, $deletionAction);
        return $deletionAction;
    }

    private function checkDeletionAction(\ReflectionProperty $reflectionProperty, ForeignKeyAction $deletionAction): void
    {
        $propertyReference = PropertyAttributeReader::getPropertyReference($reflectionProperty);
        if (in_array($deletionAction, [ForeignKeyAction::restrict, ForeignKeyAction::cascade, ForeignKeyAction::setNull], true) === false) {
            throw new SchemaException($propertyReference . ' declares the deletion action ' . $deletionAction->name . ', while only restrict, cascade and setNull are supported');
        } elseif (($deletionAction === ForeignKeyAction::setNull) && ($reflectionProperty->getType()->allowsNull() === false)) {
            throw new SchemaException($propertyReference . ' declares the deletion action setNull and must be nullable');
        }
    }

    private function checkForeignKeyAttributeIsAbsent(\ReflectionProperty $reflectionProperty): void
    {
        if (empty($reflectionProperty->getAttributes(ForeignKey::class)) === false) {
            throw new SchemaException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' does not reference an entity and cannot declare #[' . ForeignKey::class . ']');
        }
    }

    private function buildIndexes(string $entityClass, string $tableName, array $columns): array
    {
        $indexes = [];
        foreach ($this->getDeclaredIndexes($entityClass) as $index) {
            $indexes[] = $this->buildIndex($entityClass, $tableName, $columns, $index);
        }
        return $indexes;
    }

    private function getDeclaredIndexes(string $entityClass): array
    {
        $declaredIndexes = [];
        for ($reflectionClass = new \ReflectionClass($entityClass); $reflectionClass !== false; $reflectionClass = $reflectionClass->getParentClass()) {
            foreach ($reflectionClass->getAttributes(Index::class) as $indexAttribute) {
                $declaredIndexes[] = $indexAttribute->newInstance();
            }
        }
        return $declaredIndexes;
    }

    private function buildIndex(string $entityClass, string $tableName, array $columns, Index $index): IndexDefinition
    {
        $indexColumns = [];
        foreach ($index->properties as $propertyName => $direction) {
            $column = $columns[$propertyName] ?? throw new SchemaException($entityClass . ' declares an index on $' . $propertyName . ', which is not a property stored in a column');
            $this->checkColumnIsIndexable($entityClass, $column, $index);
            $indexColumns[$column->name] = $direction;
        }
        return new IndexDefinition($index->name ?? $this->buildIndexName($tableName, array_keys($indexColumns), $index), $indexColumns, $index->unique, $index->text);
    }

    private function checkColumnIsIndexable(string $entityClass, ColumnDefinition $column, Index $index): void
    {
        if ($index->text && (in_array($column->type, [ColumnType::string, ColumnType::text], true) === false)) {
            throw new SchemaException($entityClass . ' declares a text index on the column ' . $column->name . ', which does not contain text');
        } elseif (($index->text === false) && in_array($column->type, [ColumnType::blob, ColumnType::text, ColumnType::json], true)) {
            throw new SchemaException($entityClass . ' declares an index on the column ' . $column->name . ', whose type can be indexed only by a text index');
        }
    }

    private function buildIndexName(string $tableName, array $columnNames, Index $index): string
    {
        $indexKind = match (true) {
            $index->unique => 'unique',
            $index->text => 'text',
            default => 'index',
        };
        return $tableName . '_' . implode('_', $columnNames) . '_' . $indexKind;
    }
}
