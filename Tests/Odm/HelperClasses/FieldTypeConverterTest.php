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
use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Odm\HelperClasses\FieldTypeConverter;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
class FieldTypeConverterTest extends TestCase
{
    public function testNullIsKept(): void
    {
        $this->assertNull(FieldTypeConverter::convert(SampleType::class, null, true));
    }

    public function testEnumerationIsConvertedFromItsValue(): void
    {
        $this->assertSame(SampleType::one, FieldTypeConverter::convert(SampleType::class, 'O', false));
        $this->assertSame(SampleType::two, FieldTypeConverter::convert(SampleType::class, SampleType::two, false));
    }

    public function testInvalidEnumerationValueThrows(): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert(SampleType::class, 'X', false);
    }

    public function testSismaDateIsConvertedFromDateTimeAndString(): void
    {
        $fromDateTime = FieldTypeConverter::convert(SismaDate::class, new SismaDateTime('2024-03-15 10:30:00'), false);
        $fromString = FieldTypeConverter::convert(SismaDate::class, '2024-03-15', false);

        $this->assertInstanceOf(SismaDate::class, $fromDateTime);
        $this->assertSame('2024-03-15 00:00:00', $fromDateTime->format('Y-m-d H:i:s'));
        $this->assertInstanceOf(SismaDate::class, $fromString);
        $this->assertSame('2024-03-15', $fromString->format('Y-m-d'));
    }

    public function testSismaDateTimeIsConvertedFromDateTimeAndString(): void
    {
        $fromDateTime = FieldTypeConverter::convert(SismaDateTime::class, new \DateTimeImmutable('2024-03-15 10:30:00'), false);
        $fromString = FieldTypeConverter::convert(SismaDateTime::class, '2024-03-15 10:30:00', false);

        $this->assertInstanceOf(SismaDateTime::class, $fromDateTime);
        $this->assertSame('2024-03-15 10:30:00', $fromDateTime->format('Y-m-d H:i:s'));
        $this->assertInstanceOf(SismaDateTime::class, $fromString);
        $this->assertSame('2024-03-15 10:30:00', $fromString->format('Y-m-d H:i:s'));
    }

    public function testSismaTimeIsConvertedFromString(): void
    {
        $time = FieldTypeConverter::convert(SismaTime::class, '10:30:15', false);

        $this->assertInstanceOf(SismaTime::class, $time);
        $this->assertSame('10:30:15', $time->formatToStandardTimeFormat());
    }

    public function testSismaJsonIsConvertedFromArrayAndString(): void
    {
        $fromArray = FieldTypeConverter::convert(SismaJson::class, ['a' => 1], false);
        $fromString = FieldTypeConverter::convert(SismaJson::class, '{"a":1}', false);

        $this->assertInstanceOf(SismaJson::class, $fromArray);
        $this->assertSame(['a' => 1], $fromArray->toArray());
        $this->assertSame(['a' => 1], $fromString->toArray());
    }

    public function testInvalidJsonThrows(): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert(SismaJson::class, '{invalid', false);
    }

    public function testDocumentReferenceIsKeptAsIdentifierWhenNotResolved(): void
    {
        $this->assertSame('664f3a2c9b1e8a0012345678', FieldTypeConverter::convert(SampleDocument::class, '664f3a2c9b1e8a0012345678', false));
    }

    public function testDocumentInstanceIsKept(): void
    {
        $document = new SampleDocument();

        $this->assertSame($document, FieldTypeConverter::convert(SampleDocument::class, $document, true));
    }

    public function testEntityReferenceIsKeptAsIntegerIdentifierWhenNotResolved(): void
    {
        $this->assertSame(5, FieldTypeConverter::convert(BaseSample::class, '5', false));
    }

    public function testReferenceOfWrongClassThrows(): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert(SampleDocument::class, new TypedDocument(), false);
    }

    public function testListIsConvertedElementByElement(): void
    {
        $this->assertSame([SampleType::one, SampleType::two], FieldTypeConverter::convert([SampleType::class], ['O', 'T'], false));
    }

    public function testListTypeRequiresAnArrayValue(): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert([SampleType::class], 'O', false);
    }

    public function testListTypeMustContainExactlyOneClassName(): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert([SampleType::class, SismaDate::class], ['O'], false);
    }

    public function testGetElementType(): void
    {
        $this->assertSame(SampleType::class, FieldTypeConverter::getElementType(SampleType::class));
        $this->assertSame(SampleType::class, FieldTypeConverter::getElementType([SampleType::class]));
    }

    public function testUnsupportedTypeThrows(): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert(\stdClass::class, 'value', false);
    }
}
