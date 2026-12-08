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

namespace SismaFramework\Tests\Odm\HelperClasses;

use PHPUnit\Framework\TestCase;
use SismaFramework\Odm\Enumerations\Indexing;
use SismaFramework\Odm\Exceptions\IndexException;
use SismaFramework\Odm\HelperClasses\Index;

/**
 * @author Valentino de Lapa
 */
class IndexTest extends TestCase
{
    public function testFieldsListDefaultsToAscendingDirection(): void
    {
        $index = new Index(['email']);

        $this->assertSame(['email' => Indexing::asc], $index->fields);
        $this->assertSame('email_1', $index->name);
        $this->assertFalse($index->unique);
        $this->assertFalse($index->text);
        $this->assertFalse($index->sparse);
        $this->assertNull($index->expireAfterSeconds);
    }

    public function testCompoundIndexWithDirections(): void
    {
        $index = new Index(['type' => Indexing::asc, 'publishedAt' => Indexing::desc]);

        $this->assertSame(['type' => Indexing::asc, 'publishedAt' => Indexing::desc], $index->fields);
        $this->assertSame('type_1_publishedAt_-1', $index->name);
    }

    public function testTextIndexName(): void
    {
        $this->assertSame('title_text_body_text', (new Index(['title', 'body'], text: true))->name);
    }

    public function testOptionsAndExplicitName(): void
    {
        $index = new Index(['expiresAt'], unique: true, sparse: true, expireAfterSeconds: 3600, name: 'expiration');

        $this->assertTrue($index->unique);
        $this->assertTrue($index->sparse);
        $this->assertSame(3600, $index->expireAfterSeconds);
        $this->assertSame('expiration', $index->name);
    }

    public function testEmptyFieldsThrow(): void
    {
        $this->expectException(IndexException::class);
        new Index([]);
    }

    public function testInvalidDirectionThrows(): void
    {
        $this->expectException(IndexException::class);
        new Index(['email' => 1]);
    }
}
