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
use SismaFramework\Console\Services\Scaffolding\ScaffoldingManager;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
#[AsCommand('scaffold', 'Generate scaffolding for an entity', '<entity> <module>')]
class ScaffoldCommand extends BaseCommand
{

    private array $validTypes = ['BaseModel', 'DependentModel', 'SelfDependentModel'];

    public function __construct(private ScaffoldingManager $scaffoldingManager = new ScaffoldingManager())
    {
        
    }

    #[\Override]
    protected function help(): string
    {
        return <<<OUTPUT
Usage: php SismaFramework/Console/sisma scaffold <entity> <module> [options]

Arguments:
  entity    The entity name, or the document name with --document (e.g. User, Product)
  module    The module name where to generate the files

Options:
  --force         Force overwrite of existing files
  --type=TYPE     Force a specific model type (BaseModel, DependentModel, SelfDependentModel)
  --template=PATH  Use custom templates from the specified path
  --document       Scaffold an existing ODM document instead of an ORM entity: DocumentModel, DocumentForm,
                   Controller and Views (only the DocumentForm for an embedded document)

Example:
  php SismaFramework/Console/sisma scaffold User Blog
  php SismaFramework/Console/sisma scaffold Article Blog --document
OUTPUT;
    }

    #[\Override]
    protected function execute(): bool
    {
        $entityName = $this->getArgument('0');
        $module = $this->getArgument('1');
        if (!$entityName) {
            $this->output('Error: Entity name is required');
            return false;
        }
        if (!$module) {
            $this->output('Error: Module name is required');
            return false;
        }
        $force = $this->getOption('force') !== null;
        $type = $this->getOption('type');
        $templatePath = $this->getOption('template');
        if ($templatePath && !is_dir($templatePath)) {
            $this->output('Error: Template path does not exist: ' . $templatePath);
            return false;
        }
        if ($this->getOption('document') !== null) {
            return $this->executeDocumentScaffolding($entityName, $module, $force, $type, $templatePath);
        }
        if ($type && !in_array($type, $this->validTypes)) {
            $this->output('Error: Invalid model type. Valid types are: ' . implode(', ', $this->validTypes));
            return false;
        }
        $this->scaffoldingManager
                ->setForce($force)
                ->setCustomType($type)
                ->setCustomTemplatePath($templatePath)
                ->generateScaffolding($entityName, $module);

        $this->output('Scaffolding generated successfully!');
        $this->output('Generated files:');
        foreach ($this->scaffoldingManager->getGeneratedFiles() as $generatedFile) {
            $this->output('  - ' . str_replace(DIRECTORY_SEPARATOR, '/', $generatedFile));
        }
        return true;
    }

    private function executeDocumentScaffolding(string $documentName, string $module, bool $force, ?string $type, ?string $templatePath): bool
    {
        if ($type) {
            $this->output('Error: The --type option is not applicable to documents');
            return false;
        }
        $this->scaffoldingManager
                ->setForce($force)
                ->setCustomTemplatePath($templatePath)
                ->generateDocumentScaffolding($documentName, $module);

        $this->output('Document scaffolding generated successfully!');
        $this->output('Generated files:');
        foreach ($this->scaffoldingManager->getGeneratedFiles() as $generatedFile) {
            $this->output('  - ' . str_replace(DIRECTORY_SEPARATOR, '/', $generatedFile));
        }
        return true;
    }
}
