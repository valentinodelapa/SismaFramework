<?php

/*
 * The MIT License
 *
 * Copyright 2025 Valentino de Lapa <valentino.delapa@gmail.com>.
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

namespace SismaFramework\Console\Services\Installation;

use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Templater;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class InstallationManager
{

    private string $projectRoot;
    private string $frameworkPath;
    private string $templatesPath;
    private bool $force = false;
    private Config $config;

    public function __construct(?string $projectRoot = null, ?Config $customConfig = null)
    {
        $this->frameworkPath = dirname(__DIR__, 3);
        $this->projectRoot = $projectRoot ?? dirname($this->frameworkPath);
        $this->templatesPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Scaffolding' . DIRECTORY_SEPARATOR . 'Templates' . DIRECTORY_SEPARATOR;
        $this->config = $customConfig ?? Config::getInstance();
    }

    public function setForce(bool $force): self
    {
        $this->force = $force;
        return $this;
    }

    public function install(string $projectName, #[\SensitiveParameter] array $config = []): bool
    {
        try {
            $this->checkProjectName($projectName);
            $this->createProjectStructure();
            $this->copyConfigFolder($projectName);
            $this->copyBootstrapFile();
            $this->copyPublicFolder($projectName);
            $this->copyHtaccessFile();
            $this->createAdditionalFolders();
            $this->createOrUpdateComposerJson($projectName);
            $this->initializeModule($projectName);
            $this->createDefaultController($projectName);
            if (!empty($config)) {
                $this->updateConfigFile($config);
            }
            return true;
        } catch (\Exception $e) {
            throw new \RuntimeException("Installation failed: " . $e->getMessage());
        }
    }

    private function checkProjectName(string $projectName): void
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $projectName) !== 1) {
            throw new \InvalidArgumentException("Invalid project name: {$projectName}. The project name is the namespace of the application module: use only letters, digits and underscores, not starting with a digit.");
        }
    }

    private function createProjectStructure(): void
    {
        $directories = ["Config", "Public"];

        foreach ($directories as $dir) {
            $path = $this->projectRoot . DIRECTORY_SEPARATOR . $dir;
            if (!is_dir($path)) {
                if (!mkdir($path, 0755, true)) {
                    throw new \RuntimeException("Failed to create directory: {$dir}");
                }
            }
        }
    }

    private function copyConfigFolder(string $projectName): void
    {
        $sourceConfig = $this->frameworkPath .
                DIRECTORY_SEPARATOR .
                "Config" .
                DIRECTORY_SEPARATOR .
                "config.php";
        $destConfig = $this->projectRoot .
                DIRECTORY_SEPARATOR .
                "Config" .
                DIRECTORY_SEPARATOR .
                "configFramework.php";
        if (file_exists($destConfig) && !$this->force) {
            throw new \RuntimeException("Config file already exists. Use --force to overwrite.");
        }
        if (!copy($sourceConfig, $destConfig)) {
            throw new \RuntimeException("Failed to copy config file.");
        }
        $content = file_get_contents($destConfig);
        $content = str_replace("namespace SismaFramework\\Config;", "namespace Config;", $content);
        $content = preg_replace("/(const\s+PROJECT\s*=\s*)(['\"])[^'\"]*\\2/", "$1$2{$projectName}$2", $content);
        $content = preg_replace("/(const\s+APPLICATION\s*=\s*)(['\"])[^'\"]*\\2/", "$1$2Application$2", $content);
        $content = str_replace("__DIR__ . DIRECTORY_SEPARATOR . DIRECTORY_UP . DIRECTORY_SEPARATOR . DIRECTORY_UP . DIRECTORY_SEPARATOR;", "__DIR__ . DIRECTORY_SEPARATOR . DIRECTORY_UP . DIRECTORY_SEPARATOR;", $content);
        $content = str_replace("const REFERENCE_CACHE_DIRECTORY = SYSTEM_PATH . APPLICATION_PATH . CACHE . DIRECTORY_SEPARATOR;", "const REFERENCE_CACHE_DIRECTORY = ROOT_PATH . CACHE . DIRECTORY_SEPARATOR;", $content);
        $content = str_replace("const LOG_DIRECTORY_PATH = SYSTEM_PATH . APPLICATION_PATH . LOGS . DIRECTORY_SEPARATOR;", "const LOG_DIRECTORY_PATH = ROOT_PATH . LOGS . DIRECTORY_SEPARATOR;", $content);
        $content = preg_replace("/const\s+MODULE_FOLDERS\s*=\s*\[[^\]]*\];/s", "const MODULE_FOLDERS = [\"{$projectName}\"];", $content);
        if (!file_put_contents($destConfig, $content)) {
            throw new \RuntimeException("Failed to update project name in config file.");
        }
    }

    private function copyBootstrapFile(): void
    {
        $sourceBootstrap = $this->frameworkPath . DIRECTORY_SEPARATOR . "Config" . DIRECTORY_SEPARATOR . "bootstrap.php";
        $destBootstrap = $this->projectRoot . DIRECTORY_SEPARATOR . "Config" . DIRECTORY_SEPARATOR . "bootstrap.php";
        if (!file_exists($sourceBootstrap)) {
            throw new \RuntimeException("Source bootstrap file not found in framework.");
        }
        if (file_exists($destBootstrap) && !$this->force) {
            return;
        }
        $content = str_replace("'config.php'", "'configFramework.php'", file_get_contents($sourceBootstrap));
        if (!file_put_contents($destBootstrap, $content)) {
            throw new \RuntimeException("Failed to create bootstrap file.");
        }
    }

    private function copyPublicFolder(string $projectName): void
    {
        $sourcePublic = $this->frameworkPath . DIRECTORY_SEPARATOR . "Public";
        $destPublic = $this->projectRoot . DIRECTORY_SEPARATOR . "Public";
        if (!is_dir($sourcePublic)) {
            throw new \RuntimeException("Source Public directory not found in framework.");
        }

        $this->recursiveCopy($sourcePublic, $destPublic);

        $indexPath = $destPublic . DIRECTORY_SEPARATOR . "index.php";
        if (file_exists($indexPath)) {
            $content = file_get_contents($indexPath);
            $content = str_replace("dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Autoload'", "dirname(__DIR__) . DIRECTORY_SEPARATOR . 'SismaFramework' . DIRECTORY_SEPARATOR . 'Autoload'", $content);
            file_put_contents($indexPath, $this->setDefaultControllerInIndex($content, $projectName));
        }
    }

    private function setDefaultControllerInIndex(string $content, string $projectName): string
    {
        $frameworkDefaultErrorHandling = '$errorHandler->handleBaseException($exception);';
        if (str_contains($content, $frameworkDefaultErrorHandling) === false) {
            return $content;
        }
        $lastUseStatement = 'use SismaFramework\\Security\\ExtendedClasses\\RedirectException;';
        $content = str_replace($lastUseStatement, $lastUseStatement . PHP_EOL . 'use ' . $this->getControllerNamespace($projectName) . '\\HomeController;', $content);
        return str_replace($frameworkDefaultErrorHandling, '$errorHandler->handleBaseException($exception, new HomeController());', $content);
    }

    private function getControllerNamespace(string $projectName): string
    {
        return $projectName . '\\Application\\Controllers';
    }

    private function copyHtaccessFile(): void
    {
        $sourceHtaccess = $this->frameworkPath . DIRECTORY_SEPARATOR . ".htaccess";
        $destHtaccess = $this->projectRoot . DIRECTORY_SEPARATOR . ".htaccess";
        if (!file_exists($sourceHtaccess)) {
            throw new \RuntimeException("Source .htaccess file not found in framework.");
        }
        if (file_exists($destHtaccess) && !$this->force) {
            return;
        }
        if (!copy($sourceHtaccess, $destHtaccess)) {
            throw new \RuntimeException("Failed to copy .htaccess file.");
        }
    }

    private function createAdditionalFolders(): void
    {
        $additionalDirs = ["Cache", "Logs", "filesystemMedia"];
        foreach ($additionalDirs as $dir) {
            $path = $this->projectRoot . DIRECTORY_SEPARATOR . $dir;
            if (!is_dir($path)) {
                mkdir($path, 0777, true);
                chmod($path, 0777);
            }
        }
    }

    private function updateConfigFile(#[\SensitiveParameter] array $config): void
    {
        $configPath = $this->projectRoot . DIRECTORY_SEPARATOR . "Config" . DIRECTORY_SEPARATOR . "configFramework.php";
        if (!file_exists($configPath)) {
            throw new \RuntimeException("Config file not found.");
        }
        $content = file_get_contents($configPath);
        foreach ($config as $key => $value) {
            $constPattern = "/(const\s+{$key}\s*=\s*)(['\"])[^'\"]*\\2/";
            $envPattern = "/(define\(__NAMESPACE__ \. '\\\\{$key}', getenv\('{$key}'\) \?: )(['\"])[^'\"]*\\2(\))/";
            $content = preg_replace_callback($constPattern, fn(array $matches): string => $matches[1] . $matches[2] . $value . $matches[2], $content);
            $content = preg_replace_callback($envPattern, fn(array $matches): string => $matches[1] . $matches[2] . $value . $matches[2] . $matches[3], $content);
        }
        if (!file_put_contents($configPath, $content)) {
            throw new \RuntimeException("Failed to update config file.");
        }
    }

    private function recursiveCopy(string $source, string $dest): void
    {
        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }
        $dir = opendir($source);
        while (($file = readdir($dir)) !== false) {
            if ($file === "." || $file === "..") {
                continue;
            }
            $sourcePath = $source . DIRECTORY_SEPARATOR . $file;
            $destPath = $dest . DIRECTORY_SEPARATOR . $file;
            if (is_dir($sourcePath)) {
                $this->recursiveCopy($sourcePath, $destPath);
            } else {
                if (file_exists($destPath) && !$this->force) {
                    continue;
                }
                copy($sourcePath, $destPath);
            }
        }
        closedir($dir);
    }

    public function initializeModule(string $moduleName): bool
    {
        $modulePath = $this->projectRoot . DIRECTORY_SEPARATOR . $moduleName;
        if (is_dir($modulePath) && !$this->force) {
            throw new \RuntimeException("Module {$moduleName} already exists. Use --force to overwrite.");
        }
        $moduleStructure = [
            "Application",
            "Application/Controllers",
            "Application/Fixtures",
            "Application/Models",
            "Application/Entities",
            "Application/Views",
            "Application/Forms",
            "Application/Assets",
            "Application/Locales",
            "Application/Permissions",
            "Application/Voters",
            "Application/Enumerations",
            "Application/Templates",
        ];
        foreach ($moduleStructure as $dir) {
            $path = $modulePath . DIRECTORY_SEPARATOR . $dir;
            if (!is_dir($path)) {
                if (!mkdir($path, 0755, true)) {
                    throw new \RuntimeException("Failed to create module directory: {$dir}");
                }
            }
        }
        return true;
    }

    private function createDefaultController(string $projectName): void
    {
        $applicationPath = $this->projectRoot . DIRECTORY_SEPARATOR . $projectName . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR;
        $placeholders = [
            'controllerNamespace' => $this->getControllerNamespace($projectName),
            'projectName' => $projectName,
            'htmlLanguage' => str_replace('_', '-', $this->config->language->value),
        ];
        $this->writeTemplate('Controllers' . DIRECTORY_SEPARATOR . 'HomeController', $applicationPath . 'Controllers' . DIRECTORY_SEPARATOR . 'HomeController.php', $placeholders);
        foreach (['index', 'error', 'notify'] as $view) {
            $this->writeTemplate('Views' . DIRECTORY_SEPARATOR . 'home' . DIRECTORY_SEPARATOR . $view, $applicationPath . 'Views' . DIRECTORY_SEPARATOR . 'home' . DIRECTORY_SEPARATOR . $view . '.php', $placeholders);
        }
        $this->writeTemplate('Locales' . DIRECTORY_SEPARATOR . 'locale', $applicationPath . 'Locales' . DIRECTORY_SEPARATOR . $this->config->language->value . '.json', $placeholders);
    }

    private function writeTemplate(string $templateName, string $outputPath, array $placeholders): void
    {
        $outputDirectory = dirname($outputPath);
        if ((is_dir($outputDirectory) === false) && (mkdir($outputDirectory, 0755, true) === false)) {
            throw new \RuntimeException("Failed to create directory: {$outputDirectory}");
        }
        $content = Templater::parseTemplate($this->templatesPath . $templateName . '.tpl', $placeholders);
        if (file_put_contents($outputPath, $content) === false) {
            throw new \RuntimeException("Failed to create file: {$outputPath}");
        }
    }

    private function createOrUpdateComposerJson(string $projectName): void
    {
        $composerPath = $this->projectRoot . DIRECTORY_SEPARATOR . "composer.json";

        if (file_exists($composerPath)) {
            $composer = json_decode(file_get_contents($composerPath), true);
        } else {
            $normalizedName = strtolower(str_replace(" ", "-", $projectName));
            $composer = [
                "name" => "vendor/{$normalizedName}",
                "description" => "Project built with SismaFramework",
                "type" => "project",
                "require" => [],
            ];
        }

        if (!isset($composer["require"]["psr/log"])) {
            $composer["require"]["psr/log"] = "^2.0 || ^3.0";
        }

        $json = json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!file_put_contents($composerPath, $json)) {
            throw new \RuntimeException("Failed to create/update composer.json");
        }
    }
}
