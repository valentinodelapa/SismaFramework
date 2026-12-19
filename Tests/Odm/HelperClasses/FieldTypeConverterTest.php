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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Odm\HelperClasses\DocumentReference;
use SismaFramework\Odm\HelperClasses\FieldTypeConverter;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\TestsApplication\Documents\SampleAddress;
use SismaFramework\TestsApplication\Documents\SampleComment;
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

    public function testScalarTypesAreConvertedFromStrings(): void
    {
        $this->assertSame(42, FieldTypeConverter::convert('int', '42', false));
        $this->assertSame(3.5, FieldTypeConverter::convert('float', '3.5', false));
        $this->assertSame(2.0, FieldTypeConverter::convert('float', 2, false));
        $this->assertTrue(FieldTypeConverter::convert('bool', '1', false));
        $this->assertFalse(FieldTypeConverter::convert('bool', 'off', false));
        $this->assertFalse(FieldTypeConverter::convert('bool', false, false));
        $this->assertSame('15', FieldTypeConverter::convert('string', 15, false));
    }

    public static function invalidScalarProvider(): array
    {
        return [
            'int from text' => ['int', 'abc'],
            'int from decimal' => ['int', '1.5'],
            'float from text' => ['float', 'abc'],
            'bool from text' => ['bool', 'maybe'],
            'int from array' => ['int', [1]],
            'string from object' => ['string', new \stdClass()],
        ];
    }

    #[DataProvider('invalidScalarProvider')]
    public function testInvalidScalarValueThrows(string $type, mixed $value): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert($type, $value, false);
    }

    public function testEmbeddedDocumentIsBuiltFromArray(): void
    {
        $address = FieldTypeConverter::convert(SampleAddress::class, ['city' => 'Roma', 'floor' => '3'], false);

        $this->assertInstanceOf(SampleAddress::class, $address);
        $this->assertSame('Roma', $address->city);
        $this->assertSame(3, $address->floor);
        $this->assertFalse($address->isModified());
    }

    public function testEmbeddedDocumentInstanceIsKept(): void
    {
        $address = new SampleAddress();

        $this->assertSame($address, FieldTypeConverter::convert(SampleAddress::class, $address, false));
    }

    public function testEmbeddedDocumentRequiresAnArray(): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert(SampleAddress::class, 'Roma', false);
    }

    public function testListOfEmbeddedDocumentsIsBuilt(): void
    {
        $comments = FieldTypeConverter::convert([SampleComment::class], [['text' => 'First'], ['text' => 'Second']], false);

        $this->assertContainsOnlyInstancesOf(SampleComment::class, $comments);
        $this->assertSame('Second', $comments[1]->text);
    }

    public function testDocumentReferenceObjectIsKeptAsIdentifier(): void
    {
        $this->assertSame('664f3a2c9b1e8a0012345678', FieldTypeConverter::convert(SampleDocument::class, new DocumentReference('664f3a2c9b1e8a0012345678'), false));
    }

    public function testFieldTypeIsResolvedThroughEmbeddedDocumentsAndListIndexes(): void
    {
        $this->assertSame(SampleDocument::class, FieldTypeConverter::getFieldTypeByPath(TypedDocument::class, 'sample'));
        $this->assertSame([SampleDocument::class], FieldTypeConverter::getFieldTypeByPath(TypedDocument::class, 'samples'));
        $this->assertSame(SampleDocument::class, FieldTypeConverter::getFieldTypeByPath(TypedDocument::class, 'comments.author'));
        $this->assertSame(SampleDocument::class, FieldTypeConverter::getFieldTypeByPath(TypedDocument::class, 'comments.0.author'));
        $this->assertSame('int', FieldTypeConverter::getFieldTypeByPath(TypedDocument::class, 'address.floor'));
    }

    public function testFieldTypeOfUndeclaredPathIsNull(): void
    {
        $this->assertNull(FieldTypeConverter::getFieldTypeByPath(TypedDocument::class, 'notDeclared'));
        $this->assertNull(FieldTypeConverter::getFieldTypeByPath(TypedDocument::class, 'comments.notDeclared'));
        $this->assertNull(FieldTypeConverter::getFieldTypeByPath(TypedDocument::class, 'title.length'));
    }

    public function testIsDocumentReferenceType(): void
    {
        $this->assertTrue(FieldTypeConverter::isDocumentReferenceType(SampleDocument::class));
        $this->assertTrue(FieldTypeConverter::isDocumentReferenceType([SampleDocument::class]));
        $this->assertFalse(FieldTypeConverter::isDocumentReferenceType(BaseSample::class));
        $this->assertFalse(FieldTypeConverter::isDocumentReferenceType(SampleAddress::class));
        $this->assertFalse(FieldTypeConverter::isDocumentReferenceType('string'));
        $this->assertFalse(FieldTypeConverter::isDocumentReferenceType(null));
    }

    public function testUnsupportedTypeThrows(): void
    {
        $this->expectException(FieldTypeException::class);
        FieldTypeConverter::convert(\stdClass::class, 'value', false);
    }
}
