<?php

namespace SismaFramework\Sample\Controllers;

use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Core\HelperClasses\Render;
use SismaFramework\Core\HelperClasses\Router;
use SismaFramework\Orm\HelperClasses\DataMapper;
use SismaFramework\Sample\Services\FrameworkInfoService;

/**
 * Controller per la homepage e presentazione del framework
 *
 * @author Valentino de Lapa
 */
class HomeController extends BaseController
{
    public function __construct(
        DataMapper $dataMapper = new DataMapper(),
        FrameworkInfoService $frameworkInfoService = new FrameworkInfoService(),
    ) {
        parent::__construct($dataMapper);
        $this->vars["metaUrl"] = $this->router->getMetaUrl();
        $this->vars["frameworkVersion"] = $frameworkInfoService->getVersion();
        $this->vars["frameworkReleaseDate"] = $frameworkInfoService->getReleaseDate();
    }

    /**
     * Homepage - Landing page del framework
     *
     * URL: /home/index
     */
    public function index(): Response
    {
        $this->vars["pageTitle"] = "SismaFramework - PHP MVC Framework";

        // Features del framework
        $this->vars["features"] = [
            [
                "icon" => "🏗️",
                "title" => "Architettura MVC",
                "description" =>
                    "Separazione netta tra logica, dati e presentazione con pattern MVC robusto",
                "link" => "/docs/view/file/overview",
            ],
            [
                "icon" => "💾",
                "title" => "ORM Potente",
                "description" =>
                    "Data Mapper con lazy loading, JOIN ed eager loading, subquery, colonne JSON e crittografia a livello di proprietà",
                "link" => "/docs/view/file/orm",
            ],
            [
                "icon" => "🗄️",
                "title" => "Schema dalle Entità",
                "description" =>
                    "Tabelle, chiavi esterne e indici generati dalle entità e allineati alle loro modifiche, con la configurazione negli attributi PHP",
                "link" => "/docs/view/file/orm-schema",
            ],
            [
                "icon" => "📄",
                "title" => "ODM Documentale",
                "description" =>
                    "Object Document Mapper per database documentali come MongoDB, parallelo e indipendente dall'ORM",
                "link" => "/docs/view/file/odm",
            ],
            [
                "icon" => "🔐",
                "title" => "Sicurezza Integrata",
                "description" =>
                    "Autenticazione MFA e OAuth, accesso persistente, permessi con Voters, protezione CSRF",
                "link" => "/docs/view/file/security",
            ],
            [
                "icon" => "📝",
                "title" => "Form Avanzati",
                "description" =>
                    "Validazione, ripopolamento automatico, gestione errori integrata",
                "link" => "/docs/view/file/forms",
            ],
            [
                "icon" => "🔗",
                "title" => "URL Rewriting",
                "description" =>
                    "URL SEO-friendly in kebab-case con routing automatico",
                "link" => "/docs/view/file/controllers",
            ],
            [
                "icon" => "🌍",
                "title" => "Internazionalizzazione",
                "description" =>
                    "Supporto completo per applicazioni multilingua",
                "link" => "/docs/view/file/internationalization",
            ],
            [
                "icon" => "📋",
                "title" => "Logging PSR-3",
                "description" =>
                    "Sistema di logging standard PSR-3 compatibile con Monolog e altri logger",
                "link" => "/docs/view/file/error-handling-and-logging",
            ],
            [
                "icon" => "⚡",
                "title" => "Performance",
                "description" =>
                    "Cache entità, lazy loading, query ottimizzate",
                "link" => "/docs/view/file/performance",
            ],
            [
                "icon" => "🧪",
                "title" => "Testing",
                "description" => "Supporto PHPUnit con coverage >90%",
                "link" => "/docs/view/file/testing",
            ],
            [
                "icon" => "⌨️",
                "title" => "Console CLI",
                "description" =>
                    "Installazione del progetto, scaffolding, data fixtures e upgrade assistito dei moduli",
                "link" => "/docs/view/file/scaffolding",
            ],
            [
                "icon" => "🐞",
                "title" => "Barra di Debug",
                "description" =>
                    "Query, log, variabili e tempi della richiesta corrente durante lo sviluppo",
                "link" => "/docs/view/file/debug-bar",
            ],
        ];

        return $this->render->generateView("home/index", $this->vars);
    }

    /**
     * Redirect alla homepage se si accede alla root
     *
     * URL: /
     */
    public function welcome(): Response
    {
        return $this->router->redirect("/home/index");
    }

    /**
     * Privacy Policy
     *
     * URL: /home/privacy
     */
    public function privacy(): Response
    {
        $this->vars["pageTitle"] = "Privacy Policy - SismaFramework";
        $this->vars["pageDescription"] =
            "Informativa sulla privacy e trattamento dei dati personali di SismaFramework.";
        $this->vars["robotsDirective"] = "noindex, follow";

        return Render::generateView("home/privacy", $this->vars);
    }

    /**
     * Cookie Policy
     *
     * URL: /home/cookies
     */
    public function cookies(): Response
    {
        $this->vars["pageTitle"] = "Cookie Policy - SismaFramework";
        $this->vars["pageDescription"] =
            'Informativa sull\'utilizzo dei cookie su SismaFramework.';
        $this->vars["robotsDirective"] = "noindex, follow";

        return Render::generateView("home/cookies", $this->vars);
    }

    /**
     * Pagina Donazioni
     *
     * URL: /home/donate
     */
    public function donate(): Response
    {
        $this->vars["pageTitle"] = "Sostieni il Progetto - SismaFramework";
        $this->vars["pageDescription"] =
            "Sostieni lo sviluppo di SismaFramework con una donazione o contribuendo al progetto open source.";

        return Render::generateView("home/donate", $this->vars);
    }
}
