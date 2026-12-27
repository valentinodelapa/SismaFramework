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

namespace SismaFramework\Tests\Console\HelperClasses;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\BaseClasses\BaseCommand;
use SismaFramework\Console\HelperClasses\CommandDispatcher;
use SismaFramework\Core\HelperClasses\Config;

class CommandDispatcherTest extends TestCase
{

    private Config $configStub;

    protected function setUp(): void
    {
        $this->configStub = $this->createStub(Config::class);
        $this->configStub->method('__get')->willReturnMap([
            ['systemPath', '/nonexistent/path/'],
            ['system', 'SismaFramework'],
            ['rootPath', '/nonexistent/root/'],
            ['moduleFolders', []],
        ]);
    }

    public function testConstructorThrowsExceptionWithEmptyCommandParts(): void
    {
        $this->expectException(\RuntimeException::class);
        new CommandDispatcher([], $this->configStub);
    }

    public function testUsageListsEveryFrameworkCommand(): void
    {
        $frameworkConfigStub = $this->createStub(Config::class);
        $frameworkConfigStub->method('__get')->willReturnMap([
            ['systemPath', dirname(__DIR__, 3) . DIRECTORY_SEPARATOR],
            ['system', 'SismaFramework'],
            ['rootPath', '/nonexistent/root/'],
            ['moduleFolders', []],
        ]);
        try {
            new CommandDispatcher([], $frameworkConfigStub);
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException $exception) {
            preg_match_all('/^  (\S+).* - /m', $exception->getMessage(), $matches);
        }
        $declaredCommandNames = [];
        foreach (glob(dirname(__DIR__, 3) . '/Console/Commands/*Command.php') as $commandFile) {
            $commandReflection = new \ReflectionClass('SismaFramework\\Console\\Commands\\' . basename($commandFile, '.php'));
            $declaredCommandNames[] = $commandReflection->getAttributes(AsCommand::class)[0]->newInstance()->name;
        }
        $this->assertCount(6, $declaredCommandNames);
        $this->assertEqualsCanonicalizing($declaredCommandNames, $matches[1]);
    }

    public function testUsageShowsArgumentsAndDescriptionOfCommands(): void
    {
        $dispatcher = new CommandDispatcher(['cmd'], $this->configStub);
        $dispatcher->addCommandStrategy(new #[AsCommand('described', 'Describe the command', '<argument>')] class extends BaseCommand {

            protected function help(): string
            {
                return '';
            }

            protected function execute(): bool
            {
                return true;
            }
        });
        $usageMethod = new \ReflectionMethod($dispatcher, 'buildUsage');

