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

namespace SismaFramework\TestsApplication\Entities;

use SismaFramework\Orm\Attributes\Column;
use SismaFramework\Orm\Attributes\Index;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\Enumerations\ColumnType;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\TestsApplication\Enumerations\SamplePriority;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
#[Index(['title'], unique: true)]
#[Index(['sampleType' => Indexing::asc, 'publishedAt' => Indexing::desc])]
#[Index(['summary', 'body'], text: true)]
#[Index(['referencedSample', 'priority'], name: 'indexed_sample_reference')]
class IndexedSample extends BaseEntity
{

    protected int $id;
    #[Column(length: 100)]
    protected string $title;
    protected string $summary = "It's a \\sample";
    #[Column(type: ColumnType::text)]
    protected ?string $body = null;
    #[Column(precision: 10, scale: 2)]
    protected float $price = 9.99;
    protected float $rating = 0.0;
    #[Column(unsigned: true)]
    protected int $views = 0;
    protected bool $published = false;
    protected SampleType $sampleType = SampleType::one;
    protected SamplePriority $priority = SamplePriority::low;
    protected ?SismaDateTime $publishedAt = null;
    protected ?ReferencedSample $referencedSample = null;
}
