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

namespace SismaFramework\Console\HelperClasses\Dispatcher;

use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\BaseClasses\BaseCommand;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
final readonly class RegisteredCommand
{

    public function __construct(
            public AsCommand $definition,
            public string $className,
            public string $module,
            public ?BaseCommand $instance = null)
    {
        
    }

    public function matches(string $commandName, ?string $moduleFilter): bool
    {
        return ($this->definition->name === $commandName) && (($moduleFilter === null) || ($this->module === $moduleFilter));
    }

    public function getUsageLine(): string
    {
        $usageLine = '  ' . $this->definition->name;
        if ($this->definition->arguments !== '') {
            $usageLine .= ' ' . $this->definition->arguments;
        }
        if ($this->definition->description !== '') {
            $usageLine .= ' - ' . $this->definition->description;
        }
        return $usageLine;
    }
}
