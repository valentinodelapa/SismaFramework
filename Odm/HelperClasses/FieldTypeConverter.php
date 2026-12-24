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
use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\CustomTypes\SismaTime;

/**
 * @internal
 *
 * @author Valentino de Lapa
 */
class FieldTypeConverter
{
    public const string ARRAY_TYPE = 'array';
    private const array SCALAR_TYPES = ['int', 'float', 'bool', 'string'];
    private const array CUSTOM_TYPES = [SismaDate::class, SismaDateTime::class, SismaTime::class, SismaJson::class];
    private const array SUPPORTED_BASE_TYPES = [BaseEmbeddedDocument::class, BaseDocument::class, BaseEntity::class, \BackedEnum::class];

    public static function isSupportedType(string $type): bool
    {
        return in_array($type, self::SCALAR_TYPES, true) ||
                in_array($type, self::CUSTOM_TYPES, true) ||
                array_filter(self::SUPPORTED_BASE_TYPES, fn(string $baseType): bool => is_subclass_of($type, $baseType)) !== [];
    }

    public static function convert(string|array $type, mixed $value, bool $resolveReferences): mixed
    {
        if ($value === null) {
            return null;
        } elseif (is_array($type)) {
            return self::convertList(self::getElementType($type), $value, $resolveReferences);
        } else {
            return self::convertSingleValue($type, $value, $resolveReferences);
        }
    }

    public static function getFieldTypeByPath(string $containerClass, string $path): string|array|null
    {
        $currentContainerClass = $containerClass;
        $fieldType = null;
        foreach (explode('.', $path) as $segment) {
            if (ctype_digit($segment)) {
                continue;
            } elseif ($currentContainerClass === null) {
                return null;
            }
            $fieldType = (new $currentContainerClass())->getFieldType($segment);
            if ($fieldType === null) {
                return null;
            }
            $currentContainerClass = self::getEmbeddedDocumentClass($fieldType);
        }
        return $fieldType;
    }

    private static function getEmbeddedDocumentClass(string|array $fieldType): ?string
    {
        $elementType = self::getElementType($fieldType);
        return is_subclass_of($elementType, BaseEmbeddedDocument::class) ? $elementType : null;
    }

    public static function isDocumentReferenceType(string|array|null $fieldType): bool
    {
        return ($fieldType !== null) && is_subclass_of(self::getElementType($fieldType), BaseDocument::class);
    }

    public static function getElementType(string|array $type): string
    {
        if (is_string($type)) {
            return $type;
        } elseif ((count($type) === 1) && isset($type[0]) && is_string($type[0])) {
            return $type[0];
        } else {
            throw new FieldTypeException('A list field type must contain exactly one class name');
        }
    }

    private static function convertList(string $elementType, mixed $value, bool $resolveReferences): array
    {
        if (!is_array($value)) {
            throw new FieldTypeException('A list of ' . $elementType . ' was expected');
        }
        return array_map(fn(mixed $item): mixed => self::convert($elementType, $item, $resolveReferences), $value);
    }

    private static function convertSingleValue(string $type, mixed $value, bool $resolveReferences): mixed
    {
        if (in_array($type, self::SCALAR_TYPES, true)) {
            return self::convertScalar($type, $value);
        } elseif ($type === self::ARRAY_TYPE) {
            return self::convertArray($value);
        } elseif ($value instanceof $type) {
            return $value;
        } elseif (is_subclass_of($type, BaseEmbeddedDocument::class)) {
            return self::convertEmbeddedDocument($type, $value);
        } elseif (is_subclass_of($type, BaseDocument::class)) {
            return $resolveReferences ? Parser::parseDocument($type, self::convertReferenceId($type, $value)) : self::convertReferenceId($type, $value);
        } elseif (is_subclass_of($type, BaseEntity::class)) {
            return $resolveReferences ? Parser::parseEntity($type, (int) self::convertReferenceId($type, $value)) : (int) self::convertReferenceId($type, $value);
        } elseif (is_subclass_of($type, \BackedEnum::class)) {
            return self::convertEnumeration($type, $value);
        } elseif (is_a($type, SismaDate::class, true)) {
            return new SismaDate(self::convertDateString($type, $value, 'Y-m-d'));
        } elseif (is_a($type, SismaDateTime::class, true)) {
            return $value instanceof \DateTimeInterface ? SismaDateTime::createFromInterface($value) : new SismaDateTime(self::convertDateString($type, $value, 'Y-m-d H:i:s'));
        } elseif (is_a($type, SismaTime::class, true)) {
            return SismaTime::createFromStandardTimeFormat(self::convertDateString($type, $value, 'H:i:s'));
        } elseif (is_a($type, SismaJson::class, true)) {
            return self::convertJson($value);
        } else {
            throw new FieldTypeException('Unsupported field type: ' . $type);
        }
    }

    private static function convertArray(mixed $value): array
    {
        if (!is_array($value)) {
            throw new FieldTypeException('Invalid value for ' . self::ARRAY_TYPE);
        }
        return $value;
    }

    private static function convertScalar(string $type, mixed $value): int|float|bool|string
    {
        $convertedValue = is_array($value) || is_object($value) ? null : match ($type) {
            'int' => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
            'float' => filter_var($value, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE),
            'bool' => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
            'string' => (string) $value,
        };
        if ($convertedValue === null) {
            throw new FieldTypeException('Invalid value for ' . $type);
        }
        return $convertedValue;
    }

    private static function convertEmbeddedDocument(string $type, mixed $value): BaseEmbeddedDocument
    {
        if (!is_array($value)) {
            throw new FieldTypeException('Invalid value for ' . $type);
        }
        $embeddedDocument = new $type();
        $embeddedDocument->hydrate($value);
        return $embeddedDocument;
    }

    private static function convertReferenceId(string $type, mixed $value): string
    {
        if (is_string($value) || is_int($value)) {
            return (string) $value;
        } elseif ($value instanceof DocumentReference) {
            return $value->id;
        } elseif ($value instanceof BaseDocument || $value instanceof BaseEntity) {
            throw new FieldTypeException('An instance of ' . $type . ' was expected, ' . get_class($value) . ' given');
        } else {
            throw new FieldTypeException('Invalid reference to ' . $type);
        }
    }

    private static function convertEnumeration(string $type, mixed $value): \BackedEnum
    {
        if ((is_string($value) || is_int($value)) && ($enumeration = $type::tryFrom($value)) !== null) {
            return $enumeration;
        }
        throw new FieldTypeException('Invalid value for ' . $type);
    }

    private static function convertDateString(string $type, mixed $value, string $format): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format($format);
        } elseif (is_string($value)) {
            return $value;
        } else {
            throw new FieldTypeException('Invalid value for ' . $type);
        }
    }

    private static function convertJson(mixed $value): SismaJson
    {
        if (is_array($value)) {
            return new SismaJson($value);
        } elseif (is_string($value)) {
            try {
                return SismaJson::fromJson($value);
            } catch (\JsonException $e) {
                throw new FieldTypeException('Invalid value for ' . SismaJson::class, 0, $e);
            }
        } else {
            throw new FieldTypeException('Invalid value for ' . SismaJson::class);
        }
    }
}
