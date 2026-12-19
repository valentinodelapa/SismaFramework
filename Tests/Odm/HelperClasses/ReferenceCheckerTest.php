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

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Odm\Enumerations\FilterOperator;
use SismaFramework\Odm\HelperClasses\DocumentMapper;
use SismaFramework\Odm\HelperClasses\DocumentQuery;
use SismaFramework\Odm\HelperClasses\ReferenceChecker;
use SismaFramework\Odm\HelperClasses\ReferenceMap;
use SismaFramework\Orm\Enumerations\AdapterType;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Orm\HelperClasses\Query;
use SismaFramework\Orm\HelperClasses\Query as OrmQuery;
use SismaFramework\TestsApplication\Documents\ReferencedSampleNote;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Entities\EntityWithDocumentReference;
use SismaFramework\TestsApplication\Entities\ReferencedSample;
use SismaFramework\TestsApplication\Entities\SimpleEntity;

/**
 * @author Valentino de Lapa
 */
#[AllowMockObjectsWithoutExpectations]
class ReferenceCheckerTest extends TestCase
{
    private const string DOCUMENT_ID = '664f3a2c9b1e8a0012345678';

    private DocumentMapper $documentMapperMock;
    private DataMapper $dataMapperMock;
    private ReferenceChecker $referenceChecker;

    #[\Override]
    public function setUp(): void
    {
        ReferenceMap::clearReferenceMap();
        $referenceCacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('cache_', true) . DIRECTORY_SEPARATOR;
        $settings = [
            'documentNamespace' => 'TestsApplication\\Documents\\',
            'documentPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR,
            'defaultOrmAdapterType' => AdapterType::mysql,
            'defaultPrimaryKeyPropertyName' => 'id',
            'documentReferenceCachePath' => $referenceCacheDirectory . 'documentReferenceCache.json',
            'entityNamespace' => 'TestsApplication\\Entities\\',
            'entityPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Entities' . DIRECTORY_SEPARATOR,
            'moduleFolders' => ['SismaFramework'],
            'ormCache' => false,
            'ormDatabaseHost' => '',
            'ormDatabaseName' => '',
            'ormDatabasePassword' => '',
            'ormDatabasePort' => '',
            'ormDatabaseUsername' => '',
            'referenceCacheDirectory' => $referenceCacheDirectory,
            'referenceCheckChunkSize' => 2,
            'rootPath' => dirname(__DIR__, 4) . DIRECTORY_SEPARATOR,
        ];
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnCallback(fn(string $name): mixed => $settings[$name]);
        Config::setInstance($configStub);
        $this->documentMapperMock = $this->createMock(DocumentMapper::class);
        $this->dataMapperMock = $this->createMock(DataMapper::class);
        $this->referenceChecker = new ReferenceChecker($this->documentMapperMock, $this->dataMapperMock, $configStub);
    }

    #[\Override]
    public function tearDown(): void
    {
        ReferenceMap::clearReferenceMap();
    }

    private function createDocument(string $documentClass): SampleDocument|TypedDocument
    {
        $document = new $documentClass();
        $document->hydrate(['_id' => self::DOCUMENT_ID]);
        return $document;
    }

    public function testUnreferencedDocumentChecksEveryReferencingDocumentField(): void
    {
        $countedFields = [];
        $this->documentMapperMock->expects($this->exactly(3))
                ->method('getCount')
                ->willReturnCallback(function (string $documentClass, DocumentQuery $query) use (&$countedFields): int {
                    $condition = $query->getConditions()[0];
                    $this->assertSame(TypedDocument::class, $documentClass);
                    $this->assertSame(FilterOperator::equal, $condition['operator']);
                    $this->assertSame(self::DOCUMENT_ID, $condition['value']);
                    $countedFields[] = $condition['field'];
                    return 0;
                });
        $this->dataMapperMock->expects($this->never())->method('getCount');

        $this->assertFalse($this->referenceChecker->isDocumentReferenced($this->createDocument(SampleDocument::class)));
        $this->assertEqualsCanonicalizing(['sample', 'samples', 'comments.author'], $countedFields);
    }

