<?php

/*
 * Questo file contiene codice derivato dalla libreria SimpleORM
 * (https://github.com/davideairaghi/php) rilasciata sotto licenza Apache License 2.0
 * (fare riferimento alla licenza in third-party-licenses/SimpleOrm/LICENSE).
 *
 * Copyright (c) 2015-present Davide Airaghi.
 *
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
 *
 * MODIFICHE APPORTATE RISPETTO ALLA CLASSE `MODEL` DI SIMPLEORM:
 * - **Passaggio dal pattern Active Record al pattern Data Mapper:** La logica di persistenza è stata separata in una classe `DataMapper`.
 * - **Introduzione di una classe `Entity` per la rappresentazione dei dati:** Sostituisce il ruolo della classe `Model` nella rappresentazione diretta della tabella.
 * - **Gestione delle relazioni tramite proprietà tipizzate:** Le chiavi esterne sono gestite come proprietà che fanno riferimento ad altre `Entity`.
 * - **Implementazione di comportamenti specifici delle `Entity`:** Sono state aggiunte funzionalità non presenti nella concezione originale di `Model`.
 * - **Separazione della logica di costruzione delle query:** Demandata a classi dedicate (come `Query` e `Adapter`).
 */

namespace SismaFramework\Orm\BaseClasses;

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Parser;
use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\Attributes\Encrypted;
use SismaFramework\Orm\Exceptions\InvalidPropertyException;
use SismaFramework\Orm\HelperClasses\Cache;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\HelperClasses\ProcessedEntitiesCollection;
use SismaFramework\Orm\HelperClasses\PropertyAttributeReader;
use SismaFramework\Orm\Interfaces\CustomTypeInterface;

/**
 * @author Valentino de Lapa
 */
abstract class BaseEntity
{

    public bool $modified = false;
    public array $foreignKeys = [];
    protected DataMapper $dataMapper;
    protected Config $config;
    protected ProcessedEntitiesCollection $processedEntitesCollection;
    protected string $primaryKeyPropertyName;
    protected bool $isActiveTransaction = false;
    private static array $reflectionClasses = [];
    private static array $reflectionProperties = [];
    private static array $finalClassReflectionProperties = [];
    private static array $foreignKeyPropertyNames = [];
    private static array $encryptedPropertyNames = [];
    private static array $defaultValueAttributes = [];
    private array $foreignKeyIndexes = [];

    public function __construct(DataMapper $dataMapper = new DataMapper(), ?ProcessedEntitiesCollection $processedEntitesCollection = null, ?Config $config = null)
    {
        $this->dataMapper = $dataMapper;
        $this->config = $config ?? Config::getInstance();
        $this->primaryKeyPropertyName = $this->config->defaultPrimaryKeyPropertyName;
        $this->processedEntitesCollection = $processedEntitesCollection ?? ProcessedEntitiesCollection::getInstance();
        $this->collectEncryptedPropertyNames();
        $this->assignDefaultValues();
        $this->foreignKeys = self::getForeignKeyPropertyNames(static::class);
    }

    public static function getReflectionClass(string|BaseEntity $entityOrClass): \ReflectionClass
    {
        $className = is_string($entityOrClass) ? $entityOrClass : $entityOrClass::class;
        return self::$reflectionClasses[$className] ??= new \ReflectionClass($className);
    }

    public static function getReflectionProperty(string|BaseEntity $entityOrClass, string $propertyName): \ReflectionProperty
    {
        $className = is_string($entityOrClass) ? $entityOrClass : $entityOrClass::class;
        return self::$reflectionProperties[$className][$propertyName] ??= self::getReflectionClass($className)->getProperty($propertyName);
    }

    public static function getFinalClassReflectionProperties(string|BaseEntity $entityOrClass): array
    {
        $className = is_string($entityOrClass) ? $entityOrClass : $entityOrClass::class;
        if (isset(self::$finalClassReflectionProperties[$className]) === false) {
            self::$finalClassReflectionProperties[$className] = [];
            foreach (self::getReflectionClass($className)->getProperties() as $reflectionProperty) {
                $reflectionProperty = self::$reflectionProperties[$className][$reflectionProperty->getName()] ??= $reflectionProperty;
                if (self::checkFinalClassReflectionProperty($reflectionProperty)) {
                    self::$finalClassReflectionProperties[$className][$reflectionProperty->getName()] = $reflectionProperty;
                }
            }
        }
        return self::$finalClassReflectionProperties[$className];
    }

