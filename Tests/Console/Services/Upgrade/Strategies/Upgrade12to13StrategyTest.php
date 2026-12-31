<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Strategies;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\DTO\BreakingChange;
use SismaFramework\Console\Services\Upgrade\Strategies\Upgrade12to13Strategy;
use SismaFramework\Console\Services\Upgrade\Strategies\UpgradeStrategyInterface;
use SismaFramework\Console\Services\Upgrade\Transformers\ClassRenameTransformer;
use SismaFramework\Console\Services\Upgrade\Transformers\CommandAttributeTransformer;
use SismaFramework\Console\Services\Upgrade\Transformers\EncryptedPropertyAttributeTransformer;
use SismaFramework\Console\Services\Upgrade\Transformers\PropertyDefaultValueAttributeTransformer;
use SismaFramework\Console\Services\Upgrade\Transformers\TransformerInterface;

class Upgrade12to13StrategyTest extends TestCase
{

    private Upgrade12to13Strategy $strategy;

    protected function setUp(): void
    {
        $this->strategy = new Upgrade12to13Strategy();
    }

    public function testImplementsUpgradeStrategyInterface(): void
    {
        $this->assertInstanceOf(UpgradeStrategyInterface::class, $this->strategy);
    }

    public function testGetSourceVersion(): void
    {
        $this->assertEquals('12.0.0', $this->strategy->getSourceVersion());
    }

    public function testGetTargetVersion(): void
    {
        $this->assertEquals('13.0.0', $this->strategy->getTargetVersion());
    }

    public function testGetTransformersReturnsCorrectCount(): void
    {
        $transformers = $this->strategy->getTransformers();

        $this->assertCount(4, $transformers);
    }

    public function testGetTransformersReturnsCorrectTypes(): void
    {
        $transformers = $this->strategy->getTransformers();

        $this->assertInstanceOf(ClassRenameTransformer::class, $transformers[0]);
        $this->assertInstanceOf(CommandAttributeTransformer::class, $transformers[1]);
        $this->assertInstanceOf(EncryptedPropertyAttributeTransformer::class, $transformers[2]);
        $this->assertInstanceOf(PropertyDefaultValueAttributeTransformer::class, $transformers[3]);
    }

    public function testGetTransformersAllImplementInterface(): void
    {
        $transformers = $this->strategy->getTransformers();

        foreach ($transformers as $transformer) {
            $this->assertInstanceOf(TransformerInterface::class, $transformer);
        }
    }

    public function testClassRenameTransformerRewritesBaseFormNamespace(): void
    {
        $transformer = $this->strategy->getTransformers()[0];
        $content = "use SismaFramework\Core\BaseClasses\BaseForm;\n"
                . "use SismaFramework\Core\BaseClasses\BaseForm\EntityResolver;\n"
                . "use SismaFramework\Core\BaseClasses\BaseForm\FilterManager;\n"
                . "use SismaFramework\Core\BaseClasses\BaseForm\FormValidator;\n"
                . "use SismaFramework\Core\HelperClasses\Filter;\n"
                . "use SismaFramework\Core\Enumerations\FilterType;\n";

        $this->assertTrue($transformer->canTransform('SampleForm.php', $content));

        $result = $transformer->transform($content, 'SampleForm.php');

        $this->assertStringContainsString('SismaFramework\Orm\BaseClasses\BaseForm;', $result->transformedContent);
        $this->assertStringContainsString('SismaFramework\Orm\BaseClasses\BaseForm\EntityResolver;', $result->transformedContent);
        $this->assertStringContainsString('SismaFramework\Orm\BaseClasses\BaseForm\FilterManager;', $result->transformedContent);
        $this->assertStringContainsString('SismaFramework\Orm\BaseClasses\BaseForm\FormValidator;', $result->transformedContent);
        $this->assertStringContainsString('SismaFramework\Orm\HelperClasses\Filter;', $result->transformedContent);
        $this->assertStringContainsString('SismaFramework\Orm\Enumerations\FilterType;', $result->transformedContent);
        $this->assertStringNotContainsString('SismaFramework\Core\BaseClasses\BaseForm', $result->transformedContent);
        $this->assertStringNotContainsString('SismaFramework\Core\HelperClasses\Filter', $result->transformedContent);
        $this->assertStringNotContainsString('SismaFramework\Core\Enumerations\FilterType', $result->transformedContent);
    }