    public function testDocumentReferencedByAnotherDocumentStopsAtTheFirstReference(): void
    {
        $this->documentMapperMock->expects($this->once())->method('getCount')->willReturn(2);

        $this->assertTrue($this->referenceChecker->isDocumentReferenced($this->createDocument(SampleDocument::class)));
    }

    public function testUnreferencedDocumentChecksEveryReferencingEntityProperty(): void
    {
        $queryMock = $this->createMock(Query::class);
        $queryMock->expects($this->once())->method('appendCondition')->with('typedDocument', ComparisonOperator::equal, Placeholder::placeholder);
        $this->documentMapperMock->expects($this->never())->method('getCount');
        $this->dataMapperMock->expects($this->once())->method('initQuery')->with(EntityWithDocumentReference::class)->willReturn($queryMock);
        $this->dataMapperMock->expects($this->once())->method('getCount')->with($queryMock, [self::DOCUMENT_ID], [DataType::typeString])->willReturn(0);

        $this->assertFalse($this->referenceChecker->isDocumentReferenced($this->createDocument(TypedDocument::class)));
    }

    public function testDocumentReferencedByAnEntityIsReferenced(): void
    {
        $this->dataMapperMock->method('initQuery')->willReturn($this->createStub(Query::class));
        $this->dataMapperMock->method('getCount')->willReturn(1);

        $this->assertTrue($this->referenceChecker->isDocumentReferenced($this->createDocument(TypedDocument::class)));
    }

    public function testEntityReferencedByDocuments(): void
    {
        $entity = new BaseSample();
        $entity->id = 7;
        $this->documentMapperMock->expects($this->once())
                ->method('getCount')
                ->with(TypedDocument::class, $this->callback(fn(DocumentQuery $query): bool => $query->getConditions()[0]['field'] === 'entity' && $query->getConditions()[0]['value'] === 7))
                ->willReturn(1);

        $this->assertTrue($this->referenceChecker->isEntityReferencedByDocuments($entity));
    }

    public function testEntityNotReferencedByDocumentsDoesNotQueryTheDocuments(): void
    {
        $entity = new SimpleEntity();
        $entity->id = 7;
        $this->documentMapperMock->expects($this->never())->method('getCount');

        $this->assertFalse($this->referenceChecker->isEntityReferencedByDocuments($entity));
    }

    public function testDeletedSetIsCountedOncePerReferencingField(): void
    {
        $deletedIds = ['664f3a2c9b1e8a0012345678', '664f3a2c9b1e8a0012345679'];
        $countedConditions = [];
        $this->documentMapperMock->expects($this->once())
                ->method('distinct')
                ->with(SampleDocument::class, '_id', $this->isInstanceOf(DocumentQuery::class))
                ->willReturn($deletedIds);
        $this->documentMapperMock->method('getCount')
                ->willReturnCallback(function (string $documentClass, DocumentQuery $query) use (&$countedConditions): int {
                    $countedConditions[$query->getConditions()[0]['field']] = $query->getConditions();
                    return 0;
                });
        $this->dataMapperMock->expects($this->never())->method('getCount');

        $this->assertFalse($this->referenceChecker->areDocumentsReferenced(SampleDocument::class, new DocumentQuery()));
        $this->assertEqualsCanonicalizing(['sample', 'samples', 'comments.author'], array_keys($countedConditions));
        foreach ($countedConditions as $conditions) {
            $this->assertCount(1, $conditions);
            $this->assertSame(FilterOperator::in, $conditions[0]['operator']);
            $this->assertSame($deletedIds, $conditions[0]['value']);
        }
    }

