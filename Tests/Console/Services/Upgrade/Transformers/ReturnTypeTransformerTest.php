<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Transformers;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\Transformers\ReturnTypeTransformer;

class ReturnTypeTransformerTest extends TestCase
{
    private ReturnTypeTransformer $transformer;

    protected function setUp(): void
    {
        $this->transformer = new ReturnTypeTransformer();
    }

    public function testCanTransformReturnsTrueForFormWithVoidCustomFilter(): void
    {
        $content = <<<'PHP'
<?php
class SampleForm extends BaseForm
{
    protected function customFilter(): void
    {
    }
}
PHP;

        $this->assertTrue($this->transformer->canTransform('/path/to/Forms/SampleForm.php', $content));
    }

    public function testCanTransformReturnsFalseForNonFormFile(): void
    {
        $content = <<<'PHP'
<?php
class SampleController
{
    protected function customFilter(): void
    {
    }
}
PHP;

        $this->assertFalse($this->transformer->canTransform('/path/to/Controllers/SampleController.php', $content));
    }

    public function testCanTransformReturnsFalseWhenAlreadyBool(): void
    {
        $content = <<<'PHP'
<?php
class SampleForm extends BaseForm
{
    protected function customFilter(): bool
    {
        return true;
    }
}
PHP;

        $this->assertFalse($this->transformer->canTransform('/path/to/Forms/SampleForm.php', $content));
    }

    public function testTransformChangesReturnTypeFromVoidToBool(): void
    {
        $content = <<<'PHP'
<?php
class SampleForm extends BaseForm
{
    protected function customFilter(): void
    {
    }
}
PHP;

        $result = $this->transformer->transform($content, '/path/to/Forms/SampleForm.php');

        $this->assertStringContainsString('protected function customFilter(): bool', $result->transformedContent);
        $this->assertStringNotContainsString('customFilter(): void', $result->transformedContent);
        $this->assertGreaterThan(0, $result->changesCount);
    }

    public function testTransformAddsReturnTrueAtEnd(): void
    {
        $content = <<<'PHP'
<?php
class SampleForm extends BaseForm
{
    protected function customFilter(): void
    {
        $this->someValidation();
    }
}
PHP;

        $result = $this->transformer->transform($content, '/path/to/Forms/SampleForm.php');

        $this->assertStringContainsString('return true;', $result->transformedContent);
    }

    public function testTransformAddsReturnFalseAfterErrorAssignment(): void
    {
        $content = <<<'PHP'
<?php
class SampleForm extends BaseForm
{
    protected function customFilter(): void
    {
        $this->formFilterError->startDateError = true;
    }
}
PHP;

        $result = $this->transformer->transform($content, '/path/to/Forms/SampleForm.php');

        $this->assertStringContainsString('return false;', $result->transformedContent);
        $this->assertStringContainsString('return true;', $result->transformedContent);
    }

    public function testTransformPreservesExistingReturnStatements(): void
    {
        $content = <<<'PHP'
<?php
class SampleForm extends BaseForm
{
    protected function customFilter(): void
    {
        if ($condition) {
            return true;
        }
        return false;
    }
}
PHP;

        $result = $this->transformer->transform($content, '/path/to/Forms/SampleForm.php');

        $this->assertStringContainsString('customFilter(): bool', $result->transformedContent);
    }

    public function testCanTransformAcceptsWindowsPaths(): void
    {
        $content = "<?php\nclass SampleForm extends BaseForm\n{\n    protected function customFilter(): void\n    {\n    }\n}\n";

        $this->assertTrue($this->transformer->canTransform('C:\\project\\Blog\\Application\\Forms\\SampleForm.php', $content));
    }

    public function testTransformAddsReturnStatementsInsideAndAfterNestedBlocks(): void
    {
        $content = <<<'PHP'
<?php
class ProductForm extends BaseForm
{
    protected function customFilter(): void
    {
        if ($this->entity->startDate > $this->entity->endDate) {
            $this->formFilterError->startDateError = true;
        }
    }

    protected function setEntityName(): string
    {
        return Product::class;
    }
}
PHP;

        $result = $this->transformer->transform($content, '/path/to/Forms/ProductForm.php');

        $this->assertSame(<<<'PHP'
<?php
class ProductForm extends BaseForm
{
    protected function customFilter(): bool
    {
        if ($this->entity->startDate > $this->entity->endDate) {
            $this->formFilterError->startDateError = true;
            return false;
        }
        return true;
    }

    protected function setEntityName(): string
    {
        return Product::class;
    }
}
PHP, $result->transformedContent);
    }

    public function testTransformAddsReturnTrueToAnEmptyMethod(): void
    {
        $content = "<?php\nclass SampleForm extends BaseForm\n{\n\tprotected function customFilter(): void\n\t{\n\t}\n}\n";

        $result = $this->transformer->transform($content, '/path/to/Forms/SampleForm.php');

        $this->assertSame("<?php\nclass SampleForm extends BaseForm\n{\n\tprotected function customFilter(): bool\n\t{\n\t\treturn true;\n\t}\n}\n", $result->transformedContent);
    }

    public function testGetConfidence(): void
    {
        $this->assertEquals(85, $this->transformer->getConfidence());
    }

    public function testGetDescription(): void
    {
        $this->assertNotEmpty($this->transformer->getDescription());
    }
}
