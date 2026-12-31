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
use SismaFramework\Console\Services\Upgrade\Utils\PropertyDefaultValueMethodParser;
use SismaFramework\Orm\Attributes\DefaultValue;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class PropertyDefaultValueAttributeTransformer implements TransformerInterface
{

    private const string DEPENDENCY_ARGUMENT_PATTERN = '/^(?:\$this\s*->\s*dataMapper)?$/';

    public function __construct(
            private PropertyDefaultValueMethodParser $methodParser = new PropertyDefaultValueMethodParser(),
            private ImportInserter $importInserter = new ImportInserter())
    {
        
    }

    #[\Override]
    public function canTransform(string $filePath, string $content): bool
    {
        return $this->methodParser->containsMethod($content);
    }

    #[\Override]
    public function transform(string $content, string $filePath): TransformationResult
    {
        $method = $this->methodParser->findMethod($content);
        $assignments = $method === null ? null : $this->methodParser->extractAssignments($method['body']);
        if ($assignments === null) {
            return $this->manualReviewResult($content, $filePath);
        }
        $transformedContent = $content;
        $remainingAssignments = [];
        $warnings = [];
        foreach ($assignments as $propertyName => $expression) {
            $declaration = $this->findPropertyDeclaration($transformedContent, $propertyName);
            $convertedContent = $declaration === null ? null : $this->convertAssignment($transformedContent, $declaration, $expression);
            if ($convertedContent === null) {
                $remainingAssignments[$propertyName] = $expression;
                $warnings[] = basename($filePath) . ': the default value of $' . $propertyName . ' could not be converted automatically, declare it in the property declaration or with #[DefaultValue], or assign it in the constructor of the entity after calling parent::__construct() if it is computed at creation';
            } else {
                $transformedContent = $convertedContent;
            }
        }
        $transformedContent = str_replace($method['declaration'], $remainingAssignments === [] ? '' : $this->buildRemainingMethod($method, $remainingAssignments), $transformedContent);
        if ($this->declaresDefaultValueAttribute($transformedContent) && $this->declaresDefaultValueAttribute($content) === false) {
            $transformedContent = $this->importInserter->addImport($transformedContent, DefaultValue::class);
        }
        return new TransformationResult(
                transformedContent: $transformedContent,
                changesCount: 1 + count($assignments) - count($remainingAssignments),
                confidence: $this->getConfidence(),
                warnings: $warnings,
                requiresManualReview: $warnings !== [],
        );
    }

    private function findPropertyDeclaration(string $content, string $propertyName): ?array
    {
        $propertyDeclarationPattern = '/^([ \t]*)((?:(?:public|protected|private)\s+)+(\??[\w\\\\]+)\s+\$' . $propertyName . ')\b(?:\s*=[^;]*)?;/m';
        if (preg_match($propertyDeclarationPattern, $content, $declarationMatch) !== 1) {
            return null;
        }
        return [
            'statement' => $declarationMatch[0],
            'indentation' => $declarationMatch[1],
            'declaration' => $declarationMatch[2],
            'typeName' => ltrim($declarationMatch[3], '?'),
        ];
    }

    private function convertAssignment(string $content, array $declaration, string $expression): ?string
    {
        if ($this->methodParser->isConstantExpression($expression)) {
            return $this->replaceDeclaration($content, $declaration, $declaration['indentation'] . $declaration['declaration'] . ' = ' . $expression . ';');
        }
        $newExpression = $this->methodParser->parseNewExpression($expression);
        if ($newExpression === null) {
            return null;
        } elseif ($this->instantiatesDeclaredType($newExpression, $declaration['typeName']) && preg_match(self::DEPENDENCY_ARGUMENT_PATTERN, $newExpression['arguments']) === 1) {
            return $this->replaceDeclaration($content, $declaration, $declaration['indentation'] . "#[DefaultValue]\n" . $declaration['indentation'] . $declaration['declaration'] . ';');
        } elseif ($this->methodParser->isConstantArgumentList($newExpression['arguments'])) {
            return $this->replaceDeclaration($content, $declaration, $declaration['indentation'] . '#[DefaultValue(' . $expression . ")]\n" . $declaration['indentation'] . $declaration['declaration'] . ';');
        }
        return null;
    }

    private function declaresDefaultValueAttribute(string $content): bool
    {
        return preg_match('/#\[DefaultValue\b/', $content) === 1;
    }

    private function instantiatesDeclaredType(array $newExpression, string $typeName): bool
    {
        return strcasecmp($this->getShortClassName($newExpression['className']), $this->getShortClassName($typeName)) === 0;
    }

    private function getShortClassName(string $className): string
    {
        $classNameParts = explode('\\', $className);
        return end($classNameParts);
    }

    private function replaceDeclaration(string $content, array $declaration, string $replacement): string
    {
        $offset = strpos($content, $declaration['statement']);
        return substr($content, 0, $offset) . $replacement . substr($content, $offset + strlen($declaration['statement']));
    }

    private function buildRemainingMethod(array $method, array $remainingAssignments): string
    {
        $statements = '';
        foreach ($remainingAssignments as $propertyName => $expression) {
            $statements .= $method['indentation'] . '    $this->' . $propertyName . ' = ' . $expression . ";\n";
        }
        return "\n\n" . $method['indentation'] . "protected function setPropertyDefaultValue(): void\n" . $method['indentation'] . "{\n" . $statements . $method['indentation'] . '}';
    }

    private function manualReviewResult(string $content, string $filePath): TransformationResult
    {
        return new TransformationResult(
                transformedContent: $content,
                changesCount: 0,
                confidence: $this->getConfidence(),
                warnings: [basename($filePath) . ': setPropertyDefaultValue() could not be converted automatically, declare scalar and enum defaults in the property declarations, object defaults with #[DefaultValue], and remove the method'],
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
        return 'Replaces setPropertyDefaultValue() of entities with defaults in the property declarations and the #[DefaultValue] attribute';
    }
}