    private static function getForeignKeyPropertyNames(string $className): array
    {
        if (isset(self::$foreignKeyPropertyNames[$className]) === false) {
            self::$foreignKeyPropertyNames[$className] = [];
            foreach (self::getFinalClassReflectionProperties($className) as $reflectionProperty) {
                if (($reflectionProperty->class === $className) && ($reflectionProperty->getType()->isBuiltin() === false) && is_subclass_of($reflectionProperty->getType()->getName(), BaseEntity::class)) {
                    self::$foreignKeyPropertyNames[$className][] = $reflectionProperty->getName();
                }
            }
        }
        return self::$foreignKeyPropertyNames[$className];
    }

    public function unsetPrimaryKey(): void
    {
        unset($this->{$this->primaryKeyPropertyName});
    }

    public function __get($name)
    {
        if (property_exists($this, $name) && $this->checkFinalClassProperty($name)) {
            $this->forceForeignKeyPropertySet($name);
            return $this->$name;
        } else {
            throw new InvalidPropertyException($name);
        }
    }

    protected function checkFinalClassProperty(string $propertyName): bool
    {
        $reflectionProperty = self::getReflectionProperty($this, $propertyName);
        return self::checkFinalClassReflectionProperty($reflectionProperty);
    }

    public static function checkFinalClassReflectionProperty(\ReflectionProperty $reflectionProperty): bool
    {
        return $reflectionProperty->getDeclaringClass()->isAbstract() === false;
    }

    protected function forceForeignKeyPropertySet(string $propertyName): void
    {
        if ((isset($this->$propertyName) === false) && isset($this->foreignKeyIndexes[$propertyName])) {
            $reflectionProperty = self::getReflectionProperty($this, $propertyName);
            $reflectionTypeName = $reflectionProperty->getType()->getName();
            if (($reflectionProperty->getType()->isBuiltin() === false) && is_subclass_of($reflectionTypeName, BaseEntity::class)) {
                $this->$propertyName = Parser::parseEntity($reflectionTypeName, $this->foreignKeyIndexes[$propertyName], $this->dataMapper);
                unset($this->foreignKeyIndexes[$propertyName]);
            }
        }
    }

    public function setPrimaryKeyAfterSave(int $value): void
    {
        $this->{$this->primaryKeyPropertyName} = $value;
    }

    public function __set($name, $value)
    {
        if (property_exists($this, $name) && $this->checkFinalClassProperty($name)) {
            $this->switchSettingType($name, $value);
        } else {
            throw new InvalidPropertyException($name);
        }
    }

    protected function switchSettingType(string $name, mixed $value): void
    {
        $reflectionProperty = self::getReflectionProperty($this, $name);
        if (($reflectionProperty->getType()->isBuiltin() === false) && is_subclass_of($reflectionProperty->getType()->getName(), BaseEntity::class)) {
            if (is_int($value)) {
                if (Cache::checkEntityPresenceInCache($reflectionProperty->getType()->getName(), $value)) {
                    $cachedEntity = Cache::getEntityById($reflectionProperty->getType()->getName(), $value);
                    $this->setEntityProperty($name, $cachedEntity);
                } else {
                    $this->trackForeignKeyPropertyWithIndexNotConvertedChanges($name, $value);
                    $this->foreignKeyIndexes[$name] = $value;
                    unset($this->$name);
                }
            } elseif (($value instanceof BaseEntity)) {
                $this->setEntityProperty($name, $value);
            } elseif ($value === null) {
                $this->trackForeignKeyPropertyWithNullValueChanges($name);
                $this->$name = $value;
                unset($this->foreignKeyIndexes[$name]);
            }
        } else {
            $this->trackOtherPropertyChanges($reflectionProperty->getType(), $name, $value);
            $this->$name = $value;
        }
    }

    private function trackForeignKeyPropertyWithIndexNotConvertedChanges(mixed $name, mixed $value): void
    {
        if (((isset($this->foreignKeyIndexes[$name]) && ($this->foreignKeyIndexes[$name] !== $value)) ||
                (!isset($this->foreignKeyIndexes[$name]) && (!isset($this->$name->id) || ($this->$name->id !== $value))))) {
            $this->processedEntitesCollection->remove($this);
            $this->modified = true;
        }
    }

