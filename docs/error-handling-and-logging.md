# Gestione Errori e Logging

SismaFramework fornisce un sistema robusto per la gestione degli errori e il logging, essenziale sia in fase di sviluppo che in produzione.

## Gestione degli Errori

Il framework è progettato per catturare tutti gli errori e le eccezioni non gestite, prevenendo il "crash" dell'applicazione e la visualizzazione di messaggi di errore sensibili agli utenti finali.

Il file `Public/index.php` contiene il blocco `try...catch` principale che si affida alla classe `ErrorHandler` per:
*   **In ambiente di produzione (`DEVELOPMENT_ENVIRONMENT = false`):** Registrare l'errore nel file di log e mostrare all'utente una pagina di errore generica (es. Errore 500), senza rivelare dettagli tecnici.
*   **In ambiente di sviluppo (`DEVELOPMENT_ENVIRONMENT = true`):** Mostrare una pagina di errore dettagliata con la traccia completa dello stack (stack trace) per facilitare il debug.

### Pagine di Errore del Progetto

In produzione le eccezioni del framework (`BaseException`) vengono mostrate dall'action `error()` del controller passato a `ErrorHandler::handleBaseException()`, che implementa `DefaultControllerInterface`. L'interfaccia richiede anche `notify()`, per le pagine di notifica.

Il comando `sisma install` genera nel modulo applicativo un `HomeController` che implementa l'interfaccia, con le viste `home/index`, `home/error` e `home/notify`, e lo passa a `handleBaseException()` nel `Public/index.php` del progetto:

```php
use MioProgetto\Application\Controllers\HomeController;

// ...
} catch (BaseException $exception) {
    $errorHandler->handleBaseException($exception, new HomeController());
}
```

Le pagine di errore si personalizzano modificando `HomeController` e le sue viste, oppure passando a `handleBaseException()` un altro controller che implementa `DefaultControllerInterface`. Senza il controller, `handleBaseException()` usa quello del sito del framework (`SampleController`), che funziona solo all'interno del framework: nei progetti installati prima della 13.0.1 il controller va aggiunto a mano in `Public/index.php` (vedi [UPGRADING.md](../UPGRADING.md)).

## Logging

Il logging è uno strumento indispensabile per monitorare il comportamento dell'applicazione e diagnosticare problemi.

### PSR-3 Logger Interface

SismaFramework implementa lo standard **PSR-3 (Logger Interface)**, garantendo compatibilità con l'ecosistema PHP moderno e permettendoti di sostituire il logger predefinito con qualsiasi implementazione PSR-3 compatibile (come Monolog).

Il framework fornisce due componenti principali:

*   **`SismaLogger`**: Implementa `Psr\Log\LoggerInterface` per la scrittura dei log
*   **`SismaLogReader`**: Fornisce metodi per leggere e gestire i file di log

### Configurazione

Il comportamento del logger può essere personalizzato tramite diverse costanti nel file `Config/configFramework.php`:

*   `LOG_DIRECTORY_PATH` e `LOG_PATH`: Definiscono dove viene salvato il file di log.
*   `LOG_VERBOSE_ACTIVE`: Se impostato su `true`, per gli errori registrati da `ErrorHandler` viene scritto nel log anche lo stack trace.
*   `LOG_DEVELOPMENT_MAX_ROW` e `LOG_PRODUCTION_MAX_ROW`: Il numero massimo di righe conservate nel file di log, rispettivamente in sviluppo e in produzione: oltre questo limite le righe più vecchie vengono eliminate.

### Scrivere nel Log

Il sistema di logging di SismaFramework è progettato per funzionare principalmente in modo **automatico** in risposta a errori ed eccezioni.

#### Logging Automatico (tramite Eccezioni)

Il caso d'uso principale del logger è la registrazione automatica degli errori. Quando un'eccezione non viene gestita, viene catturata dal blocco `try...catch` in `Public/index.php`. Questo invoca la classe `ErrorHandler`, che utilizza il logger PSR-3 per registrare tutte le informazioni rilevanti dall'eccezione (messaggio, codice, file, linea e stack trace).

