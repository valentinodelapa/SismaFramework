<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\DTO;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\DTO\BreakingChange;

class BreakingChangeTest extends TestCase
{

    public function testBreakingChangeWithoutIndicatorsConcernsTheWholeProject(): void
    {
        $this->assertTrue((new BreakingChange('description'))->concernsTheWholeProject());
    }

    public function testBreakingChangeWithAnyIndicatorDoesNotConcernTheWholeProject(): void
    {
        $this->assertFalse((new BreakingChange('description', indicators: ['/old/']))->concernsTheWholeProject());
        $this->assertFalse((new BreakingChange('description', fileNameIndicators: ['/\.old$/']))->concernsTheWholeProject());
        $this->assertFalse((new BreakingChange('description', requiredProjectFiles: ['Config/required.php']))->concernsTheWholeProject());
    }

    public function testIsFoundIn(): void
    {
        $breakingChange = new BreakingChange('description', indicators: ['/first/', '/second/']);

        $this->assertTrue($breakingChange->isFoundIn('<?php second();'));
        $this->assertFalse($breakingChange->isFoundIn('<?php third();'));
    }

    public function testIsFoundInFileNames(): void
    {
        $breakingChange = new BreakingChange('description', fileNameIndicators: ['/\.old$/']);

        $this->assertTrue($breakingChange->isFoundInFileNames(['Application/Views/index.php', 'Application/Assets/script.old']));
        $this->assertFalse($breakingChange->isFoundInFileNames(['Application/Assets/script.old.js']));
        $this->assertFalse($breakingChange->isFoundInFileNames([]));
    }

    public function testIsMissingFrom(): void
    {
        $projectPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'breaking_change_test_' . uniqid();
        mkdir($projectPath . DIRECTORY_SEPARATOR . 'Config', 0755, true);
        $breakingChange = new BreakingChange('description', requiredProjectFiles: ['Config/required.php']);

        $this->assertTrue($breakingChange->isMissingFrom($projectPath));
        file_put_contents($projectPath . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'required.php', '<?php');
        $this->assertFalse($breakingChange->isMissingFrom($projectPath));

        unlink($projectPath . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'required.php');
        rmdir($projectPath . DIRECTORY_SEPARATOR . 'Config');
        rmdir($projectPath);
    }
}
