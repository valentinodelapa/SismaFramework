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

namespace SismaFramework\Orm\Adapters;

use SismaFramework\Orm\BaseClasses\BasePdoAdapter;
use SismaFramework\Orm\Enumerations\AdapterType;
use SismaFramework\Orm\Enumerations\JsonValueType;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\Enumerations\TextSearchMode;
use SismaFramework\Orm\Exceptions\AdapterException;
use SismaFramework\Orm\Exceptions\NotSupportedException;
use SismaFramework\Orm\ResultSets\ResultSetSqlite;

/**
 * Adapter per database SQLite (PDO_SQLITE).
 *
 * Il file del database, o ':memory:' per un database in memoria, si configura con
 * DATABASE_NAME. Sulla connessione vengono registrate due funzioni SQL: regexp(), che
 * rende disponibile l'operatore REGEXP, e json_contains(), che emula JSON_CONTAINS() di
 * MySQL. La ricerca fulltext (che richiederebbe tabelle virtuali FTS5 gestite a parte) e
 * la decrittazione AES non sono supportate e sollevano una NotSupportedException.
 *
 * @internal
 * @author Valentino de Lapa
 */
class AdapterSqlite extends BasePdoAdapter
{

    private const string FULLTEXT_NOT_SUPPORTED_MESSAGE = 'Full-text search is not supported by the SQLite adapter: FTS5 virtual tables are not managed by the ORM';
    private const string ENCRYPTION_NOT_SUPPORTED_MESSAGE = 'Encrypted columns are not supported by the SQLite adapter: SQLite has no AES_DECRYPT function';

    protected static mixed $connection = null;
    protected string $quote = '"';

