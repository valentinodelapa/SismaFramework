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

use SismaFramework\Odm\Attributes\ListOf;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\BaseClasses\BaseFieldContainer;
use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Odm\Exceptions\UnsupportedOperationException;
use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\Attributes\Encrypted;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\HelperClasses\PropertyAttributeReader;

/**
 * @internal
 *
 * @author Valentino de Lapa
 */
class FieldDeclarationReader
{
    public static function read(string $containerClass): array
    {
        $fieldDeclarations = [];
        foreach ((new \ReflectionClass($containerClass))->getProperties() as $reflectionProperty) {
            if (self::isField($reflectionProperty)) {
                $fieldDeclarations[$reflectionProperty->getName()] = self::readField($reflectionProperty);
            }
        }
        return $fieldDeclarations;
    }

    private static function isField(\ReflectionProperty $reflectionProperty): bool
    {
        return $reflectionProperty->isStatic() === false &&
                $reflectionProperty->isPrivate() === false &&
                $reflectionProperty->class !== BaseFieldContainer::class &&
                self::hasHooks($reflectionProperty) === false;
    }

    private static function hasHooks(\ReflectionProperty $reflectionProperty): bool
    {
        return PHP_VERSION_ID >= 80400 && $reflectionProperty->hasHooks();
    }

    private static function readField(\ReflectionProperty $reflectionProperty): FieldDeclaration
    {
        PropertyAttributeReader::checkAttributesExist($reflectionProperty);
        self::checkFieldIsWritable($reflectionProperty);
        self::checkFieldIsNotEncrypted($reflectionProperty);
        $fieldType = self::readFieldType($reflectionProperty);
        self::checkReferenceHasNoDefaultValue($reflectionProperty, $fieldType);
        return new FieldDeclaration($reflectionProperty, $fieldType, PropertyAttributeReader::getDefaultValueAttribute($reflectionProperty));
    }

    private static function checkFieldIsWritable(\ReflectionProperty $reflectionProperty): void
    {
        if ($reflectionProperty->isReadOnly()) {
            throw new FieldTypeException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' cannot be readonly, because the fields of a document are written when it is read from the database');
        }
    }

    private static function checkFieldIsNotEncrypted(\ReflectionProperty $reflectionProperty): void
    {
        if ($reflectionProperty->getAttributes(Encrypted::class) !== []) {
            throw new UnsupportedOperationException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' declares #[' . Encrypted::class . '], which is supported only by the entities');
        }
    }

    private static function readFieldType(\ReflectionProperty $reflectionProperty): string|array|null
    {
        $listOfAttribute = $reflectionProperty->getAttributes(ListOf::class)[0] ?? null;
        if ($listOfAttribute !== null) {
            return [self::readListElementType($reflectionProperty, $listOfAttribute->newInstance())];
        }
        $declaredTypeName = self::getDeclaredTypeName($reflectionProperty);
        if ($declaredTypeName !== null && $declaredTypeName !== FieldTypeConverter::ARRAY_TYPE) {
            self::checkTypeIsSupported($reflectionProperty, $declaredTypeName);
        }
        return $declaredTypeName;
    }

    private static function readListElementType(\ReflectionProperty $reflectionProperty, ListOf $listOf): string
    {
        if (self::getDeclaredTypeName($reflectionProperty) !== FieldTypeConverter::ARRAY_TYPE) {
            throw new FieldTypeException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' must declare the type array to use #[' . ListOf::class . ']');
        }
        self::checkTypeIsSupported($reflectionProperty, $listOf->elementType);
        return $listOf->elementType;
    }

    private static function getDeclaredTypeName(\ReflectionProperty $reflectionProperty): ?string
    {
        $declaredType = $reflectionProperty->getType();
        if ($declaredType === null) {
            return null;
        } elseif (($declaredType instanceof \ReflectionNamedType) === false) {
            throw new FieldTypeException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' must declare a single type, ' . $declaredType . ' given');
        }
        return match ($declaredType->getName()) {
            'mixed' => null,
            'self' => $reflectionProperty->class,
            default => $declaredType->getName(),
        };
    }

    private static function checkTypeIsSupported(\ReflectionProperty $reflectionProperty, string $typeName): void
    {
        if (FieldTypeConverter::isSupportedType($typeName) === false) {
            throw new FieldTypeException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' declares the unsupported field type ' . $typeName);
        }
    }

    private static function checkReferenceHasNoDefaultValue(\ReflectionProperty $reflectionProperty, string|array|null $fieldType): void
    {
        if (is_string($fieldType) &&
                (is_subclass_of($fieldType, BaseDocument::class) || is_subclass_of($fieldType, BaseEntity::class)) &&
                $reflectionProperty->getAttributes(DefaultValue::class) !== []) {
            throw new FieldTypeException(PropertyAttributeReader::getPropertyReference($reflectionProperty) . ' is a reference and cannot use #[' . DefaultValue::class . '], because a new instance has no identifier to refer to');
        }
    }
}
