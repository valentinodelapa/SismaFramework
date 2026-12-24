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

namespace SismaFramework\Odm\BaseClasses;

use SismaFramework\Core\CustomTypes\FormFilterError;
use SismaFramework\Core\Enumerations\ResponseType;
use SismaFramework\Core\Exceptions\FormException;
use SismaFramework\Core\Exceptions\InvalidArgumentException;
use SismaFramework\Core\HelperClasses\Debugger;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\Traits\SubmittableTrait;
use SismaFramework\Odm\Exceptions\FieldTypeException;
use SismaFramework\Odm\HelperClasses\FieldTypeConverter;
use SismaFramework\Orm\BaseClasses\BaseForm\FilterManager;
use SismaFramework\Orm\Enumerations\FilterType;
use SismaFramework\Orm\ExtendedClasses\StandardEntity;

/**
 * @author Valentino de Lapa
 */
abstract class BaseForm
{
    use SubmittableTrait;

    protected Request $request;
    protected BaseFieldContainer $document;
    protected StandardEntity $documentData;
    protected array $documentFromForm = [];
    private FilterManager $filterManager;
    private Debugger $debugger;
    private bool $filterResult = true;
    private ResponseType $responseType = ResponseType::httpOk;

    public function __construct(
        ?BaseFieldContainer $document = null,
        FilterManager $filterManager = new FilterManager(),
        ?Debugger $debugger = null,
    ) {
        $this->initSubmittable();
        $this->filterManager = $filterManager;
        $this->debugger = $debugger ?? Debugger::getInstance();
        $this->checkDocumentName();
        $this->embedDocument($document);
    }

    private function checkDocumentName(): void
    {
        if (is_subclass_of(static::getDocumentName(), BaseFieldContainer::class) === false) {
            throw new FormException('Document name returned by getDocumentName() must be a subclass of BaseDocument or BaseEmbeddedDocument');
        }
    }

    abstract protected static function getDocumentName(): string;

    private function embedDocument(?BaseFieldContainer $document): void
    {
        $documentClassName = static::getDocumentName();
        if ($document instanceof $documentClassName) {
            $this->document = $document;
        } elseif ($document === null) {
            $this->document = new $documentClassName();
        } else {
            throw new InvalidArgumentException('Document parameter must be an instance of ' . $documentClassName . ' or null');
        }
    }

    public function handleRequest(Request $request): void
    {
        $this->request = $request;
        $this->injectRequest();
        $this->setFilterFieldsMode();
        $this->setDocumentFromForm();
        $this->formFilterError->generateFormFilterErrorFromForm($this->documentFromForm);
    }

    abstract protected function injectRequest(): void;

    protected function addRequest(string $fieldName, string|int|float|bool|array|null $value, bool $override = true): self
    {
        if ($override || (isset($this->request->input[$fieldName]) === false)) {
            $this->request->input[$fieldName] = $value;
        }
        return $this;
    }

    abstract protected function setFilterFieldsMode(): void;

    protected function addFilterFieldMode(string $fieldName, FilterType $filterType, array $parameters = [], bool $allowNull = false): self
    {
        $this->filterManager->addFilterFieldMode($fieldName, $filterType, $parameters, $allowNull);
        return $this;
    }

    abstract protected function setDocumentFromForm(): void;

    protected function addDocumentFromForm(string $fieldName, string $formFieldClass, bool $embedDocument = true): self
    {
        $fieldType = $this->document->getFieldType($fieldName);
        if (($fieldType === null) || !$this->isEmbeddedDocumentForm($fieldType, $formFieldClass)) {
            throw new FormException($fieldName . ' - ' . $formFieldClass);
        }
        $currentValue = $embedDocument ? ($this->document->$fieldName ?? null) : null;
        if (is_array($fieldType)) {
            $this->documentFromForm[$fieldName] = $this->generateFormList($fieldName, $formFieldClass, $currentValue ?? []);
        } else {
            $this->documentFromForm[$fieldName] = $this->generateFormField($formFieldClass, $currentValue, $this->getInputPart($this->request->input[$fieldName] ?? []));
        }
        return $this;
    }

    private function isEmbeddedDocumentForm(string|array $fieldType, string $formFieldClass): bool
    {
        return is_subclass_of($formFieldClass, self::class) &&
                is_subclass_of($formFieldClass::getDocumentName(), BaseEmbeddedDocument::class) &&
                (FieldTypeConverter::getElementType($fieldType) === $formFieldClass::getDocumentName());
    }

