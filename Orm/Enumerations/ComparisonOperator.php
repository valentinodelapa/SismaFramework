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

use SismaFramework\Orm\Exceptions\NotSupportedException;

/**
 *
 * @author Valentino de Lapa
 */
enum ComparisonOperator
{

    use \SismaFramework\Orm\Traits\OrmKeyword;

    case against;
    case equal;
    case notEqual;
    case greater;
    case less;
    case greaterOrEqual;
    case lessOrEqual;
    case in;
    case notIn;
    case like;
    case notLike;
    case regex;
    case notRegex;
    case isNull;
    case isNotNull;

    #[\Override]
    public function getAdapterVersion(AdapterType $adapterType): string
    {
        return match ($this) {
            self::against => match ($adapterType) {
                AdapterType::mysql => 'AGAINST',
                AdapterType::sqlite => throw new NotSupportedException('Full-text search is not supported by the SQLite adapter'),
            },
            self::equal => match ($adapterType) {
                AdapterType::mysql => '=',
                AdapterType::sqlite => '=',
            },
            self::notEqual => match ($adapterType) {
                AdapterType::mysql => '<>',
                AdapterType::sqlite => '<>',
            },
            self::greater => match ($adapterType) {
                AdapterType::mysql => '>',
                AdapterType::sqlite => '>',
            },
            self::less => match ($adapterType) {
                AdapterType::mysql => '<',
                AdapterType::sqlite => '<',
            },
            self::greaterOrEqual => match ($adapterType) {
                AdapterType::mysql => '>=',
                AdapterType::sqlite => '>=',
            },
            self::lessOrEqual => match ($adapterType) {
                AdapterType::mysql => '<=',
                AdapterType::sqlite => '<=',
            },
            self::in => match ($adapterType) {
                AdapterType::mysql => 'IN',
                AdapterType::sqlite => 'IN',
            },
            self::notIn => match ($adapterType) {
                AdapterType::mysql => 'NOT IN',
                AdapterType::sqlite => 'NOT IN',
            },
            self::like => match ($adapterType) {
                AdapterType::mysql => 'LIKE',
                AdapterType::sqlite => 'LIKE',
            },
            self::notLike => match ($adapterType) {
                AdapterType::mysql => 'NOT LIKE',
                AdapterType::sqlite => 'NOT LIKE',
            },
            self::regex => match ($adapterType) {
                AdapterType::mysql => 'REGEXP',
                AdapterType::sqlite => 'REGEXP',
            },
            self::notRegex => match ($adapterType) {
                AdapterType::mysql => 'NOT REGEXP',
                AdapterType::sqlite => 'NOT REGEXP',
            },
            self::isNull => match ($adapterType) {
                AdapterType::mysql => 'IS NULL',
                AdapterType::sqlite => 'IS NULL',
            },
            self::isNotNull => match ($adapterType) {
                AdapterType::mysql => 'IS NOT NULL',
                AdapterType::sqlite => 'IS NOT NULL',
            },
        };
    }
}
