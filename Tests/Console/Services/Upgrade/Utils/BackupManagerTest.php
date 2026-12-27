<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Utils;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Exceptions\BackupFailedException;
use SismaFramework\Console\Services\Upgrade\Utils\BackupManager;

class BackupManagerTest extends TestCase
{
    private BackupManager $manager;
    private string $testDir;

    protected function setUp(): void
    {
        $this->testDir = sys_get_temp_dir() . '/sisma_backup_test_' . uniqid();
        if (!extension_loaded('zip')) {
            $this->markTestSkipped('ZIP extension is not available');
        }
        $this->manager = new BackupManager();
        mkdir($this->testDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->testDir)) {
            $this->removeDirectory($this->testDir);
        }

        $parentDir = dirname($this->testDir);
        $pattern = $parentDir . '/' . basename($this->testDir) . '_backup_*.zip';
        foreach (glob($pattern) as $file) {
            unlink($file);
        }
    }

    public function testCreateBackupCreatesZipFile(): void
    {
        $this->createTestFiles();

        $backupPath = $this->manager->createBackup($this->testDir);

        $this->assertFileExists($backupPath);
        $this->assertStringEndsWith('.zip', $backupPath);

        unlink($backupPath);
    }

    public function testCreateBackupContainsModuleFiles(): void
    {
        $this->createTestFiles();

        $backupPath = $this->manager->createBackup($this->testDir);

        $zip = new \ZipArchive();
        $zip->open($backupPath);

        $fileNames = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $fileNames[] = str_replace('\\', '/', $zip->getNameIndex($i));
        }
        $zip->close();

        $this->assertContains('file1.php', $fileNames);
        $this->assertContains('subdir/file2.php', $fileNames);

        unlink($backupPath);
    }

    public function testCreateBackupThrowsExceptionForNonExistentPath(): void
    {
        $this->expectException(BackupFailedException::class);
        $this->expectExceptionMessage('Module path does not exist');

        $this->manager->createBackup($this->testDir . '/nonexistent');
    }

    public function testRollbackRestoresTheModuleInsideItsOwnFolder(): void
    {
        $this->createTestFiles();
        $backupPath = $this->manager->createBackup($this->testDir);
        file_put_contents($this->testDir . '/file1.php', '<?php // upgraded');
        file_put_contents($this->testDir . '/added.php', '<?php // added');

        $this->manager->rollback($this->testDir, $backupPath);

        $parentDir = dirname($this->testDir);
        unlink($backupPath);
        $this->assertStringEqualsFile($this->testDir . '/file1.php', '<?php // file1');
        $this->assertFileExists($this->testDir . '/subdir/file2.php');
        $this->assertFileDoesNotExist($this->testDir . '/added.php');
        $this->assertFileDoesNotExist($parentDir . '/file1.php');
        $this->assertDirectoryDoesNotExist($parentDir . '/subdir');
    }

    public function testCreateBackupDoesNotCommitTheGitRepository(): void
    {
        $this->createTestFiles();
        exec('git init -q ' . escapeshellarg($this->testDir) . ' 2>&1', $output, $returnCode);
        if ($returnCode !== 0) {
            $this->fail('git is required by this test: ' . implode(PHP_EOL, $output));
        }

        $backupPath = $this->manager->createBackup($this->testDir);
        exec('git -C ' . escapeshellarg($this->testDir) . ' rev-parse --verify HEAD 2>&1', $headOutput, $headReturnCode);
        exec('git -C ' . escapeshellarg($this->testDir) . ' status --porcelain 2>&1', $statusOutput);

        unlink($backupPath);
        $this->assertNotSame(0, $headReturnCode);
        $this->assertContains('?? file1.php', $statusOutput);
    }

    public function testRollbackThrowsExceptionForNonExistentBackup(): void
    {
        $this->expectException(BackupFailedException::class);
        $this->expectExceptionMessage('Backup file does not exist');

        $this->manager->rollback($this->testDir, '/nonexistent/backup.zip');
    }

    private function createTestFiles(): void
    {
        file_put_contents($this->testDir . '/file1.php', '<?php // file1');
        mkdir($this->testDir . '/subdir', 0755, true);
        file_put_contents($this->testDir . '/subdir/file2.php', '<?php // file2');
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