    private function generateFormList(string $fieldName, string $formFieldClass, array $currentDocuments): array
    {
        $listInput = $this->getInputPart($this->request->input[$fieldName] ?? null);
        $keys = isset($this->request->input[$fieldName]) ? array_keys($listInput) : array_keys($currentDocuments);
        $forms = [];
        foreach ($keys as $key) {
            $forms[$key] = $this->generateFormField($formFieldClass, $currentDocuments[$key] ?? null, $this->getInputPart($listInput[$key] ?? []));
        }
        return $forms;
    }

    private function getInputPart(mixed $input): array
    {
        return is_array($input) ? $input : [];
    }

    private function generateFormField(string $formFieldClass, ?BaseFieldContainer $document, array $input): self
    {
        $form = new $formFieldClass($document, new FilterManager(), $this->debugger);
        $request = clone $this->request;
        $request->input = $input;
        $form->handleRequest($request);
        return $form;
    }

    public function isValid(): bool
    {
        $this->documentData = new StandardEntity();
        $this->filterResult = true;
        foreach ($this->documentFromForm as $fieldName => $form) {
            $this->documentData->$fieldName = $this->validateFormField($form);
        }
        foreach ($this->filterManager->getAllFilteredPropertyNames() as $fieldName) {
            if (array_key_exists($fieldName, $this->documentFromForm) === false) {
                $this->validateField($fieldName);
            }
        }
        $customFilterResult = $this->customFilter();
        $this->debugger->setFormFilter($this->formFilterError);
        $isValid = $this->filterResult && $customFilterResult;
        if ($isValid === false) {
            $this->responseType = ResponseType::httpBadRequest;
        }
        return $isValid;
    }

    private function validateFormField(self|array $form): StandardEntity|array
    {
        if (is_array($form)) {
            return array_map(fn(self $listForm): StandardEntity => $this->validateFormField($listForm), $form);
        }
        if ($form->isValid() === false) {
            $this->filterResult = false;
        }
        return $form->getDocumentDataToStandardEntity();
    }

    private function validateField(string $fieldName): void
    {
        try {
            $value = $this->parseField($fieldName);
            $hasError = !$this->filterManager->applyFilter($fieldName, $value) && (($value !== null) || !$this->filterManager->isNullable($fieldName));
        } catch (FieldTypeException|InvalidArgumentException) {
            $value = $this->request->input[$fieldName];
            $hasError = true;
        }
        $this->documentData->$fieldName = $value;
        $this->formFilterError->{$fieldName . FormFilterError::CUSTOM_MESSAGE_PLACEHOLDER} = false;
        $this->formFilterError->{$fieldName . FormFilterError::ERROR_PLACEHOLDER} = $hasError;
        if ($hasError) {
            $this->filterResult = false;
        }
    }

    private function parseField(string $fieldName): mixed
    {
        $fieldType = $this->document->getFieldType($fieldName);
        if (isset($this->request->input[$fieldName]) && ($this->request->input[$fieldName] !== '')) {
            $input = $this->request->input[$fieldName];
            return $fieldType === null ? $input : FieldTypeConverter::convert($fieldType, $input, true);
        } elseif (array_key_exists($fieldName, $this->request->files)) {
            return $this->request->files[$fieldName];
        } elseif ($fieldType === 'bool') {
            return false;
        } else {
            return null;
        }
    }

    abstract protected function customFilter(): bool;

    public function resolveDocument(): BaseFieldContainer
    {
        foreach ($this->documentData as $fieldName => $value) {
            if (array_key_exists($fieldName, $this->documentFromForm)) {
                $this->document->$fieldName = $this->resolveFormField($this->documentFromForm[$fieldName]);
            } else {
                $this->document->$fieldName = $value;
            }
        }
        return $this->document;
    }

    private function resolveFormField(self|array $form): BaseFieldContainer|array
    {
        if (is_array($form)) {
            return array_map(fn(self $listForm): BaseFieldContainer => $listForm->resolveDocument(), $form);
        }
        return $form->resolveDocument();
    }

    public function getDocumentDataToStandardEntity(): StandardEntity
    {
        $documentData = $this->documentData ?? new StandardEntity();
        if (($this->document instanceof BaseDocument) && isset($this->document->_id)) {
            $documentData->_id = $this->document->_id;
        }
        return $documentData;
    }

    public function getResponseType(): ResponseType
    {
        return $this->responseType;
    }
}
