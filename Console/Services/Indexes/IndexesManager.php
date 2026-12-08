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

namespace SismaFramework\Console\Services\Indexes;

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\ModuleManager;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Odm\HelperClasses\DocumentMapper;

/**
 * @author Valentino de Lapa
 */
class IndexesManager
{
    private Config $config;

    public function __construct(private DocumentMapper $documentMapper = new DocumentMapper(), ?Config $customConfig = null)
    {
        $this->config = $customConfig ?? Config::getInstance();
    }

    public function synchronize(bool $dropUndeclared = false): array
    {
        $report = [];
        foreach ($this->getDocumentClasses() as $documentClass) {
            $report[$documentClass] = $this->documentMapper->synchronizeIndexes($documentClass, $dropUndeclared);
        }
        return $report;
    }

    private function getDocumentClasses(): array
    {
        $documentClasses = [];
        foreach (ModuleManager::getModuleList($this->config) as $module) {
            $documentDirectory = $this->config->rootPath . $module . DIRECTORY_SEPARATOR . $this->config->documentPath;
            if (!is_dir($documentDirectory)) {
                continue;
            }
            foreach (glob(rtrim($documentDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.php') as $file) {
                $documentClass = $module . '\\' . $this->config->documentNamespace . basename($file, '.php');
                if ($this->isConcreteDocument($documentClass)) {
                    $documentClasses[] = $documentClass;
                }
            }
        }
        return $documentClasses;
    }

    private function isConcreteDocument(string $documentClass): bool
    {
        return class_exists($documentClass) &&
                is_subclass_of($documentClass, BaseDocument::class) &&
                !(new \ReflectionClass($documentClass))->isAbstract();
    }
}
