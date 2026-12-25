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

namespace SismaFramework\Tests\Orm\Attributes;

use PHPUnit\Framework\TestCase;
use SismaFramework\Orm\Attributes\Index;
use SismaFramework\Orm\Enumerations\Indexing;
use SismaFramework\Orm\Exceptions\SchemaException;

/**
 * @author Valentino de Lapa
 */
class IndexTest extends TestCase
{

    public function testPropertiesListDefaultsToAscendingDirection(): void
    {
        $index = new Index(['title']);

        $this->assertSame(['title' => Indexing::asc], $index->properties);
        $this->assertFalse($index->unique);
        $this->assertFalse($index->text);
        $this->assertNull($index->name);
    }

    public function testPropertiesKeepDeclaredDirections(): void
    {
        $index = new Index(['sampleType' => Indexing::asc, 'publishedAt' => Indexing::desc], unique: true, name: 'custom');

        $this->assertSame(['sampleType' => Indexing::asc, 'publishedAt' => Indexing::desc], $index->properties);
        $this->assertTrue($index->unique);
        $this->assertSame('custom', $index->name);
    }

    public function testIndexWithoutPropertiesIsRejected(): void
    {
        $this->expectException(SchemaException::class);
        new Index([]);
    }

    public function testDirectionMustBeIndexingCase(): void
    {
        $this->expectException(SchemaException::class);
        new Index(['title' => 'DESC']);
    }

    public function testTextIndexCannotBeUnique(): void
    {
        $this->expectException(SchemaException::class);
        new Index(['title'], unique: true, text: true);
    }
}
