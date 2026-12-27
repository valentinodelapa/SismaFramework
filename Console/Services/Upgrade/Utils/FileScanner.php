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

namespace SismaFramework\Console\Services\Upgrade\Utils;

/**
 * Utility class for scanning module files
 *
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class FileScanner
{
    private const EXCLUDED_DIRECTORIES = ['.git', 'node_modules', 'vendor'];

    public function scanModuleFiles(string $modulePath, bool $includeCritical = true): array
    {
        $files = [];
        foreach ($this->scanDirectory($modulePath) as $filePath) {
            if ($includeCritical || ($this->categorizeFile($filePath) !== 'critical')) {
                $files[] = $filePath;
            }
        }
        if ($includeCritical) {
            $publicIndexPath = dirname($modulePath) . DIRECTORY_SEPARATOR . 'Public' . DIRECTORY_SEPARATOR . 'index.php';
            if (file_exists($publicIndexPath)) {
                $files[] = $publicIndexPath;
            }
        }
        return $files;
    }

    public function scanProjectConfigurationFiles(string $modulePath): array
    {
        $projectConfigurationPath = dirname($modulePath) . DIRECTORY_SEPARATOR . 'Config';
        return $this->scanDirectory($projectConfigurationPath);
    }

    public function scanModuleLocaleFiles(string $modulePath, string $localesFolder): array
    {
        $localeFolderSegment = '/' . $localesFolder . '/';
        return array_values(array_filter($this->scanDirectory($modulePath, 'json'), fn(string $filePath): bool => str_contains(str_replace('\\', '/', $filePath), $localeFolderSegment)));
    }

    public function scanAllModuleFiles(string $modulePath): array
    {
        return $this->scanDirectory($modulePath, null);
    }

    private function scanDirectory(string $directory, ?string $extension = 'php'): array
    {
        $files = [];
        if (!is_dir($directory)) {
            return $files;
        }
        $directoryIterator = new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS);
        $filterIterator = new \RecursiveCallbackFilterIterator($directoryIterator, fn(\SplFileInfo $file): bool => !($file->isDir() && in_array($file->getFilename(), self::EXCLUDED_DIRECTORIES, true)));
        foreach (new \RecursiveIteratorIterator($filterIterator, \RecursiveIteratorIterator::LEAVES_ONLY) as $file) {
            if ($file->isFile() && (($extension === null) || ($file->getExtension() === $extension))) {
                $files[] = $file->getRealPath();
            }
        }
        sort($files);
        return $files;
    }

    /**
     * Categorize a file based on its path
     *
     * @param string $filePath File path
     * @return string Category (form, controller, model, entity, command, critical, other)
     */
    public function categorizeFile(string $filePath): string
    {
        $normalizedPath = str_replace('\\', '/', $filePath);
        if (str_contains($normalizedPath, '/Forms/')) {
            return 'form';
        }
        if (str_contains($normalizedPath, '/Controllers/')) {
            return 'controller';
        }
        if (str_contains($normalizedPath, '/Models/')) {
            return 'model';
        }
        if (str_contains($normalizedPath, '/Entities/')) {
            return 'entity';
        }
        if (str_contains($normalizedPath, '/Console/Commands/')) {
            return 'command';
        }
        if (str_ends_with($normalizedPath, '/Public/index.php')) {
            return 'critical';
        }
        if (str_contains($normalizedPath, '/Config/')) {
            return 'critical';
        }
        return 'other';
    }

    public function shouldProcessFile(string $category, bool $skipCritical = false): bool
    {
        return !($skipCritical && ($category === 'critical'));
    }
}