    private function setEntityProperty(string $name, BaseEntity $value): void
    {
        $this->trackForeignKeyPropertyWithIndexConvertedChanges($name, $value);
        $this->$name = $value;
        unset($this->foreignKeyIndexes[$name]);
    }

    private function trackForeignKeyPropertyWithIndexConvertedChanges(string $name, mixed $value): void
    {
        if (((isset($this->foreignKeyIndexes[$name]) && (!isset($value->id) || ($this->foreignKeyIndexes[$name] !== $value->id)) ||
                (!isset($this->foreignKeyIndexes[$name]) && (!isset($this->$name->id) || ($this->$name != $value)))))) {
            $this->processedEntitesCollection->remove($this);
            $this->modified = true;
        }
    }

    private function trackForeignKeyPropertyWithNullValueChanges(string $name): void
    {
        if ((isset($this->foreignKeyIndexes[$name]) || isset($this->$name))) {
            $this->processedEntitesCollection->remove($this);
            $this->modified = true;
        }
    }

    private function trackOtherPropertyChanges(\ReflectionNamedType $reflectionNamedType, string $name, mixed $value): void
    {
        if ($this->checkBuiltinOrEnumPropertyChange($reflectionNamedType, $name, $value) ||
                $this->checkCustomTypePropertyChange($reflectionNamedType, $name, $value)) {
            $this->processedEntitesCollection->remove($this);
            $this->modified = true;
        }
    }

    private function checkBuiltinOrEnumPropertyChange(\ReflectionNamedType $reflectionNamedType, string $name, mixed $value): bool
    {
        return (($reflectionNamedType->isBuiltin() || enum_exists($reflectionNamedType->getName())) &&
                ((isset($this->$name) && ($this->$name !== $value)) ||
                ((isset($this->$name) === false) && ($value !== null))));
    }

    private function checkCustomTypePropertyChange(\ReflectionNamedType $reflectionNamedType, string $name, mixed $value): bool
    {
        return (($reflectionNamedType->isBuiltin() === false) &&
                is_a($reflectionNamedType->getName(), CustomTypeInterface::class, true) &&
                ((isset($this->$name) && ((is_a($value, $reflectionNamedType->getName()) && ($this->$name->equals($value) === false)) || ($value === null))) ||
                ((isset($this->$name) === false) && ($value !== null))));
    }

    public function __isset($name)
    {
        if (property_exists($this, $name) && $this->checkFinalClassProperty($name)) {
            $this->forceForeignKeyPropertySet($name);
        }
        return isset($this->$name);
    }

    private function collectEncryptedPropertyNames(): void
    {
        if (isset(self::$encryptedPropertyNames[static::class])) {
            return;
        }
        $reflectionClass = self::getReflectionClass(static::class);
        if ($reflectionClass->hasMethod('setEncryptedProperties')) {
            throw new InvalidPropertyException(static::class . '::setEncryptedProperties() is no longer supported, mark the encrypted properties with #[' . Encrypted::class . ']');
        }
        $encryptedPropertyNames = [];
        foreach ($reflectionClass->getProperties() as $reflectionProperty) {
            PropertyAttributeReader::checkAttributesExist($reflectionProperty);
            if (empty($reflectionProperty->getAttributes(Encrypted::class)) === false) {
                $this->checkInitializationVectorPropertyExists($reflectionClass, $reflectionProperty->getName());
                $encryptedPropertyNames[] = $reflectionProperty->getName();
            }
        }
        self::$encryptedPropertyNames[static::class] = $encryptedPropertyNames;
    }

    private function checkInitializationVectorPropertyExists(\ReflectionClass $reflectionClass, string $propertyName): void
    {
        if ($reflectionClass->hasProperty($this->getPropertyInitializationVectorName($propertyName)) === false) {
            throw new InvalidPropertyException(static::class . '::$' . $propertyName . ' is encrypted but does not declare the property $' . $this->getPropertyInitializationVectorName($propertyName));
        }
    }