        $this->assertStringContainsString('  described <argument> - Describe the command' . PHP_EOL, $usageMethod->invoke($dispatcher));
    }

    public function testCommandWithoutAttributeIsRejected(): void
    {
        $dispatcher = new CommandDispatcher(['cmd'], $this->configStub);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('must declare its name with the #[' . AsCommand::class . '] attribute');
        $dispatcher->addCommandStrategy(new class extends BaseCommand {

            protected function help(): string
            {
                return '';
            }

            protected function execute(): bool
            {
                return true;
            }
        });
    }

    public function testRunThrowsForUnknownCommand(): void
    {
        $dispatcher = new CommandDispatcher(['unknown-command'], $this->configStub);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Unknown command/');
        $dispatcher->run();
    }

    public function testAddCommandStrategyAndRun(): void
    {
        $command = $this->createRecordingCommand();
        $dispatcher = new CommandDispatcher(['cmd'], $this->configStub);
        $dispatcher->addCommandStrategy($command);

        $this->assertTrue($dispatcher->run());
        $this->assertSame(1, $command->runCount);
    }

    public function testCommandWithAnotherNameIsNotRun(): void
    {
        $command = $this->createRecordingCommand();
        $dispatcher = new CommandDispatcher(['other-cmd'], $this->configStub);
        $dispatcher->addCommandStrategy($command);

        try {
            $dispatcher->run();
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Unknown command', $exception->getMessage());
        }
        $this->assertSame(0, $command->runCount);
    }

    public function testRunDispatchesArgumentsAndOptionsToCommand(): void
    {
        $command = $this->createRecordingCommand();
        $dispatcher = new CommandDispatcher(['cmd', 'arg1', '--flag', '--key=value'], $this->configStub);
        $dispatcher->addCommandStrategy($command);
        $dispatcher->run();

        $this->assertSame(['0' => 'arg1'], $command->receivedArguments);
        $this->assertSame(['flag' => true, 'key' => 'value'], $command->receivedOptions);
    }

    public function testDiscoverySkipsNonExistentDirectories(): void
    {
        $dispatcher = new CommandDispatcher(['somecommand'], $this->configStub);
        $this->assertInstanceOf(CommandDispatcher::class, $dispatcher);
    }

    public function testDiscoveryFindsCommandsInSystemPath(): void
    {
        $tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sisma_sys_' . uniqid();
        $commandsDir = $tempRoot . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands';
        mkdir($commandsDir, 0755, true);

        $fqcn = 'SismaFakeSystem\\Console\\Commands\\SystemFakeCommand';
        file_put_contents($commandsDir . DIRECTORY_SEPARATOR . 'SystemFakeCommand.php', <<<'PHP'
<?php
namespace SismaFakeSystem\Console\Commands;
use SismaFramework\Console\BaseClasses\BaseCommand;
#[\SismaFramework\Console\Attributes\AsCommand('system-fake')]
class SystemFakeCommand extends BaseCommand {
    protected function help(): string { return ''; }
    protected function execute(): bool { return true; }
}
PHP);

        $autoloader = function (string $className) use ($fqcn, $commandsDir): void {
            if ($className === $fqcn) {
                require_once $commandsDir . DIRECTORY_SEPARATOR . 'SystemFakeCommand.php';
            }
        };
        spl_autoload_register($autoloader, true, true);

        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([
            ['systemPath', $tempRoot . DIRECTORY_SEPARATOR],
            ['system', 'SismaFakeSystem'],
            ['rootPath', '/nonexistent/'],
            ['moduleFolders', []],
        ]);

        $dispatcher = new CommandDispatcher(['system-fake'], $configStub);

        ob_start();
        $result = $dispatcher->run();
        ob_get_clean();

        spl_autoload_unregister($autoloader);
        unlink($commandsDir . DIRECTORY_SEPARATOR . 'SystemFakeCommand.php');
        rmdir($commandsDir);
        rmdir($tempRoot . DIRECTORY_SEPARATOR . 'Console');
        rmdir($tempRoot);

        $this->assertTrue($result);
    }

    public function testDiscoveryFindsCommandsInModuleFolders(): void
    {
        $tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sisma_mod_' . uniqid();
        $moduleName = 'FakeModule';
        $commandsDir = $tempRoot . DIRECTORY_SEPARATOR . $moduleName . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands';
        mkdir($commandsDir, 0755, true);

        $fqcn = 'FakeModule\\Console\\Commands\\ModuleFakeCommand';
        file_put_contents($commandsDir . DIRECTORY_SEPARATOR . 'ModuleFakeCommand.php', <<<'PHP'
<?php
namespace FakeModule\Console\Commands;
use SismaFramework\Console\BaseClasses\BaseCommand;
#[\SismaFramework\Console\Attributes\AsCommand('module-fake')]
class ModuleFakeCommand extends BaseCommand {
    protected function help(): string { return ''; }
    protected function execute(): bool { return true; }
}
PHP);

        $autoloader = function (string $className) use ($fqcn, $commandsDir): void {
            if ($className === $fqcn) {
                require_once $commandsDir . DIRECTORY_SEPARATOR . 'ModuleFakeCommand.php';
            }
        };
        spl_autoload_register($autoloader, true, true);

        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([
            ['systemPath', '/nonexistent/'],
            ['system', 'SismaFakeSystem'],
            ['rootPath', $tempRoot . DIRECTORY_SEPARATOR],
            ['moduleFolders', [$moduleName]],
        ]);

        $dispatcher = new CommandDispatcher(['module-fake'], $configStub);

        ob_start();
        $result = $dispatcher->run();
        ob_get_clean();

        spl_autoload_unregister($autoloader);
        unlink($commandsDir . DIRECTORY_SEPARATOR . 'ModuleFakeCommand.php');
        rmdir($commandsDir);
        rmdir($tempRoot . DIRECTORY_SEPARATOR . $moduleName . DIRECTORY_SEPARATOR . 'Console');
        rmdir($tempRoot . DIRECTORY_SEPARATOR . $moduleName);
        rmdir($tempRoot);

        $this->assertTrue($result);
    }

    public function testFirstMatchingCommandIsUsed(): void
    {
        $firstCommand = $this->createRecordingCommand();
        $secondCommand = $this->createRecordingCommand();
        $dispatcher = new CommandDispatcher(['cmd'], $this->configStub);
        $dispatcher->addCommandStrategy($firstCommand);
        $dispatcher->addCommandStrategy($secondCommand);
        $dispatcher->run();

        $this->assertSame(1, $firstCommand->runCount);
        $this->assertSame(0, $secondCommand->runCount);
    }

    public function testAddCommandStrategyWithModuleRunsNormally(): void
    {
        $command = $this->createRecordingCommand();
        $dispatcher = new CommandDispatcher(['cmd'], $this->configStub);
        $dispatcher->addCommandStrategy($command, 'SomeModule');

        $this->assertTrue($dispatcher->run());
        $this->assertSame(1, $command->runCount);
    }

    public function testModuleFilterRunsOnlyMatchingModuleCommand(): void
    {
        $commandA = $this->createRecordingCommand();
        $commandB = $this->createRecordingCommand();
        $dispatcher = new CommandDispatcher(['cmd', '--module=ModuleB'], $this->configStub);
        $dispatcher->addCommandStrategy($commandA, 'ModuleA');
        $dispatcher->addCommandStrategy($commandB, 'ModuleB');
        $dispatcher->run();

        $this->assertSame(0, $commandA->runCount);
        $this->assertSame(1, $commandB->runCount);
    }

    public function testModuleFilterSkipsAllCommandsWhenModuleNotFound(): void
    {
        $command = $this->createRecordingCommand();
        $dispatcher = new CommandDispatcher(['cmd', '--module=NonExistent'], $this->configStub);
        $dispatcher->addCommandStrategy($command, 'ModuleA');

        try {
            $dispatcher->run();
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Unknown command', $exception->getMessage());
        }
        $this->assertSame(0, $command->runCount);
    }

    public function testModuleFilterWithoutModuleOptionIgnoresModuleOwnership(): void
    {
        $commandA = $this->createRecordingCommand();
        $commandB = $this->createRecordingCommand();
        $dispatcher = new CommandDispatcher(['cmd'], $this->configStub);
        $dispatcher->addCommandStrategy($commandA, 'ModuleA');
        $dispatcher->addCommandStrategy($commandB, 'ModuleB');
        $dispatcher->run();

        $this->assertSame(1, $commandA->runCount);
        $this->assertSame(0, $commandB->runCount);
    }

    public function testDiscoveryFindsCommandsInUnconfiguredModuleFolders(): void
    {
        $tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sisma_uncfg_' . uniqid();
        $moduleName = 'UnconfiguredModule';
        $commandsDir = $tempRoot . DIRECTORY_SEPARATOR . $moduleName . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands';
        mkdir($commandsDir, 0755, true);

        $fqcn = 'UnconfiguredModule\\Console\\Commands\\UnconfiguredFakeCommand';
        file_put_contents($commandsDir . DIRECTORY_SEPARATOR . 'UnconfiguredFakeCommand.php', <<<'PHP'
<?php
namespace UnconfiguredModule\Console\Commands;
use SismaFramework\Console\BaseClasses\BaseCommand;
#[\SismaFramework\Console\Attributes\AsCommand('unconfigured-fake')]
class UnconfiguredFakeCommand extends BaseCommand {
    protected function help(): string { return ''; }
    protected function execute(): bool { return true; }
}
PHP);

        $autoloader = function (string $className) use ($fqcn, $commandsDir): void {
            if ($className === $fqcn) {
                require_once $commandsDir . DIRECTORY_SEPARATOR . 'UnconfiguredFakeCommand.php';
            }
        };
        spl_autoload_register($autoloader, true, true);

        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([
            ['systemPath', '/nonexistent/'],
            ['system', 'SismaFakeSystem'],
            ['rootPath', $tempRoot . DIRECTORY_SEPARATOR],
            ['moduleFolders', []],
        ]);

        $dispatcher = new CommandDispatcher(['unconfigured-fake'], $configStub);

        ob_start();
        $result = $dispatcher->run();
        ob_get_clean();

        spl_autoload_unregister($autoloader);
        unlink($commandsDir . DIRECTORY_SEPARATOR . 'UnconfiguredFakeCommand.php');
        rmdir($commandsDir);
        rmdir($tempRoot . DIRECTORY_SEPARATOR . $moduleName . DIRECTORY_SEPARATOR . 'Console');
        rmdir($tempRoot . DIRECTORY_SEPARATOR . $moduleName);
        rmdir($tempRoot);

        $this->assertTrue($result);
    }

    public function testModuleFilterSelectsUnconfiguredModuleOverConfiguredOne(): void
    {
        $tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sisma_prio_' . uniqid();
        $configuredModule = 'ConfiguredModule';
        $unconfiguredModule = 'UnconfiguredModule';

        foreach ([$configuredModule, $unconfiguredModule] as $module) {
            $dir = $tempRoot . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands';
            mkdir($dir, 0755, true);
            $className = $module . 'PrioCommand';
            $fqcn = $module . '\\Console\\Commands\\' . $className;
            file_put_contents($dir . DIRECTORY_SEPARATOR . $className . '.php', <<<PHP
<?php
namespace {$module}\\Console\\Commands;
use SismaFramework\\Console\\BaseClasses\\BaseCommand;
#[\\SismaFramework\\Console\\Attributes\\AsCommand('prio-cmd')]
class {$className} extends BaseCommand {
    protected function help(): string { return ''; }
    protected function execute(): bool { echo '{$module}'; return true; }
}
PHP);
            $autoloaders[$module] = function (string $cn) use ($fqcn, $dir, $className): void {
                if ($cn === $fqcn) {
                    require_once $dir . DIRECTORY_SEPARATOR . $className . '.php';
                }
            };
            spl_autoload_register($autoloaders[$module], true, true);
        }

        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([
            ['systemPath', '/nonexistent/'],
            ['system', 'SismaFakeSystem'],
            ['rootPath', $tempRoot . DIRECTORY_SEPARATOR],
            ['moduleFolders', [$configuredModule]],
        ]);

        $dispatcher = new CommandDispatcher(['prio-cmd', '--module=' . $unconfiguredModule], $configStub);

        ob_start();
        $result = $dispatcher->run();
        $output = ob_get_clean();

        foreach ($autoloaders as $autoloader) {
            spl_autoload_unregister($autoloader);
        }

        foreach ([$configuredModule, $unconfiguredModule] as $module) {
            $className = $module . 'PrioCommand';
            $dir = $tempRoot . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands';
            unlink($dir . DIRECTORY_SEPARATOR . $className . '.php');
            rmdir($dir);
            rmdir($tempRoot . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . 'Console');
            rmdir($tempRoot . DIRECTORY_SEPARATOR . $module);
        }
        rmdir($tempRoot);

        $this->assertTrue($result);
        $this->assertStringContainsString($unconfiguredModule, $output);
    }

    public function testModuleOptionSkipsTheCommandsOfOtherModules(): void
    {
        $tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sisma_skip_' . uniqid();
        $legacyCommandsDir = $tempRoot . DIRECTORY_SEPARATOR . 'LegacyModule' . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands';
        mkdir($legacyCommandsDir, 0755, true);
        file_put_contents($legacyCommandsDir . DIRECTORY_SEPARATOR . 'LegacyCommand.php', <<<'PHP'
<?php
namespace LegacyModule\Console\Commands;
use SismaFramework\Console\BaseClasses\BaseCommand;
class LegacyCommand extends BaseCommand {
    protected function help(): string { return ''; }
    protected function execute(): bool { return true; }
}
PHP);
        $autoloader = function (string $className) use ($legacyCommandsDir): void {
            if ($className === 'LegacyModule\\Console\\Commands\\LegacyCommand') {
                require_once $legacyCommandsDir . DIRECTORY_SEPARATOR . 'LegacyCommand.php';
            }
        };
        spl_autoload_register($autoloader, true, true);
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([
            ['systemPath', '/nonexistent/'],
            ['system', 'SismaFakeSystem'],
            ['rootPath', $tempRoot . DIRECTORY_SEPARATOR],
            ['moduleFolders', ['LegacyModule']],
        ]);

        try {
            $dispatcher = new CommandDispatcher(['cmd', '--module=SismaFakeSystem'], $configStub);
            $dispatcher->addCommandStrategy($this->createRecordingCommand(), 'SismaFakeSystem');
            $this->assertTrue($dispatcher->run());
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('upgrade <module> --to=13.0.0 --module=SismaFakeSystem');
            new CommandDispatcher(['cmd'], $configStub);
        } finally {
            spl_autoload_unregister($autoloader);
            unlink($legacyCommandsDir . DIRECTORY_SEPARATOR . 'LegacyCommand.php');
            rmdir($legacyCommandsDir);
            rmdir(dirname($legacyCommandsDir));
            rmdir(dirname($legacyCommandsDir, 2));
            rmdir($tempRoot);
        }
    }

    private function createRecordingCommand(): BaseCommand
    {
        return new #[AsCommand('cmd')] class extends BaseCommand {

            public int $runCount = 0;
            public array $receivedArguments = [];
            public array $receivedOptions = [];

            protected function help(): string
            {
                return '';
            }

            protected function execute(): bool
            {
                $this->runCount++;
                $this->receivedArguments = $this->arguments;
                $this->receivedOptions = $this->options;
                return true;
            }
        };
    }

    #[DataProvider('frameworkFolderConfigurationProvider')]
    public function testFrameworkCommandsAreDiscoveredOnlyOnce(array $moduleFolders): void
    {
        $tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sisma_once_' . uniqid();
        $systemName = 'SismaOnceSystem' . uniqid();
        $commandsDir = $tempRoot . DIRECTORY_SEPARATOR . $systemName . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands';
        mkdir($commandsDir, 0755, true);
        $fqcn = $systemName . '\\Console\\Commands\\CountedCommand';
        file_put_contents($commandsDir . DIRECTORY_SEPARATOR . 'CountedCommand.php', <<<PHP
<?php
namespace {$systemName}\\Console\\Commands;
use SismaFramework\\Console\\Attributes\\AsCommand;
use SismaFramework\\Console\\BaseClasses\\BaseCommand;
#[AsCommand('counted-command', 'Counted command')]
class CountedCommand extends BaseCommand {
    protected function help(): string { return ''; }
    protected function execute(): bool { return true; }
}
PHP);
        $autoloader = function (string $className) use ($fqcn, $commandsDir): void {
            if ($className === $fqcn) {
                require_once $commandsDir . DIRECTORY_SEPARATOR . 'CountedCommand.php';
            }
        };
        spl_autoload_register($autoloader, true, true);
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([
            ['systemPath', $tempRoot . DIRECTORY_SEPARATOR . $systemName . DIRECTORY_SEPARATOR],
            ['system', $systemName],
            ['rootPath', $tempRoot . DIRECTORY_SEPARATOR],
            ['moduleFolders', array_map(fn(string $moduleFolder): string => str_replace('{system}', $systemName, $moduleFolder), $moduleFolders)],
        ]);

        try {
            new CommandDispatcher([], $configStub);
            $usage = '';
        } catch (\RuntimeException $exception) {
            $usage = $exception->getMessage();
        } finally {
            spl_autoload_unregister($autoloader);
            unlink($commandsDir . DIRECTORY_SEPARATOR . 'CountedCommand.php');
            rmdir($commandsDir);
            rmdir(dirname($commandsDir));
            rmdir($tempRoot . DIRECTORY_SEPARATOR . $systemName);
            rmdir($tempRoot);
        }

        $this->assertSame(1, substr_count($usage, 'counted-command'));
    }

    public static function frameworkFolderConfigurationProvider(): array
    {
        return [
            'framework folder not configured' => [[]],
            'framework folder configured' => [['{system}']],
        ];
    }
}
