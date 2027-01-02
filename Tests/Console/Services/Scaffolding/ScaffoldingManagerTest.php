<?php

namespace SismaFramework\Tests\Console\Services\Scaffolding;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Exceptions\DocumentPathException;
use SismaFramework\Console\Services\Scaffolding\ScaffoldingManager;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\Templater;

class ScaffoldingManagerTest extends TestCase
{

    private ScaffoldingManager $scaffoldingManager;
    private string $tempDir;
    private string $templatesPath;

    #[\Override]
    protected function setUp(): void
    {
        $this->templatesPath = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'Scaffolding' . DIRECTORY_SEPARATOR . 'Templates' . DIRECTORY_SEPARATOR;
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'scaffolding_test_' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($this->tempDir, 0777, true);
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['application', 'Application'],
                    ['controllers', 'Controllers'],
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['entities', 'Entities'],
                    ['forms', 'Forms'],
                    ['documentForms', 'DocumentForms'],
                    ['documentNamespace', 'Application\\Documents\\'],
                    ['documentModelNamespace', 'Application\\DocumentModels\\'],
                    ['documentPath', 'Application' . DIRECTORY_SEPARATOR . 'Documents' . DIRECTORY_SEPARATOR],
                    ['models', 'Models'],
                    ['views', 'Views'],
                    ['structuralTemplatesPath', dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'Structural' . DIRECTORY_SEPARATOR . 'Templates' . DIRECTORY_SEPARATOR],
                    ['rootPath', $this->tempDir],
        ]);
        Config::setInstance($configStub);
        $this->scaffoldingManager = new ScaffoldingManager($configStub);
        mkdir($this->tempDir . 'TestModule/Application/Entities', 0777, true);
        mkdir($this->tempDir . 'TestModule/Application/Models', 0777, true);
        mkdir($this->tempDir . 'TestModule/Application/Controllers', 0777, true);
        mkdir($this->tempDir . 'TestModule/Application/Forms', 0777, true);
    }

    public function testGenerateScaffoldingWithBaseEntity(): void
    {
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/SimpleEntity.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class SimpleEntity extends BaseEntity
{
        protected int $id;
	protected string $name;
	protected ?int $age;
}
PHP);
        require_once $entityFile;
        $result = $this->scaffoldingManager->generateScaffolding('SimpleEntity', 'TestModule');
        $this->assertTrue($result);
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Models/SimpleEntityModel.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Forms/SimpleEntityForm.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Controllers/SimpleEntityController.php');
        $modelContent = file_get_contents($this->tempDir . 'TestModule/Application/Models/SimpleEntityModel.php');
        $formContent = file_get_contents($this->tempDir . 'TestModule/Application/Forms/SimpleEntityForm.php');
        $controllerContent = file_get_contents($this->tempDir . 'TestModule/Application/Controllers/SimpleEntityController.php');
        $vars = [
            'controllerNamespace' => 'TestModule\Application\Controllers',
            'controllerRoute' => 'simple-entity',
            'entityShortName' => 'SimpleEntity',
            'entityShortNameLower' => 'simpleEntity',
            'entityNamespace' => 'TestModule\Application\Entities',
            'filters' => '        $this->addFilterFieldMode("name", FilterType::isString)
            ->addFilterFieldMode("age", FilterType::isInteger, [], true);',
            'formNamespace' => 'TestModule\Application\Forms',
            'modelNamespace' => 'TestModule\Application\Models',
            'modelType' => 'BaseModel',
            'modelTypeNamespace' => 'SismaFramework\Orm\BaseClasses',
        ];
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Models' . DIRECTORY_SEPARATOR . 'EntityModel.tpl', $vars), $modelContent);
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Forms' . DIRECTORY_SEPARATOR . 'EntityForm.tpl', $vars), $formContent);
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Controllers' . DIRECTORY_SEPARATOR . 'EntityController.tpl', $vars), $controllerContent);
    }

    public function testGenerateScaffoldingWithSelfReferencedEntity(): void
    {
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/CategoryEntity.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\ExtendedClasses\SelfReferencedEntity;

class CategoryEntity extends SelfReferencedEntity
{
        protected int $id;
	protected string $name;
	protected ?CategoryEntity $parentCategoryEntity;
}
PHP);
        require_once $entityFile;
        $result = $this->scaffoldingManager->generateScaffolding('CategoryEntity', 'TestModule');
        $this->assertTrue($result);
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Models/CategoryEntityModel.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Forms/CategoryEntityForm.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Controllers/CategoryEntityController.php');
        $modelContent = file_get_contents($this->tempDir . 'TestModule/Application/Models/CategoryEntityModel.php');
        $formContent = file_get_contents($this->tempDir . 'TestModule/Application/Forms/CategoryEntityForm.php');
        $controllerContent = file_get_contents($this->tempDir . 'TestModule/Application/Controllers/CategoryEntityController.php');
        $vars = [
            'controllerNamespace' => 'TestModule\Application\Controllers',
            'controllerRoute' => 'category-entity',
            'entityShortName' => 'CategoryEntity',
            'entityShortNameLower' => 'categoryEntity',
            'entityNamespace' => 'TestModule\Application\Entities',
            'filters' => '        $this->addFilterFieldMode("name", FilterType::isString)
            ->addFilterFieldMode("parentCategoryEntity", FilterType::isEntity, [], true);',
            'formNamespace' => 'TestModule\Application\Forms',
            'modelNamespace' => 'TestModule\Application\Models',
            'modelType' => 'SelfDependentModel',
            'modelTypeNamespace' => 'SismaFramework\Orm\ExtendedClasses',
        ];
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Models' . DIRECTORY_SEPARATOR . 'EntityModel.tpl', $vars), $modelContent);
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Forms' . DIRECTORY_SEPARATOR . 'EntityForm.tpl', $vars), $formContent);
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Controllers' . DIRECTORY_SEPARATOR . 'EntityController.tpl', $vars), $controllerContent);
    }

    public function testGenerateScaffoldingWithDependentEntity(): void
    {
        $baseEntityFile = $this->tempDir . '/TestModule/Application/Entities/UserEntity.php';
        file_put_contents($baseEntityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;

class UserEntity extends ReferencedEntity
{
        protected int $id;
	protected string $name;
}
PHP);
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/PostEntity.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class PostEntity extends BaseEntity
{
        protected int $id;
	protected string $title;
	protected UserEntity $author;
}
PHP);
        require_once $baseEntityFile;
        require_once $entityFile;
        $result = $this->scaffoldingManager->generateScaffolding('PostEntity', 'TestModule');
        $this->assertTrue($result);
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Models/PostEntityModel.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Forms/PostEntityForm.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Controllers/PostEntityController.php');
        $modelContent = file_get_contents($this->tempDir . 'TestModule/Application/Models/PostEntityModel.php');
        $formContent = file_get_contents($this->tempDir . 'TestModule/Application/Forms/PostEntityForm.php');
        $controllerContent = file_get_contents($this->tempDir . 'TestModule/Application/Controllers/PostEntityController.php');
        $vars = [
            'controllerNamespace' => 'TestModule\Application\Controllers',
            'controllerRoute' => 'post-entity',
            'entityShortName' => 'PostEntity',
            'entityShortNameLower' => 'postEntity',
            'entityNamespace' => 'TestModule\Application\Entities',
            'filters' => '        $this->addFilterFieldMode("title", FilterType::isString)
            ->addFilterFieldMode("author", FilterType::isEntity);',
            'formNamespace' => 'TestModule\Application\Forms',
            'modelNamespace' => 'TestModule\Application\Models',
            'modelType' => 'DependentModel',
            'modelTypeNamespace' => 'SismaFramework\Orm\ExtendedClasses',
        ];
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Models' . DIRECTORY_SEPARATOR . 'EntityModel.tpl', $vars), $modelContent);
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Forms' . DIRECTORY_SEPARATOR . 'EntityForm.tpl', $vars), $formContent);
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Controllers' . DIRECTORY_SEPARATOR . 'EntityController.tpl', $vars), $controllerContent);
    }

    public function testGenerateScaffoldingWithBaseEntityWithCustomModelType(): void
    {
        $this->scaffoldingManager->setCustomType('SelfDependentModel');
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/CustomEntity.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class CustomEntity extends BaseEntity
{
        protected int $id;
	protected string $name;
	protected ?int $age;
}
PHP);
        require_once $entityFile;
        $result = $this->scaffoldingManager->generateScaffolding('CustomEntity', 'TestModule');
        $this->assertTrue($result);
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Models/CustomEntityModel.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Forms/CustomEntityForm.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Controllers/CustomEntityController.php');
        $modelContent = file_get_contents($this->tempDir . 'TestModule/Application/Models/CustomEntityModel.php');
        $formContent = file_get_contents($this->tempDir . 'TestModule/Application/Forms/CustomEntityForm.php');
        $controllerContent = file_get_contents($this->tempDir . 'TestModule/Application/Controllers/CustomEntityController.php');
        $vars = [
            'controllerNamespace' => 'TestModule\Application\Controllers',
            'controllerRoute' => 'custom-entity',
            'entityShortName' => 'CustomEntity',
            'entityShortNameLower' => 'customEntity',
            'entityNamespace' => 'TestModule\Application\Entities',
            'filters' => '        $this->addFilterFieldMode("name", FilterType::isString)
            ->addFilterFieldMode("age", FilterType::isInteger, [], true);',
            'formNamespace' => 'TestModule\Application\Forms',
            'modelNamespace' => 'TestModule\Application\Models',
            'modelType' => 'SelfDependentModel',
            'modelTypeNamespace' => 'SismaFramework\Orm\ExtendedClasses',
        ];
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Models' . DIRECTORY_SEPARATOR . 'EntityModel.tpl', $vars), $modelContent);
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Forms' . DIRECTORY_SEPARATOR . 'EntityForm.tpl', $vars), $formContent);
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Controllers' . DIRECTORY_SEPARATOR . 'EntityController.tpl', $vars), $controllerContent);
    }

    public function testDoubleExecution()
    {
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/OtherSimpleEntity.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class OtherSimpleEntity extends BaseEntity
{
        protected int $id;
	protected string $name;
	protected ?int $age;
	public static function getTableName(): string { return 'simple_entities'; }
	public static function getPrimaryKeyName(): string { return 'id'; }
}
PHP);
        require_once $entityFile;
        $result = $this->scaffoldingManager->generateScaffolding('OtherSimpleEntity', 'TestModule');
        $this->assertTrue($result);
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Models/OtherSimpleEntityModel.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Forms/OtherSimpleEntityForm.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Controllers/OtherSimpleEntityController.php');
        $modelPath = $this->tempDir . 'TestModule/Application/Models/OtherSimpleEntityModel.php';
        $formPath = $this->tempDir . 'TestModule/Application/Forms/OtherSimpleEntityForm.php';
        $controllerPath = $this->tempDir . 'TestModule/Application/Controllers/OtherSimpleEntityController.php';
        $vars = [
            'controllerNamespace' => 'TestModule\Application\Controllers',
            'controllerRoute' => 'other-simple-entity',
            'entityShortName' => 'OtherSimpleEntity',
            'entityShortNameLower' => 'otherSimpleEntity',
            'entityNamespace' => 'TestModule\Application\Entities',
            'filters' => '        $this->addFilterFieldMode("name", FilterType::isString)
            ->addFilterFieldMode("age", FilterType::isInteger, [], true);',
            'formNamespace' => 'TestModule\Application\Forms',
            'modelNamespace' => 'TestModule\Application\Models',
            'modelType' => 'BaseModel',
            'modelTypeNamespace' => 'SismaFramework\Orm\BaseClasses',
        ];
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Models' . DIRECTORY_SEPARATOR . 'EntityModel.tpl', $vars), file_get_contents($modelPath));
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Forms' . DIRECTORY_SEPARATOR . 'EntityForm.tpl', $vars), file_get_contents($formPath));
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Controllers' . DIRECTORY_SEPARATOR . 'EntityController.tpl', $vars), file_get_contents($controllerPath));
        file_put_contents($modelPath, '');
        file_put_contents($formPath, '');
        file_put_contents($controllerPath, '');
        $this->assertEquals('', file_get_contents($modelPath));
        $this->assertEquals('', file_get_contents($formPath));
        $this->assertEquals('', file_get_contents($controllerPath));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("File already exists: " . $this->tempDir . "TestModule" . DIRECTORY_SEPARATOR . "Application" . DIRECTORY_SEPARATOR . "Models" . DIRECTORY_SEPARATOR . "OtherSimpleEntityModel.php. Use --force to overwrite.");
        $this->scaffoldingManager->setForce(true);
        $this->scaffoldingManager->generateScaffolding('OtherSimpleEntity', 'TestModule');
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Models' . DIRECTORY_SEPARATOR . 'EntityModel.tpl', $vars), file_get_contents($modelPath));
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Forms' . DIRECTORY_SEPARATOR . 'EntityForm.tpl', $vars), file_get_contents($formPath));
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Controllers' . DIRECTORY_SEPARATOR . 'EntityController.tpl', $vars), file_get_contents($controllerPath));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("File already exists: " . $this->tempDir . "TestModule" . DIRECTORY_SEPARATOR . "Application" . DIRECTORY_SEPARATOR . "Models" . DIRECTORY_SEPARATOR . "OtherSimpleEntityModel.php. Use --force to overwrite.");
        $this->scaffoldingManager->setForce(false);
        $this->scaffoldingManager->generateScaffolding('OtherSimpleEntity', 'TestModule');
    }

    public function testGenerateScaffoldingUsesConfiguredDirectories(): void
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['application', 'Application'],
                    ['controllers', 'Controllori'],
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['entities', 'Entities'],
                    ['forms', 'Moduli'],
                    ['models', 'Modelli'],
                    ['views', 'Viste'],
                    ['rootPath', $this->tempDir],
        ]);
        $scaffoldingManager = new ScaffoldingManager($configStub);
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/ConfiguredEntity.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class ConfiguredEntity extends BaseEntity
{
        protected int $id;
	protected string $name;
}
PHP);
        require_once $entityFile;
        $this->assertTrue($scaffoldingManager->generateScaffolding('ConfiguredEntity', 'TestModule'));
        $applicationPath = 'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR;
        $expectedFiles = [
            $applicationPath . 'Modelli' . DIRECTORY_SEPARATOR . 'ConfiguredEntityModel.php',
            $applicationPath . 'Moduli' . DIRECTORY_SEPARATOR . 'ConfiguredEntityForm.php',
            $applicationPath . 'Controllori' . DIRECTORY_SEPARATOR . 'ConfiguredEntityController.php',
            $applicationPath . 'Viste' . DIRECTORY_SEPARATOR . 'configuredEntity' . DIRECTORY_SEPARATOR . 'index.php',
            $applicationPath . 'Viste' . DIRECTORY_SEPARATOR . 'configuredEntity' . DIRECTORY_SEPARATOR . 'create.php',
            $applicationPath . 'Viste' . DIRECTORY_SEPARATOR . 'configuredEntity' . DIRECTORY_SEPARATOR . 'update.php',
        ];
        $this->assertEquals($expectedFiles, $scaffoldingManager->getGeneratedFiles());
        foreach ($expectedFiles as $expectedFile) {
            $this->assertFileExists($this->tempDir . $expectedFile);
        }
        $this->assertFileDoesNotExist($this->tempDir . 'TestModule/Application/Models/ConfiguredEntityModel.php');
    }

    public function testFakeModule()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(<<<ERROR
Expected project structure:
  YourProject/
  ├── SismaFramework/  (git submodule)
  ├── FakeModule/       (your module)\
  │   └── Application/
  │       ├── Controllers/
  │       ├── Models/
  │       ├── Forms/
  │       └── Entities/
  └── OtherModules/
ERROR);
        $this->scaffoldingManager->generateScaffolding('SimpleEntity', 'FakeModule');
    }

    public function testFakeApplication()
    {
        $configStub = $this->createStub(Config::class);
        $configStub->method('__get')
                ->willReturnMap([
                    ['application', 'FakeApplication'],
                    ['defaultPrimaryKeyPropertyName', 'id'],
                    ['rootPath', $this->tempDir],
        ]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(<<<ERROR
Application directory not found in module: TestModule
Each module in the project root must have this structure:
  TestModule/
  └── Application/
      ├── Controllers/
      ├── Models/
      ├── Forms/
      └── Entities/
  
Create this structure or use --force to create it automatically.
ERROR);
        $scaffoldingManager = new ScaffoldingManager($configStub);
        $scaffoldingManager->generateScaffolding('SimpleEntity', 'TestModule');
    }

    public function testFakeEntity()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(<<<ERROR
Entity class not found: TestModule\Application\Entities\FakeEntity
Make sure the entity exists in:
  TestModule/Application/Entities/FakeEntity.php

The entity class should be defined as:
  namespace TestModule\Application\Entities;
  class FakeEntity extends BaseEntity { ... }
ERROR);
        $this->scaffoldingManager->generateScaffolding('FakeEntity', 'TestModule');
    }

    public function testExistingCustomTemplate()
    {
        $customTemplatesPath = $this->tempDir . 'CustomTemplates';
        mkdir($customTemplatesPath);
        foreach (['Controllers', 'Forms', 'Models', 'Views' . DIRECTORY_SEPARATOR . 'crud'] as $templateDirectory) {
            mkdir($customTemplatesPath . DIRECTORY_SEPARATOR . $templateDirectory, 0777, true);
        }
        file_put_contents($customTemplatesPath . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'EntityController.tpl', '');
        file_put_contents($customTemplatesPath . DIRECTORY_SEPARATOR . 'Forms' . DIRECTORY_SEPARATOR . 'EntityForm.tpl', '');
        file_put_contents($customTemplatesPath . DIRECTORY_SEPARATOR . 'Models' . DIRECTORY_SEPARATOR . 'EntityModel.tpl', '');
        file_put_contents($customTemplatesPath . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'crud' . DIRECTORY_SEPARATOR . 'create.tpl', '');
        file_put_contents($customTemplatesPath . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'crud' . DIRECTORY_SEPARATOR . 'index.tpl', '');
        file_put_contents($customTemplatesPath . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'crud' . DIRECTORY_SEPARATOR . 'update.tpl', '');
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/SimpleEntityTwo.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class SimpleEntityTwo extends BaseEntity
{
        protected int $id;
	protected string $name;
	protected ?int $age;
}
PHP);
        require_once $entityFile;
        $this->scaffoldingManager->setCustomTemplatePath($customTemplatesPath);
        $result = $this->scaffoldingManager->generateScaffolding('SimpleEntityTwo', 'TestModule');
        $this->assertTrue($result);
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Models/SimpleEntityTwoModel.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Forms/SimpleEntityTwoForm.php');
        $this->assertFileExists($this->tempDir . 'TestModule/Application/Controllers/SimpleEntityTwoController.php');
        $modelContent = file_get_contents($this->tempDir . 'TestModule/Application/Models/SimpleEntityTwoModel.php');
        $formContent = file_get_contents($this->tempDir . 'TestModule/Application/Forms/SimpleEntityTwoForm.php');
        $controllerContent = file_get_contents($this->tempDir . 'TestModule/Application/Controllers/SimpleEntityTwoController.php');
        $this->assertEquals('', $modelContent);
        $this->assertEquals('', $formContent);
        $this->assertEquals('', $controllerContent);
    }

    public function testGenerateScaffoldingWithDocumentReference(): void
    {
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/NoteEntity.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\TestsApplication\Documents\SampleDocument;

class NoteEntity extends BaseEntity
{
        protected int $id;
	protected ?SampleDocument $sampleDocument;
}
PHP);
        require_once $entityFile;
        $this->scaffoldingManager->generateScaffolding('NoteEntity', 'TestModule');
        $formContent = file_get_contents($this->tempDir . 'TestModule/Application/Forms/NoteEntityForm.php');
        $this->assertStringContainsString('$this->addFilterFieldMode("sampleDocument", FilterType::isDocument, [], true);', $formContent);
    }

    public function testGenerateDocumentScaffolding(): void
    {
        $this->createDocumentClass('ArticleComment', 'BaseEmbeddedDocument', <<<'PHP'
    protected string $author;
    #[ListOf(ArticleComment::class)]
    protected array $replies;
PHP);
        $this->createDocumentClass('ArticleAddress', 'BaseEmbeddedDocument', <<<'PHP'
    protected string $city;
PHP);
        $this->createDocumentClass('ArticleDocument', 'BaseDocument', <<<'PHP'
    protected string $title;
    protected ?int $views = 0;
    protected \SismaFramework\Orm\CustomTypes\SismaDateTime $publishedAt;
    protected ?\SismaFramework\TestsApplication\Enumerations\SampleType $type;
    protected \SismaFramework\TestsApplication\Documents\SampleDocument $sample;
    protected \SismaFramework\TestsApplication\Entities\BaseSample $entity;
    #[ListOf('string')]
    protected array $tags = [];
    protected ArticleAddress $address;
    #[ListOf(ArticleComment::class)]
    protected array $comments = [];
    protected mixed $notes;
PHP);
        $result = $this->scaffoldingManager->generateDocumentScaffolding('ArticleDocument', 'TestModule');
        $this->assertTrue($result);
        $applicationPath = $this->tempDir . 'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR;
        $vars = [
            'controllerNamespace' => 'TestModule\Application\Controllers',
            'controllerRoute' => 'article-document',
            'documentShortName' => 'ArticleDocument',
            'documentShortNameLower' => 'articleDocument',
            'documentNamespace' => 'TestModule\Application\Documents',
            'documentModelNamespace' => 'TestModule\Application\DocumentModels',
            'documentFormNamespace' => 'TestModule\Application\DocumentForms',
            'filters' => '        $this->addFilterFieldMode("title", FilterType::isString)
            ->addFilterFieldMode("views", FilterType::isInteger, [], true)
            ->addFilterFieldMode("publishedAt", FilterType::isDatetime)
            ->addFilterFieldMode("type", FilterType::isEnumeration, [], true)
            ->addFilterFieldMode("sample", FilterType::isDocument)
            ->addFilterFieldMode("entity", FilterType::isEntity)
            ->addFilterFieldMode("tags", FilterType::isArray);',
            'embeddedDocumentForms' => '        $this->addDocumentFromForm("address", ArticleAddressForm::class)
            ->addDocumentFromForm("comments", ArticleCommentForm::class);',
        ];
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'DocumentModels' . DIRECTORY_SEPARATOR . 'DocumentModel.tpl', $vars), file_get_contents($applicationPath . 'DocumentModels' . DIRECTORY_SEPARATOR . 'ArticleDocumentModel.php'));
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'DocumentForms' . DIRECTORY_SEPARATOR . 'DocumentForm.tpl', $vars), file_get_contents($applicationPath . 'DocumentForms' . DIRECTORY_SEPARATOR . 'ArticleDocumentForm.php'));
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'Controllers' . DIRECTORY_SEPARATOR . 'DocumentController.tpl', $vars), file_get_contents($applicationPath . 'Controllers' . DIRECTORY_SEPARATOR . 'ArticleDocumentController.php'));
        $commentFormVars = [
            'documentShortName' => 'ArticleComment',
            'documentNamespace' => 'TestModule\Application\Documents',
            'documentFormNamespace' => 'TestModule\Application\DocumentForms',
            'filters' => '        $this->addFilterFieldMode("author", FilterType::isString);',
            'embeddedDocumentForms' => '        $this->addDocumentFromForm("replies", ArticleCommentForm::class);',
        ];
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'DocumentForms' . DIRECTORY_SEPARATOR . 'DocumentForm.tpl', $commentFormVars), file_get_contents($applicationPath . 'DocumentForms' . DIRECTORY_SEPARATOR . 'ArticleCommentForm.php'));
        $this->assertEquals([
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'DocumentModels' . DIRECTORY_SEPARATOR . 'ArticleDocumentModel.php',
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'DocumentForms' . DIRECTORY_SEPARATOR . 'ArticleDocumentForm.php',
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'DocumentForms' . DIRECTORY_SEPARATOR . 'ArticleAddressForm.php',
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'DocumentForms' . DIRECTORY_SEPARATOR . 'ArticleCommentForm.php',
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'ArticleDocumentController.php',
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'articleDocument' . DIRECTORY_SEPARATOR . 'index.php',
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'articleDocument' . DIRECTORY_SEPARATOR . 'create.php',
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'articleDocument' . DIRECTORY_SEPARATOR . 'update.php',
        ], $this->scaffoldingManager->getGeneratedFiles());
    }

    public function testGenerateDocumentScaffoldingWithoutDeclaredFields(): void
    {
        $this->createDocumentClass('FreeDocument', 'BaseDocument', '');
        $this->scaffoldingManager->generateDocumentScaffolding('FreeDocument', 'TestModule');
        $vars = [
            'documentShortName' => 'FreeDocument',
            'documentNamespace' => 'TestModule\Application\Documents',
            'documentFormNamespace' => 'TestModule\Application\DocumentForms',
            'filters' => '',
            'embeddedDocumentForms' => '',
        ];
        $this->assertEquals(Templater::parseTemplate($this->templatesPath . 'DocumentForms' . DIRECTORY_SEPARATOR . 'DocumentForm.tpl', $vars), file_get_contents($this->tempDir . 'TestModule/Application/DocumentForms/FreeDocumentForm.php'));
    }

    public function testGenerateDocumentScaffoldingWithEmbeddedDocumentGeneratesOnlyForm(): void
    {
        $this->createDocumentClass('ProductDimensions', 'BaseEmbeddedDocument', <<<'PHP'
    protected float $width;
PHP);
        $result = $this->scaffoldingManager->generateDocumentScaffolding('ProductDimensions', 'TestModule');
        $this->assertTrue($result);
        $this->assertEquals([
            'TestModule' . DIRECTORY_SEPARATOR . 'Application' . DIRECTORY_SEPARATOR . 'DocumentForms' . DIRECTORY_SEPARATOR . 'ProductDimensionsForm.php',
        ], $this->scaffoldingManager->getGeneratedFiles());
        $this->assertDirectoryDoesNotExist($this->tempDir . 'TestModule/Application/DocumentModels');
    }

    public function testGenerateDocumentScaffoldingKeepsExistingEmbeddedDocumentForm(): void
    {
        $this->createDocumentClass('OrderLine', 'BaseEmbeddedDocument', <<<'PHP'
    protected int $quantity;
PHP);
        $this->createDocumentClass('OrderDocument', 'BaseDocument', <<<'PHP'
    #[ListOf(OrderLine::class)]
    protected array $lines;
PHP);
        $embeddedFormPath = $this->tempDir . 'TestModule/Application/DocumentForms/OrderLineForm.php';
        mkdir(dirname($embeddedFormPath), 0777, true);
        file_put_contents($embeddedFormPath, 'custom content');
        $this->scaffoldingManager->setForce(true);
        $this->scaffoldingManager->generateDocumentScaffolding('OrderDocument', 'TestModule');
        $this->assertEquals('custom content', file_get_contents($embeddedFormPath));
        $this->assertFileExists($this->tempDir . 'TestModule/Application/DocumentForms/OrderDocumentForm.php');
    }

    public function testGenerateDocumentScaffoldingWithoutForceThrowsOnSecondRun(): void
    {
        $this->createDocumentClass('DuplicateDocument', 'BaseDocument', '');
        $this->scaffoldingManager->generateDocumentScaffolding('DuplicateDocument', 'TestModule');
        $this->expectException(\RuntimeException::class);
        $this->scaffoldingManager->generateDocumentScaffolding('DuplicateDocument', 'TestModule');
    }

    public function testGenerateDocumentScaffoldingWithForceOverwrites(): void
    {
        $this->createDocumentClass('OverwritableDocument', 'BaseDocument', '');
        $this->scaffoldingManager->generateDocumentScaffolding('OverwritableDocument', 'TestModule');
        $formPath = $this->tempDir . 'TestModule/Application/DocumentForms/OverwritableDocumentForm.php';
        file_put_contents($formPath, 'stale content');
        $this->scaffoldingManager->setForce(true);
        $result = $this->scaffoldingManager->generateDocumentScaffolding('OverwritableDocument', 'TestModule');
        $this->assertTrue($result);
        $this->assertNotEquals('stale content', file_get_contents($formPath));
    }

    public function testGenerateDocumentScaffoldingWithCustomTemplate(): void
    {
        $customTemplatesPath = $this->tempDir . 'CustomDocumentTemplates';
        foreach (['DocumentModels', 'DocumentForms', 'Controllers', 'Views' . DIRECTORY_SEPARATOR . 'crud'] as $templateDirectory) {
            mkdir($customTemplatesPath . DIRECTORY_SEPARATOR . $templateDirectory, 0777, true);
        }
        foreach (['DocumentModels' . DIRECTORY_SEPARATOR . 'DocumentModel', 'DocumentForms' . DIRECTORY_SEPARATOR . 'DocumentForm', 'Controllers' . DIRECTORY_SEPARATOR . 'DocumentController', 'Views' . DIRECTORY_SEPARATOR . 'crud' . DIRECTORY_SEPARATOR . 'index', 'Views' . DIRECTORY_SEPARATOR . 'crud' . DIRECTORY_SEPARATOR . 'create', 'Views' . DIRECTORY_SEPARATOR . 'crud' . DIRECTORY_SEPARATOR . 'update'] as $templateName) {
            file_put_contents($customTemplatesPath . DIRECTORY_SEPARATOR . $templateName . '.tpl', 'custom');
        }
        $this->createDocumentClass('CustomTemplateDocument', 'BaseDocument', '');
        $this->scaffoldingManager->setCustomTemplatePath($customTemplatesPath);
        $this->scaffoldingManager->generateDocumentScaffolding('CustomTemplateDocument', 'TestModule');
        $this->assertEquals('custom', file_get_contents($this->tempDir . 'TestModule/Application/DocumentModels/CustomTemplateDocumentModel.php'));
        $this->assertEquals('custom', file_get_contents($this->tempDir . 'TestModule/Application/DocumentForms/CustomTemplateDocumentForm.php'));
        $this->assertEquals('custom', file_get_contents($this->tempDir . 'TestModule/Application/Controllers/CustomTemplateDocumentController.php'));
    }

    public function testFakeDocument(): void
    {
        $this->expectException(DocumentPathException::class);
        $this->expectExceptionMessage(<<<ERROR
Document class not found: TestModule\Application\Documents\FakeDocument
Make sure the document exists in:
  TestModule/Application/Documents/FakeDocument.php

The document class should be defined as:
  namespace TestModule\Application\Documents;
  class FakeDocument extends BaseDocument { ... }
or, for an embedded document:
  class FakeDocument extends BaseEmbeddedDocument { ... }
ERROR);
        $this->scaffoldingManager->generateDocumentScaffolding('FakeDocument', 'TestModule');
    }

    private function createDocumentClass(string $shortName, string $parentClass, string $fieldDeclarations): void
    {
        $documentFile = $this->tempDir . 'TestModule/Application/Documents/' . $shortName . '.php';
        if (!is_dir(dirname($documentFile))) {
            mkdir(dirname($documentFile), 0777, true);
        }
        file_put_contents($documentFile, <<<PHP
<?php
namespace TestModule\Application\Documents;

use SismaFramework\Odm\Attributes\ListOf;
use SismaFramework\Odm\BaseClasses\\{$parentClass};

class {$shortName} extends {$parentClass}
{
{$fieldDeclarations}
}
PHP);
        require_once $documentFile;
    }

    public function testFakeCustomTemplate()
    {
        $FakeTemplatesPath = $this->tempDir . 'FakeTemplates';
        $entityFile = $this->tempDir . '/TestModule/Application/Entities/SimpleEntityThree.php';
        file_put_contents($entityFile, <<<'PHP'
<?php
namespace TestModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class SimpleEntityThree extends BaseEntity
{
        protected int $id;
	protected string $name;
	protected ?int $age;
}
PHP);
        require_once $entityFile;
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Template file not found: " . $FakeTemplatesPath . DIRECTORY_SEPARATOR . "Models" . DIRECTORY_SEPARATOR . "EntityModel.tpl");
        $this->scaffoldingManager->setCustomTemplatePath($FakeTemplatesPath);
        $this->scaffoldingManager->generateScaffolding('SimpleEntityThree', 'TestModule');
    }
}
