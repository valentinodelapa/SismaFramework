<?php

/*
 * The MIT License
 *
 * Copyright 2024 valen.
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

namespace SismaFramework\Console\HelperClasses;

use SismaFramework\Console\BaseClasses\BaseCommand;
use SismaFramework\Console\HelperClasses\Dispatcher\CommandFactory;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\ModuleManager;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class CommandDispatcher
{

    private Config $config;
    private string $command;
    private array $commandParts;
    private array $commandList = [];
    private array $commandModules = [];
    private array $arguments = [];
    private array $options = [];

    public function __construct(array $commandParts, ?Config $config = null)
    {
        $this->config = $config ?? Config::getInstance();
        $this->command = array_shift($commandParts) ?? '';
        $this->commandParts = $commandParts;
        $this->discoverCommands();
    }

    public function addCommandStrategy(BaseCommand $command, string $module = ''): void
    {
        $this->commandList[] = $command;
        $this->commandModules[] = $module;
    }

    public function run(): bool
    {
        if ($this->command === '') {
            echo $this->buildUsage() . PHP_EOL;
            return true;
        }
        $moduleFilter = $this->extractModuleOption();
        foreach ($this->commandList as $index => $command) {
            if ($command->checkCompatibility($this->command)) {
                if ($moduleFilter !== null && $this->commandModules[$index] !== $moduleFilter) {
                    continue;
                }
                $this->sortCommandParts();
                $command->setArguments($this->arguments);
                $command->setOptions($this->options);
                ModuleManager::setApplicationModuleByClassName($command::class);
                return $command->run();
            }
        }
        throw new \RuntimeException("Unknown command: " . $this->command . PHP_EOL);
    }

    private function buildUsage(): string
    {
        return <<<USAGE
Usage: php SismaFramework/Console/sisma <command> [arguments] [options]
Available commands:
  install <projectName> - Install a new project
  scaffold <entity> <module> - Generate scaffolding for an entity
  fixtures - Execute the fixtures of the configured modules
  upgrade <module> --to=VERSION - Upgrade a module to a new framework major version
Type 'php SismaFramework/Console/sisma <command> --help' for more information about a command
USAGE;
    }

    private function extractModuleOption(): ?string
    {
        foreach ($this->commandParts as $part) {
            if (str_starts_with($part, '--module=')) {
                return substr($part, 9);
            }
        }
        return null;
    }

    private function discoverCommands(): void
    {
        $factory = new CommandFactory();
        foreach ($this->getModuleFoldersWithoutSystem() as $moduleFolder) {
            $this->discoverFromDirectory(
                $this->config->rootPath . $moduleFolder . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands',
                $moduleFolder . '\\Console\\Commands',
                $factory,
                $moduleFolder
            );
        }
        foreach ($this->discoverUnconfiguredModules() as $moduleFolder) {
            $this->discoverFromDirectory(
                $this->config->rootPath . $moduleFolder . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands',
                $moduleFolder . '\\Console\\Commands',
                $factory,
                $moduleFolder
            );
        }
        $this->discoverFromDirectory(
            $this->config->systemPath . 'Console' . DIRECTORY_SEPARATOR . 'Commands',
            $this->config->system . '\\Console\\Commands',
            $factory,
            $this->config->system
        );
    }

    private function getModuleFoldersWithoutSystem(): array
    {
        return array_filter($this->config->moduleFolders, fn(string $moduleFolder): bool => $moduleFolder !== $this->config->system);
    }

    private function discoverUnconfiguredModules(): array
    {
        $unconfigured = [];
        $pattern = $this->config->rootPath . '*' . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands';
        foreach (glob($pattern, GLOB_ONLYDIR) as $commandsDir) {
            $moduleFolder = basename(dirname($commandsDir, 2));
            if (!in_array($moduleFolder, $this->config->moduleFolders, true) && ($moduleFolder !== $this->config->system)) {
                $unconfigured[] = $moduleFolder;
            }
        }
        return $unconfigured;
    }

    private function discoverFromDirectory(string $directory, string $namespace, CommandFactory $factory, string $module): void
    {
        if (!is_dir($directory)) {
            return;
        }
        foreach (glob($directory . DIRECTORY_SEPARATOR . '*.php') as $file) {
            $fqcn = $namespace . '\\' . basename($file, '.php');
            if (class_exists($fqcn)) {
                $reflection = new \ReflectionClass($fqcn);
                if (!$reflection->isAbstract() && $reflection->isSubclassOf(BaseCommand::class)) {
                    $this->commandList[] = $factory->createCommand($fqcn);
                    $this->commandModules[] = $module;
                }
            }
        }
    }

    private function sortCommandParts(): void
    {
        $positionalIndex = 0;
        foreach ($this->commandParts as $arg) {
            if (str_starts_with($arg, '--')) {
                $this->parseOption(substr($arg, 2));
            } else {
                $this->arguments[$positionalIndex] = $arg;
                $positionalIndex++;
            }
        }
    }

    private function parseOption(string $option): void
    {
        if (str_contains($option, '=')) {
            [$key, $value] = explode('=', $option, 2);
            $this->options[$key] = $value;
        } else {
            $this->options[$option] = true;
        }
    }
}
