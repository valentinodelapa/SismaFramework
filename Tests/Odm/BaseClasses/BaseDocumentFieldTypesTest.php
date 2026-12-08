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

namespace SismaFramework\Tests\Odm\BaseClasses;

use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Odm\BaseClasses\BaseAdapter;
use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Odm\ResultSets\ResultSetMongodb;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
class BaseDocumentFieldTypesTest extends TestCase
{
    private const string REFERENCED_ID = '664f3a2c9b1e8a0012345678';

    #[\Override]
    public function setUp(): void
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['documentModelNamespace', 'TestsApplication\\DocumentModels\\'],
                    ['documentNamespace', 'TestsApplication\\Documents\\'],
                    ['odmCache', false],
        ]);
        Config::setInstance($configStub);
    }

    public function testHydrateConvertsDeclaredFields(): void
    {
        $document = new TypedDocument();
        $document->hydrate([
            '_id' => 'abc',
            'type' => 'O',
            'types' => ['O', 'T'],
            'publishedOn' => new SismaDateTime('2024-03-15 00:00:00'),
            'publishedAt' => new SismaDateTime('2024-03-15 10:30:00'),
            'startTime' => '10:30:00',
            'metadata' => ['color' => 'red'],
            'free' => 'O',
        ]);

        $this->assertSame(SampleType::one, $document->type);
        $this->assertSame([SampleType::one, SampleType::two], $document->types);
        $this->assertInstanceOf(SismaDate::class, $document->publishedOn);
        $this->assertInstanceOf(SismaDateTime::class, $document->publishedAt);
        $this->assertInstanceOf(SismaTime::class, $document->startTime);
        $this->assertInstanceOf(SismaJson::class, $document->metadata);
        $this->assertSame(['color' => 'red'], $document->metadata->toArray());
        $this->assertSame('O', $document->free);
        $this->assertFalse($document->modified);
    }

    public function testSetConvertsDeclaredFields(): void
    {
        $document = new TypedDocument();
        $document->type = 'T';
        $document->publishedOn = '2024-03-15';

        $this->assertSame(SampleType::two, $document->type);
        $this->assertInstanceOf(SismaDate::class, $document->publishedOn);
        $this->assertTrue($document->modified);
    }

    public function testSetInvalidValueForDeclaredFieldThrows(): void
    {
        $document = new TypedDocument();

        $this->expectException(FieldTypeException::class);
        $document->type = 'X';
    }

    public function testSetSameEnumerationDoesNotMarkAsModified(): void
    {
        $document = new TypedDocument();
        $document->hydrate(['_id' => 'abc', 'type' => 'O']);
        $document->type = SampleType::one;

        $this->assertFalse($document->modified);
    }

    public function testNullIsAllowedForDeclaredFields(): void
    {
        $document = new TypedDocument();
        $document->type = null;

        $this->assertNull($document->type);
    }

    public function testDocumentReferenceIsResolvedLazilyOnlyOnce(): void
    {
        $adapterMock = $this->createMock(BaseAdapter::class);
        $adapterMock->expects($this->once())
                ->method('find')
                ->willReturn(new ResultSetMongodb([['_id' => self::REFERENCED_ID, 'title' => 'Referenced']]));
        BaseAdapter::setDefault($adapterMock);
        $document = new TypedDocument();
        $document->hydrate(['_id' => 'abc', 'sample' => self::REFERENCED_ID]);

        $this->assertSame(self::REFERENCED_ID, $document->toArray()['sample']);
        $sample = $document->sample;
        $this->assertInstanceOf(SampleDocument::class, $sample);
        $this->assertSame('Referenced', $sample->title);
        $this->assertSame($sample, $document->sample);
        $this->assertFalse($document->modified);
    }

    public function testListOfDocumentReferencesIsResolved(): void
    {
        $adapterStub = $this->createStub(BaseAdapter::class);
        $adapterStub->method('find')
                ->willReturnCallback(fn(): ResultSetMongodb => new ResultSetMongodb([['_id' => self::REFERENCED_ID, 'title' => 'Referenced']]));
        BaseAdapter::setDefault($adapterStub);
        $document = new TypedDocument();
        $document->hydrate(['_id' => 'abc', 'samples' => [self::REFERENCED_ID, self::REFERENCED_ID]]);

        $this->assertCount(2, $document->samples);
        $this->assertContainsOnlyInstancesOf(SampleDocument::class, $document->samples);
    }

    public function testAssignedDocumentInstanceIsKept(): void
    {
        $sample = new SampleDocument();
        $sample->hydrate(['_id' => self::REFERENCED_ID]);
        $document = new TypedDocument();
        $document->sample = $sample;

        $this->assertSame($sample, $document->sample);
    }

    public function testGetFieldType(): void
    {
        $document = new TypedDocument();

        $this->assertSame(SampleType::class, $document->getFieldType('type'));
        $this->assertSame([SampleType::class], $document->getFieldType('types'));
        $this->assertNull($document->getFieldType('free'));
        $this->assertNull((new SampleDocument())->getFieldType('type'));
    }

    public function testIndexesAreEmptyByDefault(): void
    {
        $this->assertSame([], (new SampleDocument())->getIndexes());
        $this->assertCount(3, (new TypedDocument())->getIndexes());
    }
}
