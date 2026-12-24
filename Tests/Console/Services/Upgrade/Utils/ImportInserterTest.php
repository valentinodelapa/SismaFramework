<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Utils;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\Utils\ImportInserter;

class ImportInserterTest extends TestCase
{

    private ImportInserter $importInserter;

    protected function setUp(): void
    {
        $this->importInserter = new ImportInserter();
    }

    public function testImportIsInsertedInAlphabeticalOrder(): void
    {
        $content = "<?php\n\nnamespace Module;\n\nuse Alpha\\First;\nuse Gamma\\Third;\n\nclass Sample\n{\n}\n";

        $this->assertSame("<?php\n\nnamespace Module;\n\nuse Alpha\\First;\nuse Beta\\Second;\nuse Gamma\\Third;\n\nclass Sample\n{\n}\n", $this->importInserter->addImport($content, 'Beta\\Second'));
        $this->assertSame("<?php\n\nnamespace Module;\n\nuse Alpha\\First;\nuse Gamma\\Third;\nuse Omega\\Last;\n\nclass Sample\n{\n}\n", $this->importInserter->addImport($content, 'Omega\\Last'));
    }

    public function testImportIsAddedAfterNamespaceWithoutOtherImports(): void
    {
        $content = "<?php\n\nnamespace Module;\n\nclass Sample\n{\n}\n";

        $this->assertSame("<?php\n\nnamespace Module;\n\nuse Beta\\Second;\n\nclass Sample\n{\n}\n", $this->importInserter->addImport($content, 'Beta\\Second'));
    }

    public function testExistingImportIsNotDuplicated(): void
    {
        $content = "<?php\n\nnamespace Module;\n\nuse Beta\\Second;\n\nclass Sample\n{\n}\n";

        $this->assertSame($content, $this->importInserter->addImport($content, 'Beta\\Second'));
    }

    public function testTraitImportsInsideTheClassAreIgnored(): void
    {
        $content = "<?php\n\nnamespace Module;\n\nuse Alpha\\First;\n\nclass Sample\n{\n    use Zeta\\SampleTrait;\n}\n";

        $this->assertSame("<?php\n\nnamespace Module;\n\nuse Alpha\\First;\nuse Beta\\Second;\n\nclass Sample\n{\n    use Zeta\\SampleTrait;\n}\n", $this->importInserter->addImport($content, 'Beta\\Second'));
    }
}
