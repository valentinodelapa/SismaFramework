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
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\TestsApplication\Documents\SampleAddress;
use SismaFramework\TestsApplication\Documents\SampleDocument;

/**
 * @author Valentino de Lapa
 */
class BaseDocumentTest extends TestCase
{
    private SampleDocument $document;

    #[\Override]
    public function setUp(): void
    {
        $this->document = new SampleDocument();
    }

    public function testDefaultValuesAreSetOnConstruction(): void
    {
        $this->assertEquals('draft', $this->document->status);
        $this->assertEquals(0, $this->document->count);
    }

    public function testModifiedIsFalseOnConstruction(): void
    {
        $this->assertFalse($this->document->modified);
    }

    public function testGetCollectionName(): void
    {
        $this->assertEquals('sample_document', $this->document->getCollectionName());
    }

    public function testSetNewPropertyMarksAsModified(): void
    {
        $this->document->title = 'Hello';
        $this->assertTrue($this->document->modified);
    }

    public function testSetSameValueDoesNotMarkAsModified(): void
    {
        $this->document->status = 'draft';
        $this->assertFalse($this->document->modified);
    }

    public function testSetDifferentValueMarksAsModified(): void
    {
        $this->document->status = 'published';
        $this->assertTrue($this->document->modified);
    }

    public function testModifiedRemainsAfterMultipleChanges(): void
    {
        $this->document->title = 'First';
        $this->document->title = 'Second';
        $this->assertTrue($this->document->modified);
    }

    public function testGetExistingProperty(): void
    {
        $this->document->title = 'Test Title';
        $this->assertEquals('Test Title', $this->document->title);
    }

    public function testGetNonExistingPropertyReturnsNull(): void
    {
        $this->assertNull($this->document->nonExistentField);
    }

    public function testIssetReturnsTrueForSetProperty(): void
    {
        $this->document->title = 'Test';
        $this->assertTrue(isset($this->document->title));
    }

    public function testIssetReturnsFalseForUnsetProperty(): void
    {
        $this->assertFalse(isset($this->document->nonExistentField));
    }

    public function testUnsetMarksAsModified(): void
    {
        $this->document->title = 'Test';
        $this->document->modified = false;
        unset($this->document->title);
        $this->assertTrue($this->document->modified);
    }

    public function testUnsetRemovesProperty(): void
    {
        $this->document->title = 'Test';
        unset($this->document->title);
        $this->assertFalse(isset($this->document->title));
    }

    public function testUnsetNonExistingPropertyDoesNotMarkAsModified(): void
    {
        unset($this->document->nonExistentField);
        $this->assertFalse($this->document->modified);
    }

    public function testUnsetRecordsRemovedField(): void
    {
        $this->document->hydrate(['_id' => 'abc', 'title' => 'Test']);
        unset($this->document->title);
        $this->assertSame(['title'], $this->document->getRemovedFields());
    }

    public function testSetAfterUnsetForgetsRemovedField(): void
    {
        $this->document->hydrate(['_id' => 'abc', 'title' => 'Test']);
        unset($this->document->title);
        $this->document->title = 'Again';
        $this->assertSame([], $this->document->getRemovedFields());
    }

    public function testHydrateClearsRemovedFields(): void
    {
        $this->document->hydrate(['_id' => 'abc', 'title' => 'Test']);
        unset($this->document->title);
        $this->document->hydrate(['_id' => 'abc']);
        $this->assertSame([], $this->document->getRemovedFields());
    }

    public function testClearRemovedFields(): void
    {
        $this->document->hydrate(['_id' => 'abc', 'title' => 'Test']);
        unset($this->document->title);
        $this->document->clearRemovedFields();
        $this->assertSame([], $this->document->getRemovedFields());
    }

    public function testHydratePopulatesData(): void
    {
        $this->document->hydrate(['_id' => 'abc123', 'title' => 'Hydrated', 'status' => 'active']);
        $this->assertEquals('abc123', $this->document->_id);
        $this->assertEquals('Hydrated', $this->document->title);
        $this->assertEquals('active', $this->document->status);
    }

    public function testHydrateResetsModifiedFlag(): void
    {
        $this->document->title = 'dirty';
        $this->assertTrue($this->document->modified);
        $this->document->hydrate(['title' => 'clean']);
        $this->assertFalse($this->document->modified);
    }

    public function testHydrateOverwritesExistingData(): void
    {
        $this->document->hydrate(['status' => 'active', 'count' => 5, 'title' => 'First']);
        $this->document->hydrate(['status' => 'archived']);
        $this->assertSame('archived', $this->document->status);
        $this->assertNull($this->document->title);
    }

