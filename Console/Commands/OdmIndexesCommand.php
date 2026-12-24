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

namespace SismaFramework\Console\Commands;

use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\BaseClasses\BaseCommand;
use SismaFramework\Console\Services\Indexes\IndexesManager;

/**
 * @author Valentino de Lapa
 */
#[AsCommand('odm-indexes', 'Create the indexes declared by the documents of each module')]
class OdmIndexesCommand extends BaseCommand
{

    public function __construct(private IndexesManager $indexesManager = new IndexesManager())
    {
        
    }

    #[\Override]
    protected function help(): string
    {
        return <<<OUTPUT
Usage: php SismaFramework/Console/sisma odm-indexes [options]

Creates the indexes declared by the documents of each module (BaseDocument::getIndexes())
that do not exist yet in the document database. Existing indexes are left untouched.

Options:
  --drop-undeclared   Drop the indexes that exist in the database but are not declared by the document
OUTPUT;
    }

    #[\Override]
    protected function execute(): bool
    {
        $this->output('Synchronizing document indexes...');
        $report = $this->indexesManager->synchronize($this->getOption('drop-undeclared') !== null);
        if (empty($report)) {
            $this->output('No documents found.');
        }
        foreach ($report as $documentClass => $result) {
            $this->output($documentClass . ':');
            $this->outputIndexNames('created', $result['created']);
            $this->outputIndexNames('dropped', $result['dropped']);
            $this->outputIndexNames('undeclared (use --drop-undeclared to drop)', $result['undeclared']);
            if (empty($result['created']) && empty($result['dropped']) && empty($result['undeclared'])) {
                $this->output('  up to date');
            }
        }
        $this->output('Indexes synchronized successfully.');
        return true;
    }

    private function outputIndexNames(string $label, array $indexNames): void
    {
        if (!empty($indexNames)) {
            $this->output('  ' . $label . ': ' . implode(', ', $indexNames));
        }
    }
}
