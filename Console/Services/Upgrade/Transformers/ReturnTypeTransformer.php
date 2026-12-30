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

use SismaFramework\Console\Services\Upgrade\DTO\TransformationResult;

/**
 * Transformer for changing customFilter return type from void to bool
 *
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class ReturnTypeTransformer implements TransformerInterface
{

    private const string VOID_SIGNATURE_PATTERN = '/protected\s+function\s+customFilter\s*\(\s*\)\s*:\s*void/s';
    private const string BOOL_METHOD_OPENING_PATTERN = '/^([ \t]*)protected\s+function\s+customFilter\s*\(\s*\)\s*:\s*bool\s*\{/m';
    private const string ERROR_ASSIGNMENT_PATTERN = '/^([ \t]*)(\$this->formFilterError->\w+\s*=\s*true;)[ \t]*(?=\r?$)/m';
    private const string RETURN_STATEMENT_PATTERN = '/\breturn\s+(?:true|false)\s*;/';

    public function canTransform(string $filePath, string $content): bool
    {
        return str_contains(str_replace('\\', '/', $filePath), '/Forms/')
               && preg_match(self::VOID_SIGNATURE_PATTERN, $content);
    }

    public function transform(string $content, string $filePath): TransformationResult
    {
        $transformedContent = preg_replace(self::VOID_SIGNATURE_PATTERN, 'protected function customFilter(): bool', $content, -1, $changesCount);
        preg_match_all(self::BOOL_METHOD_OPENING_PATTERN, $transformedContent, $openingMatches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        foreach (array_reverse($openingMatches) as $openingMatch) {
            $bodyOffset = $openingMatch[0][1] + strlen($openingMatch[0][0]);
            $closingBraceOffset = $this->findClosingBraceOffset($transformedContent, $bodyOffset);
            if ($closingBraceOffset === null) {
                continue;
            }
            $body = substr($transformedContent, $bodyOffset, $closingBraceOffset - $bodyOffset);
            $transformedBody = $this->addReturnStatements($body, $openingMatch[1][0], $changesCount);
            $transformedContent = substr($transformedContent, 0, $bodyOffset) . $transformedBody . substr($transformedContent, $closingBraceOffset);
        }
        return new TransformationResult(
            transformedContent: $transformedContent,
            changesCount: $changesCount,
            confidence: $this->getConfidence(),
            warnings: [],
            requiresManualReview: false,
        );
    }

    public function getConfidence(): int
    {
        return 85;
    }

    public function getDescription(): string
    {
        return 'Changes customFilter return type from void to bool and adds return statements';
    }

    private function findClosingBraceOffset(string $content, int $bodyOffset): ?int
    {
        $depth = 1;
        for ($offset = $bodyOffset, $length = strlen($content); $offset < $length; $offset++) {
            if ($content[$offset] === '{') {
                $depth++;
            } elseif ($content[$offset] === '}' && --$depth === 0) {
                return $offset;
            }
        }
        return null;
    }

    private function addReturnStatements(string $body, string $methodIndentation, int &$changesCount): string
    {
        if (preg_match(self::RETURN_STATEMENT_PATTERN, $body) === 1) {
            return $body;
        }
        $body = preg_replace(self::ERROR_ASSIGNMENT_PATTERN, "$1$2\n$1return false;", $body, -1, $errorAssignmentsCount);
        $changesCount += $errorAssignmentsCount + 1;
        $bodyIndentation = $methodIndentation . $this->detectIndentationUnit($methodIndentation . $body);
        return rtrim($body) . "\n" . $bodyIndentation . "return true;\n" . $methodIndentation;
    }

    private function detectIndentationUnit(string $code): string
    {
        return str_contains($code, "\t") ? "\t" : '    ';
    }
}
