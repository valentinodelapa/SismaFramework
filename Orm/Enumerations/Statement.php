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

namespace SismaFramework\Orm\Enumerations;

/**
 *
 * @author Valentino de Lapa
 */
enum Statement
{
    
    use \SismaFramework\Orm\Traits\OrmKeyword;

    case delete;
    case insert;
    case select;
    case set;
    case update;
    
    #[\Override]
    public function getAdapterVersion(AdapterType $adapterType): string
    {
        return match ($this) {
            self::delete => match ($adapterType) {
                AdapterType::mysql => 'DELETE FROM',
                AdapterType::sqlite => 'DELETE FROM',
            },
            self::insert => match ($adapterType) {
                AdapterType::mysql => 'INSERT INTO',
                AdapterType::sqlite => 'INSERT INTO',
            },
            self::select => match ($adapterType) {
                AdapterType::mysql => 'SELECT',
                AdapterType::sqlite => 'SELECT',
            },
            self::set => match ($adapterType) {
                AdapterType::mysql => 'SET',
                AdapterType::sqlite => 'SET',
            },
            self::update => match ($adapterType) {
                AdapterType::mysql => 'UPDATE',
                AdapterType::sqlite => 'UPDATE',
            },
        };
    }
}
