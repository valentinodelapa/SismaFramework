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

namespace SismaFramework\Orm\Attributes;

use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Exceptions\SchemaException;

/**
 * @author Valentino de Lapa
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class Index
{

    public array $properties;

    public function __construct(
            array $properties,
            public bool $unique = false,
            public bool $text = false,
            public ?string $name = null)
    {
        if (empty($properties)) {
            throw new SchemaException('An index requires at least one property');
        } elseif ($unique && $text) {
            throw new SchemaException('A text index cannot be unique');
        }
        $this->properties = $this->normalizeProperties($properties);
    }

    private function normalizeProperties(array $properties): array
    {
        $normalizedProperties = [];
        foreach ($properties as $key => $value) {
            if (is_int($key)) {
                $normalizedProperties[$value] = Indexing::asc;
            } elseif ($value instanceof Indexing) {
                $normalizedProperties[$key] = $value;
            } else {
                throw new SchemaException('The direction of the property ' . $key . ' must be an Indexing case');
            }
        }
        return $normalizedProperties;
    }
}
