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

namespace SismaFramework\Tests\Console\Services\Indexes;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Indexes\IndexesManager;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Odm\HelperClasses\DocumentMapper;
use SismaFramework\TestsApplication\Documents\ReferencedSampleNote;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;

/**
 * @author Valentino de Lapa
 */
class IndexesManagerTest extends TestCase
{
    private function createConfigStub(string $documentPath): Config
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['documentNamespace', 'TestsApplication\\Documents\\'],
                    ['documentPath', $documentPath],
                    ['moduleFolders', ['SismaFramework']],
                    ['rootPath', dirname(__DIR__, 5) . DIRECTORY_SEPARATOR],
        ]);
        return $configStub;
    }

    public function testSynchronizeVisitsEveryDocumentOfEachModule(): void
    {
        $result = ['created' => [], 'dropped' => [], 'undeclared' => []];
        $documentMapperMock = $this->createMock(DocumentMapper::class);
        $documentMapperMock->expects($this->exactly(3))
                ->method('synchronizeIndexes')
                ->willReturnCallback(function (string $documentClass, bool $dropUndeclared) use ($result): array {
                    $this->assertContains($documentClass, [ReferencedSampleNote::class, SampleDocument::class, TypedDocument::class]);
                    $this->assertTrue($dropUndeclared);
                    return $result;
                });
        $indexesManager = new IndexesManager($documentMapperMock, $this->createConfigStub('TestsApplication' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR));

        $report = $indexesManager->synchronize(true);

        $this->assertEqualsCanonicalizing([ReferencedSampleNote::class, SampleDocument::class, TypedDocument::class], array_keys($report));
    }

    public function testModulesWithoutDocumentDirectoryAreSkipped(): void
    {
        $documentMapperMock = $this->createMock(DocumentMapper::class);
        $documentMapperMock->expects($this->never())->method('synchronizeIndexes');
        $indexesManager = new IndexesManager($documentMapperMock, $this->createConfigStub('Missing' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR));

        $this->assertSame([], $indexesManager->synchronize());
    }
}
