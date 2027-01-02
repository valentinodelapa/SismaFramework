<?php

namespace {{controllerNamespace}};

use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Core\HelperClasses\Render;
use SismaFramework\Core\HelperClasses\Router;
use {{documentNamespace}}\{{documentShortName}};
use {{documentFormNamespace}}\{{documentShortName}}Form;
use {{documentModelNamespace}}\{{documentShortName}}Model;

class {{documentShortName}}Controller extends BaseController
{

    public function index(): Response
    {
        $model = new {{documentShortName}}Model($this->documentMapper);
        ${{documentShortNameLower}}Collection = $model->getDocumentCollection();
        $this->vars['{{documentShortNameLower}}Collection'] = ${{documentShortNameLower}}Collection;
        return Render::generateView('{{documentShortNameLower}}/index', $this->vars);
    }

    public function create(Request $request): Response
    {
        ${{documentShortNameLower}}Form = new {{documentShortName}}Form();
        ${{documentShortNameLower}}Form->handleRequest($request);
        if (${{documentShortNameLower}}Form->isSubmitted() && ${{documentShortNameLower}}Form->isValid()) {
            ${{documentShortNameLower}} = ${{documentShortNameLower}}Form->resolveDocument();
            $this->documentMapper->save(${{documentShortNameLower}});
            return Router::redirect('{{controllerRoute}}/index');
        }
        $this->vars['{{documentShortNameLower}}'] = ${{documentShortNameLower}}Form->getDocumentDataToStandardEntity();
        $this->vars['filterErrors'] = ${{documentShortNameLower}}Form->getFilterErrors();
        return Render::generateView('{{documentShortNameLower}}/create', $this->vars, ${{documentShortNameLower}}Form->getResponseType());
    }

    public function update(Request $request, {{documentShortName}} ${{documentShortNameLower}}): Response
    {
        ${{documentShortNameLower}}Form = new {{documentShortName}}Form(${{documentShortNameLower}});
        ${{documentShortNameLower}}Form->handleRequest($request);
        if (${{documentShortNameLower}}Form->isSubmitted() && ${{documentShortNameLower}}Form->isValid()) {
            ${{documentShortNameLower}} = ${{documentShortNameLower}}Form->resolveDocument();
            $this->documentMapper->save(${{documentShortNameLower}});
            return Router::redirect('{{controllerRoute}}/index');
        }
        $this->vars['{{documentShortNameLower}}'] = ${{documentShortNameLower}}Form->isSubmitted() ? ${{documentShortNameLower}}Form->getDocumentDataToStandardEntity() : ${{documentShortNameLower}};
        $this->vars['filterErrors'] = ${{documentShortNameLower}}Form->getFilterErrors();
        return Render::generateView('{{documentShortNameLower}}/update', $this->vars, ${{documentShortNameLower}}Form->getResponseType());
    }

    public function delete({{documentShortName}} ${{documentShortNameLower}}): Response
    {
        $this->documentMapper->delete(${{documentShortNameLower}});
        return Router::redirect('{{controllerRoute}}/index');
    }
}
