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
use SismaFramework\Console\Services\Upgrade\Utils\ImportInserter;
use SismaFramework\Orm\Attributes\Encrypted;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class EncryptedPropertyAttributeTransformer implements TransformerInterface
{

    private const string SET_ENCRYPTED_PROPERTIES_METHOD_PATTERN = '/\r?\n[ \t]*\r?\n(?:[ \t]*\/\*\*(?:(?!\*\/).)*\*\/[ \t]*\r?\n)?(?:[ \t]*#\[\\\\?Override\][ \t]*\r?\n)?[ \t]*(?:protected|public)\s+function\s+setEncryptedProperties\s*\(\s*\)\s*:\s*void\s*\{(.*?)\}(?=[ \t]*\r?\n)/s';
    private const string ADD_ENCRYPTED_PROPERTY_CALL_PATTERN = '/->\s*addEncryptedProperty\s*\(\s*([\'"])(\w+)\1\s*\)/';
    private const string COMMENT_PATTERN = '~//[^\n]*|/\*.*?\*/~s';
    private const string PARENT_CALL_PATTERN = '/parent\s*::\s*setEncryptedProperties\s*\(\s*\)\s*;/';

    public function __construct(private ImportInserter $importInserter = new ImportInserter())
    {
        
    }

    #[\Override]
    public function canTransform(string $filePath, string $content): bool
    {
        return preg_match('/function\s+setEncryptedProperties\s*\(/', $content) === 1;
    }

    #[\Override]
    public function transform(string $content, string $filePath): TransformationResult
    {
        if (preg_match(self::SET_ENCRYPTED_PROPERTIES_METHOD_PATTERN, $content, $methodMatch) !== 1 || $this->containsOtherStatements($methodMatch[1])) {
            return $this->manualReviewResult($content, $filePath);
        }
        preg_match_all(self::ADD_ENCRYPTED_PROPERTY_CALL_PATTERN, $methodMatch[1], $callMatches);
        $transformedContent = str_replace($methodMatch[0], '', $content);
        $changesCount = 1;
        $warnings = [];
        foreach (array_unique($callMatches[2]) as $propertyName) {
            $markedContent = $this->markPropertyAsEncrypted($transformedContent, $propertyName);
            if ($markedContent === null) {
                $warnings[] = basename($filePath) . ': property $' . $propertyName . ' is not declared in this file, add #[Encrypted] to its declaration';
            } else {
                $transformedContent = $markedContent;
                $changesCount++;
            }
        }
        if ($changesCount > 1) {
            $transformedContent = $this->importInserter->addImport($transformedContent, Encrypted::class);
        }
        return new TransformationResult(
                transformedContent: $transformedContent,
                changesCount: $changesCount,
                confidence: $this->getConfidence(),
                warnings: $warnings,
                requiresManualReview: !empty($warnings),
        );
    }

    private function containsOtherStatements(string $methodBody): bool
    {
        $remainingCode = preg_replace([self::COMMENT_PATTERN, self::PARENT_CALL_PATTERN, self::ADD_ENCRYPTED_PROPERTY_CALL_PATTERN, '/\$this/', '/;/', '/\s+/'], '', $methodBody);
        return $remainingCode !== '';
    }

    private function markPropertyAsEncrypted(string $content, string $propertyName): ?string
    {
        $propertyDeclarationPattern = '/^([ \t]*)((?:(?:public|protected|private|readonly)\s+)+(?:\??[\w\\\\|]+\s+)?\$' . $propertyName . '\b)/m';
        if (preg_match($propertyDeclarationPattern, $content) !== 1) {
            return null;
        }
        return preg_replace($propertyDeclarationPattern, "$1#[Encrypted]\n$1$2", $content, 1);
    }

    private function manualReviewResult(string $content, string $filePath): TransformationResult
    {
        return new TransformationResult(
                transformedContent: $content,
                changesCount: 0,
                confidence: $this->getConfidence(),
                warnings: [basename($filePath) . ': setEncryptedProperties() could not be converted automatically, mark the encrypted properties with #[Encrypted] and remove the method'],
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
        return 'Replaces setEncryptedProperties() of entities with the #[Encrypted] attribute on the encrypted properties';
    }
}