    public function testGetBreakingChangesReturnsNonEmptyArray(): void
    {
        $breakingChanges = $this->strategy->getBreakingChanges();

        $this->assertNotEmpty($breakingChanges);
        $this->assertCount(17, $breakingChanges);
    }

    public function testGetBreakingChangesContainsExpectedItems(): void
    {
        $breakingChanges = $this->strategy->getBreakingChanges();

        $joined = implode(' ', array_map(fn(BreakingChange $breakingChange): string => $breakingChange->description, $breakingChanges));
        $this->assertStringContainsString('BaseForm', $joined);
        $this->assertStringContainsString('EntityResolver', $joined);
        $this->assertStringContainsString('FilterManager', $joined);
        $this->assertStringContainsString('FormValidator', $joined);
        $this->assertStringContainsString('Filter', $joined);
        $this->assertStringContainsString('FilterType', $joined);
        $this->assertStringContainsString('Localizator', $joined);
        $this->assertStringContainsString('BaseCommand', $joined);
        $this->assertStringContainsString('help(): string', $joined);
        $this->assertStringContainsString('CustomDateTimeInterface', $joined);
        $this->assertStringContainsString('equals(CustomTypeInterface $other): bool', $joined);
        $this->assertStringContainsString('initializationVector', $joined);
        $this->assertStringContainsString('DEVELOPMENT_ENVIRONMENT', $joined);
        $this->assertStringContainsString('jsm', $joined);
        $this->assertStringContainsString('Config/bootstrap.php', $joined);
        $this->assertStringContainsString('SelectableEnumeration', $joined);
        $this->assertStringContainsString('getFriendlyLabel([], new Localizator($language))', $joined);
        $this->assertStringContainsString('ORM_DATABASE_HOST', $joined);
        $this->assertStringContainsString('DEFAULT_ORM_ADAPTER_TYPE', $joined);
        $this->assertStringContainsString('ENTITY_REFERENCE_CACHE_PATH', $joined);
        $this->assertStringContainsString('AsCommand', $joined);
        $this->assertStringContainsString('Encrypted', $joined);
        $this->assertStringContainsString('DefaultValue', $joined);
        $this->assertStringContainsString('SismaFramework\\Core\\BaseClasses', $joined);
        $this->assertStringContainsString('SismaFramework\\Orm\\BaseClasses', $joined);
    }

    public function testRequiresManualIntervention(): void
    {
        $this->assertTrue($this->strategy->requiresManualIntervention());
    }

    #[DataProvider('outdatedCodeProvider')]
    public function testBreakingChangeIsFoundInOutdatedCode(string $outdatedCode, string $expectedDescription): void
    {
        $this->assertStringContainsString($expectedDescription, implode(' ', $this->findDescriptionsIn($outdatedCode)));
    }

