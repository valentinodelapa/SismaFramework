<?php

/*
 * Questo file contiene codice derivato dalla libreria SimpleORM
 * (https://github.com/davideairaghi/php) rilasciata sotto licenza Apache License 2.0
 * (fare riferimento alla licenza in third-party-licenses/SimpleOrm/LICENSE).
 *
 * Copyright (c) 2015-present Davide Airaghi.
 *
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
 *
 * MODIFICHE APPORTATE A QUESTO FILE RISPETTO AL CODICE ORIGINALE DI SIMPLEORM\ADAPTERS\ADAPTERMYSQL:
 * - Estrazione in una classe base astratta della parte comune agli adapter basati su PDO (v12.22.0).
 * - Modifica del namespace per l'integrazione nel SismaFramework.
 * - Implementazione della forte tipizzazione per proprietà e parametri.
 * - Implementazione del metodo translateDataType() per mappatura tra DataType enum e tipi PDO.
 * - Implementazione del metodo parseBind() per elaborazione automatica dei parametri di binding.
 * - Implementazione del metodo parseGenericBindType() per rilevamento automatico del tipo di dato.
 * - Introduzione dei metodi astratti createConnection() e createResultSet() per le parti specifiche di ogni DBMS.
 * - Utilizzo dell'attributo #[\Override] per esplicitare i metodi sovrascritti (PHP 8.3+).
 */

namespace SismaFramework\Orm\BaseClasses;

use SismaFramework\Orm\BaseClasses\BaseAdapter;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\BaseClasses\BaseResultSet;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;
use SismaFramework\Orm\Enumerations\ComparisonOperator;
use SismaFramework\Orm\Enumerations\DataType;
use SismaFramework\Orm\Enumerations\Placeholder;
use SismaFramework\Orm\Exceptions\AdapterException;

/**
 * @internal
 * @author Valentino de Lapa
 */
abstract class BasePdoAdapter extends BaseAdapter
{

