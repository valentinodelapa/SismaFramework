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

namespace SismaFramework\Orm\HelperClasses;

use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\Exceptions\InvalidPropertyException;

/**
 * @internal
 *
 * @author Valentino de Lapa
 */
class PropertyAttributeReader
{
    public static function checkAttributesExist(\ReflectionProperty $reflectionProperty): void
    {
        foreach ($reflectionProperty->getAttributes() as $attribute) {
            if (class_exists($attribute->getName()) === false) {
                throw new InvalidPropertyException(self::getPropertyReference($reflectionProperty) . ' declares the attribute #[' . $attribute->getName() . '], which does not exist');
            }
        }
    }

    public static function getPropertyReference(\ReflectionProperty $reflectionProperty): string
    {
        return $reflectionProperty->class . '::$' . $reflectionProperty->getName();
    }

    public static function getDefaultValueAttribute(\ReflectionProperty $reflectionProperty): ?\ReflectionAttribute
    {
        $defaultValueAttribute = $reflectionProperty->getAttributes(DefaultValue::class)[0] ?? null;
        if ($defaultValueAttribute !== null) {
            self::checkDefaultValueIsApplicable($reflectionProperty, $defaultValueAttribute);
        }
        return $defaultValueAttribute;
    }

    public static function getDeclaredClassName(\ReflectionProperty $reflectionProperty): ?string
    {
        $declaredType = $reflectionProperty->getType();
        return ($declaredType instanceof \ReflectionNamedType && $declaredType->isBuiltin() === false) ? $declaredType->getName() : null;
    }

    private static function checkDefaultValueIsApplicable(\ReflectionProperty $reflectionProperty, \ReflectionAttribute $defaultValueAttribute): void
    {
        $propertyReference = self::getPropertyReference($reflectionProperty);
        $defaultValue = self::instantiateDefaultValue($propertyReference, $defaultValueAttribute);
        $declaredClassName = self::getDeclaredClassName($reflectionProperty);
        if ($defaultValue->value instanceof \UnitEnum || ($declaredClassName !== null && enum_exists($declaredClassName))) {
            throw new InvalidPropertyException($propertyReference . ' is an enum: declare its default value in the property declaration instead of #[' . DefaultValue::class . ']');
        } elseif ($defaultValue->createsNewInstanceOfDeclaredType()) {
            self::checkDeclaredTypeIsInstantiable($propertyReference, $declaredClassName);
        } elseif ($declaredClassName !== null && is_a($declaredClassName, BaseEntity::class, true)) {
            throw new InvalidPropertyException($propertyReference . ' refers to an entity: use #[' . DefaultValue::class . '] without arguments, so that the entity receives the dependencies of ' . $reflectionProperty->class);
        }
    }

    private static function instantiateDefaultValue(string $propertyReference, \ReflectionAttribute $defaultValueAttribute): DefaultValue
    {
        try {
            return $defaultValueAttribute->newInstance();
        } catch (\TypeError) {
            throw new InvalidPropertyException($propertyReference . ' declares a scalar value in #[' . DefaultValue::class . ']: declare it in the property declaration');
        }
    }

    private static function checkDeclaredTypeIsInstantiable(string $propertyReference, ?string $declaredClassName): void
    {
        if ($declaredClassName === null) {
            throw new InvalidPropertyException($propertyReference . ' must declare a single class type to use #[' . DefaultValue::class . '] without arguments; declare scalar defaults in the property declaration');
        }
        $declaredClass = new \ReflectionClass($declaredClassName);
        if ($declaredClass->isInstantiable() === false) {
            throw new InvalidPropertyException($propertyReference . ' declares the type ' . $declaredClassName . ', which cannot be instantiated by #[' . DefaultValue::class . '] without arguments');
        } elseif (is_a($declaredClassName, BaseEntity::class, true) === false && ($declaredClass->getConstructor()?->getNumberOfRequiredParameters() ?? 0) > 0) {
            throw new InvalidPropertyException($propertyReference . ' declares the type ' . $declaredClassName . ', whose constructor requires arguments: pass the value to #[' . DefaultValue::class . ']');
        }
    }
}
