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
    public static function normalize(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn(mixed $item): mixed => self::normalize($item), $value);
        } elseif ($value instanceof SismaJson) {
            return self::normalize($value->toArray());
        } elseif ($value instanceof BaseEmbeddedDocument) {
            return self::normalize($value->toArray());
        } elseif (self::requiresUnparsing($value)) {
            return Parser::unparseValue($value);
        } else {
            return $value;
        }
    }

    private static function requiresUnparsing(mixed $value): bool
    {
        return $value instanceof BaseEntity ||
                $value instanceof BaseDocument ||
                $value instanceof \UnitEnum ||
                $value instanceof SismaTime;
    }
}
