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

namespace SismaFramework\Tests\Console\Commands;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Commands\OdmIndexesCommand;
use SismaFramework\Console\Services\Indexes\IndexesManager;
use SismaFramework\TestsApplication\Documents\SampleDocument;
use SismaFramework\TestsApplication\Documents\TypedDocument;

/**
 * @author Valentino de Lapa
 */
class OdmIndexesCommandTest extends TestCase
{
    private function runCommand(OdmIndexesCommand $command): array
    {
        ob_start();
        $result = $command->run();
        return [$result, ob_get_clean()];
    }

    public function testCheckCompatibility(): void
    {
        $command = new OdmIndexesCommand($this->createStub(IndexesManager::class));

        $this->assertTrue($command->checkCompatibility('odm-indexes'));
        $this->assertFalse($command->checkCompatibility('fixtures'));
    }

    public function testHelp(): void
    {
        $command = new OdmIndexesCommand($this->createStub(IndexesManager::class));
        $command->setOptions(['help' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString('--drop-undeclared', $output);
    }

    public function testExecutionReportsEveryDocument(): void
    {
        $indexesManagerMock = $this->createMock(IndexesManager::class);
        $indexesManagerMock->expects($this->once())
                ->method('synchronize')
                ->with(false)
                ->willReturn([
                    TypedDocument::class => ['created' => ['code_1', 'title_text_body_text'], 'dropped' => [], 'undeclared' => ['legacy_1']],
                    SampleDocument::class => ['created' => [], 'dropped' => [], 'undeclared' => []],
        ]);
        $command = new OdmIndexesCommand($indexesManagerMock);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString(TypedDocument::class . ':', $output);
        $this->assertStringContainsString('created: code_1, title_text_body_text', $output);
        $this->assertStringContainsString('undeclared (use --drop-undeclared to drop): legacy_1', $output);
        $this->assertStringContainsString(SampleDocument::class . ':' . PHP_EOL . '  up to date', $output);
    }

    public function testDropUndeclaredOptionIsForwarded(): void
    {
        $indexesManagerMock = $this->createMock(IndexesManager::class);
        $indexesManagerMock->expects($this->once())
                ->method('synchronize')
                ->with(true)
                ->willReturn([TypedDocument::class => ['created' => [], 'dropped' => ['legacy_1'], 'undeclared' => []]]);
        $command = new OdmIndexesCommand($indexesManagerMock);
        $command->setOptions(['drop-undeclared' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString('dropped: legacy_1', $output);
    }

    public function testExecutionWithoutDocuments(): void
    {
        $indexesManagerStub = $this->createStub(IndexesManager::class);
        $indexesManagerStub->method('synchronize')->willReturn([]);

        [$result, $output] = $this->runCommand(new OdmIndexesCommand($indexesManagerStub));

        $this->assertTrue($result);
        $this->assertStringContainsString('No documents found.', $output);
    }
}