    #[\Override]
    protected function createConnection(#[\SensitiveParameter] array $options): \PDO
    {
        $database = $options['database'] ?? '';
        if ($database === '') {
            $database = ':memory:';
        }
        $connection = new \PDO('sqlite:' . $database, null, null, $this->extractDriverOptions($options));
        $connection->sqliteCreateFunction('regexp', $this->regexp(...), 2);
        $connection->sqliteCreateFunction('json_contains', $this->jsonContains(...));
        $connection->exec('PRAGMA foreign_keys = ON');
        return $connection;
    }

    #[\Override]
    protected function setAdapterType(): AdapterType
    {
        return AdapterType::sqlite;
    }

    #[\Override]
    protected function createResultSet(\PDOStatement $statement): ResultSetSqlite
    {
        return new ResultSetSqlite($statement);
    }

    #[\Override]
    protected function getSelectStatementOptions(): array
    {
        // PDO_SQLITE non supporta i cursori scorrevoli (PDO::CURSOR_SCROLL).
        return [];
    }

    #[\Override]
    public function escapeIdentifier(string $name): string
    {
        if ($name == '*' || preg_match('#^([0-9]+)$#', $name) || preg_match('#^([0-9]+)\.([0-9]+)$#', $name)) {
            return $name;
        }
        $parts = explode('.', $name);
        foreach ($parts as $key => $value) {
            $parts[$key] = $this->quote . str_replace($this->quote, "", parent::escapeIdentifier($value)) . $this->quote;
        }
        return implode('.', $parts);
    }

    #[\Override]
    public function opFulltextIndex(array $columns, Placeholder|string $value, TextSearchMode $textSearchMode, ?string $columnAlias): string
    {
        throw new NotSupportedException(self::FULLTEXT_NOT_SUPPORTED_MESSAGE);
    }

    #[\Override]
    public function fulltextConditionSintax(array $columns, Placeholder|string $value, TextSearchMode $textSearchMode): string
    {
        throw new NotSupportedException(self::FULLTEXT_NOT_SUPPORTED_MESSAGE);
    }

    #[\Override]
    public function opDecryptFunction(string $column, string $initializationVectorColumn): string
    {
        throw new NotSupportedException(self::ENCRYPTION_NOT_SUPPORTED_MESSAGE);
    }

    #[\Override]
    public function opJsonExtract(string $column, Placeholder|string $path, JsonValueType $jsonValueType, ?string $columnAlias = null): string
    {
        $extraction = $this->opJsonExtractFunction($column, $path);
        $typedExtraction = match ($jsonValueType) {
            JsonValueType::json => $extraction,
            JsonValueType::string => 'CAST' . $this->openBlock() . $extraction . ' AS TEXT' . $this->closeBlock(),
            JsonValueType::integer => 'CAST' . $this->openBlock() . $extraction . ' AS INTEGER' . $this->closeBlock(),
            JsonValueType::decimal => 'CAST' . $this->openBlock() . $extraction . ' AS REAL' . $this->closeBlock(),
            JsonValueType::boolean => $this->openBlock() . 'JSON_TYPE' . $this->openBlock() . $this->escapeColumn($column) . ', ' . $this->escapeJsonPath($path) . $this->closeBlock() . " = 'true'" . $this->closeBlock(),
        };
        if ($columnAlias !== null) {
            $typedExtraction .= ' as ' . $this->escapeColumn($columnAlias);
        }
        return $typedExtraction;
    }

    private function opJsonExtractFunction(string $column, Placeholder|string $path): string
    {
        return 'JSON_EXTRACT' . $this->openBlock() . $this->escapeColumn($column) . ', ' . $this->escapeJsonPath($path) . $this->closeBlock();
    }

    #[\Override]
    public function opJsonContains(string $column, Placeholder|string $value, JsonValueType $jsonValueType, Placeholder|string|null $path = null): string
    {
        $escapedValue = $this->escapeValue($value);
        $candidate = match ($jsonValueType) {
            JsonValueType::json => $escapedValue,
            JsonValueType::string => 'JSON_QUOTE' . $this->openBlock() . $escapedValue . $this->closeBlock(),
            JsonValueType::integer, JsonValueType::decimal => 'CAST' . $this->openBlock() . $escapedValue . ' AS TEXT' . $this->closeBlock(),
            JsonValueType::boolean => 'IIF' . $this->openBlock() . $escapedValue . ", 'true', 'false'" . $this->closeBlock(),
        };
        $arguments = $this->escapeColumn($column) . ', ' . $candidate;
        if ($path !== null) {
            $arguments .= ', ' . $this->escapeJsonPath($path);
        }
        return 'JSON_CONTAINS' . $this->openBlock() . $arguments . $this->closeBlock();
    }

    #[\Override]
    public function opJsonContainsPath(string $column, Placeholder|string $path): string
    {
        return 'JSON_TYPE' . $this->openBlock() . $this->escapeColumn($column) . ', ' . $this->escapeJsonPath($path) . $this->closeBlock() . ' IS NOT NULL';
    }

    #[\Override]
    public function opJsonIsNull(string $column, Placeholder|string $path): string
    {
        return 'JSON_TYPE' . $this->openBlock() . $this->escapeColumn($column) . ', ' . $this->escapeJsonPath($path) . $this->closeBlock() . " = 'null'";
    }

    /**
     * Implementa l'operatore REGEXP di SQLite richiamando PCRE. Come MySQL, la ricerca
     * non distingue maiuscole e minuscole ed è Unicode.
     */
    private function regexp(?string $pattern, ?string $value): ?int
    {
        if (($pattern === null) || ($value === null)) {
            return null;
        }
        $regularExpression = '#' . str_replace('#', '\\#', $pattern) . '#iu';
        $result = @preg_match($regularExpression, $value);
        if ($result === false) {
            throw new AdapterException('Invalid regular expression: ' . $pattern);
        }
        return $result;
    }

    /**
     * Emula JSON_CONTAINS(target, candidate[, path]) di MySQL con le stesse regole di
     * contenimento. Restituisce NULL se il path non esiste, come la funzione MySQL.
     */
    private function jsonContains(?string $target, ?string $candidate, ?string $path = null): ?int
    {
        if (($target === null) || ($candidate === null) || (($path === null) && (func_num_args() === 3))) {
            return null;
        }
        try {
            $targetDocument = json_decode($target, false, 512, JSON_THROW_ON_ERROR);
            $candidateDocument = json_decode($candidate, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new AdapterException('Invalid JSON document: ' . $exception->getMessage(), 0, $exception);
        }
        if ($path !== null) {
            [$found, $targetDocument] = $this->extractJsonPath($targetDocument, $path);
            if (!$found) {
                return null;
            }
        }
        return self::jsonContainsValue($targetDocument, $candidateDocument) ? 1 : 0;
    }

    /**
     * @return array{0: bool, 1: mixed} Il primo elemento indica se il path esiste.
     */
    private function extractJsonPath(mixed $document, string $path): array
    {
        if (($path === '') || ($path[0] !== '$')) {
            throw new AdapterException('Invalid JSON path: ' . $path);
        }
        $segments = [];
        $offset = 1;
        $length = strlen($path);
        while ($offset < $length) {
            $character = $path[$offset];
            if ($character === '.') {
                $offset++;
                if (($offset < $length) && ($path[$offset] === '"')) {
                    [$key, $offset] = $this->readQuotedJsonPathKey($path, $offset);
                } else {
                    if (preg_match('/\G[A-Za-z_][A-Za-z0-9_]*/', $path, $matches, 0, $offset) !== 1) {
                        throw new AdapterException('Invalid JSON path: ' . $path);
                    }
                    $key = $matches[0];
                    $offset += strlen($key);
                }
                $segments[] = ['key', $key];
            } elseif ($character === '[') {
                $closingBracket = strpos($path, ']', $offset);
                if ($closingBracket === false) {
                    throw new AdapterException('Invalid JSON path: ' . $path);
                }
                $index = substr($path, $offset + 1, $closingBracket - $offset - 1);
                if (preg_match('/^[0-9]+$/', $index) !== 1) {
                    throw new AdapterException('Invalid JSON path: ' . $path);
                }
                $segments[] = ['index', (int) $index];
                $offset = $closingBracket + 1;
            } else {
                throw new AdapterException('Invalid JSON path: ' . $path);
            }
        }
        $current = $document;
        foreach ($segments as [$type, $segment]) {
            if ($type === 'key') {
                if (!($current instanceof \stdClass) || !property_exists($current, $segment)) {
                    return [false, null];
                }
                $current = $current->$segment;
            } else {
                if (!is_array($current) || !array_key_exists($segment, $current)) {
                    return [false, null];
                }
                $current = $current[$segment];
            }
        }
        return [true, $current];
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function readQuotedJsonPathKey(string $path, int $offset): array
    {
        $offset++;
        $length = strlen($path);
        $key = '';
        while ($offset < $length) {
            $character = $path[$offset];
            if ($character === '\\') {
                $offset++;
                if ($offset >= $length) {
                    break;
                }
                $key .= $path[$offset];
                $offset++;
            } elseif ($character === '"') {
                return [$key, $offset + 1];
            } else {
                $key .= $character;
                $offset++;
            }
        }
        throw new AdapterException('Invalid JSON path: ' . $path);
    }

    private static function jsonContainsValue(mixed $target, mixed $candidate): bool
    {
        if (is_array($target)) {
            if (is_array($candidate)) {
                foreach ($candidate as $candidateElement) {
                    if (!self::jsonArrayContainsValue($target, $candidateElement)) {
                        return false;
                    }
                }
                return true;
            }
            return self::jsonArrayContainsValue($target, $candidate);
        }
        if ($candidate instanceof \stdClass) {
            if (!($target instanceof \stdClass)) {
                return false;
            }
            foreach (get_object_vars($candidate) as $key => $value) {
                if (!property_exists($target, $key) || !self::jsonContainsValue($target->$key, $value)) {
                    return false;
                }
            }
            return true;
        }
        if (is_array($candidate) || ($target instanceof \stdClass)) {
            return false;
        }
        if (is_int($candidate) || is_float($candidate)) {
            if (!is_int($target) && !is_float($target)) {
                return false;
            }
            if (is_int($target) && is_int($candidate)) {
                return $target === $candidate;
            }
            return (float) $target == (float) $candidate;
        }
        if (is_bool($candidate)) {
            return is_bool($target) && ($target === $candidate);
        }
        if ($candidate === null) {
            return $target === null;
        }
        return is_string($target) && ($target === $candidate);
    }

    private static function jsonArrayContainsValue(array $target, mixed $candidate): bool
    {
        foreach ($target as $targetElement) {
            if (self::jsonContainsValue($targetElement, $candidate)) {
                return true;
            }
        }
        return false;
    }
}
