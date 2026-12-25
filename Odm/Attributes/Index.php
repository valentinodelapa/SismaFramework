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

namespace SismaFramework\Odm\Attributes;

use SismaFramework\Odm\Enumerations\Indexing;
use SismaFramework\Odm\Exceptions\IndexException;

/**
 * @author Valentino de Lapa
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class Index
{
    public array $fields;
    public string $name;

    public function __construct(
        array $fields,
        public bool $unique = false,
        public bool $text = false,
        public bool $sparse = false,
        public ?int $expireAfterSeconds = null,
        ?string $name = null
    ) {
        if (empty($fields)) {
            throw new IndexException('An index requires at least one field');
        }
        $this->fields = $this->normalizeFields($fields);
        $this->name = $name ?? $this->buildDefaultName();
    }

    private function normalizeFields(array $fields): array
    {
        $normalizedFields = [];
        foreach ($fields as $key => $value) {
            if (is_int($key)) {
                $normalizedFields[$value] = Indexing::asc;
            } elseif ($value instanceof Indexing) {
                $normalizedFields[$key] = $value;
            } else {
                throw new IndexException('The direction of the field ' . $key . ' must be an Indexing case');
            }
        }
        return $normalizedFields;
    }

    private function buildDefaultName(): string
    {
        $nameParts = [];
        foreach ($this->fields as $field => $direction) {
            $nameParts[] = $field . '_' . ($this->text ? 'text' : $direction->value);
        }
        return implode('_', $nameParts);
    }
}