    public static function outdatedCodeProvider(): array
    {
        return [
            'BaseForm' => ['<?php use SismaFramework\Core\BaseClasses\BaseForm;', 'BaseForm: Moved'],
            'BaseForm helpers' => ['<?php use SismaFramework\Core\BaseClasses\BaseForm\FormValidator;', 'BaseForm\EntityResolver'],
            'Filter' => ['<?php use SismaFramework\Core\HelperClasses\Filter;', 'Filter: Moved'],
            'FilterType' => ['<?php use SismaFramework\Core\Enumerations\FilterType;', 'FilterType: Moved'],
            'flat template key' => ['{"templates": {"emails/welcome": {"title": "Welcome"}}}', 'Localizator: Flat'],
            'configure' => ['<?php class InstallCommand extends BaseCommand { protected function configure(): void {} }', 'BaseCommand: configure()'],
            'equals of CustomDateTimeInterface' => ['<?php class Day implements CustomDateTimeInterface { public function equals(CustomDateTimeInterface $other): bool {} }', 'CustomDateTimeInterface: now extends'],
            'shared initialization vector property' => ['<?php class Member extends BaseEntity { protected ?string $initializationVector = null; }', 'shared initializationVector'],
            'shared initialization vector usage' => ['<?php $this->initializationVector = $vector;', 'shared initializationVector'],
            'jsm reference' => ['<script type="module" src="/javascript/module.jsm"></script>', 'jsm extension'],
            'getFriendlyLabel with language' => ['<?php echo $role->getFriendlyLabel($interfaceLanguage);', 'Language arguments'],
            'getFriendlyLabel with language property' => ['<?php echo $type->getFriendlyLabel($selectedLocalization->language);', 'Language arguments'],
            'getChoiceFromEnumerations with language' => ['<?php $choice = EventType::getChoiceFromEnumerations($this->interfaceLanguage);', 'Language arguments'],
            'ChoiceBy with language' => ['<?php $choice = Size::sizeChoiceByParent($parent, Language::italian);', 'Language arguments'],
            'database constant' => ['<?php const DATABASE_HOST = "localhost";', 'Config: DATABASE_HOST'],
            'adapter type constant' => ['<?php const DEFAULT_ADAPTER_TYPE = AdapterType::mysql;', 'Config: DATABASE_HOST'],
            'database property' => ['<?php $host = $config->databaseHost;', 'Config: DATABASE_HOST'],
            'checkCompatibility' => ['<?php class InstallCommand extends BaseCommand { public function checkCompatibility(string $command): bool {} }', 'checkCompatibility() removed'],
            'checkCompatibility call in a test' => ['<?php $this->assertTrue($this->installCommand->checkCompatibility(\'install\'));', 'checkCompatibility() removed'],
            'setEncryptedProperties' => ['<?php class Member { protected function setEncryptedProperties(): void {} }', 'setEncryptedProperties() and addEncryptedProperty()'],
            'addEncryptedProperty' => ['<?php $this->addEncryptedProperty(\'name\');', 'setEncryptedProperties() and addEncryptedProperty()'],
            'setPropertyDefaultValue' => ['<?php class Member { protected function setPropertyDefaultValue(): void {} }', 'setPropertyDefaultValue() removed'],
            'reference cache constant' => ['<?php const REFERENCE_CACHE_PATH = CACHE_PATH . "referenceCache.json";', 'REFERENCE_CACHE_PATH renamed'],
            'reference cache property' => ['<?php $path = $config->referenceCachePath;', 'REFERENCE_CACHE_PATH renamed'],
        ];
    }