    public function testReferencesFromTheSameCollectionInsideTheDeletedSetAreExcluded(): void
    {
        $deletedIds = ['664f3a2c9b1e8a0012345678', '664f3a2c9b1e8a0012345679'];
        $this->documentMapperMock->method('distinct')->willReturn($deletedIds);
        $this->documentMapperMock->expects($this->once())
                ->method('getCount')
                ->with(ReferencedSampleNote::class, $this->callback(function (DocumentQuery $query) use ($deletedIds): bool {
                    $conditions = $query->getConditions();
                    return $conditions[0]['field'] === 'previousNote' && $conditions[0]['operator'] === FilterOperator::in && $conditions[0]['value'] === $deletedIds &&
                            $conditions[2]['field'] === '_id' && $conditions[2]['operator'] === FilterOperator::notIn && $conditions[2]['value'] === $deletedIds;
                }))
                ->willReturn(0);

        $this->assertFalse($this->referenceChecker->areDocumentsReferenced(ReferencedSampleNote::class, new DocumentQuery()));
    }

    public function testDeletedSetReferencedByAnotherDocumentIsReferenced(): void
    {
        $this->documentMapperMock->method('distinct')->willReturn(['664f3a2c9b1e8a0012345678']);
        $this->documentMapperMock->expects($this->once())->method('getCount')->willReturn(1);

        $this->assertTrue($this->referenceChecker->areDocumentsReferenced(SampleDocument::class, new DocumentQuery()));
    }

    public function testEmptyDeletedSetIsNotReferenced(): void
    {
        $this->documentMapperMock->method('distinct')->willReturn([]);
        $this->documentMapperMock->expects($this->never())->method('getCount');

        $this->assertFalse($this->referenceChecker->areDocumentsReferenced(SampleDocument::class, new DocumentQuery()));
    }

    public function testHasDocumentReferencesOnlyForClassesReferencedByDocuments(): void
    {
        $this->assertTrue($this->referenceChecker->hasDocumentReferences(SampleDocument::class));
        $this->assertFalse($this->referenceChecker->hasDocumentReferences(TypedDocument::class));
    }

    public function testEntityReferencesToTheDeletedSetAreCountedInChunks(): void
    {
        $deletedIds = ['664f3a2c9b1e8a0012345671', '664f3a2c9b1e8a0012345672', '664f3a2c9b1e8a0012345673'];
        $countedIds = [];
        $this->documentMapperMock->method('distinct')->willReturn($deletedIds);
        $this->documentMapperMock->method('getCount')->willReturn(0);
        $this->dataMapperMock->method('initQuery')->willReturn($this->createStub(OrmQuery::class));
        $this->dataMapperMock->expects($this->exactly(2))
                ->method('getCount')
                ->willReturnCallback(function (OrmQuery $query, array $bindValues, array $bindTypes) use (&$countedIds): int {
                    $countedIds[] = $bindValues;
                    $this->assertSame(array_fill(0, count($bindValues), DataType::typeString), $bindTypes);
                    return 0;
                });

        $this->assertFalse($this->referenceChecker->areDocumentsReferenced(TypedDocument::class, new DocumentQuery()));
        $this->assertSame([array_slice($deletedIds, 0, 2), array_slice($deletedIds, 2)], $countedIds);
    }

    public function testEntitySetReferencedByDocuments(): void
    {
        $this->documentMapperMock->expects($this->once())
                ->method('getCount')
                ->with(ReferencedSampleNote::class, $this->callback(fn(DocumentQuery $query): bool => count($query->getConditions()) === 1 &&
                                $query->getConditions()[0]['field'] === 'referencedSample' && $query->getConditions()[0]['operator'] === FilterOperator::in && $query->getConditions()[0]['value'] === [3, 4]))
                ->willReturn(1);

        $this->assertTrue($this->referenceChecker->hasDocumentReferences(ReferencedSample::class));
        $this->assertTrue($this->referenceChecker->areEntitiesReferencedByDocuments(ReferencedSample::class, [3, 4]));
    }

    public function testEmptyEntitySetIsNotReferenced(): void
    {
        $this->documentMapperMock->expects($this->never())->method('getCount');

        $this->assertFalse($this->referenceChecker->areEntitiesReferencedByDocuments(ReferencedSample::class, []));
    }
}
