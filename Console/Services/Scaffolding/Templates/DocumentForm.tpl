<?php

namespace {{documentFormNamespace}};

use SismaFramework\Odm\BaseClasses\BaseForm;
use SismaFramework\Orm\Enumerations\FilterType;
use {{documentNamespace}}\{{documentShortName}};

class {{documentShortName}}Form extends BaseForm
{

    #[\Override]
    protected static function getDocumentName(): string
    {
        return {{documentShortName}}::class;
    }

    #[\Override]
    protected function injectRequest(): void
    {

    }

    #[\Override]
    protected function setFilterFieldsMode(): void
    {
{{filters}}
    }

    #[\Override]
    protected function setDocumentFromForm(): void
    {
{{embeddedDocumentForms}}
    }

    #[\Override]
    protected function customFilter(): bool
    {
        return true;
    }

}