    public function testBreakingChangesAreNotFoundInUpgradedCode(): void
    {
        $upgradedContents = [
            '<?php use SismaFramework\Orm\BaseClasses\BaseForm; use SismaFramework\Orm\BaseClasses\BaseForm\FormValidator; use SismaFramework\Orm\HelperClasses\Filter; use SismaFramework\Orm\Enumerations\FilterType;',
            '{"templates": {"emails": {"welcome": {"title": "Welcome", "link": "https://example.com/welcome"}}}}',
            '<?php #[AsCommand(\'install\', \'Install\')] class InstallCommand extends BaseCommand { public function help(): string {} }',
            '<?php $this->assertSame(\'install\', (new \\ReflectionClass(InstallCommand::class))->getAttributes(AsCommand::class)[0]->newInstance()->name);',
            '<?php class CmsController extends BaseController { public static function checkCompatibility(array $arguments): bool {} public function configure(): void {} }',
            '<?php class Day implements CustomDateTimeInterface { public function equals(CustomTypeInterface $other): bool {} }',
            '<?php class Member extends BaseEntity { #[Encrypted] protected string $name; protected ?string $nameInitializationVector = null; public function encrypt(string $value, string $initializationVector) {} }',
            '<script type="module" src="/javascript/module.mjs"></script>',
            '<?php echo $role->getFriendlyLabel(); echo $type->getFriendlyLabel([], new Localizator($selectedLocalization->language)); $choice = EventType::getChoiceFromEnumerations(\'male\', $localizator); $choice = Size::sizeChoiceByParent($parent, $localizator);',
            '<?php const ORM_DATABASE_HOST = "localhost"; const DEFAULT_ORM_ADAPTER_TYPE = AdapterType::mysql; $host = $config->ormDatabaseHost;',
            '<?php const ENTITY_REFERENCE_CACHE_PATH = CACHE_PATH . "entityReferenceCache.json"; $path = $config->entityReferenceCachePath;',
        ];

        foreach ($upgradedContents as $upgradedContent) {
            $this->assertSame([], $this->findDescriptionsIn($upgradedContent), $upgradedContent);
        }
    }

    public function testJsmFilesAreFoundByName(): void
    {
        $jsmBreakingChanges = array_filter($this->strategy->getBreakingChanges(), fn(BreakingChange $breakingChange): bool => $breakingChange->isFoundInFileNames(['Application/Assets/javascript/module.jsm']));

        $this->assertCount(1, $jsmBreakingChanges);
        $this->assertStringContainsString('jsm extension', array_values($jsmBreakingChanges)[0]->description);
        foreach ($this->strategy->getBreakingChanges() as $breakingChange) {
            $this->assertFalse($breakingChange->isFoundInFileNames(['Application/Assets/javascript/module.mjs']), $breakingChange->description);
        }
    }

    public function testMissingBootstrapIsReported(): void
    {
        $projectPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'upgrade_12_to_13_test_' . uniqid();
        mkdir($projectPath . DIRECTORY_SEPARATOR . 'Config', 0755, true);
        $bootstrapPath = $projectPath . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'bootstrap.php';

        $missingDescriptions = fn(): array => array_values(array_map(fn(BreakingChange $breakingChange): string => $breakingChange->description, array_filter($this->strategy->getBreakingChanges(), fn(BreakingChange $breakingChange): bool => $breakingChange->isMissingFrom($projectPath))));
        $descriptionsWithoutBootstrap = $missingDescriptions();
        file_put_contents($bootstrapPath, '<?php');
        $descriptionsWithBootstrap = $missingDescriptions();
        unlink($bootstrapPath);
        rmdir($projectPath . DIRECTORY_SEPARATOR . 'Config');
        rmdir($projectPath);

        $this->assertCount(1, $descriptionsWithoutBootstrap);
        $this->assertStringContainsString('Config/bootstrap.php', $descriptionsWithoutBootstrap[0]);
        $this->assertSame([], $descriptionsWithBootstrap);
    }

    public function testOnlyTheDevelopmentEnvironmentConcernsTheWholeProject(): void
    {
        $projectWideBreakingChanges = array_values(array_filter($this->strategy->getBreakingChanges(), fn(BreakingChange $breakingChange): bool => $breakingChange->concernsTheWholeProject()));

        $this->assertCount(1, $projectWideBreakingChanges);
        $this->assertStringStartsWith('DEVELOPMENT_ENVIRONMENT', $projectWideBreakingChanges[0]->description);
    }

    private function findDescriptionsIn(string $content): array
    {
        $foundDescriptions = [];
        foreach ($this->strategy->getBreakingChanges() as $breakingChange) {
            if ($breakingChange->isFoundIn($content)) {
                $foundDescriptions[] = $breakingChange->description;
            }
        }
        return $foundDescriptions;
    }
}
