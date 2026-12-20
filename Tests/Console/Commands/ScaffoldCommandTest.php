<?php

namespace SismaFramework\Tests\Console\Commands;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Commands\ScaffoldCommand;
use SismaFramework\Console\Services\Scaffolding\ScaffoldingManager;
use SismaFramework\Orm\BaseClasses\BaseEntity;

// Prima creiamo una classe mock completa per l'entità
class MockEntity extends BaseEntity
{
    protected string $name;
    protected ?int $age;
    
    public static function getTableName(): string
    {
        return 'mock_entities';
    }
    
    public static function getPrimaryKeyName(): string
    {
        return 'id';
    }

    protected function setEncryptedProperties(): void
    {
        // Non necessita di implementazione per il test
    }

    protected function setPropertyDefaultValue(): void
    {
        // Non necessita di implementazione per il test
    }
}

#[AllowMockObjectsWithoutExpectations]
class ScaffoldCommandTest extends TestCase
{
    private ScaffoldCommand $command;
    private ScaffoldingManager $scaffoldingManagerMock;

    protected function setUp(): void
    {        
        $this->scaffoldingManagerMock = $this->createMock(ScaffoldingManager::class);
        $this->command = new ScaffoldCommand($this->scaffoldingManagerMock);
    }

    public function testCheckCompatibility(): void
    {
        $this->assertTrue($this->command->checkCompatibility('scaffold'));
        $this->assertFalse($this->command->checkCompatibility('other'));
    }

    public function testExecuteWithMissingEntity(): void
    {
        $this->command->setArguments([]);

        ob_start();
        $result = $this->command->run();
        $output = ob_get_clean();

        $this->assertFalse($result);
        $this->assertStringContainsString('Error: Entity name is required', $output);
    }

    public function testExecuteWithMissingModule(): void
    {
        $this->command->setArguments(['0' => 'User']);

        ob_start();
        $result = $this->command->run();
        $output = ob_get_clean();

        $this->assertFalse($result);
        $this->assertStringContainsString('Error: Module name is required', $output);
    }

    public function testSuccessfulExecution(): void
    {
        $this->command->setArguments([
            '0' => 'MockEntity',
            '1' => 'TestModule'
        ]);
        $this->command->setOptions(['force' => true]);

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('setForce')
            ->with(true)
            ->willReturnSelf();

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('setCustomType')
            ->with(null)
            ->willReturnSelf();

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('setCustomTemplatePath')
            ->with(null)
            ->willReturnSelf();

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('generateScaffolding')
            ->with('MockEntity', 'TestModule')
            ->willReturn(true);

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('getGeneratedFiles')
            ->willReturn([
                'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Modelli' . DIRECTORY_SEPARATOR . 'MockEntityModel.php',
                'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Viste' . DIRECTORY_SEPARATOR . 'mockEntity' . DIRECTORY_SEPARATOR . 'index.php',
            ]);

        ob_start();
        $result = $this->command->run();
        $output = ob_get_clean();

        $this->assertTrue($result);
        $this->assertStringContainsString('Scaffolding generated successfully', $output);
        $this->assertStringContainsString('  - TestModule/Application/Modelli/MockEntityModel.php', $output);
        $this->assertStringContainsString('  - TestModule/Application/Viste/mockEntity/index.php', $output);
        $this->assertStringNotContainsString('Usage:', $output);
        $this->assertStringNotContainsString('Use --help', $output);
    }

    public function testFailedExecutionShowsHelpHintWithoutUsage(): void
    {
        $this->command->setArguments([]);

        ob_start();
        $this->command->run();
        $output = ob_get_clean();

        $this->assertStringNotContainsString('Usage:', $output);
        $this->assertStringContainsString('Use --help for usage information.', $output);
    }

    public function testHelpOptionDoesNotExecuteCommand(): void
    {
        $this->command->setArguments(['0' => 'MockEntity', '1' => 'TestModule']);
        $this->command->setOptions(['help' => true]);

        $this->scaffoldingManagerMock
            ->expects($this->never())
            ->method('generateScaffolding');

        ob_start();
        $this->command->run();
        ob_get_clean();
    }


    public function testSuccessfulDocumentExecution(): void
    {
        $this->command->setArguments([
            '0' => 'ArticleDocument',
            '1' => 'TestModule'
        ]);
        $this->command->setOptions(['document' => true, 'force' => true]);

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('setForce')
            ->with(true)
            ->willReturnSelf();

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('setCustomTemplatePath')
            ->with(null)
            ->willReturnSelf();

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('generateDocumentScaffolding')
            ->with('ArticleDocument', 'TestModule')
            ->willReturn(true);

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('getGeneratedFiles')
            ->willReturn([
                'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'DocumentModels' . DIRECTORY_SEPARATOR . 'ArticleDocumentModel.php',
                'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'DocumentForms' . DIRECTORY_SEPARATOR . 'ArticleDocumentForm.php',
                'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'ArticleDocumentController.php',
            ]);

        $this->scaffoldingManagerMock
            ->expects($this->never())
            ->method('generateScaffolding');

        ob_start();
        $result = $this->command->run();
        $output = ob_get_clean();

        $this->assertTrue($result);
        $this->assertStringContainsString('Document scaffolding generated successfully', $output);
        $this->assertStringContainsString('TestModule/Application/DocumentModels/ArticleDocumentModel.php', $output);
        $this->assertStringContainsString('TestModule/Application/DocumentForms/ArticleDocumentForm.php', $output);
        $this->assertStringContainsString('TestModule/Application/Controllers/ArticleDocumentController.php', $output);
    }

    public function testDocumentExecutionWithCustomTemplate(): void
    {
        $this->command->setArguments([
            '0' => 'ArticleDocument',
            '1' => 'TestModule'
        ]);
        $this->command->setOptions(['document' => true, 'template' => __DIR__]);

        $this->scaffoldingManagerMock
            ->method('setForce')
            ->willReturnSelf();

        $this->scaffoldingManagerMock
            ->expects($this->once())
            ->method('setCustomTemplatePath')
            ->with(__DIR__)
            ->willReturnSelf();

        $this->scaffoldingManagerMock
            ->method('getGeneratedFiles')
            ->willReturn([]);

        ob_start();
        $result = $this->command->run();
        ob_get_clean();

        $this->assertTrue($result);
    }

    public function testDocumentExecutionRejectsModelType(): void
    {
        $this->command->setArguments([
            '0' => 'ArticleDocument',
            '1' => 'TestModule'
        ]);
        $this->command->setOptions(['document' => true, 'type' => 'BaseModel']);

        $this->scaffoldingManagerMock
            ->expects($this->never())
            ->method('generateDocumentScaffolding');

        ob_start();
        $result = $this->command->run();
        $output = ob_get_clean();

        $this->assertFalse($result);
        $this->assertStringContainsString('Error: The --type option is not applicable to documents', $output);
    }

    public function testHelpOutput(): void
    {
        $this->command->setOptions(['help' => true]);
        ob_start();
        $result = $this->command->run();
        $output = ob_get_clean();

        $this->assertTrue($result);

        $expectedStrings = [
            'Usage: php SismaFramework/Console/sisma scaffold <entity> <module> [options]',
            'Arguments:',
            'entity    The entity name',
            'module    The module name',
            'Options:',
            '--force',
            '--type=TYPE',
            '--template=PATH'
        ];

        foreach ($expectedStrings as $string) {
            $this->assertStringContainsString($string, $output);
        }
    }

}
