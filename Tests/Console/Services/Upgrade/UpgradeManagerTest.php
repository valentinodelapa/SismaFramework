<?php

namespace SismaFramework\Tests\Console\Services\Upgrade;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Exceptions\UpgradeException;
use SismaFramework\Console\Exceptions\VersionMismatchException;
use SismaFramework\Console\Services\Upgrade\DTO\UpgradeReport;
use SismaFramework\Console\Services\Upgrade\UpgradeManager;
use SismaFramework\Console\Services\Upgrade\Utils\BackupManager;
use SismaFramework\Console\Services\Upgrade\Utils\FileScanner;
use SismaFramework\Console\Services\Upgrade\Utils\VersionDetector;
use SismaFramework\Core\HelperClasses\Config;

class UpgradeManagerTest extends TestCase
{
    private VersionDetector $versionDetectorStub;
    private FileScanner $fileScannerStub;
    private BackupManager $backupManagerStub;
    private UpgradeManager $manager;
    private string $tempDir;

    #[\Override]
    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'upgrade_manager_test_' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($this->tempDir, 0777, true);

        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['rootPath', $this->tempDir],
                    ['systemPath', $this->tempDir . 'SismaFramework' . DIRECTORY_SEPARATOR],
                ]);

        $this->versionDetectorStub = $this->createStub(VersionDetector::class);
        $this->fileScannerStub = $this->createStub(FileScanner::class);
        $this->backupManagerStub = $this->createStub(BackupManager::class);

        $this->manager = new UpgradeManager(
            $configStub,
            $this->versionDetectorStub,
            $this->fileScannerStub,
            $this->backupManagerStub
        );
    }

    #[\Override]
    protected function tearDown(): void
    {
        $modulePath = $this->tempDir . 'TestUpgradeModule';
        if (is_dir($modulePath)) {
            $this->removeDirectory($modulePath);
        }
        if (is_dir($this->tempDir)) {
            $this->removeDirectory($this->tempDir);
        }
    }

    public function testSetDryRunReturnsSelf(): void
    {
        $result = $this->manager->setDryRun(true);

        $this->assertInstanceOf(UpgradeManager::class, $result);
    }

    public function testSetSkipCriticalReturnsSelf(): void
    {
        $result = $this->manager->setSkipCritical(true);

        $this->assertInstanceOf(UpgradeManager::class, $result);
    }

    public function testSetSkipBackupReturnsSelf(): void
    {
        $result = $this->manager->setSkipBackup(true);

        $this->assertInstanceOf(UpgradeManager::class, $result);
    }

    public function testUpgradeThrowsExceptionForModuleNotFound(): void
    {
        $this->expectException(UpgradeException::class);
        $this->expectExceptionMessage('Module not found');

        $this->manager->upgrade('NonExistentModuleXyz', '11.0.0', '10.1.7');
    }

    public function testUpgradeDoesNotLookForTheModuleInsideTheFrameworkFolder(): void
    {
        mkdir($this->tempDir . 'SismaFramework' . DIRECTORY_SEPARATOR . 'TestUpgradeModule', 0755, true);

        $this->expectException(UpgradeException::class);
        $this->expectExceptionMessage('Module not found: TestUpgradeModule at ' . $this->tempDir . 'TestUpgradeModule');

        $this->manager->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');
    }

    public function testUpgradeThrowsExceptionForInvalidTargetVersion(): void
    {
        mkdir($this->tempDir . 'TestUpgradeModule', 0755, true);

        $this->versionDetectorStub->method('detectVersion')->willReturn('10.1.7');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(false);

        $this->expectException(VersionMismatchException::class);
        $this->expectExceptionMessage('Invalid target version');

        $this->manager->upgrade('TestUpgradeModule', 'invalid', '10.1.7');
    }

    public function testUpgradeDryRunReturnsReportWithDryRunStatus(): void
    {
        mkdir($this->tempDir . 'TestUpgradeModule', 0755, true);

        $this->versionDetectorStub->method('detectVersion')->willReturn('10.1.7');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(true);
        $this->fileScannerStub->method('scanModuleFiles')->willReturn([]);

        $this->manager->setDryRun(true);

        $report = $this->manager->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertEquals('DRY-RUN', $report->status);
        $this->assertEquals('TestUpgradeModule', $report->moduleName);
        $this->assertEquals('10.1.7', $report->fromVersion);
        $this->assertEquals('11.0.0', $report->toVersion);
    }

    public function testUpgradeThrowsExceptionForNoStrategy(): void
    {
        mkdir($this->tempDir . 'TestUpgradeModule', 0755, true);

        $this->versionDetectorStub->method('detectVersion')->willReturn('8.0.0');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(true);

        $this->expectException(UpgradeException::class);

        $this->manager->upgrade('TestUpgradeModule', '11.0.0', '8.0.0');
    }

    public function testUpgradeProcessesFilesWithTransformers(): void
    {
        $modulePath = $this->tempDir . 'TestUpgradeModule';
        mkdir($modulePath, 0755, true);

        $filePath = $modulePath . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'SampleController.php';
        mkdir(dirname($filePath), 0755, true);
        file_put_contents($filePath, '<?php ErrorHandler::disableErrorDisplay();');

        $this->versionDetectorStub->method('detectVersion')->willReturn('10.1.7');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(true);
        $this->fileScannerStub->method('scanModuleFiles')->willReturn([$filePath]);
        $this->fileScannerStub->method('categorizeFile')->willReturn('controller');
        $this->fileScannerStub->method('shouldProcessFile')->willReturn(true);

        $this->manager->setDryRun(true)->setSkipBackup(true);

        $report = $this->manager->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertInstanceOf(UpgradeReport::class, $report);
    }

    public function testUpgradeSkipsFilesBasedOnCategory(): void
    {
        $modulePath = $this->tempDir . 'TestUpgradeModule';
        mkdir($modulePath, 0755, true);

        $filePath = $modulePath . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'Helper.php';
        mkdir(dirname($filePath), 0755, true);
        file_put_contents($filePath, '<?php // helper');

        $this->versionDetectorStub->method('detectVersion')->willReturn('10.1.7');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(true);
        $this->fileScannerStub->method('scanModuleFiles')->willReturn([$filePath]);
        $this->fileScannerStub->method('categorizeFile')->willReturn('other');
        $this->fileScannerStub->method('shouldProcessFile')->willReturn(false);

        $this->manager->setDryRun(true)->setSkipBackup(true);

        $report = $this->manager->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertEquals(0, $report->filesModified);
        $this->assertEquals(1, $report->filesSkipped);
    }

    public function testUpgradeAutoDetectsSourceVersion(): void
    {
        mkdir($this->tempDir . 'TestUpgradeModule', 0755, true);

        $this->versionDetectorStub->method('detectVersion')->willReturn('10.1.7');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(true);
        $this->fileScannerStub->method('scanModuleFiles')->willReturn([]);

        $this->manager->setDryRun(true);

        $report = $this->manager->upgrade('TestUpgradeModule', '11.0.0');

        $this->assertEquals('10.1.7', $report->fromVersion);
    }

    public function testUpgradeSuccessUpdatesVersion(): void
    {
        mkdir($this->tempDir . 'TestUpgradeModule', 0755, true);

        $this->versionDetectorStub->method('detectVersion')->willReturn('10.1.7');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(true);
        $this->fileScannerStub->method('scanModuleFiles')->willReturn([]);

        $this->manager->setSkipBackup(true);

        $report = $this->manager->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertEquals('SUCCESS', $report->status);
    }

    public function testUpgradeSurfacesWarningsForFilesWithNoAutomaticChanges(): void
    {
        $modulePath = $this->tempDir . 'TestUpgradeModule';
        mkdir($modulePath, 0755, true);

        $filePath = $modulePath . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'CategoryController.php';
        mkdir(dirname($filePath), 0755, true);
        file_put_contents($filePath, '<?php $response = $this->getResponse(); $response->setResponseType(ResponseType::httpOk);');

        $this->versionDetectorStub->method('detectVersion')->willReturn('10.1.7');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(true);
        $this->fileScannerStub->method('scanModuleFiles')->willReturn([$filePath]);
        $this->fileScannerStub->method('categorizeFile')->willReturn('controller');
        $this->fileScannerStub->method('shouldProcessFile')->willReturn(true);

        $this->manager->setDryRun(true)->setSkipBackup(true);

        $report = $this->manager->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertEquals(0, $report->filesModified);
        $this->assertEquals(1, $report->filesSkipped);
        $this->assertGreaterThan(0, $report->warningsCount);
        $this->assertNotEmpty($report->fileResults);
        $this->assertNotEmpty($report->fileResults[0]->warnings);
    }

    public function testUpgradeListsTheBreakingChangesNotDetectableFromFilesAsProjectChecks(): void
    {
        mkdir($this->tempDir . 'TestUpgradeModule', 0755, true);

        $this->versionDetectorStub->method('detectVersion')->willReturn('10.1.7');
        $this->versionDetectorStub->method('isValidVersion')->willReturn(true);
        $this->fileScannerStub->method('scanModuleFiles')->willReturn([]);

        $this->manager->setDryRun(true);

        $report = $this->manager->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertStringContainsString('Public/index.php', implode(' ', $report->projectChecks));
        $this->assertStringNotContainsString('setResponseType', implode(' ', $report->manualActions));
    }

    public function testUpgradeChecksModuleJsonBeforeModifyingFiles(): void
    {
        $filePath = $this->createModuleFile('Application/Controllers/SampleController.php', '<?php $errorHandler->handleNonThrowableError();');
        file_put_contents($this->tempDir . 'TestUpgradeModule' . DIRECTORY_SEPARATOR . 'module.json', '{invalid');

        try {
            $this->createManagerWithRealCollaborators()->setSkipBackup(true)->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');
            $this->fail('An invalid module.json must stop the upgrade');
        } catch (VersionMismatchException $exception) {
            $this->assertStringContainsString('Invalid JSON in module.json', $exception->getMessage());
        }
        $this->assertStringEqualsFile($filePath, '<?php $errorHandler->handleNonThrowableError();');
    }

    public function testUpgradeWithoutModuleJsonUsesTheSourceVersionGivenWithFrom(): void
    {
        $filePath = $this->createModuleFile('Application/Controllers/SampleController.php', '<?php $errorHandler->handleNonThrowableError();');

        $report = $this->createManagerWithRealCollaborators()->setSkipBackup(true)->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertSame('SUCCESS', $report->status);
        $this->assertStringEqualsFile($filePath, '<?php $errorHandler->registerNonThrowableErrorHandler();');
        $this->assertFileDoesNotExist($this->tempDir . 'TestUpgradeModule' . DIRECTORY_SEPARATOR . 'module.json');
        $this->assertStringContainsString('module.json not found', implode(' ', $report->manualActions));
    }

    public function testUpgradeUpdatesTheVersionInModuleJson(): void
    {
        $this->createModuleFile('module.json', '{"name": "TestUpgradeModule", "framework_version": "10.1.7"}');

        $this->createManagerWithRealCollaborators()->setSkipBackup(true)->upgrade('TestUpgradeModule', '11.0.0');

        $moduleData = json_decode(file_get_contents($this->tempDir . 'TestUpgradeModule' . DIRECTORY_SEPARATOR . 'module.json'), true);
        $this->assertSame('11.0.0', $moduleData['framework_version']);
    }

    public function testUpgradePreservesCrlfLineEndings(): void
    {
        $formPath = $this->createModuleFile('Application/Forms/PostForm.php', "<?php\r\n\r\nclass PostForm extends BaseForm\r\n{\r\n\r\n    protected function customFilter(): void\r\n    {\r\n        if (\$this->entity->title === '') {\r\n            \$this->formFilterError->titleError = true;\r\n        }\r\n    }\r\n}\r\n");

        $this->createManagerWithRealCollaborators()->setSkipBackup(true)->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertStringEqualsFile($formPath, "<?php\r\n\r\nclass PostForm extends BaseForm\r\n{\r\n\r\n    protected function customFilter(): bool\r\n    {\r\n        if (\$this->entity->title === '') {\r\n            \$this->formFilterError->titleError = true;\r\n            return false;\r\n        }\r\n        return true;\r\n    }\r\n}\r\n");
    }

    public function testUpgradePreservesMixedLineEndings(): void
    {
        $formPath = $this->createModuleFile('Application/Forms/PostForm.php', "<?php\r\nclass PostForm extends BaseForm\n{\n    protected function customFilter(): void\n    {\n    }\n}\n");

        $this->createManagerWithRealCollaborators()->setSkipBackup(true)->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertStringEqualsFile($formPath, "<?php\r\nclass PostForm extends BaseForm\n{\n    protected function customFilter(): bool\n    {\n        return true;\n    }\n}\n");
    }

    public function testUpgradeTransformsFilesOutsideTheStandardFolders(): void
    {
        $extendedClassPath = $this->createModuleFile('Application/ExtendedClasses/BaseController.php', '<?php $errorHandler->handleNonThrowableError();');
        $testPath = $this->createModuleFile('Tests/Application/Controllers/SampleControllerTest.php', '<?php $errorHandler->handleNonThrowableError();');

        $report = $this->createManagerWithRealCollaborators()->setSkipBackup(true)->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertSame(2, $report->filesModified);
        $this->assertStringEqualsFile($extendedClassPath, '<?php $errorHandler->registerNonThrowableErrorHandler();');
        $this->assertStringEqualsFile($testPath, '<?php $errorHandler->registerNonThrowableErrorHandler();');
        $this->assertContains('Tests/Application/Controllers/SampleControllerTest.php', array_map(fn(object $fileResult): string => $fileResult->relativePath, $report->fileResults));
    }

    public function testUpgradeListsOnlyTheBreakingChangesStillFoundInTheModule(): void
    {
        $this->createModuleFile('Application/ExtendedClasses/BaseForm.php', '<?php abstract class BaseForm { protected function customFilter(): void {} public function handle() { $this->errorHandler->handleNonThrowableError(); } }');

        $report = $this->createManagerWithRealCollaborators()->setDryRun(true)->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $manualActions = implode(' ', $report->manualActions);
        $this->assertStringContainsString('BaseForm::customFilter()', $manualActions);
        $this->assertStringNotContainsString('handleNonThrowableError', $manualActions);
        $this->assertStringNotContainsString('setResponseType', $manualActions);
    }

    public function testUpgradeLooksForBreakingChangesInTheProjectConfiguration(): void
    {
        $this->createModuleFile('Application/Controllers/SampleController.php', '<?php class SampleController {}');
        mkdir($this->tempDir . 'Config', 0755, true);
        file_put_contents($this->tempDir . 'Config' . DIRECTORY_SEPARATOR . 'configFramework.php', '<?php \\SismaFramework\\Core\\HelperClasses\\ErrorHandler::disableErrorDisplay();');

        $report = $this->createManagerWithRealCollaborators()->setDryRun(true)->upgrade('TestUpgradeModule', '11.0.0', '10.1.7');

        $this->assertStringContainsString('ErrorHandler and Debugger', implode(' ', $report->manualActions));
    }

    private function createManagerWithRealCollaborators(): UpgradeManager
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['rootPath', $this->tempDir],
                    ['systemPath', $this->tempDir . 'SismaFramework' . DIRECTORY_SEPARATOR],
                ]);
        return new UpgradeManager($configStub, new VersionDetector(), new FileScanner(), new BackupManager());
    }

    private function createModuleFile(string $relativePath, string $content): string
    {
        $filePath = $this->tempDir . 'TestUpgradeModule' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (!is_dir(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }
        file_put_contents($filePath, $content);
        return $filePath;
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
