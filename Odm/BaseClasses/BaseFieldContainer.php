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

use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Odm\HelperClasses\FieldDeclaration;
use SismaFramework\Odm\HelperClasses\FieldDeclarationReader;
use SismaFramework\Odm\HelperClasses\FieldTypeConverter;

/**
 * @author Valentino de Lapa
 */
abstract class BaseFieldContainer
{
    public bool $modified = false;
    private array $data = [];
    private array $removedFields = [];
    private static array $fieldDeclarations = [];
    private static array $propertyReleasers = [];

    public function __construct()
    {
        $this->releaseDeclaredProperties();
        $this->data = $this->addMissingDefaultValues([]);
    }

    public function __wakeup(): void
    {
        $this->releaseDeclaredProperties();
    }

    private function releaseDeclaredProperties(): void
    {
        self::$propertyReleasers[static::class] ??= \Closure::bind(static function (BaseFieldContainer $container, array $propertyNames): void {
            foreach ($propertyNames as $propertyName) {
                unset($container->$propertyName);
            }
        }, null, static::class);
        (self::$propertyReleasers[static::class])($this, array_keys(self::getFieldDeclarations()));
    }

    private static function getFieldDeclarations(): array
    {
        return self::$fieldDeclarations[static::class] ??= FieldDeclarationReader::read(static::class);
    }

    private static function getFieldDeclaration(string $name): ?FieldDeclaration
    {
        return self::getFieldDeclarations()[$name] ?? null;
    }

    private function addMissingDefaultValues(array $data): array
    {
        foreach (self::getFieldDeclarations() as $name => $fieldDeclaration) {
            if ($fieldDeclaration->hasDefaultValue && !array_key_exists($name, $data)) {
                $data[$name] = $this->convertToFieldType($name, $fieldDeclaration->createDefaultValue(), false);
            }
        }
        return $data;
    }

    public function hydrate(array $data): void
    {
        $hydratedData = [];
        foreach ($data as $name => $value) {
            if ($value !== null || $this->isNullableField($name)) {
                $hydratedData[$name] = $this->convertToFieldType($name, $value, false);
            }
        }
        $this->data = $this->addMissingDefaultValues($hydratedData);
        $this->removedFields = [];
        $this->modified = false;
    }

    public function isNullableField(string $name): bool
    {
        return self::getFieldDeclaration($name)?->allowsNull ?? true;
    }

    public function __get(string $name): mixed
    {
        if (isset($this->data[$name])) {
            $this->data[$name] = $this->convertToFieldType($name, $this->data[$name], true);
        } elseif (!$this->isNullableField($name)) {
            throw new FieldTypeException('The field ' . $name . ' of ' . static::class . ' has no value: check it with isset(), give it a default value or declare it nullable');
        }
        return $this->data[$name] ?? null;
    }

    public function __set(string $name, mixed $value): void
    {
        if ($value === null && !$this->isNullableField($name)) {
            throw new FieldTypeException('The field ' . $name . ' of ' . static::class . ' does not accept null');
        }
        $value = $this->convertToFieldType($name, $value, false);
        if (!array_key_exists($name, $this->data) || $this->data[$name] !== $value) {
            $this->modified = true;
        }
        $this->data[$name] = $value;
        unset($this->removedFields[$name]);
    }

    public function setResolvedReference(string $name, mixed $value): void
    {
        $this->data[$name] = $value;
    }

    public function __isset(string $name): bool
    {
        return isset($this->data[$name]);
    }

    public function __unset(string $name): void
    {
        if (array_key_exists($name, $this->data)) {
            $this->modified = true;
            unset($this->data[$name]);
            $this->removedFields[$name] = $name;
        }
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function getRemovedFields(): array
    {
        return array_values($this->removedFields);
    }

    public function clearRemovedFields(): void
    {
        $this->removedFields = [];
    }

    public function isModified(): bool
    {
        return $this->modified || $this->containsModifiedEmbeddedDocument($this->data);
    }

    private function containsModifiedEmbeddedDocument(mixed $value): bool
    {
        if ($value instanceof BaseEmbeddedDocument) {
            return $value->isModified();
        } elseif (is_array($value)) {
            foreach ($value as $item) {
                if ($this->containsModifiedEmbeddedDocument($item)) {
                    return true;
                }
            }
        }
        return false;
    }

    public function clearModifications(): void
    {
        $this->modified = false;
        $this->removedFields = [];
        array_walk_recursive($this->data, function (mixed $value): void {
            if ($value instanceof BaseEmbeddedDocument) {
                $value->clearModifications();
            }
        });
    }

    public function getFieldType(string $name): string|array|null
    {
        return self::getFieldDeclaration($name)?->type;
    }

    public function getDeclaredFieldTypes(): array
    {
        return array_filter(array_map(fn(FieldDeclaration $fieldDeclaration): string|array|null => $fieldDeclaration->type, self::getFieldDeclarations()));
    }

    private function convertToFieldType(string $name, mixed $value, bool $resolveReferences): mixed
    {
        $fieldType = $this->getFieldType($name);
        return $fieldType === null ? $value : FieldTypeConverter::convert($fieldType, $value, $resolveReferences);
    }
}
