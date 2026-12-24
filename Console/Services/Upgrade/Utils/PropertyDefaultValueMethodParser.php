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
class PropertyDefaultValueMethodParser
{

    private const string METHOD_PATTERN = '/(?:\r?\n[ \t]*)?\r?\n(?:[ \t]*\/\*\*(?:(?!\*\/).)*\*\/[ \t]*\r?\n)?(?:[ \t]*#\[\\\\?Override\][ \t]*\r?\n)?([ \t]*)(?:protected|public)\s+function\s+setPropertyDefaultValue\s*\(\s*\)\s*:\s*void\s*\{(.*?)\}(?=[ \t]*\r?\n)/s';
    private const string ASSIGNMENT_PATTERN = '/^\$this\s*->\s*(\w+)\s*=(?!=)\s*(.+)$/s';
    private const string PARENT_CALL_PATTERN = '/^parent\s*::\s*setPropertyDefaultValue\s*\(\s*\)$/';

    public function containsMethod(string $content): bool
    {
        return preg_match('/function\s+setPropertyDefaultValue\s*\(/', $content) === 1;
    }

    public function findMethod(string $content): ?array
    {
        if (preg_match(self::METHOD_PATTERN, $content, $methodMatch) !== 1) {
            return null;
        }
        return [
            'declaration' => $methodMatch[0],
            'indentation' => $methodMatch[1],
            'body' => $methodMatch[2],
        ];
    }

    public function extractAssignments(string $methodBody): ?array
    {
        $assignments = [];
        foreach ($this->splitStatements($methodBody) as $statement) {
            if (preg_match(self::PARENT_CALL_PATTERN, $statement) === 1) {
                continue;
            } elseif (preg_match(self::ASSIGNMENT_PATTERN, $statement, $assignmentMatch) !== 1) {
                return null;
            }
            $assignments[$assignmentMatch[1]] = trim($assignmentMatch[2]);
        }
        return $assignments;
    }

    private function splitStatements(string $methodBody): array
    {
        $statements = [];
        $currentStatement = '';
        $depth = 0;
        foreach ($this->tokenize($methodBody) as $token) {
            $text = is_array($token) ? $token[1] : $token;
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            } elseif ($text === ';' && $depth === 0) {
                $statements[] = trim($currentStatement);
                $currentStatement = '';
                continue;
            }
            $depth += $this->getDepthChange($text);
            $currentStatement .= $text;
        }
        if (trim($currentStatement) !== '') {
            $statements[] = trim($currentStatement);
        }
        return $statements;
    }

    private function getDepthChange(string $text): int
    {
        return match ($text) {
            '(', '[', '{' => 1,
            ')', ']', '}' => -1,
            default => 0,
        };
    }

    public function isConstantExpression(string $expression): bool
    {
        $tokens = $this->getSignificantTokens($expression);
        foreach ($tokens as $index => $token) {
            if (is_array($token) && in_array($token[0], [T_VARIABLE, T_NEW, T_FN, T_FUNCTION, T_STATIC], true)) {
                return false;
            } elseif ($token === '(' && $this->isCall($tokens, $index)) {
                return false;
            }
        }
        return $tokens !== [];
    }

    public function parseNewExpression(string $expression): ?array
    {
        if (preg_match('/^new\s+(\\\\?[\w\\\\]+)\s*\((.*)\)$/s', $expression, $newMatch) !== 1 || $this->hasBalancedParentheses($newMatch[2]) === false) {
            return null;
        }
        return [
            'className' => $newMatch[1],
            'arguments' => trim($newMatch[2]),
        ];
    }

    public function isConstantArgumentList(string $arguments): bool
    {
        $tokens = $this->getSignificantTokens($arguments);
        foreach ($tokens as $index => $token) {
            if (is_array($token) && in_array($token[0], [T_VARIABLE, T_FN, T_FUNCTION, T_STATIC], true)) {
                return false;
            } elseif ($token === '(' && $this->isCall($tokens, $index) && $this->isInstantiation($tokens, $index) === false) {
                return false;
            }
        }
        return true;
    }

    private function isCall(array $tokens, int $parenthesisIndex): bool
    {
        $previousToken = $tokens[$parenthesisIndex - 1] ?? null;
        return is_array($previousToken) && in_array($previousToken[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE], true) && strcasecmp($previousToken[1], 'array') !== 0;
    }

    private function isInstantiation(array $tokens, int $parenthesisIndex): bool
    {
        $tokenBeforeClassName = $tokens[$parenthesisIndex - 2] ?? null;
        return is_array($tokenBeforeClassName) && $tokenBeforeClassName[0] === T_NEW;
    }

    private function hasBalancedParentheses(string $code): bool
    {
        $depth = 0;
        foreach ($this->getSignificantTokens($code) as $token) {
            $depth += match ($token) {
                '(' => 1,
                ')' => -1,
                default => 0,
            };
            if ($depth < 0) {
                return false;
            }
        }
        return $depth === 0;
    }

    private function getSignificantTokens(string $code): array
    {
        return array_values(array_filter($this->tokenize($code), fn(array|string $token): bool => is_string($token) || in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true) === false));
    }

    private function tokenize(string $code): array
    {
        return array_slice(token_get_all('<?php ' . $code), 1);
    }
}