Questo significa che non devi fare nulla per registrare gli errori: il framework lo fa per te.

#### Logging Manuale (Avanzato)

Puoi utilizzare il logger PSR-3 per registrare eventi specifici che non sono necessariamente errori. Il logger supporta tutti i livelli standard PSR-3:

**Livelli di Log Disponibili:**

*   `emergency()` - Sistema inutilizzabile
*   `alert()` - Azione richiesta immediatamente
*   `critical()` - Condizioni critiche
*   `error()` - Errori di runtime
*   `warning()` - Avvertimenti
*   `notice()` - Eventi normali ma significativi
*   `info()` - Messaggi informativi
*   `debug()` - Informazioni dettagliate di debug

##### Esempio di Utilizzo in un Controller

```php
namespace MyModule\Application\Controllers;

use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\HelperClasses\SismaLogger;
use SismaFramework\Core\HttpClasses\Response;
use Psr\Log\LogLevel;

class AdminController extends BaseController
{
    private SismaLogger $logger;

    public function __construct()
    {
        parent::__construct();
        $this->logger = new SismaLogger();
    }

    public function performSensitiveAction(): Response
    {
        // ... logica dell'azione ...

        // Registriamo un evento importante per scopi di audit
        $this->logger->info('L\'utente admin ha eseguito un\'azione sensibile.', [
            'code' => 'AUDIT',
            'file' => __FILE__,
            'line' => __LINE__
        ]);

        // Oppure per eventi critici
        $this->logger->warning('Tentativo di accesso non autorizzato', [
            'code' => 'SECURITY',
            'file' => __FILE__,
            'line' => __LINE__
        ]);

        // ... resto della logica ...
    }
}
```

I messaggi registrati appariranno nel file di log (Logs/log.txt) e, se sei in ambiente di sviluppo, saranno visibili anche nella sezione "Log" della Barra di Debug. Le chiavi `code`, `file`, `line` e `trace` del contesto sono scritte nei campi corrispondenti della riga di log; le altre sostituiscono i segnaposto `{chiave}` del messaggio.

### Utilizzo di Logger PSR-3 Personalizzati

Grazie alla compatibilità PSR-3, puoi facilmente sostituire `SismaLogger` con qualsiasi altra implementazione, come Monolog:

```php
// Esempio con Monolog
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

$logger = new Logger('app');
$logger->pushHandler(new StreamHandler('path/to/your.log', Logger::WARNING));

$logger->warning('Questo è un messaggio di warning');
$logger->error('Questo è un messaggio di errore', ['code' => 500]);
```

Questo ti permette di sfruttare feature avanzate come l'invio di log a servizi esterni (Slack, email, Sentry, ecc.) senza modificare il core del framework

#### Dati riservati nello stack trace

`SismaLogger` scrive per ogni chiamata dello stack trace solo classe, funzione, file e riga. Un logger personalizzato o un servizio di monitoraggio può invece registrare anche gli argomenti delle funzioni, se `zend.exception_ignore_args` è disattivato in `php.ini`.

I parametri del framework che contengono password, chiavi private, testi da cifrare, codici di verifica e credenziali del database sono marcati con `#[\SensitiveParameter]`: nello stack trace il loro valore è sostituito da un oggetto `SensitiveParameterValue`. L'attributo vale solo per il metodo che lo dichiara e non si eredita: va ripetuto nei metodi dell'applicazione che ricevono un segreto, comprese le implementazioni di `MultiFactorWrapperInterface` e `OAuthWrapperInterface`.

```php
public function changePassword(User $user, #[\SensitiveParameter] string $newPassword): void
```

* * *

[Indice](index.md) | Precedente: [Data Fixtures](data-fixtures.md) | Successivo: [Best Practices](best-practices.md)