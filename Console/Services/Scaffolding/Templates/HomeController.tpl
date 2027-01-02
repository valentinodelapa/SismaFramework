<?php

namespace {{controllerNamespace}};

use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\Enumerations\ResponseType;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Core\Interfaces\Controllers\DefaultControllerInterface;

class HomeController extends BaseController implements DefaultControllerInterface
{

    public function index(): Response
    {
        return $this->render->generateView('home/index', $this->vars);
    }

    #[\Override]
    public function error(string $message, ResponseType $responseType): Response
    {
        $this->vars['message'] = urldecode($message);
        return $this->render->generateView('home/error', $this->vars, $responseType);
    }

    #[\Override]
    public function notify(string $message): Response
    {
        $this->vars['message'] = urldecode($message);
        return $this->render->generateView('home/notify', $this->vars);
    }
}
