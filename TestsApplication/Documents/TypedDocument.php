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

namespace SismaFramework\TestsApplication\Documents;

use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\Enumerations\Indexing;
use SismaFramework\Odm\HelperClasses\Index;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
class TypedDocument extends BaseDocument
{
    #[\Override]
    public function getCollectionName(): string
    {
        return 'typed_document';
    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
    }

    #[\Override]
    protected function getFieldTypes(): array
    {
        return [
            'type' => SampleType::class,
            'types' => [SampleType::class],
            'publishedOn' => SismaDate::class,
            'publishedAt' => SismaDateTime::class,
            'startTime' => SismaTime::class,
            'metadata' => SismaJson::class,
            'sample' => SampleDocument::class,
            'samples' => [SampleDocument::class],
            'entity' => BaseSample::class,
            'views' => 'int',
            'rating' => 'float',
            'published' => 'bool',
            'code' => 'string',
            'address' => SampleAddress::class,
            'comments' => [SampleComment::class],
        ];
    }

    #[\Override]
    public function getIndexes(): array
    {
        return [
            new Index(['code'], unique: true, sparse: true),
            new Index(['title', 'body'], text: true),
            new Index(['type' => Indexing::asc, 'publishedAt' => Indexing::desc]),
        ];
    }
}