    public function testHydrateAppliesDefaultValuesToMissingFields(): void
    {
        $this->document->hydrate(['status' => null]);

        $this->assertNull($this->document->status);
        $this->assertSame(0, $this->document->count);
        $this->assertFalse($this->document->isModified());
    }

    public function testToArrayReturnsCorrectData(): void
    {
        $this->document->hydrate(['_id' => 'abc', 'title' => 'Test', 'status' => 'active']);
        $this->assertEquals(['_id' => 'abc', 'title' => 'Test', 'status' => 'active', 'count' => 0], $this->document->toArray());
    }

    public function testToArrayReflectsChangesAfterSet(): void
    {
        $this->document->hydrate(['title' => 'Original']);
        $this->document->title = 'Modified';
        $this->assertEquals('Modified', $this->document->toArray()['title']);
    }

    public function testObjectDefaultValuesAreNotSharedBetweenDocuments(): void
    {
        $documentOne = $this->createDocumentWithObjectDefaultValues();
        $documentTwo = new ($documentOne::class)();

        $this->assertEquals(new SismaJson(['tags' => []]), $documentOne->metadata);
        $this->assertInstanceOf(SismaDateTime::class, $documentOne->createdAt);
        $this->assertSame('IT', $documentOne->address->country);
        $this->assertNotSame($documentOne->metadata, $documentTwo->metadata);
        $this->assertNotSame($documentOne->address, $documentTwo->address);
        $this->assertFalse($documentOne->isModified());
    }

    private function createDocumentWithObjectDefaultValues(): BaseDocument
    {
        return new class extends BaseDocument {

            #[DefaultValue(new SismaJson(['tags' => []]))]
            protected SismaJson $metadata;
            #[DefaultValue]
            protected SismaDateTime $createdAt;
            #[DefaultValue]
            protected SampleAddress $address;

            #[\Override]
            public function getCollectionName(): string
            {
                return 'object_default_value';
            }
        };
    }

    public function testNotNullableFieldRejectsNull(): void
    {
        $document = $this->createDocumentWithNotNullableField();

        $this->expectException(FieldTypeException::class);
        $this->expectExceptionMessage('does not accept null');
        $document->title = null;
    }

    public function testNotNullableFieldWithoutValueCannotBeRead(): void
    {
        $document = $this->createDocumentWithNotNullableField();

        $this->assertFalse(isset($document->title));
        $this->assertSame('missing', $document->title ?? 'missing');
        $this->expectException(FieldTypeException::class);
        $this->expectExceptionMessage('has no value');
        $document->title;
    }

    public function testNullStoredInANotNullableFieldCountsAsMissing(): void
    {
        $document = $this->createDocumentWithNotNullableField();
        $document->hydrate(['title' => null, 'views' => null]);

        $this->assertFalse(isset($document->title));
        $this->assertSame(1, $document->views);
        $this->assertSame(['views' => 1], $document->toArray());
    }

    public function testFieldsUsedInsideTheDocumentAreConvertedAndTracked(): void
    {
        $document = $this->createDocumentWithNotNullableField();
        $document->rename('New title');

        $this->assertSame('New title', $document->title);
        $this->assertSame(7, $document->views);
        $this->assertSame('New title (7)', $document->describe());
        $this->assertTrue($document->modified);
    }

    public function testFieldsMayHaveTheSameNameAsInternalProperties(): void
    {
        $document = $this->createDocumentWithNotNullableField();
        $document->data = 'value';

        $this->assertSame('value', $document->data);
        $this->assertSame(['views' => 1, 'data' => 'value'], $document->toArray());
    }

    public function testCloneDoesNotShareFields(): void
    {
        $this->document->hydrate(['_id' => 'abc', 'status' => 'active']);
        $clonedDocument = clone $this->document;
        $clonedDocument->status = 'archived';

        $this->assertSame('active', $this->document->status);
        $this->assertFalse($this->document->modified);
    }

    public function testUnserializedDocumentKeepsItsFields(): void
    {
        $this->document->hydrate(['_id' => 'abc', 'status' => 'active', 'title' => 'Free']);
        $unserializedDocument = unserialize(serialize($this->document));

        $this->assertSame($this->document->toArray(), $unserializedDocument->toArray());
        $unserializedDocument->status = 'archived';
        $this->assertSame('archived', $unserializedDocument->toArray()['status']);
        $this->assertTrue($unserializedDocument->modified);
    }

    private function createDocumentWithNotNullableField(): BaseDocument
    {
        return new class extends BaseDocument {

            protected string $title;
            protected int $views = 1;
            protected ?string $data;

            #[\Override]
            public function getCollectionName(): string
            {
                return 'not_nullable_field';
            }

            public function rename(string $title): void
            {
                $this->title = $title;
                $this->views = '7';
            }

            public function describe(): string
            {
                return $this->title . ' (' . $this->views . ')';
            }
        };
    }
}
