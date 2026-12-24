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

namespace SismaFramework\Console\Services\Upgrade\Transformers;

use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\Services\Upgrade\DTO\TransformationResult;
use SismaFramework\Console\Services\Upgrade\Utils\ImportInserter;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class CommandAttributeTransformer implements TransformerInterface
{

    private const string CHECK_COMPATIBILITY_METHOD_PATTERN = '/\r?\n[ \t]*\r?\n(?:[ \t]*\/\*\*(?:(?!\*\/).)*\*\/[ \t]*\r?\n)?(?:[ \t]*#\[\\\\?Override\][ \t]*\r?\n)?[ \t]*public\s+function\s+checkCompatibility\s*\(\s*string\s+\$(\w+)\s*\)\s*:\s*bool\s*\{(.*?)\}(?=[ \t]*\r?\n)/s';
    private const string CLASS_DECLARATION_PATTERN = '/^(?:(?:final|abstract|readonly)\s+)*class\s+\w+/m';

    public function __construct(private ImportInserter $importInserter = new ImportInserter())
    {
        
    }

    #[\Override]
    public function canTransform(string $filePath, string $content): bool
    {
        return str_contains(str_replace('\\', '/', $filePath), '/Console/Commands/')
                && preg_match('/function\s+checkCompatibility\s*\(\s*string\s/', $content) === 1;
    }

    #[\Override]
    public function transform(string $content, string $filePath): TransformationResult
    {
        if (preg_match(self::CHECK_COMPATIBILITY_METHOD_PATTERN, $content, $methodMatch) !== 1) {
            return $this->manualReviewResult($content, $filePath);
        }
        $commandName = $this->extractCommandName($methodMatch[1], $methodMatch[2]);
        if ($commandName === null) {
            return $this->manualReviewResult($content, $filePath);
        }
        $transformedContent = str_replace($methodMatch[0], '', $content);
        $transformedContent = preg_replace(self::CLASS_DECLARATION_PATTERN, "#[AsCommand('" . addcslashes($commandName, "'\\") . "')]\n$0", $transformedContent, 1);
        $transformedContent = $this->importInserter->addImport($transformedContent, AsCommand::class);
        return new TransformationResult(
                transformedContent: $transformedContent,
                changesCount: 1,
                confidence: $this->getConfidence(),
                warnings: [basename($filePath) . ": add a description to #[AsCommand('" . $commandName . "')], shown in the command list of sisma"],
        );
    }

    private function extractCommandName(string $parameterName, string $methodBody): ?string
    {
        $parameter = '\$' . preg_quote($parameterName, '/');
        $quotedName = '([\'"])([^\'"\\\\]+)\g{-2}';
        $patterns = [
            '/^\s*return\s+' . $parameter . '\s*===\s*' . $quotedName . '\s*;\s*$/',
            '/^\s*return\s+' . $quotedName . '\s*===\s*' . $parameter . '\s*;\s*$/',
        ];
        $methodBodyWithoutComments = preg_replace('~//[^\n]*|/\*.*?\*/~s', '', $methodBody);
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $methodBodyWithoutComments, $nameMatch) === 1) {
                return $nameMatch[2];
            }
        }
        return null;
    }

    private function manualReviewResult(string $content, string $filePath): TransformationResult
    {
        return new TransformationResult(
                transformedContent: $content,
                changesCount: 0,
                confidence: $this->getConfidence(),
                warnings: [basename($filePath) . ': checkCompatibility() could not be converted automatically, declare the name with #[AsCommand] and remove the method'],
                requiresManualReview: true,
        );
    }

    #[\Override]
    public function getConfidence(): int
    {
        return 95;
    }

    #[\Override]
    public function getDescription(): string
    {
        return 'Replaces checkCompatibility() of console commands with the #[AsCommand] attribute';
    }
}
