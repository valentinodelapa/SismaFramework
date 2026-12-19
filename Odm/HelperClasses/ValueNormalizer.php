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

use SismaFramework\Core\HelperClasses\Parser;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\BaseClasses\BaseEmbeddedDocument;
use SismaFramework\Odm\BaseClasses\BaseFieldContainer;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\CustomTypes\SismaTime;

/**
 * @internal
 *
 * @author Valentino de Lapa
 */
class ValueNormalizer
{
    public static function normalize(mixed $value, string|array|null $fieldType = null): mixed
    {
        if (FieldTypeConverter::isDocumentReferenceType($fieldType)) {
            return self::normalizeReference($value);
        } elseif (is_array($value)) {
            return array_map(fn(mixed $item): mixed => self::normalize($item), $value);
        } elseif ($value instanceof SismaJson) {
            return self::normalize($value->toArray());
        } elseif ($value instanceof BaseEmbeddedDocument) {
            return self::normalizeFields($value);
        } elseif ($value instanceof BaseDocument) {
            return self::buildReference($value->_id);
        } elseif (self::requiresUnparsing($value)) {
            return Parser::unparseValue($value);
        } else {
            return $value;
        }
    }

    public static function normalizeFields(BaseFieldContainer $container): array
    {
        $normalizedFields = [];
        foreach ($container->toArray() as $name => $value) {
            $normalizedFields[$name] = self::normalize($value, $container->getFieldType($name));
        }
        return $normalizedFields;
    }

    public static function normalizeFieldValues(string $containerClass, array $values): array
    {
        $normalizedValues = [];
        foreach ($values as $path => $value) {
            $normalizedValues[$path] = self::normalize($value, FieldTypeConverter::getFieldTypeByPath($containerClass, (string) $path));
        }
        return $normalizedValues;
    }

    private static function normalizeReference(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => self::normalizeReference($item), $value);
        } elseif ($value instanceof BaseDocument) {
            return self::buildReference($value->_id);
        } elseif (is_string($value) || is_int($value)) {
            return self::buildReference($value);
        } else {
            return self::normalize($value);
        }
    }

    private static function buildReference(mixed $id): ?DocumentReference
    {
        return ($id === null) || ($id === '') ? null : new DocumentReference((string) $id);
    }

    private static function requiresUnparsing(mixed $value): bool
    {
        return $value instanceof BaseEntity ||
                $value instanceof \UnitEnum ||
                $value instanceof SismaTime;
    }
}
