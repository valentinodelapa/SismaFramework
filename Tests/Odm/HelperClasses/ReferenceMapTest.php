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
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Locker;
use SismaFramework\Odm\HelperClasses\ReferenceMap;
use SismaFramework\TestsApplication\Documents\SampleComment;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;
use SismaFramework\TestsApplication\Entities\BaseSample;
use SismaFramework\TestsApplication\Entities\EntityWithDocumentReference;
use SismaFramework\TestsApplication\Entities\SimpleEntity;

/**
 * @author Valentino de Lapa
 */
class ReferenceMapTest extends TestCase
{
    private Config $config;
    private string $referenceCacheDirectory;

    #[\Override]
    public function setUp(): void
    {
        ReferenceMap::clearReferenceMap();
        $this->referenceCacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('cache_', true) . DIRECTORY_SEPARATOR;
        $settings = [
            'documentNamespace' => 'TestsApplication\\Documents\\',
            'documentPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR,
            'documentReferenceCachePath' => $this->referenceCacheDirectory . 'documentReferenceCache.json',
            'entityNamespace' => 'TestsApplication\\Entities\\',
            'entityPath' => 'TestsApplication' . DIRECTORY_SEPARATOR . 'Entities' . DIRECTORY_SEPARATOR,
            'moduleFolders' => ['SismaFramework'],
            'referenceCacheDirectory' => $this->referenceCacheDirectory,
            'rootPath' => dirname(__DIR__, 4) . DIRECTORY_SEPARATOR,
        ];
        $this->config = $this->createStub(Config::class);
        $this->config->method('__get')->willReturnCallback(fn(string $name): mixed => $settings[$name]);
    }

    #[\Override]
    public function tearDown(): void
    {
        ReferenceMap::clearReferenceMap();
    }

    public function testDocumentReferencesIncludeListsAndEmbeddedDocuments(): void
    {
        $this->assertEqualsCanonicalizing([
            TypedDocument::class => ['sample', 'samples', 'comments.author'],
        ], ReferenceMap::getDocumentReferences(SampleDocument::class, $this->config, $this->createStub(Locker::class)));
    }

    public function testDocumentsReferencingAnEntityAreFound(): void
    {
        $this->assertSame([TypedDocument::class => ['entity']], ReferenceMap::getDocumentReferences(BaseSample::class, $this->config, $this->createStub(Locker::class)));
    }

    public function testEntitiesReferencingADocumentAreFound(): void
    {
        $this->assertSame([EntityWithDocumentReference::class => ['typedDocument']], ReferenceMap::getEntityReferences(TypedDocument::class, $this->config, $this->createStub(Locker::class)));
        $this->assertSame([], ReferenceMap::getEntityReferences(SampleDocument::class, $this->config, $this->createStub(Locker::class)));
    }

    public function testUnreferencedClassesHaveNoReferences(): void
    {
        $this->assertSame([], ReferenceMap::getDocumentReferences(TypedDocument::class, $this->config, $this->createStub(Locker::class)));
        $this->assertSame([], ReferenceMap::getDocumentReferences(SimpleEntity::class, $this->config, $this->createStub(Locker::class)));
        $this->assertSame([], ReferenceMap::getDocumentReferences(SampleComment::class, $this->config, $this->createStub(Locker::class)));
    }

    public function testMapIsSavedAndReadFromTheCacheFile(): void
    {
        $lockerMock = $this->createMock(Locker::class);
        $lockerMock->expects($this->once())->method('lockFolder')->with($this->referenceCacheDirectory);
        ReferenceMap::getDocumentReferences(SampleDocument::class, $this->config, $lockerMock);
        $this->assertFileExists($this->referenceCacheDirectory . 'documentReferenceCache.json');

        ReferenceMap::clearReferenceMap();
        file_put_contents($this->referenceCacheDirectory . 'documentReferenceCache.json', json_encode([SampleDocument::class => ['documents' => ['CachedDocument' => ['field']], 'entities' => []]]));

        $this->assertSame(['CachedDocument' => ['field']], ReferenceMap::getDocumentReferences(SampleDocument::class, $this->config, $this->createStub(Locker::class)));
    }
}
