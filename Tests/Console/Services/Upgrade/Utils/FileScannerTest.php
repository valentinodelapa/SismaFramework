<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Utils;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\Utils\FileScanner;

class FileScannerTest extends TestCase
{
    private FileScanner $scanner;
    private string $testDir;

    protected function setUp(): void
    {
        $this->scanner = new FileScanner();
        $this->testDir = sys_get_temp_dir() . '/sisma_scanner_test_' . uniqid();
        mkdir($this->testDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->testDir)) {
            $this->removeDirectory($this->testDir);
        }
    }

    public function testScanModuleFilesFindsApplicationFiles(): void
    {
        $this->createModuleStructure();

        $files = $this->scanner->scanModuleFiles($this->testDir);

        $fileNames = array_map('basename', $files);
        $this->assertContains('SampleController.php', $fileNames);
        $this->assertContains('SampleForm.php', $fileNames);
        $this->assertContains('SampleEntity.php', $fileNames);
    }

    public function testScanModuleFilesFindsConsoleCommands(): void
    {
        $this->createModuleStructure();

        $files = $this->scanner->scanModuleFiles($this->testDir, false);

        $fileNames = array_map('basename', $files);
        $this->assertContains('SampleCommand.php', $fileNames);
    }

    public function testScanModuleFilesIncludesCriticalFiles(): void
    {
        $this->createModuleStructure();

        $files = $this->scanner->scanModuleFiles($this->testDir, true);

        $fileNames = array_map('basename', $files);
        $this->assertContains('index.php', $fileNames);
        $this->assertContains('configFramework.php', $fileNames);
    }

    public function testScanModuleFilesExcludesCriticalFiles(): void
    {
        $this->createModuleStructure();

        $files = $this->scanner->scanModuleFiles($this->testDir, false);

        $fileNames = array_map('basename', $files);
        $this->assertNotContains('index.php', $fileNames);
        $this->assertNotContains('configFramework.php', $fileNames);
    }

    public function testScanModuleFilesReturnsEmptyArrayForEmptyModule(): void
    {
        $emptyDir = $this->testDir . '/EmptyModule';
        mkdir($emptyDir, 0755, true);

        $files = $this->scanner->scanModuleFiles($emptyDir, false);

        $this->assertEquals([], $files);
    }

    public function testCategorizeFileForForm(): void
    {
        $this->assertEquals('form', $this->scanner->categorizeFile('/path/to/Application/Forms/SampleForm.php'));
    }

    public function testCategorizeFileForController(): void
    {
        $this->assertEquals('controller', $this->scanner->categorizeFile('/path/to/Application/Controllers/SampleController.php'));
    }

    public function testCategorizeFileForModel(): void
    {
        $this->assertEquals('model', $this->scanner->categorizeFile('/path/to/Application/Models/SampleModel.php'));
    }

    public function testCategorizeFileForEntity(): void
    {
        $this->assertEquals('entity', $this->scanner->categorizeFile('/path/to/Application/Entities/SampleEntity.php'));
    }

    public function testCategorizeFileForCommand(): void
    {
        $this->assertEquals('command', $this->scanner->categorizeFile('/path/to/Module/Console/Commands/SampleCommand.php'));
    }

    public function testCategorizeFileForIndexPhp(): void
    {
        $this->assertEquals('critical', $this->scanner->categorizeFile('/path/to/Public/index.php'));
    }

    public function testCategorizeFileForViewNamedIndex(): void
    {
        $this->assertEquals('other', $this->scanner->categorizeFile('/path/to/Module/Application/Views/sample/index.php'));
    }

    public function testCategorizeFileForConfig(): void
    {
        $this->assertEquals('critical', $this->scanner->categorizeFile('/path/to/Config/configFramework.php'));
    }

    public function testCategorizeFileForOther(): void
    {
        $this->assertEquals('other', $this->scanner->categorizeFile('/path/to/Application/Services/SampleService.php'));
    }

    public function testCategorizeFileWithBackslashPaths(): void
    {
        $this->assertEquals('form', $this->scanner->categorizeFile('C:\\path\\to\\Application\\Forms\\SampleForm.php'));
    }

    public function testShouldProcessFileForForm(): void
    {
        $this->assertTrue($this->scanner->shouldProcessFile('form'));
    }

    public function testShouldProcessFileForController(): void
    {
        $this->assertTrue($this->scanner->shouldProcessFile('controller'));
    }

    public function testShouldProcessFileForModel(): void
    {
        $this->assertTrue($this->scanner->shouldProcessFile('model'));
    }

    public function testShouldProcessFileForEntity(): void
    {
        $this->assertTrue($this->scanner->shouldProcessFile('entity'));
    }

    public function testShouldProcessFileForCommand(): void
    {
        $this->assertTrue($this->scanner->shouldProcessFile('command'));
    }

    public function testShouldProcessFileForCritical(): void
    {
        $this->assertTrue($this->scanner->shouldProcessFile('critical'));
    }

    public function testShouldProcessFileSkipsCriticalWhenFlagSet(): void
    {
        $this->assertFalse($this->scanner->shouldProcessFile('critical', true));
    }

    public function testShouldProcessFileForOther(): void
    {
        $this->assertTrue($this->scanner->shouldProcessFile('other'));
    }

    public function testScanModuleFilesFindsFilesOutsideTheStandardFolders(): void
    {
        $this->createModuleStructure();
        $extraFiles = [
            '/Application/ExtendedClasses/CustomController.php',
            '/Application/Views/sample/index.php',
            '/Console/Commands/SampleCommand.php',
            '/Tests/Application/Forms/SampleFormTest.php',
        ];
        foreach ($extraFiles as $extraFile) {
            if (!is_dir(dirname($this->testDir . $extraFile))) {
                mkdir(dirname($this->testDir . $extraFile), 0755, true);
            }
            file_put_contents($this->testDir . $extraFile, '<?php // extra');
        }

        $files = array_map(fn(string $file): string => str_replace('\\', '/', $file), $this->scanner->scanModuleFiles($this->testDir, false));

        foreach ($extraFiles as $extraFile) {
            $this->assertContains(str_replace('\\', '/', realpath($this->testDir . $extraFile)), $files);
        }
    }

    public function testScanModuleFilesSkipsDependencyAndRepositoryFolders(): void
    {
        foreach (['vendor', 'node_modules', '.git'] as $excludedFolder) {
            mkdir($this->testDir . '/' . $excludedFolder, 0755, true);
            file_put_contents($this->testDir . '/' . $excludedFolder . '/Excluded.php', '<?php // excluded');
        }

        $files = $this->scanner->scanModuleFiles($this->testDir, false);

        $this->assertNotContains('Excluded.php', array_map('basename', $files));
    }

    public function testScanProjectConfigurationFiles(): void
    {
        $projectDir = $this->testDir . '/Project';
        mkdir($projectDir . '/Config', 0755, true);
        mkdir($projectDir . '/Module', 0755, true);
        file_put_contents($projectDir . '/Config/configFramework.php', '<?php // project config');

        $files = $this->scanner->scanProjectConfigurationFiles($projectDir . '/Module');

        $this->assertSame(['configFramework.php'], array_map('basename', $files));
    }

    public function testScanModuleLocaleFilesFindsOnlyTheJsonFilesOfTheLocalesFolders(): void
    {
        mkdir($this->testDir . '/Locales', 0755, true);
        mkdir($this->testDir . '/Application/Locales', 0755, true);
        file_put_contents($this->testDir . '/Locales/it_IT.json', '{}');
        file_put_contents($this->testDir . '/Application/Locales/en_US.json', '{}');
        file_put_contents($this->testDir . '/composer.json', '{}');

        $files = $this->scanner->scanModuleLocaleFiles($this->testDir, 'Locales');

        $this->assertEqualsCanonicalizing(['it_IT.json', 'en_US.json'], array_map('basename', $files));
    }

    public function testScanAllModuleFilesFindsFilesOfEveryExtension(): void
    {
        mkdir($this->testDir . '/Assets/js', 0755, true);
        mkdir($this->testDir . '/vendor', 0755, true);
        file_put_contents($this->testDir . '/Assets/js/module.jsm', 'export {}');
        file_put_contents($this->testDir . '/vendor/library.jsm', 'export {}');
        $this->createModuleStructure();

        $fileNames = array_map('basename', $this->scanner->scanAllModuleFiles($this->testDir));

        $this->assertContains('module.jsm', $fileNames);
        $this->assertContains('SampleController.php', $fileNames);
        $this->assertNotContains('library.jsm', $fileNames);
    }

    private function createModuleStructure(): void
    {
        $dirs = [
            $this->testDir . '/Application/Controllers',
            $this->testDir . '/Application/Forms',
            $this->testDir . '/Application/Entities',
            $this->testDir . '/Application/Models',
            $this->testDir . '/Console/Commands',
            $this->testDir . '/Config',
            dirname($this->testDir) . '/Public',
        ];

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }

        file_put_contents($this->testDir . '/Application/Controllers/SampleController.php', '<?php // controller');
        file_put_contents($this->testDir . '/Application/Forms/SampleForm.php', '<?php // form');
        file_put_contents($this->testDir . '/Application/Entities/SampleEntity.php', '<?php // entity');
        file_put_contents($this->testDir . '/Console/Commands/SampleCommand.php', '<?php // command');
        file_put_contents($this->testDir . '/Config/configFramework.php', '<?php // config');
        file_put_contents(dirname($this->testDir) . '/Public/index.php', '<?php // index');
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
