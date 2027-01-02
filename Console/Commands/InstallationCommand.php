<?php

/*
 * The MIT License
 *
 * Copyright 2025 Valentino de Lapa <valentino.delapa@gmail.com>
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

use SismaFramework\Console\BaseClasses\BaseCommand;
use SismaFramework\Console\Services\Installation\InstallationManager;
use SismaFramework\Console\Traits\InteractiveInputTrait;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class InstallationCommand extends BaseCommand
{

    use InteractiveInputTrait;

    public function __construct(private InstallationManager $installationManager = new InstallationManager())
    {
        
    }

    #[\Override]
    public function checkCompatibility(string $command): bool
    {
        return $command === "install";
    }

    #[\Override]
    protected function help(): string
    {
        return <<<OUTPUT
            Usage: php SismaFramework/Console/sisma install <projectName> [options]

            Arguments:
              projectName    The name of the project to install

            Options:
              --force            Force overwrite existing files
              --skip-db          Skip database configuration
              --db-host=HOST     Database host (default: 127.0.0.1)
              --db-name=NAME     Database name
              --db-user=USER     Database username
              --db-pass=PASS     Database password
              --db-port=PORT     Database port (default: 3306)

            Note:
              If DATABASE_* environment variables are already set (e.g. via
              Docker env_file), the interactive/CLI database prompt is skipped:
              Config/configFramework.php reads credentials from the environment
              at runtime, so no value needs to be written into the file.

            Example:
              php SismaFramework/Console/sisma install MyProject
              php SismaFramework/Console/sisma install MyProject --skip-db
              php SismaFramework/Console/sisma install MyProject --db-name=mydb --db-user=root
            OUTPUT;
    }

    #[\Override]
    protected function execute(): bool
    {
        $projectName = $this->getArgument("0");
        if (!$projectName) {
            $this->output("Error: Project name is required");
            return false;
        }

        $force = $this->getOption("force") !== null;
        $skipDb = $this->getOption("skip-db") !== null;

        $this->installationManager->setForce($force);

        $this->output("Installing SismaFramework project: {$projectName}");
        $this->output("");

        $config = [];

        if (!$skipDb) {
            $config = $this->collectDatabaseConfiguration();
        }

        $this->output("");
        $this->output("Creating project structure...");
        $this->installationManager->install($projectName, $config);
        $this->output("");
        $this->output("Installation completed successfully!");
        $this->output("");
        $this->output("Project structure created:");
        $this->output("  - Config/configFramework.php");
        $this->output("  - Config/bootstrap.php");
        $this->output("  - Public/index.php");
        $this->output("  - .htaccess");
        $this->output("  - composer.json");
        $this->output("  - Cache/");
        $this->output("  - Logs/");
        $this->output("  - filesystemMedia/");
        $this->output("  - {$projectName}/Application/  (module structure, registered in MODULE_FOLDERS)");
        $this->output("  - {$projectName}/Application/Controllers/HomeController.php  (home page and error pages)");
        $this->output("  - {$projectName}/Application/Locales/");
        $this->output("");
        $this->output("Next steps:");
        $this->output('  1. Run "composer install" to install dependencies');
        $this->output(
                "  2. Review and update Config/configFramework.php with your settings",
        );
        $this->output(
                "  3. Configure your web server to point to the Public directory",
        );
        $this->output("  4. Start building your application!");
        return true;
    }

    private function collectDatabaseConfiguration(): array
    {
        $config = [];

        if ($this->hasDbOptionsFromCommandLine()) {
            return $this->getDbConfigFromOptions();
        }

        if ($this->hasDatabaseConfigFromEnvironment()) {
            $this->output("Database environment variables detected (e.g. DATABASE_HOST).");
            $this->output("Skipping interactive prompt: Config/configFramework.php already reads these values via getenv() at runtime.");
            return [];
        }

        $this->output("Database Configuration (optional)");
        $this->output("Press Enter to skip each field or use defaults.");
        $this->output("");

        $configureDb = $this->askConfirmation("Do you want to configure database settings?", false);

        if (!$configureDb) {
            return [];
        }

        $dbHost = $this->ask("Database Host", "127.0.0.1");
        if (!empty($dbHost)) {
            $config["DATABASE_HOST"] = $dbHost;
        }

        $dbPort = $this->ask("Database Port", "3306");
        if (!empty($dbPort)) {
            $config["DATABASE_PORT"] = $dbPort;
        }

        $dbName = $this->ask("Database Name", "");
        if (!empty($dbName)) {
            $config["DATABASE_NAME"] = $dbName;
        }

        $dbUser = $this->ask("Database Username", "");
        if (!empty($dbUser)) {
            $config["DATABASE_USERNAME"] = $dbUser;
        }

        $dbPass = $this->askSecret("Database Password");
        if (!empty($dbPass)) {
            $config["DATABASE_PASSWORD"] = $dbPass;
        }

        return $config;
    }

    private function hasDbOptionsFromCommandLine(): bool
    {
        $dbOptions = ["db-host", "db-name", "db-user", "db-pass", "db-port"];

        foreach ($dbOptions as $option) {
            if ($this->getOption($option) !== null) {
                return true;
            }
        }

        return false;
    }

    private function hasDatabaseConfigFromEnvironment(): bool
    {
        // Config/configFramework.php resolves these constants via getenv() with an empty-string
        // fallback (see Config/config.php). Baking a literal value here would write a secret into
        // a committed file and would be silently overridden by the environment at runtime anyway,
        // so the prompt is skipped whenever the environment already provides the configuration.
        $dbEnvVars = ["DATABASE_HOST", "DATABASE_NAME", "DATABASE_USERNAME", "DATABASE_PASSWORD", "DATABASE_PORT"];

        foreach ($dbEnvVars as $envVar) {
            $value = getenv($envVar);
            if ($value !== false && $value !== "") {
                return true;
            }
        }

        return false;
    }

    private function getDbConfigFromOptions(): array
    {
        $config = [];

        if ($dbHost = $this->getOption("db-host")) {
            $config["DATABASE_HOST"] = $dbHost;
        }
        if ($dbName = $this->getOption("db-name")) {
            $config["DATABASE_NAME"] = $dbName;
        }
        if ($dbUser = $this->getOption("db-user")) {
            $config["DATABASE_USERNAME"] = $dbUser;
        }
        if ($dbPass = $this->getOption("db-pass")) {
            $config["DATABASE_PASSWORD"] = $dbPass;
        }
        if ($dbPort = $this->getOption("db-port")) {
            $config["DATABASE_PORT"] = $dbPort;
        }

        return $config;
    }
}
