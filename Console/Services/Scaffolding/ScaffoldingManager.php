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

namespace SismaFramework\Console\Services\Scaffolding;

use SismaFramework\Console\Enumerations\ModelType;
use SismaFramework\Console\Exceptions\ApplicationPathException;
use SismaFramework\Console\Exceptions\DocumentPathException;
use SismaFramework\Console\Exceptions\EntityPathException;
use SismaFramework\Console\Exceptions\ModulePathException;
use SismaFramework\Orm\Enumerations\FilterType;
use SismaFramework\Core\HelperClasses\Config;
use SismaFramework\Core\HelperClasses\NotationManager;
use SismaFramework\Core\HelperClasses\Templater;
use SismaFramework\Odm\BaseClasses\BaseEmbeddedDocument;
use SismaFramework\Odm\BaseClasses\BaseFieldContainer;
use SismaFramework\Odm\HelperClasses\FieldTypeConverter;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\ExtendedClasses\SelfReferencedEntity;

/**
 * @author Valentino de Lapa <valentino.delapa@gmail.com>
 */
class ScaffoldingManager
{

    private Config $config;
    private string $templatesPath;
    private array $placeholders;
    private bool $force = false;
    private string $module;
    private string $entityShortName;
    private string $entityNamespace;
    private \ReflectionClass $entityReflection;
    private ?string $customType = null;
    private ?string $customTemplatePath = null;
    private array $generatedFiles = [];

    public function __construct(?Config $config = null)
    {
        $this->config = $config ?? Config::getInstance();
        $this->templatesPath = __DIR__ . '/Templates/';
        $this->placeholders = [];
    }

    public function setForce(bool $force): self
    {
        $this->force = $force;
        return $this;
    }

    public function setCustomType(?string $type): self
    {
        $this->customType = $type;
        return $this;
    }

    public function setCustomTemplatePath(?string $path): self
    {
        $this->customTemplatePath = $path;
        return $this;
    }

    public function generateScaffolding(string $entityShortName, string $module): bool
    {
        $this->module = $module;
        $this->entityShortName = $entityShortName;
        $this->generatedFiles = [];
        $modulePath = $this->getModulePath();
        $applicationPath = $this->getApplicationPath($modulePath);
        $this->checkRequiredDirectoriesExists($applicationPath);
        $this->setCommonPlaceholders();
        $this->initializeEntityReflection();
        $success = $this->generateModel($applicationPath);
        $success &= $this->generateForm($applicationPath);
        $success &= $this->generateController($applicationPath);
        $success &= $this->generateViews($applicationPath, $this->entityShortName);
        return $success;
    }

    public function getGeneratedFiles(): array
    {
        return $this->generatedFiles;
    }

    public function generateDocumentScaffolding(string $documentShortName, string $module): bool
    {
        $this->module = $module;
        $this->generatedFiles = [];
        $applicationPath = $this->getApplicationPath($this->getModulePath());
        $documentClass = $this->getDocumentClass($documentShortName);
        if (is_subclass_of($documentClass, BaseEmbeddedDocument::class)) {
            return $this->generateDocumentForm($documentClass, $applicationPath);
        }
        $this->setDocumentPlaceholders($documentShortName);
        $success = $this->generate($this->getTemplateName('DocumentModels', 'DocumentModel'), $this->getDocumentModelPath($documentShortName));
        $success &= $this->generateDocumentForm($documentClass, $applicationPath);
        $success &= $this->generate($this->getTemplateName('Controllers', 'DocumentController'), $applicationPath . DIRECTORY_SEPARATOR . $this->config->controllers . DIRECTORY_SEPARATOR . $documentShortName . 'Controller.php');
        $success &= $this->generateViews($applicationPath, $documentShortName);
        return $success;
    }

    private function getDocumentModelPath(string $documentShortName): string
    {
        $documentModelDirectory = str_replace('\\', DIRECTORY_SEPARATOR, $this->config->documentModelNamespace);
        return $this->config->rootPath . $this->module . DIRECTORY_SEPARATOR . $documentModelDirectory . $documentShortName . 'Model.php';
    }

