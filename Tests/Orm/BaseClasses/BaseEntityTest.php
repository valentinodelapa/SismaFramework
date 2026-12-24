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

namespace SismaFramework\Tests\Orm\BaseClasses;

use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\Attributes\Encrypted;
use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\Exceptions\InvalidPropertyException;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\HelperClasses\ProcessedEntitiesCollection;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Entities\DependentEntityThree;
use SismaFramework\TestsApplication\Entities\EntityWithEncryptedPropertyOne;
use SismaFramework\TestsApplication\Entities\EntityWithOneCollectionOne;
use SismaFramework\TestsApplication\Entities\ReferencedSample;
use SismaFramework\TestsApplication\Entities\ReflectionCacheSample;
use SismaFramework\TestsApplication\Entities\SimpleEntity;
use SismaFramework\TestsApplication\Enumerations\SampleType;

/**
 * @author Valentino de Lapa
 */
class BaseEntityTest extends TestCase
{

    private Config $configStub;
    private DataMapper $dataMapperMock;
    private ProcessedEntitiesCollection $processedEntitiesCollectionMock;

    #[\Override]
    public function setUp(): void
    {
        $logDirectoryPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('log_', true) . DIRECTORY_SEPARATOR;
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')
                ->willReturnMap([
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['developmentEnvironment', false],
                    ['encryptedPropertyInitializationVectorSuffix', 'InitializationVector'],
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
        $baseAdapterStub = $this->createStub(BaseAdapter::class);
        BaseAdapter::setDefault($baseAdapterStub);
        $this->dataMapperMock = $this->createStub(DataMapper::class);
        $this->processedEntitiesCollectionMock = $this->createStub(ProcessedEntitiesCollection::class);
    }

    public function testUnsetPrimaryKey()
    {
        $baseSample = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSample->id = 1;
        $baseSample->unsetPrimaryKey();
        $this->assertFalse(isset($baseSample->id));
    }

    public function testGetInvalidProperty()
    {
        $this->expectException(InvalidPropertyException::class);
        $baseSample = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSample->inexistentProperty;
    }

    public function testSetInvalidProperty()
    {
        $this->expectException(InvalidPropertyException::class);
        $baseSample = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSample->inexistentProperty = 'value';
    }

    public function testForceForeignKey()
    {
        $referencedSample = new ReferencedSample($this->dataMapperMock);
        $referencedSample->id = 10;
        $this->dataMapperMock->method('findFirst')
                ->willReturn($referencedSample);
        $baseSample = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSample->referencedEntityWithInitialization = 10;
        $this->assertEquals($referencedSample, $baseSample->referencedEntityWithInitialization);
    }

    public function testEntityWithEntityNotConvertedProperty()
    {
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->referencedEntityWithoutInitialization = 1;
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->referencedEntityWithoutInitialization = 1;
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->referencedEntityWithoutInitialization = 2;
        $this->assertTrue($baseSampleOne->modified);

        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleTwo->referencedEntityWithInitialization->id = 1;
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->referencedEntityWithInitialization = 1;
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->referencedEntityWithInitialization = 2;
        $this->assertTrue($baseSampleTwo->modified);

        $baseSampleThree = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->nullableReferencedEntityWithInitialization = 1;
        $this->assertTrue($baseSampleThree->modified);
        $baseSampleThree->modified = false;
        $baseSampleThree->nullableReferencedEntityWithInitialization = 1;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->nullableReferencedEntityWithInitialization = 2;
        $this->assertTrue($baseSampleThree->modified);
    }

    public function testEntityWithEntityConvertedPropertyModifiedOne()
    {
        $referencedSampleOne = new ReferencedSample($this->dataMapperMock);
        $referencedSampleOne->id = 1;
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->referencedEntityWithoutInitialization = $referencedSampleOne;
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->referencedEntityWithoutInitialization = $referencedSampleOne;
        $this->assertFalse($baseSampleOne->modified);
        $referencedSampleTwo = new ReferencedSample($this->dataMapperMock);
        $referencedSampleTwo->id = 2;
        $baseSampleOne->referencedEntityWithoutInitialization = $referencedSampleTwo;
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->referencedEntityWithoutInitialization = new ReferencedSample($this->dataMapperMock);
        $this->assertTrue($baseSampleOne->modified);

        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleTwo->referencedEntityWithInitialization->id = 1;
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->referencedEntityWithInitialization = $baseSampleTwo->referencedEntityWithInitialization;
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->referencedEntityWithInitialization = new ReferencedSample($this->dataMapperMock);
        $this->assertTrue($baseSampleTwo->modified);

        $referencedSampleFour = new ReferencedSample($this->dataMapperMock);
        $referencedSampleFour->id = 1;
        $baseSampleThree = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->nullableReferencedEntityWithInitialization = null;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->nullableReferencedEntityWithInitialization = $referencedSampleFour;
        $this->assertTrue($baseSampleThree->modified);
        $baseSampleThree->modified = false;
        $baseSampleThree->nullableReferencedEntityWithInitialization = $referencedSampleFour;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->nullableReferencedEntityWithInitialization = null;
        $this->assertTrue($baseSampleThree->modified);
    }

    public function testEntityWithBuiltInProperty()
    {
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->stringWithoutInitialization = 'base sample';
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->stringWithoutInitialization = 'base sample';
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->stringWithoutInitialization = 'base sample modified';
        $this->assertTrue($baseSampleOne->modified);

        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleTwo->stringWithInitialization = 'base sample';
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->stringWithInitialization = 'base sample modified';
        $this->assertTrue($baseSampleTwo->modified);

        $baseSampleThree = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleThree->nullableStringWithInitialization = null;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->nullableStringWithInitialization = 'nullable string';
        $this->assertTrue($baseSampleThree->modified);
        $baseSampleThree->modified = false;
        $baseSampleThree->nullableStringWithInitialization = 'nullable string';
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->nullableStringWithInitialization = 'nullable modified string';
        $this->assertTrue($baseSampleThree->modified);
    }

    public function testEntityWithEnumProperty()
    {
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->enumWithoutInitialization = SampleType::one;
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->enumWithoutInitialization = SampleType::one;
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->enumWithoutInitialization = SampleType::two;
        $this->assertTrue($baseSampleOne->modified);

        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->enumWithInitialization = SampleType::one;
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->enumWithInitialization = SampleType::two;
        $this->assertTrue($baseSampleTwo->modified);

        $baseSampleThree = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleThree->enumNullableWithInitialization = null;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->enumNullableWithInitialization = SampleType::one;
        $this->assertTrue($baseSampleThree->modified);
        $baseSampleThree->modified = false;
        $baseSampleThree->enumNullableWithInitialization = SampleType::one;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->enumNullableWithInitialization = SampleType::two;
        $this->assertTrue($baseSampleThree->modified);
    }

    public function testEntityWithSismaDateTimeProperty()
    {
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->datetimeWithoutInitialization = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2020-01-01 00:00:00');
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->datetimeWithoutInitialization = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2020-01-01 00:00:00');
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->datetimeWithoutInitialization = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2020-01-02 00:00:00');
        $this->assertTrue($baseSampleOne->modified);

        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->datetimeWithInitialization = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2020-01-01 00:00:00');
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->datetimeWithInitialization = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2020-01-02 00:00:00');
        $this->assertTrue($baseSampleTwo->modified);

        $baseSampleThree = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleThree->datetimeNullableWithInitialization = null;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->datetimeNullableWithInitialization = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2020-01-01 00:00:00');
        $this->assertTrue($baseSampleThree->modified);
        $baseSampleThree->modified = false;
        $baseSampleThree->datetimeNullableWithInitialization = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2020-01-01 00:00:00');
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->datetimeNullableWithInitialization = SismaDateTime::createFromFormat('Y-m-d H:i:s', '2020-01-02 00:00:00');
        $this->assertTrue($baseSampleThree->modified);
    }

    public function testEntityWithSismaDateProperty()
    {
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->dateWithoutInitialization = new SismaDate('2020-01-01');
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->dateWithoutInitialization = new SismaDate('2020-01-01');
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->dateWithoutInitialization = new SismaDate('2020-01-02');
        $this->assertTrue($baseSampleOne->modified);

        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->dateWithInitialization = new SismaDate('2020-01-01');
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->dateWithInitialization = new SismaDate('2020-01-02');
        $this->assertTrue($baseSampleTwo->modified);

        $baseSampleThree = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleThree->dateNullableWithInitialization = null;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->dateNullableWithInitialization = new SismaDate('2020-01-01');
        $this->assertTrue($baseSampleThree->modified);
        $baseSampleThree->modified = false;
        $baseSampleThree->dateNullableWithInitialization = new SismaDate('2020-01-01');
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->dateNullableWithInitialization = new SismaDate('2020-01-02');
        $this->assertTrue($baseSampleThree->modified);
    }

    public function testEntityWithSismaTimeProperty()
    {
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->timeWithoutInitialization = SismaTime::createFromStandardTimeFormat('10:31:25');
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->timeWithoutInitialization = SismaTime::createFromStandardTimeFormat('10:31:25');
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->timeWithoutInitialization = SismaTime::createFromStandardTimeFormat('10:25:31');
        $this->assertTrue($baseSampleOne->modified);

        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->timeWithInitialization = SismaTime::createFromStandardTimeFormat('10:31:25');
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->timeWithInitialization = SismaTime::createFromStandardTimeFormat('10:25:31');
        $this->assertTrue($baseSampleTwo->modified);

        $baseSampleThree = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleThree->timeNullableWithInitialization = null;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->timeNullableWithInitialization = SismaTime::createFromStandardTimeFormat('10:31:25');
        $this->assertTrue($baseSampleThree->modified);
        $baseSampleThree->modified = false;
        $baseSampleThree->timeNullableWithInitialization = SismaTime::createFromStandardTimeFormat('10:31:25');
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->timeNullableWithInitialization = SismaTime::createFromStandardTimeFormat('10:25:31');
        $this->assertTrue($baseSampleThree->modified);
    }

    public function testEntityWithSismaJsonProperty()
    {
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->jsonWithoutInitialization = new SismaJson(['key' => 'value']);
        $this->assertTrue($baseSampleOne->modified);
        $baseSampleOne->modified = false;
        $baseSampleOne->jsonWithoutInitialization = new SismaJson(['key' => 'value']);
        $this->assertFalse($baseSampleOne->modified);
        $baseSampleOne->jsonWithoutInitialization = $baseSampleOne->jsonWithoutInitialization->with('key', 'other value');
        $this->assertTrue($baseSampleOne->modified);

        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->jsonWithInitialization = SismaJson::fromJson('{"tags":["one","two"],"name":"base sample"}');
        $this->assertFalse($baseSampleTwo->modified);
        $baseSampleTwo->jsonWithInitialization = SismaJson::fromJson('{"name":"base sample","tags":["two","one"]}');
        $this->assertTrue($baseSampleTwo->modified);

        $baseSampleThree = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleThree->jsonNullableWithInitialization = null;
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->jsonNullableWithInitialization = new SismaJson(['key' => 'value']);
        $this->assertTrue($baseSampleThree->modified);
        $baseSampleThree->modified = false;
        $baseSampleThree->jsonNullableWithInitialization = new SismaJson(['key' => 'value']);
        $this->assertFalse($baseSampleThree->modified);
        $baseSampleThree->jsonNullableWithInitialization = null;
        $this->assertTrue($baseSampleThree->modified);
    }

    public function testToArrayGood()
    {
        $dependentEntityThree = new DependentEntityThree($this->dataMapperMock);
        $dependentEntityThree->id = 1;
        $dependentEntityThree->string = 'sample-string';
        $entityWithOneCollectionOne = new EntityWithOneCollectionOne();
        $entityWithOneCollectionOne->id = 2;
        $entityWithOneCollectionOne->string = 'other-sample-string';
        $dependentEntityThree->entityWithOneCollectionOne = $entityWithOneCollectionOne;
        $dependentEntityThree->entityWithOneCollectionTwo = 3;
        $entityToArray = $dependentEntityThree->toArray();
        $this->assertIsArray($entityToArray);
        $this->assertEquals([
            'id' => 1,
            'string' => 'sample-string',
            'entityWithOneCollectionOne' => [
                'id' => 2,
                'string' => 'other-sample-string',
            ],
            'entityWithOneCollectionTwo' => 3,
                ], $entityToArray);
    }

    public function testToArrayWithExceptionOne()
    {
        $this->expectException(InvalidPropertyException::class);
        $dependentEntityThree = new DependentEntityThree($this->dataMapperMock);
        $dependentEntityThree->id = 1;
        $dependentEntityThree->string = 'sample-string';
        $entityWithOneCollectionOne = new EntityWithOneCollectionOne();
        $entityWithOneCollectionOne->id = 2;
        $entityWithOneCollectionOne->string = 'other-sample-string';
        $dependentEntityThree->entityWithOneCollectionOne = $entityWithOneCollectionOne;
        $dependentEntityThree->toArray();
    }

    public function testToArrayWithExceptionTwo()
    {
        $this->expectException(InvalidPropertyException::class);
        $dependentEntityThree = new DependentEntityThree($this->dataMapperMock);
        $dependentEntityThree->id = 1;
        $entityWithOneCollectionOne = new EntityWithOneCollectionOne();
        $entityWithOneCollectionOne->id = 2;
        $entityWithOneCollectionOne->string = 'other-sample-string';
        $dependentEntityThree->entityWithOneCollectionOne = $entityWithOneCollectionOne;
        $dependentEntityThree->entityWithOneCollectionTwo = 3;
        $dependentEntityThree->toArray();
    }

    public function testReflectionMetadataIsCachedPerEntityClass()
    {
        $baseSample = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $reflectionClassFromName = BaseEntity::getReflectionClass(BaseSample::class);
        $reflectionClassFromInstance = BaseEntity::getReflectionClass($baseSample);
        $this->assertSame($reflectionClassFromName, $reflectionClassFromInstance);

        $reflectionPropertyFromName = BaseEntity::getReflectionProperty(BaseSample::class, 'stringWithoutInitialization');
        $reflectionPropertyFromInstance = BaseEntity::getReflectionProperty($baseSample, 'stringWithoutInitialization');
        $this->assertSame($reflectionPropertyFromName, $reflectionPropertyFromInstance);

        $finalProperties = BaseEntity::getFinalClassReflectionProperties($baseSample);
        $this->assertArrayHasKey('stringWithoutInitialization', $finalProperties);
        $this->assertArrayNotHasKey('modified', $finalProperties);
        $this->assertArrayNotHasKey('config', $finalProperties);
        $this->assertSame($reflectionPropertyFromName, $finalProperties['stringWithoutInitialization']);
    }

    public function testPropertyInitializationVectorName()
    {
        $entityWithEncryptedPropertyOne = new EntityWithEncryptedPropertyOne($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $this->assertSame('encryptedPropertyOneInitializationVector', $entityWithEncryptedPropertyOne->getPropertyInitializationVectorName('encryptedPropertyOne'));
        $this->assertTrue($entityWithEncryptedPropertyOne->isInitializationVector('encryptedPropertyOneInitializationVector'));
        $this->assertFalse($entityWithEncryptedPropertyOne->isInitializationVector('initializationVector'));
        $this->assertFalse($entityWithEncryptedPropertyOne->isInitializationVector('encryptedPropertyOne'));
    }

    public function testBuiltinPropertiesDoNotAutoloadTypeNames()
    {
        $autoloadedClassNames = [];
        $autoloader = function (string $className) use (&$autoloadedClassNames) {
            if (str_contains($className, '\\') === false) {
                $autoloadedClassNames[] = $className;
            }
        };
        spl_autoload_register($autoloader, true, true);
        try {
            $simpleEntity = new SimpleEntity($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
            $simpleEntity->id = 1;
            $simpleEntity->string = 'test';
            $simpleEntity->string = 'test-modified';
            $simpleEntity->toArray();
        } finally {
            spl_autoload_unregister($autoloader);
        }
        $this->assertSame([], $autoloadedClassNames);
    }

    public function testReflectionPropertyCachedBeforeFinalClassPropertiesIsReused()
    {
        $reflectionProperty = BaseEntity::getReflectionProperty(ReflectionCacheSample::class, 'text');
        $finalProperties = BaseEntity::getFinalClassReflectionProperties(ReflectionCacheSample::class);
        $this->assertSame($reflectionProperty, $finalProperties['text']);
        $this->assertSame($reflectionProperty, BaseEntity::getReflectionProperty(ReflectionCacheSample::class, 'text'));
    }

    public function testEncryptedAttributeMarksPropertyAsEncrypted(): void
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([
            ['defaultPrimaryKeyPropertyName', 'id'],
            ['encryptedPropertyInitializationVectorSuffix', 'InitializationVector'],
            ['encryptionPassphrase', 'passphrase'],
        ]);
        $configStub->method('__isset')->willReturn(true);
        $entity = new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $configStub) extends BaseEntity {

            protected int $id;
            #[Encrypted]
            protected string $secret;
            protected ?string $secretInitializationVector = null;
            protected string $plain;
        };

        $this->assertTrue($entity->isEncryptedProperty('secret'));
        $this->assertFalse($entity->isEncryptedProperty('plain'));
        $this->assertTrue($entity->isInitializationVector('secretInitializationVector'));
    }

    public function testEncryptedPropertyWithoutInitializationVectorIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('is encrypted but does not declare the property $secretInitializationVector');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[Encrypted]
            protected string $secret;
        };
    }

    public function testUnknownPropertyAttributeIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('declares the attribute #[SismaFramework\\Orm\\Attributes\\Encripted], which does not exist');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[\SismaFramework\Orm\Attributes\Encripted]
            protected string $secret;
            protected ?string $secretInitializationVector = null;
        };
    }

    public function testRemovedSetEncryptedPropertiesMethodIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('setEncryptedProperties() is no longer supported, mark the encrypted properties with #[' . Encrypted::class . ']');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            protected string $secret;

            protected function setEncryptedProperties(): void
            {
                
            }
        };
    }

    public function testDefaultValueWithoutArgumentsCreatesInstanceOfDeclaredType(): void
    {
        $entity = $this->createEntityWithDefaultCreationDate();

        $this->assertInstanceOf(SismaDateTime::class, $entity->createdAt);
        $this->assertEqualsWithDelta(time(), $entity->createdAt->getTimestamp(), 5);
        $this->assertFalse($entity->modified);
    }

    private function createEntityWithDefaultCreationDate(): BaseEntity
    {
        return new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[DefaultValue]
            protected SismaDateTime $createdAt;
        };
    }

    public function testDefaultEntityReceivesDependenciesOfOwner(): void
    {
        $baseSample = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $readDependencies = fn(): array => [$this->dataMapper, $this->processedEntitesCollection, $this->config];

        $this->assertSame([$this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub], $readDependencies->call($baseSample->referencedEntityWithInitialization));
    }

    public function testDefaultValuesAreNotSharedBetweenEntities(): void
    {
        $baseSampleOne = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);
        $baseSampleTwo = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);

        $this->assertEquals($baseSampleOne->jsonWithInitialization, $baseSampleTwo->jsonWithInitialization);
        $this->assertNotSame($baseSampleOne->jsonWithInitialization, $baseSampleTwo->jsonWithInitialization);
        $this->assertNotSame($baseSampleOne->referencedEntityWithInitialization, $baseSampleTwo->referencedEntityWithInitialization);
    }

    public function testDefaultValueWithArgumentIsAssigned(): void
    {
        $baseSample = new BaseSample($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub);

        $this->assertEquals(new SismaDate('2020-01-01'), $baseSample->dateWithInitialization);
        $this->assertEquals(new SismaJson(['name' => 'base sample', 'tags' => ['one', 'two']]), $baseSample->jsonWithInitialization);
    }

    public function testScalarDefaultValueIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('declares a scalar value in #[' . DefaultValue::class . ']');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[DefaultValue('draft')]
            protected string $status;
        };
    }

    public function testEnumDefaultValueIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('is an enum: declare its default value in the property declaration');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[DefaultValue(SampleType::one)]
            protected SampleType $type;
        };
    }

    public function testDefaultValueWithoutArgumentsOnEnumIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('is an enum: declare its default value in the property declaration');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[DefaultValue]
            protected SampleType $type;
        };
    }

    public function testEntityDefaultValueWithArgumentIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('refers to an entity: use #[' . DefaultValue::class . '] without arguments');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[DefaultValue(new ReferencedSample())]
            protected ReferencedSample $referencedSample;
        };
    }

    public function testDefaultValueWithoutArgumentsOnUnionTypeIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('must declare a single class type to use #[' . DefaultValue::class . '] without arguments');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[DefaultValue]
            protected SismaDate|SismaDateTime $moment;
        };
    }

    public function testDefaultValueWithoutArgumentsOnInterfaceIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('declares the type DateTimeInterface, which cannot be instantiated');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[DefaultValue]
            protected \DateTimeInterface $moment;
        };
    }

    public function testDefaultValueWithoutArgumentsOnClassWithRequiredConstructorArgumentsIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('declares the type ReflectionClass, whose constructor requires arguments');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;
            #[DefaultValue]
            protected \ReflectionClass $reflectionClass;
        };
    }

    public function testRemovedSetPropertyDefaultValueMethodIsRejected(): void
    {
        $this->expectException(InvalidPropertyException::class);
        $this->expectExceptionMessage('setPropertyDefaultValue() is no longer supported');
        new class($this->dataMapperMock, $this->processedEntitiesCollectionMock, $this->configStub) extends BaseEntity {

            protected int $id;

            protected function setPropertyDefaultValue(): void
            {
                
            }
        };
    }
}
