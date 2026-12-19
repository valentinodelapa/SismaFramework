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

use SismaFramework\Odm\HelperClasses\FieldTypeConverter;

/**
 * @author Valentino de Lapa
 */
abstract class BaseFieldContainer
{
    public bool $modified = false;
    private array $data = [];
    private array $removedFields = [];
    private static array $fieldTypes = [];

    public function __construct()
    {
        $this->setPropertyDefaultValue();
        $this->modified = false;
    }

    public function hydrate(array $data): void
    {
        foreach ($data as $name => $value) {
            $data[$name] = $this->convertToFieldType($name, $value, false);
        }
        $this->data = $data;
        $this->removedFields = [];
        $this->modified = false;
    }

    public function __get(string $name): mixed
    {
        if (isset($this->data[$name])) {
            $this->data[$name] = $this->convertToFieldType($name, $this->data[$name], true);
        }
        return $this->data[$name] ?? null;
    }

    public function __set(string $name, mixed $value): void
    {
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
        return $this->getDeclaredFieldTypes()[$name] ?? null;
    }

    public function getDeclaredFieldTypes(): array
    {
        return self::$fieldTypes[static::class] ??= $this->getFieldTypes();
    }

    private function convertToFieldType(string $name, mixed $value, bool $resolveReferences): mixed
    {
        $fieldType = $this->getFieldType($name);
        return $fieldType === null ? $value : FieldTypeConverter::convert($fieldType, $value, $resolveReferences);
    }

    protected function getFieldTypes(): array
    {
        return [];
    }

    abstract protected function setPropertyDefaultValue(): void;
}