    private function getDocumentClass(string $documentShortName): string
    {
        $documentNamespace = $this->module . '\\' . rtrim($this->config->documentNamespace, '\\');
        $documentClass = $documentNamespace . '\\' . $documentShortName;
        if (is_subclass_of($documentClass, BaseFieldContainer::class) === false) {
            $documentPath = str_replace(DIRECTORY_SEPARATOR, '/', $this->module . '/' . $this->config->documentPath . $documentShortName . '.php');
            throw new DocumentPathException($documentClass, $documentNamespace, $documentShortName, $documentPath);
        }
        return $documentClass;
    }

    private function setDocumentPlaceholders(string $documentShortName): void
    {
        $this->setPlaceholder('documentShortName', $documentShortName);
        $this->setPlaceholder('documentShortNameLower', lcfirst($documentShortName));
        $this->setPlaceholder('documentNamespace', $this->module . '\\' . rtrim($this->config->documentNamespace, '\\'));
        $this->setPlaceholder('documentModelNamespace', $this->module . '\\' . rtrim($this->config->documentModelNamespace, '\\'));
        $this->setPlaceholder('documentFormNamespace', $this->getDocumentFormNamespace());
        $this->setPlaceholder('controllerNamespace', $this->module . '\\' . $this->config->application . '\\' . $this->config->controllers);
        $this->setPlaceholder('controllerRoute', NotationManager::convertToKebabCase($documentShortName));
    }

    private function getDocumentFormNamespace(): string
    {
        return $this->module . '\\' . $this->config->application . '\\' . $this->config->documentForms;
    }

    private function generateDocumentForm(string $documentClass, string $applicationPath): bool
    {
        $documentReflection = new \ReflectionClass($documentClass);
        $document = new $documentClass();
        $fieldTypes = $document->getDeclaredFieldTypes();
        $embeddedDocumentClasses = $this->getEmbeddedDocumentClasses($fieldTypes);
        $success = $this->writeTemplate($this->getTemplateName('DocumentForms', 'DocumentForm'), $this->getDocumentFormPath($applicationPath, $documentReflection->getShortName()), [
            'documentFormNamespace' => $this->getDocumentFormNamespace(),
            'documentNamespace' => $documentReflection->getNamespaceName(),
            'documentShortName' => $documentReflection->getShortName(),
            'filters' => $this->generateDocumentFiltersCode($document, array_diff_key($fieldTypes, $embeddedDocumentClasses)),
            'embeddedDocumentForms' => $this->generateEmbeddedDocumentFormsCode($embeddedDocumentClasses),
        ]);
        foreach (array_unique($embeddedDocumentClasses) as $embeddedDocumentClass) {
            $success &= $this->generateMissingEmbeddedDocumentForm($embeddedDocumentClass, $applicationPath);
        }
        return $success;
    }

    private function getDocumentFormPath(string $applicationPath, string $documentShortName): string
    {
        return $applicationPath . DIRECTORY_SEPARATOR . $this->config->documentForms . DIRECTORY_SEPARATOR . $documentShortName . 'Form.php';
    }

    private function getEmbeddedDocumentClasses(array $fieldTypes): array
    {
        $elementTypes = array_map(fn(string|array $fieldType): string => FieldTypeConverter::getElementType($fieldType), $fieldTypes);
        return array_filter($elementTypes, fn(string $elementType): bool => is_subclass_of($elementType, BaseEmbeddedDocument::class));
    }

    private function generateDocumentFiltersCode(BaseFieldContainer $document, array $fieldTypes): string
    {
        $instructionsPlaceholders = [];
        foreach ($fieldTypes as $fieldName => $fieldType) {
            $instructionsPlaceholders[$fieldName] = [
                'propertyName' => $fieldName,
                'filterType' => FilterType::fromTypeName(is_array($fieldType) ? 'array' : $fieldType)->name,
                'additionalInformation' => $document->isNullableField($fieldName) ? ', [], true' : '',
            ];
        }
        return $this->generateChainedInstructions($this->getTemplateName('Forms', 'propertyFilter'), $instructionsPlaceholders);
    }

    private function generateEmbeddedDocumentFormsCode(array $embeddedDocumentClasses): string
    {
        $instructionsPlaceholders = [];
        foreach ($embeddedDocumentClasses as $fieldName => $embeddedDocumentClass) {
            $instructionsPlaceholders[$fieldName] = [
                'fieldName' => $fieldName,
                'formShortName' => (new \ReflectionClass($embeddedDocumentClass))->getShortName() . 'Form',
            ];
        }
        return $this->generateChainedInstructions($this->getTemplateName('DocumentForms', 'embeddedDocumentForm'), $instructionsPlaceholders);
    }

