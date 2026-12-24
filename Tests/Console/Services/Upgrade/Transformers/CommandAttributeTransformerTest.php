<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Transformers;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\Transformers\CommandAttributeTransformer;

class CommandAttributeTransformerTest extends TestCase
{

    private CommandAttributeTransformer $transformer;

    protected function setUp(): void
    {
        $this->transformer = new CommandAttributeTransformer();
    }

    public function testCanTransformOnlyCommandsWithCheckCompatibility(): void
    {
        $content = <<<'PHP'
<?php
class ReportCommand extends BaseCommand
{

    public function checkCompatibility(string $command): bool
    {
        return $command === 'report';
    }
}
PHP;

        $this->assertTrue($this->transformer->canTransform('/module/Console/Commands/ReportCommand.php', $content));
        $this->assertFalse($this->transformer->canTransform('/module/Application/Controllers/SlugController.php', $content));
        $this->assertFalse($this->transformer->canTransform('/module/Console/Commands/ReportCommand.php', '<?php class ReportCommand {}'));
    }

    public function testTransformReplacesMethodWithAttribute(): void
    {
        $content = <<<'PHP'
<?php

namespace ReportModule\Console\Commands;

use SismaFramework\Console\BaseClasses\BaseCommand;
use SismaFramework\Core\HelperClasses\Config;

/**
 * @author Author
 */
class ReportCommand extends BaseCommand
{

    #[\Override]
    public function checkCompatibility(string $command): bool
    {
        return $command === "report";
    }

    #[\Override]
    protected function help(): string
    {
        return '';
    }
}
PHP;
        $expected = <<<'PHP'
<?php

namespace ReportModule\Console\Commands;

use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\BaseClasses\BaseCommand;
use SismaFramework\Core\HelperClasses\Config;

/**
 * @author Author
 */
#[AsCommand('report')]
class ReportCommand extends BaseCommand
{

    #[\Override]
    protected function help(): string
    {
        return '';
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Console/Commands/ReportCommand.php');

        $this->assertSame($expected, $result->transformedContent);
        $this->assertSame(1, $result->changesCount);
        $this->assertFalse($result->requiresManualReview);
        $this->assertStringContainsString("add a description to #[AsCommand('report')]", $result->warnings[0]);
    }

    public function testTransformAcceptsReversedComparisonAndSingleLineMethod(): void
    {
        $content = <<<'PHP'
<?php
namespace ReportModule\Console\Commands;

final class ReportCommand extends BaseCommand
{

    public function checkCompatibility(string $name): bool { return 'report' === $name; }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Console/Commands/ReportCommand.php');

        $this->assertStringContainsString("#[AsCommand('report')]\nfinal class ReportCommand", $result->transformedContent);
        $this->assertStringNotContainsString('checkCompatibility', $result->transformedContent);
    }

    public function testTransformLeavesComplexLogicToManualReview(): void
    {
        $content = <<<'PHP'
<?php
class ReportCommand extends BaseCommand
{

    public function checkCompatibility(string $command): bool
    {
        return in_array($command, ['report', 'rep']);
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Console/Commands/ReportCommand.php');

        $this->assertSame($content, $result->transformedContent);
        $this->assertSame(0, $result->changesCount);
        $this->assertTrue($result->requiresManualReview);
    }
}
