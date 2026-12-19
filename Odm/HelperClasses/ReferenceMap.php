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
use SismaFramework\Core\HelperClasses\Locker;
use SismaFramework\Core\HelperClasses\ModuleManager;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\BaseClasses\BaseEmbeddedDocument;
use SismaFramework\Orm\BaseClasses\BaseEntity;

/**
 * @internal
 *
 * @author Valentino de Lapa
 */
class ReferenceMap
{
    private static array $references = [];
    private static bool $modulesScanned = false;

    public static function getDocumentReferences(string $referencedClass, ?Config $customConfig = null, Locker $locker = new Locker()): array
    {
        return self::getReferences($referencedClass, $customConfig ?? Config::getInstance(), $locker)['documents'];
    }

    public static function getEntityReferences(string $referencedClass, ?Config $customConfig = null, Locker $locker = new Locker()): array
    {
        return self::getReferences($referencedClass, $customConfig ?? Config::getInstance(), $locker)['entities'];
    }

    private static function getReferences(string $referencedClass, Config $config, Locker $locker): array
    {
        if (empty(self::$references) && file_exists($config->documentReferenceCachePath)) {
            self::$references = json_decode(file_get_contents($config->documentReferenceCachePath), true) ?? [];
        }
        if (!isset(self::$references[$referencedClass]) && !self::$modulesScanned) {
            self::scanModules($config, $locker);
        }
        return self::$references[$referencedClass] ?? self::buildEmptyReferences();
    }

    private static function buildEmptyReferences(): array
    {
        return ['documents' => [], 'entities' => []];
    }

    private static function scanModules(Config $config, Locker $locker): void
    {
        self::$references = [];
        foreach (ModuleManager::getModuleList($config) as $module) {
            foreach (self::findClasses($config->rootPath . $module . DIRECTORY_SEPARATOR . $config->documentPath, $module . '\\' . $config->documentNamespace) as $documentClass) {
                self::registerDocument($documentClass);
            }
            foreach (self::findClasses($config->rootPath . $module . DIRECTORY_SEPARATOR . $config->entityPath, $module . '\\' . $config->entityNamespace) as $entityClass) {
                self::registerEntity($entityClass);
            }
        }
        self::$modulesScanned = true;
        self::saveCacheFile($config, $locker);
    }

    private static function findClasses(string $directory, string $namespace): array
    {
        if (!is_dir($directory)) {
            return [];
        }
        return array_map(fn(string $fileName): string => $namespace . basename($fileName, '.php'), glob($directory . '*.php'));
    }

    private static function registerDocument(string $documentClass): void
    {
        if (is_subclass_of($documentClass, BaseDocument::class) && (new \ReflectionClass($documentClass))->isInstantiable()) {
            self::$references[$documentClass] ??= self::buildEmptyReferences();
            self::registerFieldReferences($documentClass, $documentClass, '', [$documentClass]);
        }
    }

    private static function registerFieldReferences(string $documentClass, string $containerClass, string $pathPrefix, array $visitedClasses): void
    {
        foreach ((new $containerClass())->getDeclaredFieldTypes() as $field => $fieldType) {
            $elementType = FieldTypeConverter::getElementType($fieldType);
            $path = $pathPrefix . $field;
            if (is_subclass_of($elementType, BaseEmbeddedDocument::class) && !in_array($elementType, $visitedClasses, true)) {
                self::registerFieldReferences($documentClass, $elementType, $path . '.', [...$visitedClasses, $elementType]);
            } elseif (is_subclass_of($elementType, BaseDocument::class) || is_subclass_of($elementType, BaseEntity::class)) {
                self::$references[$elementType] ??= self::buildEmptyReferences();
                self::$references[$elementType]['documents'][$documentClass][] = $path;
            }
        }
    }

    private static function registerEntity(string $entityClass): void
    {
        if (!is_subclass_of($entityClass, BaseEntity::class)) {
            return;
        }
        self::$references[$entityClass] ??= self::buildEmptyReferences();
        foreach (BaseEntity::getFinalClassReflectionProperties($entityClass) as $property) {
            $propertyType = $property->getType();
            if (($propertyType instanceof \ReflectionNamedType) && !$propertyType->isBuiltin() && is_subclass_of($propertyType->getName(), BaseDocument::class)) {
                self::$references[$propertyType->getName()] ??= self::buildEmptyReferences();
                self::$references[$propertyType->getName()]['entities'][$entityClass][] = $property->getName();
            }
        }
    }

    private static function saveCacheFile(Config $config, Locker $locker): void
    {
        if (!is_dir($config->referenceCacheDirectory)) {
            mkdir($config->referenceCacheDirectory, 0777, true);
        }
        file_put_contents($config->documentReferenceCachePath, json_encode(self::$references));
        $locker->lockFolder($config->referenceCacheDirectory);
    }

    public static function clearReferenceMap(): void
    {
        self::$references = [];
        self::$modulesScanned = false;
    }
}