    private function generateMissingEmbeddedDocumentForm(string $embeddedDocumentClass, string $applicationPath): bool
    {
        $formPath = $this->getDocumentFormPath($applicationPath, (new \ReflectionClass($embeddedDocumentClass))->getShortName());
        return file_exists($formPath) || $this->generateDocumentForm($embeddedDocumentClass, $applicationPath);
    }

    private function getModulePath(): string
    {
        $modulePath = $this->config->rootPath . $this->module;
        if (!is_dir($modulePath)) {
            throw new ModulePathException($this->module);
        }
        return $modulePath;
    }

    private function getApplicationPath(string $modulePath): string
    {
        $applicationPath = $modulePath . DIRECTORY_SEPARATOR . $this->config->application;
        if (!is_dir($applicationPath)) {
            throw new ApplicationPathException($this->module);
        }
        return $applicationPath;
    }

    private function checkRequiredDirectoriesExists(string $applicationPath): void
    {
        $requiredDirs = [$this->config->controllers, $this->config->models, $this->config->forms, $this->config->entities, $this->config->views];
        foreach ($requiredDirs as $dir) {
            $dirPath = $applicationPath . '/' . $dir;
            if (!is_dir($dirPath)) {
                if (!mkdir($dirPath, 0777, true)) {
                    throw new \RuntimeException("Failed to create directory: " . $dirPath);
                }
            }
        }
    }

    private function setCommonPlaceholders(): void
    {
        $applicationNamespace = $this->module . '\\' . $this->config->application;
        $this->entityNamespace = $applicationNamespace . '\\' . $this->config->entities;
        $this->setPlaceholder('entityShortName', $this->entityShortName);
        $this->setPlaceholder('entityShortNameLower', lcfirst($this->entityShortName));
        $this->setPlaceholder('entityNamespace', $this->entityNamespace);
        $this->setPlaceholder('modelNamespace', $applicationNamespace . '\\' . $this->config->models);
        $this->setPlaceholder('controllerNamespace', $applicationNamespace . '\\' . $this->config->controllers);
        $this->setPlaceholder('formNamespace', $applicationNamespace . '\\' . $this->config->forms);
    }

    private function setPlaceholder(string $key, string $value): self
    {
        $this->placeholders[$key] = $value;
        return $this;
    }

    private function initializeEntityReflection(): void
    {
        $entityClass = $this->entityNamespace . '\\' . $this->entityShortName;
        if (!class_exists($entityClass)) {
            throw new EntityPathException($entityClass, $this->entityNamespace, $this->entityShortName, $this->module);
        }
        $this->entityReflection = new \ReflectionClass($entityClass);
    }

    private function generateModel(string $applicationPath): bool
    {
        $modelType = $this->customType ? ModelType::from($this->customType) : $this->determineModelType();
        $this->setPlaceholder('modelType', $modelType->value);
        $this->setPlaceholder('modelTypeNamespace', $modelType->getNamespace());
        return $this->generate($this->getTemplateName('Models', 'EntityModel'), $applicationPath . DIRECTORY_SEPARATOR . $this->config->models . DIRECTORY_SEPARATOR . $this->entityShortName . 'Model.php');
    }

    private function determineModelType(): ModelType
    {
        if ($this->entityReflection->isSubclassOf(SelfReferencedEntity::class)) {
            return ModelType::selfDependentModel;
        } elseif ($this->checkDependencies()) {
            return ModelType::dependentModel;
        } else {
            return ModelType::baseModel;
        }
    }

    public function checkDependencies(): bool
    {
        foreach ($this->entityReflection->getProperties(\ReflectionProperty::IS_PROTECTED) as $property) {
            if (BaseEntity::checkFinalClassReflectionProperty($property) &&
                    is_subclass_of($property->getType()->getName(), BaseEntity::class)) {
                return true;
            }
        }
        return false;
    }

    private function generate(string $templateName, string $outputPath): bool
    {
        return $this->writeTemplate($templateName, $outputPath, $this->placeholders);
    }

