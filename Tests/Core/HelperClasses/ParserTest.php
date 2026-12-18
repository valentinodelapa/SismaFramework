<?php

/*
 * The MIT License
 *
 * Copyright 2023 Valentino de Lapa.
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

namespace SismaFramework\Tests\Core\HelperClasses;

use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\Exceptions\InvalidArgumentException;
use SismaFramework\Core\HelperClasses\Parser;
use SismaFramework\Odm\BaseClasses\BaseAdapter as BaseOdmAdapter;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\HelperClasses\DocumentMapper;
use SismaFramework\TestsApplication\DocumentModels\SampleDocumentModel;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
class ParserTest extends TestCase
{

    private Config $configStub;
    private DataMapper $dataMapperMock;
    private DocumentMapper $documentMapperMock;

    #[\Override]
    public function setUp(): void
    {
        $logDirectoryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('log_', true) . DIRECTORY_SEPARATOR;
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')
                ->willReturnMap([
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['developmentEnvironment', false],
                    ['documentModelNamespace', 'TestsApplication\\DocumentModels\\'],
                    ['documentNamespace', 'TestsApplication\\Documents\\'],
                    ['entityNamespace', 'TestsApplication\\Entities\\'],
                    ['logDevelopmentMaxRow', 100],
                    ['logDirectoryPath', $logDirectoryPath],
                    ['logPath', $logDirectoryPath . 'log.txt'],
                    ['logProductionMaxRow', 2],
                    ['logVerboseActive', true],
                    ['modelNamespace', 'TestsApplication\\Models\\'],
                    ['ormCache', true],
        ]);
        Config::setInstance($this->configStub);
        $baseAdapterMock = $this->createStub(BaseAdapter::class);
        BaseAdapter::setDefault($baseAdapterMock);
        $baseOdmAdapterMock = $this->createStub(BaseOdmAdapter::class);
        BaseOdmAdapter::setDefault($baseOdmAdapterMock);
        $this->dataMapperMock = $this->createStub(DataMapper::class);
        $this->documentMapperMock = $this->createStub(DocumentMapper::class);
    }

    public function testParseValueWithEmpty()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(true);
        $this->assertNull(Parser::parseValue($reflectionNamedTypeMock, '', true, $this->dataMapperMock));
        $this->assertNull(Parser::parseValue($reflectionNamedTypeMock, null, true, $this->dataMapperMock));
    }

    public function testParseValueWithBuiltinInt()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(true);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn('int');
        $this->assertIsInt(Parser::parseValue($reflectionNamedTypeMock, 1, true, $this->dataMapperMock));
        $this->assertEquals(1, Parser::parseValue($reflectionNamedTypeMock, 1, true, $this->dataMapperMock));
        $this->assertIsInt(Parser::parseValue($reflectionNamedTypeMock, '1', true, $this->dataMapperMock));
        $this->assertEquals(1, Parser::parseValue($reflectionNamedTypeMock, '1', true, $this->dataMapperMock));
        $this->assertIsInt(Parser::parseValue($reflectionNamedTypeMock, '', true, $this->dataMapperMock));
        $this->assertEquals(0, Parser::parseValue($reflectionNamedTypeMock, '', true, $this->dataMapperMock));
    }

    public function testParseValueWithBuiltinString()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(true);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn('string');
        $this->assertIsString(Parser::parseValue($reflectionNamedTypeMock, 'sample string', true, $this->dataMapperMock));
        $this->assertEquals('sample string', Parser::parseValue($reflectionNamedTypeMock, 'sample string', true, $this->dataMapperMock));
        $this->assertIsString(Parser::parseValue($reflectionNamedTypeMock, 1, true, $this->dataMapperMock));
        $this->assertEquals('1', Parser::parseValue($reflectionNamedTypeMock, 1, true, $this->dataMapperMock));
        $this->assertIsString(Parser::parseValue($reflectionNamedTypeMock, '', true, $this->dataMapperMock));
        $this->assertEquals('', Parser::parseValue($reflectionNamedTypeMock, '', true, $this->dataMapperMock));
    }

    public function testParseValueWithBuiltinFloat()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(true);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn('float');
        $this->assertIsFloat(Parser::parseValue($reflectionNamedTypeMock, 1.1, true, $this->dataMapperMock));
        $this->assertEquals(1.1, Parser::parseValue($reflectionNamedTypeMock, 1.1, true, $this->dataMapperMock));
        $this->assertIsFloat(Parser::parseValue($reflectionNamedTypeMock, '1.1', true, $this->dataMapperMock));
        $this->assertEquals(1.1, Parser::parseValue($reflectionNamedTypeMock, '1.1', true, $this->dataMapperMock));
        $this->assertIsFloat(Parser::parseValue($reflectionNamedTypeMock, '', true, $this->dataMapperMock));
        $this->assertEquals(0.0, Parser::parseValue($reflectionNamedTypeMock, '', true, $this->dataMapperMock));
    }

    public function testParseValueWithNativeBooleanAndNullableBool()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(true);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(true);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn('bool');
        $this->assertFalse(Parser::parseValue($reflectionNamedTypeMock, false, true, $this->dataMapperMock));
        $this->assertTrue(Parser::parseValue($reflectionNamedTypeMock, true, true, $this->dataMapperMock));
        $this->assertFalse(Parser::parseValue($reflectionNamedTypeMock, '0', true, $this->dataMapperMock));
        $this->assertNull(Parser::parseValue($reflectionNamedTypeMock, null, true, $this->dataMapperMock));
    }

    public function testParseValueWithNativeIntegerAndNullableInt()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(true);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(true);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn('int');
        $this->assertSame(0, Parser::parseValue($reflectionNamedTypeMock, 0, true, $this->dataMapperMock));
        $this->assertSame(1, Parser::parseValue($reflectionNamedTypeMock, 1, true, $this->dataMapperMock));
    }

    public function testParseValueWithEntity()
    {
        $baseSample = new BaseSample($this->dataMapperMock);
        $baseSample->id = 1;
        $this->dataMapperMock->method('initQuery');
        $this->dataMapperMock->method('findFirst')
                ->willReturn($baseSample);
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(BaseSample::class);
        $this->assertInstanceOf(BaseSample::class, Parser::parseValue($reflectionNamedTypeMock, 1, true, $this->dataMapperMock, $this->documentMapperMock, $this->configStub));
        $this->assertInstanceOf(BaseSample::class, Parser::parseValue($reflectionNamedTypeMock, '1', true, $this->dataMapperMock, $this->documentMapperMock, $this->configStub));
        $this->assertIsInt(Parser::parseValue($reflectionNamedTypeMock, 1, false, $this->dataMapperMock, $this->documentMapperMock, $this->configStub));
        $this->assertEquals(1, Parser::parseValue($reflectionNamedTypeMock, 1, false, $this->dataMapperMock, $this->documentMapperMock, $this->configStub));
        $this->assertIsInt(Parser::parseValue($reflectionNamedTypeMock, '1', false, $this->dataMapperMock, $this->documentMapperMock, $this->configStub));
        $this->assertEquals(1, Parser::parseValue($reflectionNamedTypeMock, '1', false, $this->dataMapperMock, $this->documentMapperMock, $this->configStub));
    }

    public function testParseValueWithEnumeration()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(SampleType::class);
        $this->assertInstanceOf(SampleType::class, Parser::parseValue($reflectionNamedTypeMock, 'O', true, $this->dataMapperMock));
    }

    public function testParseValueWithSismaDate()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(SismaDate::class);
        $this->assertInstanceOf(SismaDate::class, Parser::parseValue($reflectionNamedTypeMock, '2000-01-01 00:00:00', true, $this->dataMapperMock));
        $this->assertInstanceOf(SismaDate::class, Parser::parseValue($reflectionNamedTypeMock, '2000-01-01', true, $this->dataMapperMock));
    }

    public function testParseValueWithSismaDateTime()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(SismaDateTime::class);
        $this->assertInstanceOf(SismaDateTime::class, Parser::parseValue($reflectionNamedTypeMock, '2000-01-01 00:00:00', true, $this->dataMapperMock));
        $this->assertInstanceOf(SismaDateTime::class, Parser::parseValue($reflectionNamedTypeMock, '2000-01-01', true, $this->dataMapperMock));
    }

    public function testParseValueWithSismaTime()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(SismaTime::class);
        $this->assertInstanceOf(SismaTime::class, Parser::parseValue($reflectionNamedTypeMock, '1:00:00', true, $this->dataMapperMock));
    }

    public function testParseValueWithSismaJson()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(SismaJson::class);
        $sismaJsonFromString = Parser::parseValue($reflectionNamedTypeMock, '{"key":"value"}', true, $this->dataMapperMock);
        $this->assertInstanceOf(SismaJson::class, $sismaJsonFromString);
        $this->assertEquals(['key' => 'value'], $sismaJsonFromString->toArray());
        $sismaJsonFromArray = Parser::parseValue($reflectionNamedTypeMock, ['key' => 'value'], true, $this->dataMapperMock);
        $this->assertInstanceOf(SismaJson::class, $sismaJsonFromArray);
        $this->assertEquals(['key' => 'value'], $sismaJsonFromArray->toArray());
    }

    public function testParseValueWithInvalidSismaJson()
    {
        $this->expectException(InvalidArgumentException::class);
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(SismaJson::class);
        Parser::parseValue($reflectionNamedTypeMock, '{invalid', true, $this->dataMapperMock);
    }

    public function testParseValueWithJsonNullAndNullableSismaJson()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(true);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(SismaJson::class);
        $this->assertNull(Parser::parseValue($reflectionNamedTypeMock, 'null', true, $this->dataMapperMock));
        $this->assertNull(Parser::parseValue($reflectionNamedTypeMock, ' null ', true, $this->dataMapperMock));
    }

    public function testParseValueWithJsonNullAndNotNullableSismaJson()
    {
        $this->expectException(InvalidArgumentException::class);
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn(SismaJson::class);
        Parser::parseValue($reflectionNamedTypeMock, 'null', true, $this->dataMapperMock);
    }

    public function testParseValueWithArray()
    {
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn('array');
        $this->assertIsArray(Parser::parseValue($reflectionNamedTypeMock, [], true, $this->dataMapperMock));
    }

    public function testParseValueWithException()
    {
        $this->expectException(InvalidArgumentException::class);
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')
                ->willReturn(false);
        $reflectionNamedTypeMock->method('getName')
                ->willReturn('array');
        Parser::parseValue($reflectionNamedTypeMock, '', true, $this->dataMapperMock);
    }

    public function testParseValueWithDocument()
    {
        $document = new SampleDocument();
        $document->hydrate(['_id' => 'abc123', 'title' => 'Test']);
        $this->documentMapperMock->method('findFirst')->willReturn($document);
        $reflectionNamedTypeMock = $this->createStub(\ReflectionNamedType::class);
        $reflectionNamedTypeMock->method('allowsNull')->willReturn(false);
        $reflectionNamedTypeMock->method('isBuiltin')->willReturn(false);
        $reflectionNamedTypeMock->method('getName')->willReturn(SampleDocument::class);
        $result = Parser::parseValue($reflectionNamedTypeMock, 'abc123', true, $this->dataMapperMock, $this->documentMapperMock, $this->configStub);
        $this->assertInstanceOf(BaseDocument::class, $result);
        $this->assertInstanceOf(SampleDocument::class, $result);
    }

    public function testParseDocument()
    {
        $document = new SampleDocument();
        $document->hydrate(['_id' => 'doc-1', 'title' => 'Direct']);
        $this->documentMapperMock->method('findFirst')->willReturn($document);
        $result = Parser::parseDocument(SampleDocument::class, 'doc-1', $this->documentMapperMock, $this->configStub);
        $this->assertInstanceOf(SampleDocument::class, $result);
        $this->assertEquals('doc-1', $result->_id);
    }

    public function testParseDocumentThrowsWhenNotFound()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->documentMapperMock->method('findFirst')->willReturn(null);
        Parser::parseDocument(SampleDocument::class, 'missing', $this->documentMapperMock, $this->configStub);
    }

    public function testParseEnumerationWithException()
    {
        $this->expectException(InvalidArgumentException::class);
        Parser::parseEnumeration(SampleType::class, 'F', true, $this->dataMapperMock);
    }

    public function testUnparseValue()
    {
        $baseSample = new BaseSample($this->dataMapperMock);
        $baseSample->id = 1;
        $sampleDocument = new SampleDocument();
        $sampleDocument->hydrate(['_id' => 'doc-1', 'title' => 'Direct']);
        $sampleType = SampleType::one;
        $sismaDate = new SismaDate();
        $sismaDateTime = new SismaDateTime();
        $sismaTime = SismaTime::createFromStandardTimeFormat('1:00:00');
        $sismaJson = new SismaJson(['key' => 'value']);
        $array = [
            'baseSample' => $baseSample,
            'sampleDocument' => $sampleDocument,
            'sampleType' => $sampleType,
            'sismaDate' => $sismaDate,
            'sismaDateTime' => $sismaDateTime,
            'sismaTime' => $sismaTime,
            'sismaJson' => $sismaJson,
        ];
        Parser::unparseValues($array);
        $this->assertEquals(1, $array['baseSample']);
        $this->assertEquals('doc-1', $array['sampleDocument']);
        $this->assertEquals($sampleType->value, $array['sampleType']);
        $this->assertEquals($sismaDate->format('Y-m-d'), $array['sismaDate']);
        $this->assertEquals($sismaDateTime->format('Y-m-d H:i:s'), $array['sismaDateTime']);
        $this->assertEquals($sismaTime->formatToStandardTimeFormat(), $array['sismaTime']);
        $this->assertEquals('{"key":"value"}', $array['sismaJson']);
    }
}