    #[\Override]
    public function connect(#[\SensitiveParameter] array $options = []): void
    {
        if (static::$connection === null) {
            static::$connection = $this->createConnection($options);
        }
    }

    abstract protected function createConnection(#[\SensitiveParameter] array $options): \PDO;

    protected function extractDriverOptions(#[\SensitiveParameter] array $options): array
    {
        return array_filter($options, is_int(...), ARRAY_FILTER_USE_KEY);
    }

    #[\Override]
    public function close(): void
    {
        static::$connection = null;
        $this->isConnected = false;
    }

    protected function translateDataType(DataType $ormType): int|false
    {
        return match ($ormType) {
            DataType::typeBoolean => \PDO::PARAM_BOOL,
            DataType::typeNull => \PDO::PARAM_NULL,
            DataType::typeInteger, DataType::typeEntity => \PDO::PARAM_INT,
            DataType::typeEnumeration, DataType::typeString, DataType::typeDecimal, DataType::typeDate, DataType::typeJson => \PDO::PARAM_STR,
            DataType::typeBinary => \PDO::PARAM_LOB,
            DataType::typeStatement => \PDO::PARAM_STMT,
            DataType::typeGeneric => false,
        };
    }

    protected function parseBind(array &$bindValues = [], array &$bindTypes = []): void
    {
        foreach ($bindValues as $key => $value) {
            if (!isset($bindTypes[$key])) {
                $bindTypes[$key] = DataType::typeGeneric;
            }
            if ($bindTypes[$key] === DataType::typeGeneric) {
                $bindTypes[$key] = $this->parseGenericBindType($value);
            }
            $this->checkJsonBindValue($bindTypes[$key], $value);
            $bindTypes[$key] = $this->translateDataType($bindTypes[$key]);
        }
        if (array_key_exists(0, $bindValues)) {
            $this->incrementIndexedArrayKey($bindValues, $bindTypes);
        }
    }

    private function checkJsonBindValue(DataType $bindType, mixed $value): void
    {
        if (($bindType === DataType::typeJson) && (is_bool($value) || is_array($value))) {
            throw new AdapterException('A value bound as JSON must be a JSON string or a SismaJson, ' . get_debug_type($value) . ' given');
        }
    }

    private function parseGenericBindType(mixed $value): DataType
    {
        if (is_int($value)) {
            return DataType::typeInteger;
        } elseif (is_float($value)) {
            return DataType::typeDecimal;
        } elseif (is_string($value)) {
            return DataType::typeString;
        } elseif (is_bool($value)) {
            return DataType::typeBoolean;
        } elseif ($value instanceof BaseEntity) {
            return DataType::typeEntity;
        } elseif (is_subclass_of($value, \UnitEnum::class)) {
            return DataType::typeEnumeration;
        } elseif ($value instanceof SismaDateTime) {
            return DataType::typeDate;
        } elseif ($value instanceof SismaJson) {
            return DataType::typeJson;
        } elseif ($value === null) {
            return DataType::typeNull;
        } else {
            return DataType::typeGeneric;
        }
    }

    private function incrementIndexedArrayKey(array &$bindValues = [], array &$bindTypes = []): void
    {
        $temporanyValues = $temporanyTypes = [];
        foreach ($bindValues as $key => $value) {
            if (is_int($key)) {
                $temporanyValues[$key + 1] = $value;
                $temporanyTypes[$key + 1] = $bindTypes[$key];
            } else {
                $temporanyValues[$key] = $value;
                $temporanyTypes[$key] = $bindTypes[$key];
            }
        }
        $bindValues = $temporanyValues;
        $bindTypes = $temporanyTypes;
    }

    #[\Override]
    protected function selectToDelegateAdapter(string $cmd, array $bindValues = [], array $bindTypes = []): ?BaseResultSet
    {
        if (!static::$connection) {
            return null;
        }
        $statement = static::$connection->prepare($cmd, $this->getSelectStatementOptions());
        $this->bindStatementParameters($statement, $bindValues, $bindTypes);
        $statement->execute();
        return $this->createResultSet($statement);
    }

    protected function getSelectStatementOptions(): array
    {
        return [\PDO::ATTR_CURSOR => \PDO::CURSOR_SCROLL];
    }

    abstract protected function createResultSet(\PDOStatement $statement): BaseResultSet;

    private function bindStatementParameters(\PDOStatement $statement, array &$bindValues, array &$bindTypes): void
    {
        $this->parseBind($bindValues, $bindTypes);
        foreach ($bindValues as $key => &$value) {
            if ($bindTypes[$key] !== false) {
                $statement->bindParam($key, $value, $bindTypes[$key]);
            } else {
                $statement->bindParam($key, $value);
            }
        }
    }

    #[\Override]
    protected function executeToDelegateAdapter(string $cmd, array $bindValues = [], array $bindTypes = []): bool
    {
        if (!static::$connection) {
            return false;
        }
        $statement = static::$connection->prepare($cmd);
        $this->bindStatementParameters($statement, $bindValues, $bindTypes);
        if ($statement->execute()) {
            return true;
        } else {
            $errorInfo = $statement->errorInfo();
            throw new AdapterException($errorInfo[0] . ' - ' . $errorInfo[2] . ' - ' . $cmd, (int) $errorInfo[1]);
        }
    }

    #[\Override]
    public function escapeValue(mixed $value, ?ComparisonOperator $operator = null): string
    {
        $value = parent::escapeValue($value, $operator);
        if (!in_array($operator, [ComparisonOperator::in, ComparisonOperator::notIn, ComparisonOperator::isNull, ComparisonOperator::isNotNull])) {
            if ($this->isPlaceholder($value)) {
                return $value;
            }
            $value = str_replace(array(chr(0)), "", $value);
        }
        return $value;
    }

    private function isPlaceholder(string $value): bool
    {
        return ($value === Placeholder::placeholder->getAdapterVersion($this->adapterType)) || preg_match('#^([\?\:])([0-9a-zA-Z]+)$#', $value) || preg_match('#^([\:])([0-9a-zA-Z]+)([\:])$#', $value);
    }

    #[\Override]
    protected function lastInsertIdToDelegateAdapter(): int
    {
        if (!static::$connection) {
            throw new AdapterException('DB: unable to read the last insert id without a connection');
        }
        $lastInsertId = static::$connection->lastInsertId();
        $validatedLastInsertId = filter_var($lastInsertId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($validatedLastInsertId === false) {
            throw new AdapterException('DB: invalid last insert id ' . var_export($lastInsertId, true) . ', the primary key must be generated by the database');
        }
        return $validatedLastInsertId;
    }

    #[\Override]
    protected function beginTransactionToDelegateAdapter(): bool
    {
        if (!static::$connection) {
            return false;
        }
        return static::$connection->beginTransaction();
    }

    #[\Override]
    protected function commitTransactionToDelegateAdapter(): bool
    {
        if (!static::$connection) {
            return false;
        }
        return static::$connection->commit();
    }

    #[\Override]
    protected function rollbackTransactionToDelegateAdapter(): bool
    {
        if (!static::$connection) {
            return false;
        }
        return static::$connection->rollBack();
    }

    #[\Override]
    public function getLastErrorMsg(): string
    {
        if (!static::$connection) {
            return '';
        }
        return implode('; ', static::$connection->errorInfo());
    }

    #[\Override]
    public function getLastErrorCode(): string
    {
        if (!static::$connection) {
            return '-1';
        }
        return static::$connection->errorCode() ?? '';
    }
}