    private function writeTemplate(string $templateName, string $outputPath, array $placeholders): bool
    {
        $templateFile = $this->getTemplatePath($templateName);
        if (!file_exists($templateFile)) {
            throw new \RuntimeException("Template file not found: {$templateFile}");
        }
        if (file_exists($outputPath) && ($this->force === false)) {
            throw new \RuntimeException("File already exists: {$outputPath}. Use --force to overwrite.");
        }
        $content = Templater::parseTemplate($templateFile, $placeholders);
        $outputDir = dirname($outputPath);
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0777, true);
        }
        $this->generatedFiles[] = str_replace($this->config->rootPath, '', $outputPath);
        return file_put_contents($outputPath, $content) !== false;
    }

    private function getTemplateName(string ...$pathParts): string
    {
        return implode(DIRECTORY_SEPARATOR, $pathParts);
    }

    private function getTemplatePath(string $templateName): string
    {
        if ($this->customTemplatePath) {
            $path = rtrim($this->customTemplatePath, '/' . DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            return $path . $templateName . '.tpl';
        }
        return $this->templatesPath . $templateName . '.tpl';
    }

    private function generateForm(string $applicationPath): bool
    {
        $properties = $this->analyzeEntityProperties($this->entityReflection);
        $filtersCode = $this->generateFiltersCode($properties);
        $this->setPlaceholder('filters', $filtersCode);
        return $this->generate($this->getTemplateName('Forms', 'EntityForm'), $applicationPath . DIRECTORY_SEPARATOR . $this->config->forms . DIRECTORY_SEPARATOR . $this->entityShortName . 'Form.php');
    }

    private function analyzeEntityProperties(\ReflectionClass $entityReflection): array
    {
        $properties = [];
        foreach ($entityReflection->getProperties(\ReflectionProperty::IS_PROTECTED) as $property) {
            if (BaseEntity::checkFinalClassReflectionProperty($property) && ($this->config->defaultPrimaryKeyPropertyName !== $property->getName())) {
                $properties[] = [
                    'name' => $property->getName(),
                    'type' => $property->getType(),
                ];
            }
        }

        return $properties;
    }

    private function generateFiltersCode(array $properties): string
    {
        return $this->generateChainedInstructions($this->getTemplateName('Forms', 'propertyFilter'), array_map(fn(array $property): array => [
                    'propertyName' => $property['name'],
                    'filterType' => FilterType::fromPhpType($property['type'])->name,
                    'additionalInformation' => $property['type']->allowsNull() ? ', [], true' : '',
                        ], $properties));
    }

    private function generateChainedInstructions(string $templateName, array $instructionsPlaceholders): string
    {
        $code = '';
        foreach ($instructionsPlaceholders as $key => $placeholders) {
            $code .= Templater::parseTemplate($this->templatesPath . $templateName . '.tpl', $placeholders + [
                'prefix' => ($key === array_key_first($instructionsPlaceholders)) ? '$this' : '    ',
                'closeInstruction' => ($key === array_key_last($instructionsPlaceholders)) ? ';' : '',
            ]);
        }
        return rtrim($code, "\n");
    }

    private function generateController(string $applicationPath): bool
    {
        $controllerName = str_replace('Controller', '', $this->entityShortName . 'Controller');
        $this->setPlaceholder('controllerRoute', NotationManager::convertToKebabCase($controllerName));
        return $this->generate($this->getTemplateName('Controllers', 'EntityController'), $applicationPath . DIRECTORY_SEPARATOR . $this->config->controllers . DIRECTORY_SEPARATOR . $this->entityShortName . 'Controller.php');
    }

    private function generateViews(string $applicationPath, string $shortName): bool
    {
        $viewsPath = $applicationPath . DIRECTORY_SEPARATOR . $this->config->views . DIRECTORY_SEPARATOR . lcfirst($shortName) . DIRECTORY_SEPARATOR;
        if (!is_dir($viewsPath)) {
            if (!mkdir($viewsPath, 0777, true)) {
                throw new \RuntimeException("Failed to create directory: {$viewsPath}");
            }
        }
        $success = $this->generate($this->getTemplateName('Views', 'crud', 'index'), $viewsPath . 'index.php');
        $success &= $this->generate($this->getTemplateName('Views', 'crud', 'create'), $viewsPath . 'create.php');
        $success &= $this->generate($this->getTemplateName('Views', 'crud', 'update'), $viewsPath . 'update.php');
        return $success;
    }
}
