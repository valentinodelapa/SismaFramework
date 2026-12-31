<?php

/*
 * The MIT License
 *
 * Copyright (c) 2020-present Valentino de Lapa.
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in
 * all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
 * THE SOFTWARE.
 */

namespace SismaFramework\Console\Services\Upgrade\Strategies;

use SismaFramework\Console\Services\Upgrade\DTO\BreakingChange;
use SismaFramework\Console\Services\Upgrade\Transformers\ClassRenameTransformer;
use SismaFramework\Console\Services\Upgrade\Transformers\CommandAttributeTransformer;
use SismaFramework\Console\Services\Upgrade\Transformers\EncryptedPropertyAttributeTransformer;
use SismaFramework\Console\Services\Upgrade\Transformers\PropertyDefaultValueAttributeTransformer;

/**
 * Upgrade strategy for version 12.x to 13.0.0
 *
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class Upgrade12to13Strategy implements UpgradeStrategyInterface
{

    public function getSourceVersion(): string
    {
        return '12.0.0';
    }

    public function getTargetVersion(): string
    {
        return '13.0.0';
    }

    public function getTransformers(): array
    {
        return [
            new ClassRenameTransformer([
                'SismaFramework\Core\BaseClasses\BaseForm' => 'SismaFramework\Orm\BaseClasses\BaseForm',
                'SismaFramework\Core\HelperClasses\Filter' => 'SismaFramework\Orm\HelperClasses\Filter',
                'SismaFramework\Core\Enumerations\FilterType' => 'SismaFramework\Orm\Enumerations\FilterType',
            ]),
            new CommandAttributeTransformer(),
            new EncryptedPropertyAttributeTransformer(),
            new PropertyDefaultValueAttributeTransformer(),
        ];
    }

    public function getBreakingChanges(): array
    {
        return [
            new BreakingChange('BaseForm: Moved from SismaFramework\\Core\\BaseClasses to SismaFramework\\Orm\\BaseClasses (namespace only, no signature change)', indicators: ['/SismaFramework\\\\Core\\\\BaseClasses\\\\BaseForm\b(?!\\\\)/']),
            new BreakingChange('BaseForm\\EntityResolver, BaseForm\\FilterManager, BaseForm\\FormValidator: Moved along with BaseForm from SismaFramework\\Core\\BaseClasses\\BaseForm to SismaFramework\\Orm\\BaseClasses\\BaseForm', indicators: ['/SismaFramework\\\\Core\\\\BaseClasses\\\\BaseForm\\\\(?:EntityResolver|FilterManager|FormValidator)\b/']),
            new BreakingChange('Filter: Moved from SismaFramework\\Core\\HelperClasses to SismaFramework\\Orm\\HelperClasses', indicators: ['/SismaFramework\\\\Core\\\\HelperClasses\\\\Filter\b/']),
            new BreakingChange('FilterType: Moved from SismaFramework\\Core\\Enumerations to SismaFramework\\Orm\\Enumerations', indicators: ['/SismaFramework\\\\Core\\\\Enumerations\\\\FilterType\b/']),
            new BreakingChange('Localizator: Flat template keys containing "/" in the "templates" locale section are ignored, convert them to nested keys (manual)', indicators: ['/"[^"\\\\\n]*\/[^"\\\\\n]*"\s*:\s*\{/']),
            new BreakingChange('BaseCommand: configure(), deprecated in 12.5.0, removed; help(): string is now abstract and must be implemented by every command (manual, before upgrading: unmigrated commands prevent the console from starting)', indicators: ['/extends\s+BaseCommand\b[\s\S]*function\s+configure\s*\(/']),
            new BreakingChange('CustomDateTimeInterface: now extends CustomTypeInterface; classes implementing it must declare equals(CustomTypeInterface $other): bool instead of equals(CustomDateTimeInterface $other): bool (manual)', indicators: ['/function\s+equals\s*\(\s*\??\\\\?(?:\w+\\\\)*CustomDateTimeInterface\s+\$/']),
            new BreakingChange('BaseEntity: shared initializationVector, deprecated in 12.11.0, removed; every encrypted property needs its own <property>InitializationVector property and column, and existing rows must be re-encrypted (manual, before upgrading: values without their own initialization vector are returned still encrypted)', indicators: ['/\$this->initializationVector\b/', '/(?:public|protected|private)(?:\s+(?:static|readonly))*\s+\??[\w\\\\|]*\s*\$initializationVector\b/']),
            new BreakingChange('DEVELOPMENT_ENVIRONMENT: read from the DEVELOPMENT_ENVIRONMENT environment variable in Config/config.php and false when the variable is not set; existing Config/configFramework.php files are not changed, set the variable in development environments for new installations (manual)'),
            new BreakingChange('Resource: jsm extension, deprecated in 12.15.0, removed; .jsm files are no longer served as static resources, rename them to .mjs or declare "jsm" => "text/javascript" in CUSTOM_RENDERABLE_RESOURCE_TYPES (manual)', indicators: ['/\.jsm\b/'], fileNameIndicators: ['/\.jsm$/']),
            new BreakingChange('Console/sisma: direct loading of Config/configFramework.php, deprecated in 12.16.0, removed; projects must provide Config/bootstrap.php, otherwise the console loads the SismaFramework module configuration instead of the project one (manual, before upgrading)', requiredProjectFiles: ['Config/bootstrap.php']),
            new BreakingChange('LocalizableEnumeration, SelectableEnumeration, ReferencedSelectableEnumeration, MultipleSelfReferencedEnumeration: Language arguments, deprecated in 12.17.0, removed; getFriendlyLabel() and getChoiceFromEnumerations() take a locale path and a Localizator, {method}ChoiceBy() and getChoiceByMultipleParent() take a Localizator: replace getFriendlyLabel($language) with getFriendlyLabel([], new Localizator($language)), or set the request language with Localizator::setLanguage() and omit the argument (manual: application methods with the same names and their own signatures must not be changed)', indicators: ['/\b(?:getFriendlyLabel|getChoiceFromEnumerations)\(\s*(?:\$(?:\w+->)*\w*[lL]anguage|Language::\w+)\s*\)/', '/\w*ChoiceBy\w*\([^;]*?(?:\$(?:\w+->)*\w*[lL]anguage|Language::\w+)\s*\)/']),
            new BreakingChange('Config: DATABASE_HOST, DATABASE_NAME, DATABASE_PASSWORD, DATABASE_PORT, DATABASE_USERNAME and DEFAULT_ADAPTER_TYPE renamed to ORM_DATABASE_HOST, ORM_DATABASE_NAME, ORM_DATABASE_PASSWORD, ORM_DATABASE_PORT, ORM_DATABASE_USERNAME and DEFAULT_ORM_ADAPTER_TYPE, together with the environment variables read by Config/config.php and the Config properties (databaseHost becomes ormDatabaseHost, defaultAdapterType becomes defaultOrmAdapterType); rename them in Config/configFramework.php and in the deployment environment (manual: constants with the old names are ignored without errors and the ORM connects with empty credentials)', indicators: ['/\b(?:DATABASE_(?:HOST|NAME|PASSWORD|PORT|USERNAME)|DEFAULT_ADAPTER_TYPE)\b/', '/->(?:databaseHost|databaseName|databasePassword|databasePort|databaseUsername|defaultAdapterType)\b/']),
            new BreakingChange('BaseCommand: checkCompatibility() removed; every command declares its name, description and arguments with the #[SismaFramework\\Console\\Attributes\\AsCommand] attribute, and a command without it stops the console with an error (automatic for methods that compare the command with a single name; descriptions, shown in the command list, are added manually; calls to checkCompatibility(), for example in tests, are replaced manually by reading the name of the attribute through reflection: (new \\ReflectionClass(MyCommand::class))->getAttributes(AsCommand::class)[0]->newInstance()->name)', indicators: ['/extends\s+BaseCommand\b[\s\S]*function\s+checkCompatibility\s*\(/', '/->\s*checkCompatibility\s*\(/']),
            new BreakingChange('BaseEntity: setEncryptedProperties() and addEncryptedProperty() removed; encrypted properties are marked with the #[SismaFramework\\Orm\\Attributes\\Encrypted] attribute, and an entity that still declares setEncryptedProperties(), an encrypted property without its <property>InitializationVector property or a property attribute that does not exist throws InvalidPropertyException (automatic for methods that only call addEncryptedProperty(); properties inherited from a parent entity are marked manually)', indicators: ['/function\s+setEncryptedProperties\s*\(/', '/->addEncryptedProperty\s*\(/']),
            new BreakingChange('BaseEntity: setPropertyDefaultValue() removed; scalar and enum defaults are declared in the property declarations, object defaults with the #[SismaFramework\\Orm\\Attributes\\DefaultValue] attribute, which without arguments creates a new instance of the declared type (entities receive the dependencies of the owner entity) and with an argument assigns a new copy of the given value, and an entity that still declares setPropertyDefaultValue() or uses #[DefaultValue] on a scalar, an enum or a type it cannot instantiate throws InvalidPropertyException (automatic for constant values and for instantiations with constant arguments or $this->dataMapper; static factories such as SismaDate::createFromFormat() are converted manually, for example with new SismaDate(\'2020-01-01\'), and defaults computed at creation, such as date(\'Y\') - 1, are assigned in the constructor of the entity after calling parent::__construct())', indicators: ['/function\s+setPropertyDefaultValue\s*\(/']),
            new BreakingChange('Config: REFERENCE_CACHE_PATH renamed to ENTITY_REFERENCE_CACHE_PATH, with the default file referenceCache.json renamed to entityReferenceCache.json and the Config property referenceCachePath renamed to entityReferenceCachePath; rename the constant in Config/configFramework.php (manual: a constant with the old name is ignored without errors and the cache file is written to the SismaFramework module cache folder; the old file can be deleted and is regenerated automatically)', indicators: ['/\bREFERENCE_CACHE_PATH\b/', '/->referenceCachePath\b/']),
        ];
    }

    public function requiresManualIntervention(): bool
    {
        return true;
    }
}
