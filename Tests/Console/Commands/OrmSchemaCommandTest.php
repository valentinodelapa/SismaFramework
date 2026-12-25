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

namespace SismaFramework\Tests\Console\Commands;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\Commands\OrmSchemaCommand;
use SismaFramework\Console\Services\Schema\SchemaManager;
use SismaFramework\Console\Services\Schema\SchemaPlan;

/**
 * @author Valentino de Lapa
 */
class OrmSchemaCommandTest extends TestCase
{

    private function runCommand(OrmSchemaCommand $command): array
    {
        ob_start();
        $result = $command->run();
        return [$result, ob_get_clean()];
    }

    public function testCommandNameIsDeclaredByAttribute(): void
    {
        $this->assertSame('orm-schema', (new \ReflectionClass(OrmSchemaCommand::class))->getAttributes(AsCommand::class)[0]->newInstance()->name);
    }

    public function testHelp(): void
    {
        $command = new OrmSchemaCommand($this->createStub(SchemaManager::class));
        $command->setOptions(['help' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString('--dry-run', $output);
        $this->assertStringContainsString('--output=<file>', $output);
        $this->assertStringContainsString('--empty-database', $output);
        $this->assertStringContainsString('--sync', $output);
        $this->assertStringContainsString('--destructive', $output);
        $this->assertStringContainsString('orm-schema [<module>]', $output);
    }

    public function testDryRunPrintsPlannedStatementsWithoutExecutingThem(): void
    {
        $schemaManagerMock = $this->createMock(SchemaManager::class);
        $schemaManagerMock->expects($this->once())
                ->method('plan')
                ->with('SismaFramework')
                ->willReturn(new SchemaPlan(['CREATE TABLE a', 'ALTER TABLE a'], ['a'], []));
        $schemaManagerMock->expects($this->never())->method('apply');
        $command = new OrmSchemaCommand($schemaManagerMock);
        $command->setArguments(['0' => 'SismaFramework']);
        $command->setOptions(['dry-run' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString("CREATE TABLE a;\n\nALTER TABLE a;\n", $output);
    }

    public function testDryRunOnUpToDateDatabase(): void
    {
        $schemaManagerStub = $this->createStub(SchemaManager::class);
        $schemaManagerStub->method('plan')->willReturn(new SchemaPlan([], [], ['a']));
        $command = new OrmSchemaCommand($schemaManagerStub);
        $command->setOptions(['dry-run' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString('The database is up to date', $output);
    }

    public function testOutputWritesPlannedStatementsToFile(): void
    {
        $outputFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('schema_', true) . '.sql';
        $schemaManagerMock = $this->createMock(SchemaManager::class);
        $schemaManagerMock->method('plan')->willReturn(new SchemaPlan(['CREATE TABLE a'], ['a'], []));
        $schemaManagerMock->expects($this->never())->method('apply');
        $command = new OrmSchemaCommand($schemaManagerMock);
        $command->setOptions(['output' => $outputFile]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString('SQL script written to ' . $outputFile, $output);
        $this->assertSame("CREATE TABLE a;\n", file_get_contents($outputFile));
        unlink($outputFile);
    }

    public function testEmptyDatabasePrintsScriptOfEveryTableWithoutPlanning(): void
    {
        $schemaManagerMock = $this->createMock(SchemaManager::class);
        $schemaManagerMock->expects($this->once())
                ->method('generateEmptyDatabaseStatements')
                ->with('SismaFramework')
                ->willReturn(['CREATE TABLE a', 'CREATE TABLE b']);
        $schemaManagerMock->expects($this->never())->method('plan');
        $command = new OrmSchemaCommand($schemaManagerMock);
        $command->setArguments(['0' => 'SismaFramework']);
        $command->setOptions(['empty-database' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString("CREATE TABLE a;\n\nCREATE TABLE b;\n", $output);
    }

    public function testEmptyDatabaseWritesScriptToFile(): void
    {
        $outputFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('schema_', true) . '.sql';
        $schemaManagerStub = $this->createStub(SchemaManager::class);
        $schemaManagerStub->method('generateEmptyDatabaseStatements')->willReturn(['CREATE TABLE a']);
        $command = new OrmSchemaCommand($schemaManagerStub);
        $command->setOptions(['empty-database' => true, 'output' => $outputFile]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertSame("CREATE TABLE a;\n", file_get_contents($outputFile));
        unlink($outputFile);
    }

    public function testOutputToUnwritableFileFails(): void
    {
        $schemaManagerStub = $this->createStub(SchemaManager::class);
        $schemaManagerStub->method('plan')->willReturn(new SchemaPlan(['CREATE TABLE a'], ['a'], []));
        $command = new OrmSchemaCommand($schemaManagerStub);
        $command->setOptions(['output' => sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('missing_', true) . DIRECTORY_SEPARATOR . 'schema.sql']);

        [$result, $output] = @$this->runCommand($command);

        $this->assertFalse($result);
        $this->assertStringContainsString('Unable to write the SQL script', $output);
    }

    public function testExecutionAppliesPlanAndReportsCreatedAndExistingTables(): void
    {
        $plan = new SchemaPlan(['CREATE TABLE base_sample'], ['base_sample', 'referenced_sample'], ['other_sample']);
        $schemaManagerMock = $this->createMock(SchemaManager::class);
        $schemaManagerMock->expects($this->once())->method('plan')->with(null)->willReturn($plan);
        $schemaManagerMock->expects($this->once())->method('apply')->with($plan);
        $command = new OrmSchemaCommand($schemaManagerMock);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString('created: base_sample, referenced_sample', $output);
        $this->assertStringContainsString('already existing (left untouched): other_sample', $output);
        $this->assertStringContainsString('Schema created successfully.', $output);
    }

    public function testExecutionWithoutEntities(): void
    {
        $schemaManagerStub = $this->createStub(SchemaManager::class);
        $schemaManagerStub->method('plan')->willReturn(new SchemaPlan([], [], []));
        $command = new OrmSchemaCommand($schemaManagerStub);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString('No entities found.', $output);
    }

    public function testSyncAppliesSynchronizationPlanAndReportsSkippedChangesAndNotices(): void
    {
        $plan = new SchemaPlan(['ALTER TABLE a'], ['new_table'], ['same_table'], ['a'], ['drop the undeclared column a.legacy'], ['the table a uses latin1']);
        $schemaManagerMock = $this->createMock(SchemaManager::class);
        $schemaManagerMock->expects($this->once())->method('planSynchronization')->with('SismaFramework', false)->willReturn($plan);
        $schemaManagerMock->expects($this->never())->method('plan');
        $schemaManagerMock->expects($this->once())->method('apply')->with($plan);
        $command = new OrmSchemaCommand($schemaManagerMock);
        $command->setArguments(['0' => 'SismaFramework']);
        $command->setOptions(['sync' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString('created: new_table', $output);
        $this->assertStringContainsString('altered: a', $output);
        $this->assertStringContainsString('already up to date: same_table', $output);
        $this->assertStringContainsString("use --destructive to apply them):" . PHP_EOL . "  - drop the undeclared column a.legacy", $output);
        $this->assertStringContainsString("Differences that are not modified:" . PHP_EOL . "  - the table a uses latin1", $output);
        $this->assertStringContainsString('Schema synchronized successfully.', $output);
    }

    public function testSyncWithDestructiveIncludesDestructiveChanges(): void
    {
        $schemaManagerMock = $this->createMock(SchemaManager::class);
        $schemaManagerMock->expects($this->once())->method('planSynchronization')->with(null, true)->willReturn(new SchemaPlan([], [], ['a']));
        $command = new OrmSchemaCommand($schemaManagerMock);
        $command->setOptions(['sync' => true, 'destructive' => true]);

        [$result] = $this->runCommand($command);

        $this->assertTrue($result);
    }

    public function testSyncDryRunPrintsStatementsAndSkippedChangesWithoutApplying(): void
    {
        $schemaManagerMock = $this->createMock(SchemaManager::class);
        $schemaManagerMock->method('planSynchronization')->willReturn(new SchemaPlan(['ALTER TABLE a'], [], [], ['a'], ['drop the undeclared column a.legacy']));
        $schemaManagerMock->expects($this->never())->method('apply');
        $command = new OrmSchemaCommand($schemaManagerMock);
        $command->setOptions(['sync' => true, 'dry-run' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertTrue($result);
        $this->assertStringContainsString("ALTER TABLE a;\n", $output);
        $this->assertStringContainsString('drop the undeclared column a.legacy', $output);
    }

    public function testDestructiveRequiresSync(): void
    {
        $schemaManagerMock = $this->createMock(SchemaManager::class);
        $schemaManagerMock->expects($this->never())->method('plan');
        $schemaManagerMock->expects($this->never())->method('planSynchronization');
        $command = new OrmSchemaCommand($schemaManagerMock);
        $command->setOptions(['destructive' => true]);

        [$result, $output] = $this->runCommand($command);

        $this->assertFalse($result);
        $this->assertStringContainsString('only together with --sync', $output);
    }
}
