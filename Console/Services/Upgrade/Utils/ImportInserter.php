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
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class ImportInserter
{

    public function addImport(string $content, string $className): string
    {
        if (preg_match('/^use\s+' . preg_quote($className, '/') . '\s*;/m', $content)) {
            return $content;
        }
        $importStatement = 'use ' . $className . ';';
        $lineEnding = str_contains($content, "\r\n") ? "\r\n" : "\n";
        if (preg_match_all('/^use\s+([^;(]+);[ \t]*(?=\r?$)/m', $this->extractHeader($content), $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[1] as $index => $importedClass) {
                if (strcasecmp($importedClass[0], $className) > 0) {
                    $insertionOffset = $matches[0][$index][1];
                    return substr($content, 0, $insertionOffset) . $importStatement . $lineEnding . substr($content, $insertionOffset);
                }
            }
            $lastImport = end($matches[0]);
            $insertionOffset = $lastImport[1] + strlen($lastImport[0]);
            return substr($content, 0, $insertionOffset) . $lineEnding . $importStatement . substr($content, $insertionOffset);
        }
        if (preg_match('/^namespace\s+[^;]+;[ \t]*(?=\r?$)/m', $content, $namespaceMatch, PREG_OFFSET_CAPTURE)) {
            $insertionOffset = $namespaceMatch[0][1] + strlen($namespaceMatch[0][0]);
            return substr($content, 0, $insertionOffset) . $lineEnding . $lineEnding . $importStatement . substr($content, $insertionOffset);
        }
        return $content;
    }

    private function extractHeader(string $content): string
    {
        if (preg_match('/^(?:(?:final|abstract|readonly)\s+)*(?:class|trait|interface|enum)\s/m', $content, $classMatch, PREG_OFFSET_CAPTURE)) {
            return substr($content, 0, $classMatch[0][1]);
        }
        return $content;
    }
}
