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

namespace SismaFramework\Orm\ResultSets;

use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\BaseClasses\BaseResultSet;
use SismaFramework\Orm\ExtendedClasses\StandardEntity;

/**
 * Result set per SQLite.
 *
 * PDO_SQLITE non supporta i cursori scorrevoli e rowCount() non restituisce il numero di
 * righe di una SELECT: le righe vengono quindi lette tutte alla costruzione del result set,
 * così da mantenere numRows(), la navigazione tramite seek() e rewind() come per MySQL.
 *
 * @author Valentino de Lapa
 */
class ResultSetSqlite extends BaseResultSet
{

    protected array $rows = [];

    public function __construct(\PDOStatement $result)
    {
        $this->rows = $result->fetchAll(\PDO::FETCH_OBJ);
        parent::__construct();
    }

    public function numRows(): int
    {
        return count($this->rows);
    }

    public function release(): void
    {
        parent::release();
        $this->rows = [];
    }

    public function fetch(bool $autoNext = true): null|StandardEntity|BaseEntity
    {
        if (($this->currentRecord >= 0) && ($this->currentRecord <= $this->maxRecord)) {
            $dbdata = $this->rows[$this->currentRecord];
            if ($autoNext) {
                $this->next();
            }
            return $this->hydrate($dbdata);
        } else {
            return null;
        }
    }
}
