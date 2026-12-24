<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Transformers;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\Transformers\PropertyDefaultValueAttributeTransformer;

class PropertyDefaultValueAttributeTransformerTest extends TestCase
{

    private PropertyDefaultValueAttributeTransformer $transformer;

    protected function setUp(): void
    {
        $this->transformer = new PropertyDefaultValueAttributeTransformer();
    }

    public function testCanTransformOnlyEntitiesWithSetPropertyDefaultValue(): void
    {
        $entityContent = '<?php class Article extends BaseEntity { protected function setPropertyDefaultValue(): void {} }';
        $this->assertTrue($this->transformer->canTransform('/module/Application/Entities/Article.php', $entityContent));
        $this->assertFalse($this->transformer->canTransform('/module/Application/Entities/Article.php', '<?php class Article extends BaseEntity {}'));
    }

    public function testTransformMovesDefaultValuesToDeclarationsAndAttributes(): void
    {
        $content = <<<'PHP'
<?php

namespace BlogModule\Application\Entities;

use BlogModule\Application\Enumerations\ArticleStatus;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;

class Article extends BaseEntity
{

    protected int $id;
    protected ArticleStatus $status;
    protected int $views;
    protected ?string $subtitle = null;
    protected SismaDateTime $createdAt;
    protected Author $author;
    protected SismaJson $metadata;

    /**
     * Default values
     */
    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        // new articles are drafts
        $this->status = ArticleStatus::DRAFT;
        $this->views = 0;
        $this->subtitle = 'untitled; draft';
        $this->createdAt = new SismaDateTime();
        $this->author = new Author($this->dataMapper);
        $this->metadata = new SismaJson(['tags' => [], 'source' => Source::WEB]);
    }
}
PHP;
        $expected = <<<'PHP'
<?php

namespace BlogModule\Application\Entities;

use BlogModule\Application\Enumerations\ArticleStatus;
use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\CustomTypes\SismaJson;

class Article extends BaseEntity
{

    protected int $id;
    protected ArticleStatus $status = ArticleStatus::DRAFT;
    protected int $views = 0;
    protected ?string $subtitle = 'untitled; draft';
    #[DefaultValue]
    protected SismaDateTime $createdAt;
    #[DefaultValue]
    protected Author $author;
    #[DefaultValue(new SismaJson(['tags' => [], 'source' => Source::WEB]))]
    protected SismaJson $metadata;
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/Article.php');

        $this->assertSame($expected, $result->transformedContent);
        $this->assertSame(7, $result->changesCount);
        $this->assertSame([], $result->warnings);
        $this->assertFalse($result->requiresManualReview);
    }

    public function testTransformRemovesEmptyMethodWithoutImport(): void
    {
        $content = <<<'PHP'
<?php

namespace BlogModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class Tag extends BaseEntity
{

    protected int $id;

    protected function setPropertyDefaultValue(): void {}
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/Tag.php');

        $this->assertStringNotContainsString('setPropertyDefaultValue', $result->transformedContent);
        $this->assertStringNotContainsString('DefaultValue', $result->transformedContent);
        $this->assertSame(1, $result->changesCount);
    }

    public function testTransformKeepsUnconvertibleDefaultValuesInMethodWithoutOverride(): void
    {
        $content = <<<'PHP'
<?php

namespace BlogModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDate;

class Event extends BaseEntity
{

    protected int $id;
    protected SismaDate $startDate;
    protected int $seats;

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->startDate = SismaDate::createFromFormat('Y-m-d', '2020-01-01');
        $this->seats = 10;
        $this->inheritedCounter = 0;
    }
}
PHP;
        $expected = <<<'PHP'
<?php

namespace BlogModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDate;

class Event extends BaseEntity
{

    protected int $id;
    protected SismaDate $startDate;
    protected int $seats = 10;

    protected function setPropertyDefaultValue(): void
    {
        $this->startDate = SismaDate::createFromFormat('Y-m-d', '2020-01-01');
        $this->inheritedCounter = 0;
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/Event.php');

        $this->assertSame($expected, $result->transformedContent);
        $this->assertSame(2, $result->changesCount);
        $this->assertCount(2, $result->warnings);
        $this->assertStringContainsString('$startDate', $result->warnings[0]);
        $this->assertStringContainsString('$inheritedCounter', $result->warnings[1]);
        $this->assertTrue($result->requiresManualReview);
    }

    public function testTransformInstantiationOfAnotherClassWithDependenciesRequiresManualReview(): void
    {
        $content = <<<'PHP'
<?php

class Article extends BaseEntity
{

    protected int $id;
    protected Author $author;

    protected function setPropertyDefaultValue(): void
    {
        $this->author = new GuestAuthor($this->dataMapper);
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/Article.php');

        $this->assertStringContainsString('$this->author = new GuestAuthor($this->dataMapper);', $result->transformedContent);
        $this->assertStringNotContainsString('#[DefaultValue', $result->transformedContent);
        $this->assertTrue($result->requiresManualReview);
    }

    public function testTransformMethodWithOtherStatementsRequiresManualReview(): void
    {
        $content = <<<'PHP'
<?php

class Article extends BaseEntity
{

    protected int $id;
    protected int $views;

    protected function setPropertyDefaultValue(): void
    {
        if ($this->isNew()) {
            $this->views = 0;
        }
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/Article.php');

        $this->assertSame($content, $result->transformedContent);
        $this->assertSame(0, $result->changesCount);
        $this->assertTrue($result->requiresManualReview);
    }

    public function testTransformIgnoresParentCall(): void
    {
        $content = <<<'PHP'
<?php

class Article extends BaseArticle
{

    protected int $views;

    protected function setPropertyDefaultValue(): void
    {
        parent::setPropertyDefaultValue();
        $this->views = 0;
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/Article.php');

        $this->assertStringContainsString('protected int $views = 0;', $result->transformedContent);
        $this->assertStringNotContainsString('setPropertyDefaultValue', $result->transformedContent);
    }
}
