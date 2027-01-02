<?php

namespace SismaFramework\Tests\Console\Services\Installation;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Installation\InstallationManager;
use SismaFramework\Core\Enumerations\Language;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\Interfaces\Controllers\DefaultControllerInterface;

class InstallationManagerTest extends TestCase
{
    private InstallationManager $manager;
    private string $testProjectRoot;
    private string $testFrameworkPath;

    protected function setUp(): void
    {
        $this->testProjectRoot = sys_get_temp_dir() . '/sisma_test_' . uniqid();
        $this->testFrameworkPath = $this->testProjectRoot . '/SismaFramework';
        mkdir($this->testProjectRoot, 0755, true);
        mkdir($this->testFrameworkPath, 0755, true);
        $this->createFrameworkStructure();
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')->willReturnMap([
            ['language', Language::italian],
        ]);
        $this->manager = new InstallationManager($this->testProjectRoot, $configStub);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->testProjectRoot)) {
            $this->removeDirectory($this->testProjectRoot);
        }
    }

    public function testConstructorSetsProjectRoot(): void
    {
        $reflection = new \ReflectionClass($this->manager);
        $property = $reflection->getProperty('projectRoot');
        $this->assertEquals($this->testProjectRoot, $property->getValue($this->manager));
    }

    public function testSetForce(): void
    {
        $result = $this->manager->setForce(true);
        $this->assertInstanceOf(InstallationManager::class, $result);
        $reflection = new \ReflectionClass($this->manager);
        $property = $reflection->getProperty('force');
        $this->assertTrue($property->getValue($this->manager));
    }

    public function testInitializeModule(): void
    {
        $moduleName = 'TestModule';
        $result = $this->manager->initializeModule($moduleName);
        $this->assertTrue($result);
        $this->assertDirectoryExists($this->testProjectRoot . '/TestModule/Application');
        $this->assertDirectoryExists($this->testProjectRoot . '/TestModule/Application/Controllers');
        $this->assertDirectoryExists($this->testProjectRoot . '/TestModule/Application/Models');
        $this->assertDirectoryExists($this->testProjectRoot . '/TestModule/Application/Entities');
        $this->assertDirectoryExists($this->testProjectRoot . '/TestModule/Application/Views');
    }

    public function testInitializeModuleThrowsExceptionWhenModuleExists(): void
    {
        $moduleName = 'ExistingModule';
        mkdir($this->testProjectRoot . '/' . $moduleName, 0755, true);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Module {$moduleName} already exists");

        $this->manager->initializeModule($moduleName);
    }

    public function testInitializeModuleWithForceOverwritesExisting(): void
    {
        $moduleName = 'ExistingModule';
        mkdir($this->testProjectRoot . '/' . $moduleName, 0755, true);

        $this->manager->setForce(true);
        $result = $this->manager->initializeModule($moduleName);

        $this->assertTrue($result);
    }

    public function testInstallCreatesProjectStructure(): void
    {
        $projectName = 'MyTestProject';

        $result = $this->manager->install($projectName);

        $this->assertTrue($result);
        $this->assertDirectoryExists($this->testProjectRoot . '/Config');
        $this->assertDirectoryExists($this->testProjectRoot . '/Public');
        $this->assertDirectoryExists($this->testProjectRoot . '/Cache');
        $this->assertDirectoryExists($this->testProjectRoot . '/Logs');
        $this->assertDirectoryExists($this->testProjectRoot . '/filesystemMedia');
        $this->assertDirectoryExists($this->testProjectRoot . '/' . $projectName . '/Application');
    }

    public function testInstallCopiesConfigFile(): void
    {
        $projectName = 'MyTestProject';

        $this->manager->install($projectName);

        $configFile = $this->testProjectRoot . '/Config/configFramework.php';
        $this->assertFileExists($configFile);

        $content = file_get_contents($configFile);
        $this->assertStringContainsString("namespace Config;", $content);
        $this->assertStringNotContainsString("namespace SismaFramework\\Config;", $content);
        $this->assertMatchesRegularExpression("/const PROJECT = ['\"]" . preg_quote($projectName, '/') . "['\"]/", $content);
        $this->assertMatchesRegularExpression("/const APPLICATION = ['\"]Application['\"]/", $content);
        $this->assertStringContainsString("const REFERENCE_CACHE_DIRECTORY = ROOT_PATH . CACHE . DIRECTORY_SEPARATOR;", $content);
        $this->assertStringContainsString("const LOG_DIRECTORY_PATH = ROOT_PATH . LOGS . DIRECTORY_SEPARATOR;", $content);
        $this->assertStringContainsString('const MODULE_FOLDERS = ["' . $projectName . '"];', $content);
    }

    public function testInstallCopiesPublicFolder(): void
    {
        $projectName = 'MyTestProject';

        $this->manager->install($projectName);

        $indexFile = $this->testProjectRoot . '/Public/index.php';
        $this->assertFileExists($indexFile);

        $content = file_get_contents($indexFile);
        $this->assertStringContainsString("'SismaFramework' . DIRECTORY_SEPARATOR . 'Autoload'", $content);
        $this->assertStringContainsString("'Config' . DIRECTORY_SEPARATOR . 'bootstrap.php'", $content);
        $this->assertStringNotContainsString("configFramework.php", $content);
        $this->assertStringContainsString("use MyTestProject\\Application\\Controllers\\HomeController;", $content);
        $this->assertStringContainsString('$errorHandler->handleBaseException($exception, new HomeController());', $content);
    }

    public function testInstallCreatesDefaultController(): void
    {
        $projectName = 'DefaultControllerProject';
        $this->manager->install($projectName);
        $applicationPath = $this->testProjectRoot . '/' . $projectName . '/Application/';
        $controllerPath = $applicationPath . 'Controllers/HomeController.php';
        $this->assertFileExists($controllerPath);
        $this->assertStringContainsString('namespace DefaultControllerProject\\Application\\Controllers;', file_get_contents($controllerPath));
        require_once $controllerPath;
        $this->assertContains(DefaultControllerInterface::class, class_implements('DefaultControllerProject\\Application\\Controllers\\HomeController'));
        foreach (['index', 'error', 'notify'] as $view) {
            $viewPath = $applicationPath . 'Views/home/' . $view . '.php';
            $this->assertFileExists($viewPath);
            $this->assertStringNotContainsString('{{', file_get_contents($viewPath));
        }
        $this->assertStringContainsString('<?= htmlspecialchars($message) ?>', file_get_contents($applicationPath . 'Views/home/error.php'));
        $this->assertDirectoryExists($applicationPath . 'Fixtures');
    }

    public function testInstallCreatesLocaleFileOfConfiguredLanguage(): void
    {
        $projectName = 'LocaleProject';
        $this->manager->install($projectName);
        $localePath = $this->testProjectRoot . '/' . $projectName . '/Application/Locales/' . 'it_IT.json';
        $this->assertFileExists($localePath);
        $locale = json_decode(file_get_contents($localePath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('welcomeMessage', $locale['pages']['home']['index']);
        $this->assertArrayHasKey('errorTitle', $locale['pages']['home']['error']);
        $this->assertArrayHasKey('notifyTitle', $locale['pages']['home']['notify']);
        $this->assertArrayHasKey('backToHome', $locale['pages']['home']['common']);
    }

    public function testInstallThrowsExceptionWithInvalidProjectName(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid project name: mini-blog');
        $this->manager->install('mini-blog');
    }

    public function testInstallCreatesBootstrapFile(): void
    {
        $this->manager->install('MyTestProject');

        $bootstrapFile = $this->testProjectRoot . '/Config/bootstrap.php';
        $this->assertFileExists($bootstrapFile);

        $content = file_get_contents($bootstrapFile);
        $this->assertStringContainsString("require_once __DIR__ . DIRECTORY_SEPARATOR . 'configFramework.php';", $content);
        $this->assertStringNotContainsString("'config.php'", $content);
        $this->assertStringContainsString("'vendor' . DIRECTORY_SEPARATOR . 'autoload.php'", $content);
    }

    public function testInstallDoesNotOverwriteExistingBootstrapWithoutForce(): void
    {
        mkdir($this->testProjectRoot . '/Config', 0755, true);
        $existingContent = "<?php
require_once __DIR__ . '/configFramework.php';
require_once __DIR__ . '/configModule.php';
";
        file_put_contents($this->testProjectRoot . '/Config/bootstrap.php', $existingContent);

        $this->manager->install('MyTestProject');

        $this->assertEquals($existingContent, file_get_contents($this->testProjectRoot . '/Config/bootstrap.php'));
    }

    public function testInstallOverwritesExistingBootstrapWithForce(): void
    {
        mkdir($this->testProjectRoot . '/Config', 0755, true);
        file_put_contents($this->testProjectRoot . '/Config/bootstrap.php', "<?php
require_once __DIR__ . '/configModule.php';
");

        $this->manager->setForce(true);
        $this->manager->install('MyTestProject');

        $content = file_get_contents($this->testProjectRoot . '/Config/bootstrap.php');
        $this->assertStringNotContainsString('configModule.php', $content);
        $this->assertStringContainsString("'configFramework.php'", $content);
    }

    public function testInstalledBootstrapLoadsProjectConfigurationAndVendorAutoload(): void
    {
        $realFrameworkBootstrap = dirname(__DIR__, 4) . '/Config/bootstrap.php';
        copy($realFrameworkBootstrap, $this->testFrameworkPath . '/Config/bootstrap.php');
        $this->manager->install('MyTestProject');
        file_put_contents($this->testProjectRoot . '/Config/configFramework.php', "<?php
\$GLOBALS['sismaBootstrapLoaded'][] = 'configFramework';
");
        mkdir($this->testProjectRoot . '/vendor', 0755, true);
        file_put_contents($this->testProjectRoot . '/vendor/autoload.php', "<?php
\$GLOBALS['sismaBootstrapLoaded'][] = 'vendor';
");
        $GLOBALS['sismaBootstrapLoaded'] = [];

        require $this->testProjectRoot . '/Config/bootstrap.php';

        $this->assertSame(['configFramework', 'vendor'], $GLOBALS['sismaBootstrapLoaded']);
        unset($GLOBALS['sismaBootstrapLoaded']);
    }

    public function testInstalledBootstrapSkipsMissingVendorAutoload(): void
    {
        $realFrameworkBootstrap = dirname(__DIR__, 4) . '/Config/bootstrap.php';
        copy($realFrameworkBootstrap, $this->testFrameworkPath . '/Config/bootstrap.php');
        $this->manager->install('MyTestProject');
        file_put_contents($this->testProjectRoot . '/Config/configFramework.php', "<?php
\$GLOBALS['sismaBootstrapLoaded'][] = 'configFramework';
");
        $GLOBALS['sismaBootstrapLoaded'] = [];

        require $this->testProjectRoot . '/Config/bootstrap.php';

        $this->assertSame(['configFramework'], $GLOBALS['sismaBootstrapLoaded']);
        unset($GLOBALS['sismaBootstrapLoaded']);
    }

    public function testInstallWithDatabaseConfig(): void
    {
        $projectName = 'MyTestProject';
        $config = [
            'ORM_DATABASE_HOST' => 'localhost',
            'ORM_DATABASE_NAME' => 'mydb',
            'ORM_DATABASE_USERNAME' => 'root',
            'ORM_DATABASE_PASSWORD' => 'secret',
            'ORM_DATABASE_PORT' => '3306',
        ];

        $configFile = $this->testFrameworkPath . '/Config/config.php';
        file_put_contents(
            $configFile,
            <<<PHP
<?php
const PROJECT = 'TestProject';
const ORM_DATABASE_HOST = '127.0.0.1';
const ORM_DATABASE_NAME = 'test';
const ORM_DATABASE_USERNAME = 'user';
const ORM_DATABASE_PASSWORD = 'pass';
const ORM_DATABASE_PORT = '3306';
PHP,
        );

        $this->manager->install($projectName, $config);

        $installedConfig = file_get_contents($this->testProjectRoot . '/Config/configFramework.php');
        $this->assertStringContainsString("getenv('ORM_DATABASE_HOST') ?: \"localhost\")", $installedConfig);
        $this->assertStringContainsString("getenv('ORM_DATABASE_NAME') ?: \"mydb\")", $installedConfig);
        $this->assertStringContainsString("getenv('ORM_DATABASE_USERNAME') ?: \"root\")", $installedConfig);
        $this->assertStringContainsString("getenv('ORM_DATABASE_PASSWORD') ?: \"secret\")", $installedConfig);
        $this->assertStringContainsString("getenv('ORM_DATABASE_PORT') ?: \"3306\")", $installedConfig);
    }

    public function testInstallWithOdmDatabaseConfig(): void
    {
        $projectName = 'MyTestProject';
        $config = [
            'ODM_DATABASE_HOST' => 'localhost',
            'ODM_DATABASE_NAME' => 'mydb',
            'ODM_DATABASE_USERNAME' => 'root',
            'ODM_DATABASE_PASSWORD' => 'secret',
            'ODM_DATABASE_PORT' => '27017',
        ];

        $this->manager->install($projectName, $config);

        $installedConfig = file_get_contents($this->testProjectRoot . '/Config/configFramework.php');
        $this->assertStringContainsString("getenv('ODM_DATABASE_HOST') ?: \"localhost\")", $installedConfig);
        $this->assertStringContainsString("getenv('ODM_DATABASE_NAME') ?: \"mydb\")", $installedConfig);
        $this->assertStringContainsString("getenv('ODM_DATABASE_USERNAME') ?: \"root\")", $installedConfig);
        $this->assertStringContainsString("getenv('ODM_DATABASE_PASSWORD') ?: \"secret\")", $installedConfig);
        $this->assertStringContainsString("getenv('ODM_DATABASE_PORT') ?: \"27017\")", $installedConfig);
    }

    public static function numericPortProvider(): array
    {
        return [
            'default port' => ['3306'],
            'custom port'  => ['5432'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('numericPortProvider')]
    public function testUpdateConfigFileWithNumericValueDoesNotMangle(string $port): void
    {
        $projectName = 'MyTestProject';

        $configFile = $this->testFrameworkPath . '/Config/config.php';
        file_put_contents(
            $configFile,
            <<<PHP
<?php
const PROJECT = 'TestProject';
const ORM_DATABASE_PORT = "";
PHP,
        );

        $this->manager->install($projectName, ['ORM_DATABASE_PORT' => $port]);

        $installedConfig = file_get_contents($this->testProjectRoot . '/Config/configFramework.php');
        $this->assertStringContainsString("getenv('ORM_DATABASE_PORT') ?: \"{$port}\")", $installedConfig);
        $this->assertStringNotContainsString("getenv('ORM_DATABASE_PORT') ?: \"" . substr($port, 1) . '")', $installedConfig);
    }

    public function testInstallThrowsExceptionWhenConfigExists(): void
    {
        $projectName = 'MyTestProject';

        // Crea prima il config
        mkdir($this->testProjectRoot . '/Config', 0755, true);
        file_put_contents($this->testProjectRoot . '/Config/configFramework.php', '<?php');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Config file already exists');

        $this->manager->install($projectName);
    }

    public function testInstallWithForceOverwritesExistingConfig(): void
    {
        $projectName = 'MyTestProject';

        // Crea prima il config
        mkdir($this->testProjectRoot . '/Config', 0755, true);
        file_put_contents($this->testProjectRoot . '/Config/configFramework.php', '<?php // old');

        $this->manager->setForce(true);
        $result = $this->manager->install($projectName);

        $this->assertTrue($result);
        $content = file_get_contents($this->testProjectRoot . '/Config/configFramework.php');
        $this->assertStringNotContainsString('// old', $content);
        $this->assertMatchesRegularExpression("/const PROJECT = ['\"]" . preg_quote($projectName, '/') . "['\"]/", $content);
    }

    public function testInstallCreatesDirectoriesWithCorrectPermissions(): void
    {
        $projectName = 'MyTestProject';

        $this->manager->install($projectName);

        $dirs = ['Cache', 'Logs', 'filesystemMedia'];
        foreach ($dirs as $dir) {
            $path = $this->testProjectRoot . '/' . $dir;
            $this->assertDirectoryExists($path);

            // Verifica che sia scrivibile
            $this->assertTrue(is_writable($path));
        }
    }

    public function testInstallCreatesComposerJson(): void
    {
        $projectName = 'MyTestProject';

        $this->manager->install($projectName);

        $composerFile = $this->testProjectRoot . '/composer.json';
        $this->assertFileExists($composerFile);

        $composer = json_decode(file_get_contents($composerFile), true);
        $this->assertEquals('vendor/mytestproject', $composer['name']);
        $this->assertEquals('Project built with SismaFramework', $composer['description']);
        $this->assertEquals('project', $composer['type']);
        $this->assertArrayHasKey('psr/log', $composer['require']);
        $this->assertEquals('^2.0 || ^3.0', $composer['require']['psr/log']);
    }

    public function testInstallUpdatesExistingComposerJson(): void
    {
        $projectName = 'MyTestProject';

        $existingComposer = [
            'name' => 'existing/project',
            'require' => [
                'php' => '>=8.1',
            ],
        ];
        file_put_contents(
            $this->testProjectRoot . '/composer.json',
            json_encode($existingComposer, JSON_PRETTY_PRINT),
        );

        $this->manager->install($projectName);

        $composer = json_decode(file_get_contents($this->testProjectRoot . '/composer.json'), true);
        $this->assertEquals('existing/project', $composer['name']);
        $this->assertArrayHasKey('php', $composer['require']);
        $this->assertArrayHasKey('psr/log', $composer['require']);
        $this->assertEquals('^2.0 || ^3.0', $composer['require']['psr/log']);
    }

    public function testInstallLoadsBootstrapBeforeFrameworkAutoloadInIndexPhp(): void
    {
        $this->manager->install('MyTestProject');

        $content = file_get_contents($this->testProjectRoot . '/Public/index.php');

        $bootstrapPos = strpos($content, "'Config' . DIRECTORY_SEPARATOR . 'bootstrap.php'");
        $frameworkAutoloadPos = strpos($content, "'SismaFramework' . DIRECTORY_SEPARATOR . 'Autoload'");
        $this->assertNotFalse($bootstrapPos);
        $this->assertNotFalse($frameworkAutoloadPos);
        $this->assertLessThan($frameworkAutoloadPos, $bootstrapPos);
    }

    public function testInstallCopiesHtaccessFile(): void
    {
        $projectName = 'MyTestProject';

        $this->manager->install($projectName);

        $htaccessFile = $this->testProjectRoot . '/.htaccess';
        $this->assertFileExists($htaccessFile);

        $content = file_get_contents($htaccessFile);
        $this->assertStringContainsString('RewriteEngine On', $content);
        $this->assertStringContainsString('RewriteRule ^(.*)$ Public/ [L]', $content);
    }

    public function testInstallDoesNotOverwriteExistingHtaccessWithoutForce(): void
    {
        $projectName = 'MyTestProject';

        // Crea un .htaccess esistente
        $existingContent = '# Custom htaccess';
        file_put_contents($this->testProjectRoot . '/.htaccess', $existingContent);

        $this->manager->install($projectName);

        $htaccessFile = $this->testProjectRoot . '/.htaccess';
        $content = file_get_contents($htaccessFile);
        $this->assertEquals($existingContent, $content);
    }

    public function testInstallOverwritesExistingHtaccessWithForce(): void
    {
        $projectName = 'MyTestProject';

        // Crea un .htaccess esistente
        file_put_contents($this->testProjectRoot . '/.htaccess', '# Custom htaccess');

        $this->manager->setForce(true);
        $this->manager->install($projectName);

        $htaccessFile = $this->testProjectRoot . '/.htaccess';
        $content = file_get_contents($htaccessFile);
        $this->assertStringNotContainsString('# Custom htaccess', $content);
        $this->assertStringContainsString('RewriteEngine On', $content);
    }

    private function createFrameworkStructure(): void
    {
        // Crea Config/config.php
        $configDir = $this->testFrameworkPath . '/Config';
        mkdir($configDir, 0755, true);
        file_put_contents(
            $configDir . '/config.php',
            <<<'PHP'
<?php
namespace SismaFramework\Config;
const PROJECT = 'TestProject';
const APPLICATION = 'Sample';
const CACHE = 'Cache';
const LOGS = 'Logs';
const SYSTEM_PATH = 'system/path/';
const APPLICATION_PATH = 'app/path/';
const ROOT_PATH = 'root/path/';
const REFERENCE_CACHE_DIRECTORY = SYSTEM_PATH . APPLICATION_PATH . CACHE . DIRECTORY_SEPARATOR;
const LOG_DIRECTORY_PATH = SYSTEM_PATH . APPLICATION_PATH . LOGS . LOG_DIRECTORY_PATH;
const MODULE_FOLDERS = [
    'SismaFramework',
];
PHP,
        );
        file_put_contents(
            $configDir . '/bootstrap.php',
            <<<'PHP'
<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
if (file_exists(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php')) {
    require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
}
PHP
        );

        // Crea Public/index.php con il formato reale del framework
        $publicDir = $this->testFrameworkPath . '/Public';
        mkdir($publicDir, 0755, true);
        file_put_contents(
            $publicDir . '/index.php',
            <<<'PHP'
<?php
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'bootstrap.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Autoload' . DIRECTORY_SEPARATOR . 'autoload.php';
PHP,
        );

        // Crea .htaccess
        file_put_contents(
            $this->testFrameworkPath . '/.htaccess',
            <<<'HTACCESS'
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{THE_REQUEST} \ /(.+/)?index\.php\/(.*)$ [NC]
RewriteRule ^(.+/)?index\.php\/(.*)$ /$1$2 [R=301,L]
RewriteCond %{THE_REQUEST} \ /(.+/)?index\.php(.*)$ [NC]
RewriteRule ^(.+/)?index\.php(.*)$ /$1$2 [R=301,L]
RewriteCond %{REQUEST_URI} !^/Public/
RewriteRule ^(.*)$ Public/ [L]
</IfModule>
HTACCESS,
        );
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
