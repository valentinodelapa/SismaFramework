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

namespace SismaFramework\Console\Commands;

use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\BaseClasses\BaseCommand;
use SismaFramework\Console\Services\Schema\SchemaManager;
use SismaFramework\Console\Services\Schema\SchemaPlan;

/**
 * @author Valentino de Lapa
 */
#[AsCommand('orm-schema', 'Create the database tables of the entities of each module', '[<module>]')]
class OrmSchemaCommand extends BaseCommand
{

    public function __construct(private SchemaManager $schemaManager = new SchemaManager())
    {
        
    }

    #[\Override]
    protected function help(): string
    {
        return <<<OUTPUT
Usage: php SismaFramework/Console/sisma orm-schema [<module>] [options]

Creates the tables of the entities of each module that do not exist yet in the database,
with their indexes (#[Index] attributes) and foreign keys. Existing tables are left untouched.

Arguments:
  module             Limit the operation to the entities of the given module

Options:
  --dry-run          Print the SQL statements that would be executed on the database, without executing them
  --output=<file>    Write the SQL statements that would be executed on the database to the given file, without executing them
  --empty-database   Generate the SQL script of every table for an empty database, without connecting to the database;
                     the script is printed, or written to the file given with --output
OUTPUT;
    }

    #[\Override]
    protected function execute(): bool
    {
        $module = $this->getArgument('0');
        if ($this->getOption('empty-database') !== null) {
            return $this->deliverStatements($this->schemaManager->generateEmptyDatabaseStatements($module));
        }
        $plan = $this->schemaManager->plan($module);
        if (($this->getOption('output') !== null) || ($this->getOption('dry-run') !== null)) {
            return $this->deliverStatements($plan->statements);
        }
        return $this->applyPlan($plan);
    }

    private function deliverStatements(array $statements): bool
    {
        $outputFile = $this->getOption('output');
        $script = empty($statements) ? '' : implode(";\n\n", $statements) . ";\n";
        if ($outputFile === null) {
            $this->output(empty($statements) ? 'The database is up to date: there are no statements to execute.' : $script);
            return true;
        } elseif (file_put_contents($outputFile, $script) === false) {
            $this->output('Unable to write the SQL script to ' . $outputFile);
            return false;
        }
        $this->output('SQL script written to ' . $outputFile);
        return true;
    }

    private function applyPlan(SchemaPlan $plan): bool
    {
        $this->output('Creating the tables of the entities...');
        $this->schemaManager->apply($plan);
        if (empty($plan->createdTableNames) && empty($plan->existingTableNames)) {
            $this->output('No entities found.');
        }
        $this->outputTableNames('created', $plan->createdTableNames);
        $this->outputTableNames('already existing (left untouched)', $plan->existingTableNames);
        $this->output('Schema created successfully.');
        return true;
    }

    private function outputTableNames(string $label, array $tableNames): void
    {
        if (empty($tableNames) === false) {
            $this->output($label . ': ' . implode(', ', $tableNames));
        }
    }
}
