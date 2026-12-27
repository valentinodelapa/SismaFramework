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

use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\BaseClasses\BaseCommand;
use SismaFramework\Console\HelperClasses\Dispatcher\CommandFactory;
use SismaFramework\Console\HelperClasses\Dispatcher\RegisteredCommand;
use SismaFramework\Core\HelperClasses\Config;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class CommandDispatcher
{

    private Config $config;
    private string $command;
    private array $commandParts;
    private array $registeredCommands = [];
    private array $arguments = [];
    private array $options = [];

    public function __construct(array $commandParts, ?Config $config = null, private CommandFactory $commandFactory = new CommandFactory())
    {
        $this->config = $config ?? Config::getInstance();
        $this->command = array_shift($commandParts) ?? '';
        $this->commandParts = $commandParts;
        $this->discoverCommands($this->extractModuleOption());
        if ($this->command === '') {
            throw new \RuntimeException($this->buildUsage());
        }
    }

    public function addCommandStrategy(BaseCommand $command, string $module = ''): void
    {
        $this->registeredCommands[] = new RegisteredCommand($this->getCommandDefinition(new \ReflectionClass($command)), $command::class, $module, $command);
    }

    public function run(): bool
    {
        $moduleFilter = $this->extractModuleOption();
        foreach ($this->registeredCommands as $registeredCommand) {
            if ($registeredCommand->matches($this->command, $moduleFilter)) {
                $command = $registeredCommand->instance ?? $this->commandFactory->createCommand($registeredCommand->className);
                $this->sortCommandParts();
                $command->setArguments($this->arguments);
                $command->setOptions($this->options);
                return $command->run();
            }
        }
        throw new \RuntimeException("Unknown command: " . $this->command . PHP_EOL);
    }

    private function buildUsage(): string
    {
        $usageLines = array_map(fn(RegisteredCommand $registeredCommand): string => $registeredCommand->getUsageLine(), $this->registeredCommands);
        return 'Usage: php SismaFramework/Console/sisma <command> [arguments] [options]' . PHP_EOL
                . 'Available commands:' . PHP_EOL
                . implode(PHP_EOL, $usageLines) . PHP_EOL
                . "Type 'php SismaFramework/Console/sisma <command> --help' for more information about a command";
    }

    private function getCommandDefinition(\ReflectionClass $commandReflection): AsCommand
    {
        $attributes = $commandReflection->getAttributes(AsCommand::class);
        if (empty($attributes)) {
            throw new \RuntimeException('Command ' . $commandReflection->getName() . ' must declare its name with the #[' . AsCommand::class . '] attribute; to convert the commands of a module run: php SismaFramework/Console/sisma upgrade <module> --to=13.0.0 --module=' . $this->config->system);
        }
        return $attributes[0]->newInstance();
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

    private function discoverCommands(?string $moduleFilter): void
    {
        foreach ($this->getModuleFoldersWithoutSystem() as $moduleFolder) {
            $this->discoverFromDirectory(
                $this->config->rootPath . $moduleFolder . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands',
                $moduleFolder . '\\Console\\Commands',
                $moduleFolder,
                $moduleFilter
            );
        }
        foreach ($this->discoverUnconfiguredModules() as $moduleFolder) {
            $this->discoverFromDirectory(
                $this->config->rootPath . $moduleFolder . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands',
                $moduleFolder . '\\Console\\Commands',
                $moduleFolder,
                $moduleFilter
            );
        }
        $this->discoverFromDirectory(
            $this->config->systemPath . 'Console' . DIRECTORY_SEPARATOR . 'Commands',
            $this->config->system . '\\Console\\Commands',
            $this->config->system,
            $moduleFilter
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

    private function discoverFromDirectory(string $directory, string $namespace, string $module, ?string $moduleFilter): void
    {
        if ((($moduleFilter !== null) && ($module !== $moduleFilter)) || !is_dir($directory)) {
            return;
        }
        foreach (glob($directory . DIRECTORY_SEPARATOR . '*.php') as $file) {
            $fqcn = $namespace . '\\' . basename($file, '.php');
            if (class_exists($fqcn)) {
                $reflection = new \ReflectionClass($fqcn);
                if (!$reflection->isAbstract() && $reflection->isSubclassOf(BaseCommand::class)) {
                    $this->registeredCommands[] = new RegisteredCommand($this->getCommandDefinition($reflection), $fqcn, $module);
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
