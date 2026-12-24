<?php

namespace SismaFramework\Tests\Console\Services\Upgrade\Transformers;

use PHPUnit\Framework\TestCase;
use SismaFramework\Console\Services\Upgrade\Transformers\EncryptedPropertyAttributeTransformer;

class EncryptedPropertyAttributeTransformerTest extends TestCase
{

    private EncryptedPropertyAttributeTransformer $transformer;

    protected function setUp(): void
    {
        $this->transformer = new EncryptedPropertyAttributeTransformer();
    }

    public function testCanTransformEntitiesWithSetEncryptedProperties(): void
    {
        $this->assertTrue($this->transformer->canTransform('/module/Application/Entities/User.php', '<?php class User { protected function setEncryptedProperties(): void {} }'));
        $this->assertFalse($this->transformer->canTransform('/module/Application/Entities/User.php', '<?php class User {}'));
    }

    public function testTransformMovesEncryptedPropertiesToAttributes(): void
    {
        $content = <<<'PHP'
<?php

namespace UserModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class User extends BaseEntity
{

    protected int $id;
    protected string $email;
    protected ?string $emailInitializationVector = null;
    protected ?string $taxCode = null;
    protected ?string $taxCodeInitializationVector = null;

    /**
     * Encrypted properties
     */
    #[\Override]
    protected function setEncryptedProperties(): void
    {
        // personal data
        $this->addEncryptedProperty('email')
                ->addEncryptedProperty('taxCode');
    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        
    }
}
PHP;
        $expected = <<<'PHP'
<?php

namespace UserModule\Application\Entities;

use SismaFramework\Orm\Attributes\Encrypted;
use SismaFramework\Orm\BaseClasses\BaseEntity;

class User extends BaseEntity
{

    protected int $id;
    #[Encrypted]
    protected string $email;
    protected ?string $emailInitializationVector = null;
    #[Encrypted]
    protected ?string $taxCode = null;
    protected ?string $taxCodeInitializationVector = null;

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/User.php');

        $this->assertSame($expected, $result->transformedContent);
        $this->assertSame(3, $result->changesCount);
        $this->assertSame([], $result->warnings);
    }

    public function testTransformRemovesEmptyMethodWithoutImport(): void
    {
        $content = <<<'PHP'
<?php

namespace UserModule\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;

class Role extends BaseEntity
{

    protected int $id;

    protected function setEncryptedProperties(): void {}
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/Role.php');

        $this->assertStringNotContainsString('setEncryptedProperties', $result->transformedContent);
        $this->assertStringNotContainsString('Encrypted', $result->transformedContent);
        $this->assertSame(1, $result->changesCount);
    }

    public function testTransformWarnsAboutInheritedProperties(): void
    {
        $content = <<<'PHP'
<?php
class Admin extends User
{

    protected function setEncryptedProperties(): void
    {
        parent::setEncryptedProperties();
        $this->addEncryptedProperty('email');
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/Admin.php');

        $this->assertStringNotContainsString('setEncryptedProperties', $result->transformedContent);
        $this->assertTrue($result->requiresManualReview);
        $this->assertStringContainsString('property $email is not declared in this file', $result->warnings[0]);
    }

    public function testTransformLeavesOtherCodeToManualReview(): void
    {
        $content = <<<'PHP'
<?php
class User extends BaseEntity
{

    protected function setEncryptedProperties(): void
    {
        if ($this->config->encryptionPassphrase !== '') {
            $this->addEncryptedProperty('email');
        }
    }
}
PHP;

        $result = $this->transformer->transform($content, '/module/Application/Entities/User.php');

        $this->assertSame($content, $result->transformedContent);
        $this->assertTrue($result->requiresManualReview);
    }
}