    private function getEncryptedPropertyNames(): array
    {
        $this->collectEncryptedPropertyNames();
        return self::$encryptedPropertyNames[static::class];
    }

    public function isEncryptedProperty(string $propertyName): bool
    {
        return (empty($this->config->encryptionPassphrase) === false) && in_array($propertyName, $this->getEncryptedPropertyNames(), true);
    }

    public function isInitializationVector(string $propertyName): bool
    {
        return in_array($propertyName, array_map(fn(string $encryptedPropertyName) => $this->getPropertyInitializationVectorName($encryptedPropertyName), $this->getEncryptedPropertyNames()), true);
    }

    public function getPropertyInitializationVectorName(string $propertyName): string
    {
        return $propertyName . $this->config->encryptedPropertyInitializationVectorSuffix;
    }

    private function assignDefaultValues(): void
    {
        foreach ($this->getDefaultValueAttributes() as $propertyName => $defaultValueAttribute) {
            $reflectionProperty = self::getReflectionProperty(static::class, $propertyName);
            $reflectionProperty->setValue($this, $this->createDefaultValue($reflectionProperty, $defaultValueAttribute->newInstance()));
        }
    }

    private function createDefaultValue(\ReflectionProperty $reflectionProperty, DefaultValue $defaultValue): object
    {
        if ($defaultValue->createsNewInstanceOfDeclaredType() === false) {
            return $defaultValue->value;
        }
        $declaredClassName = PropertyAttributeReader::getDeclaredClassName($reflectionProperty);
        if (is_a($declaredClassName, BaseEntity::class, true)) {
            return new $declaredClassName($this->dataMapper, $this->processedEntitesCollection, $this->config);
        }
        return new $declaredClassName();
    }

    private function getDefaultValueAttributes(): array
    {
        return self::$defaultValueAttributes[static::class] ??= $this->collectDefaultValueAttributes();
    }

    private function collectDefaultValueAttributes(): array
    {
        $reflectionClass = self::getReflectionClass(static::class);
        if ($reflectionClass->hasMethod('setPropertyDefaultValue')) {
            throw new InvalidPropertyException(static::class . '::setPropertyDefaultValue() is no longer supported, declare scalar and enum defaults in the property declaration and object defaults with #[' . DefaultValue::class . ']');
        }
        $defaultValueAttributes = [];
        foreach ($reflectionClass->getProperties() as $reflectionProperty) {
            $defaultValueAttribute = PropertyAttributeReader::getDefaultValueAttribute($reflectionProperty);
            if ($defaultValueAttribute !== null) {
                $defaultValueAttributes[$reflectionProperty->getName()] = $defaultValueAttribute;
            }
        }
        return $defaultValueAttributes;
    }

    public function isPrimaryKey(string $propertyName): bool
    {
        return ($propertyName === $this->primaryKeyPropertyName);
    }

    public function setPrimaryKeyPropertyName(string $propertyName): void
    {
        $this->primaryKeyPropertyName = $propertyName;
    }

    public function getPrimaryKeyPropertyName(): string
    {
        return $this->primaryKeyPropertyName;
    }

    public function getForeignKeyIndexes(): array
    {
        return $this->foreignKeyIndexes;
    }

    public function toArray(): array
    {
        $result = [];
        foreach (self::getFinalClassReflectionProperties($this) as $reflectionProperty) {
            $result[$reflectionProperty->getName()] = $this->parsePropterty($reflectionProperty);
        }
        return $result;
    }

    protected function parsePropterty(\ReflectionProperty $reflectionProperty)
    {
        if (($reflectionProperty->getType()->isBuiltin() === false) && is_subclass_of($reflectionProperty->getType()->getName(), BaseEntity::class)) {
            if (isset($this->foreignKeyIndexes[$reflectionProperty->getName()])) {
                return $this->foreignKeyIndexes[$reflectionProperty->getName()];
            } elseif ($reflectionProperty->isInitialized($this)) {
                return $reflectionProperty->getValue($this)->toArray();
            } else {
                throw new InvalidPropertyException($reflectionProperty->getName());
            }
        } elseif ($reflectionProperty->isInitialized($this)) {
            return Parser::unparseValue($reflectionProperty->getValue($this));
        } else {
            throw new InvalidPropertyException($reflectionProperty->getName());
        }
    }
}
