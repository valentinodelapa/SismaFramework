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

namespace SismaFramework\Orm\Enumerations;

use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Orm\HelperClasses\Filter;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\Orm\CustomTypes\SismaJson;

/**
 *
 * @author Valentino de Lapa
 */
enum FilterType
{

    case noFilter;
    case isString;
    case isMinLimitString;
    case isMaxLimitString;
    case isLimitString;
    case isAlphabeticString;
    case isMinLimitAlphabeticString;
    case isMaxLimitAlphabeticString;
    case isLimitAlphabeticString;
    case isAlphanumericString;
    case isMinLimitAlphanumericString;
    case isMaxLimitAlphanumericString;
    case isLimitAlphanumericString;
    case isStrictAlphanumericString;
    case isMinLimitStrictAlphanumericString;
    case isMaxLimitStrictAlphanumericString;
    case isLimitStrictAlphanumericString;
    case isSecurePassword;
    case isEmail;
    case isNumeric;
    case isInteger;
    case isFloat;
    case isBoolean;
    case isArray;
    case isDate;
    case isDatetime;
    case isTime;
    case isJson;
    case isUploadedFile;
    case isEntity;
    case isDocument;
    case isEnumeration;
    case customFilter;

    public function applyFilter(mixed $value, array $parameters, Filter $filter = new Filter()): bool
    {
        return $filter->{$this->name}($value, ...$parameters);
    }

    public static function fromPhpType(\ReflectionNamedType $reflectionNamedType): self
    {
        return self::fromTypeName($reflectionNamedType->getName());
    }

    public static function fromTypeName(string $typeName): self
    {
        return match (true) {
            $typeName === 'int' => self::isInteger,
            $typeName === 'float' => self::isFloat,
            $typeName === 'string' => self::isString,
            $typeName === 'bool' => self::isBoolean,
            $typeName === 'array' => self::isArray,
            is_subclass_of($typeName, BaseEntity::class) => self::isEntity,
            is_subclass_of($typeName, BaseDocument::class) => self::isDocument,
            enum_exists($typeName) => self::isEnumeration,
            is_a($typeName, SismaDate::class, true) => self::isDate,
            is_a($typeName, SismaDateTime::class, true) => self::isDatetime,
            is_a($typeName, SismaTime::class, true) => self::isTime,
            is_a($typeName, SismaJson::class, true) => self::isJson,
        };
    }
}
