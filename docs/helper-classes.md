# Helper Classes

Le Helper Classes di SismaFramework forniscono funzionalità di supporto essenziali per il funzionamento del framework. Queste classi contengono metodi statici e utility che semplificano operazioni comuni come la gestione dei moduli, conversioni di nomenclatura e routing.

## Panoramica delle Helper Classes

| Classe | Scopo | Utilizzo Principale |
|--------|-------|-------------------|
| [ModuleManager](#modulemanager) | Gestione moduli | Configurazione e caricamento moduli |
| [NotationManager](#notationmanager) | Conversioni nomenclatura | Conversioni camelCase ↔ kebab-case ↔ snake_case |
| [Router](#router) | Gestione routing | URL generation e redirection |
| [BufferManager](#buffermanager) | Gestione output buffer | Controllo dell'output PHP |


---

## ModuleManager

Il `ModuleManager` è responsabile della gestione dell'architettura modulare di SismaFramework. Controlla quale modulo è attivo, gestisce la lista dei moduli registrati e facilita la personalizzazione della visualizzazione.

### Concetti Chiave

- **Modulo Applicazione**: Il modulo principale che gestisce la logica corrente
- **Modulo Visualizzazione**: Modulo personalizzato per la presentazione
- **Lista Moduli**: Configurazione di tutti i moduli disponibili

### Utilizzi Comuni

#### Gestione del Modulo Corrente
```php
// Impostare il modulo corrente
ModuleManager::setApplicationModule('Blog');

// Ottenere il modulo corrente
$currentModule = ModuleManager::getApplicationModule(); // "Blog"

// Impostare automaticamente dal nome della classe
ModuleManager::setApplicationModuleByClassName('Blog\\Controllers\\PostController');
```

#### Lavorare con la Lista dei Moduli
```php
// Ottenere tutti i moduli registrati
$modules = ModuleManager::getModuleList();
// Risultato: ['Core', 'Blog', 'User', 'Shop']

// Iterare sui moduli per operazioni batch
foreach (ModuleManager::getModuleList() as $module) {
    echo "Caricando risorse del modulo: {$module}\n";
}
```

#### Personalizzazione della Visualizzazione
```php
// Usare un tema personalizzato
ModuleManager::setCustomVisualizationModule('CustomTheme');

// Tornare alla visualizzazione standard
ModuleManager::unsetCustomVisualizationModule();
```

### Casi d'Uso Avanzati

#### Plugin o Estensioni Dinamiche
```php
class PluginLoader {
    public static function loadPlugins() {
        $plugins = ['Analytics', 'SEO', 'Cache'];

        foreach ($plugins as $plugin) {
            if (self::isPluginAvailable($plugin)) {
                ModuleManager::setApplicationModule($plugin);
                // Carica funzionalità del plugin
            }
        }
    }
}
```

---

## NotationManager

Il `NotationManager` gestisce le conversioni tra diverse convenzioni di nomenclatura. È fondamentale per mantenere la coerenza tra URL (kebab-case), nomi di classi (PascalCase), proprietà (camelCase) e tabelle database (snake_case).

### Schema delle Conversioni

```
StudlyCaps/PascalCase: UserProfile / Oauth2Client
camelCase: userProfile / oauth2Client
kebab-case: user-profile / oauth2-client
snake_case: user_profile / oauth2_client
UPPER_SNAKE_CASE: USER_PROFILE / OAUTH2_CLIENT
```

> **Nota sui numeri nei nomi:** Le cifre sono trattate come parte della parola che le precede (senza `_` o `-` prima del numero), garantendo la conversione biunivoca tra i formati (es. `sha256Hash` $\leftrightarrow$ `sha256_hash`).

### Utilizzi nel Framework

#### Routing Automatico
```php
// URL: /user-profile/show-details
// Viene convertito automaticamente in:
$controllerClass = NotationManager::convertToStudlyCaps('user-profile') . 'Controller';
// Risultato: "UserProfileController"

$actionMethod = NotationManager::convertToCamelCase('show-details');
// Risultato: "showDetails"
```

#### Mappatura ORM
```php
// Nome classe entità → Nome tabella
$tableName = NotationManager::convertEntityNameToTableName('Blog\\Entities\\BlogPost');
// Risultato: "blog_post"

// Nome colonna → Nome proprietà
$propertyName = NotationManager::convertColumnNameToPropertyName('created_at');
// Risultato: "createdAt"
```

### Esempi Pratici

#### Generazione Dinamica di URL
```php
class UrlGenerator {
    public static function generateControllerUrl(string $controllerName): string {
        return '/' . NotationManager::convertToKebabCase(substr($controllerName, 0, -strlen('Controller')));
    }
}

// Utilizzo
$url = UrlGenerator::generateControllerUrl('UserProfileController');
// Risultato: "/user-profile"
```

#### Creazione Automatica di Migrazioni Database
```php
class MigrationGenerator {
    public static function generateTableName(string $entityClass): string {
        return NotationManager::convertEntityNameToTableName($entityClass);
    }

    public static function generateColumnName(string $propertyName): string {
        return NotationManager::convertToSnakeCase($propertyName);
    }
}
```

---

## Router

Il `Router` gestisce la navigazione dell'applicazione, generazione di URL e redirection. Mantiene lo stato dell'URL corrente e fornisce metodi per costruire nuovi URL.

### Stato Interno del Router

Il Router mantiene diverse informazioni sull'URL corrente:
- **Meta URL**: Prefisso base dell'applicazione
- **Controller URL**: Parte dell'URL relativa al controller
- **Action URL**: Parte dell'URL relativa all'action
- **Actual Clean URL**: URL completo "pulito"

### Utilizzi Comuni

#### Redirection
```php
// Redirect semplice
Router::redirect('user/profile');

// Redirect con parametri
Router::redirect('post/show/id/123');

// Redirect con request personalizzata
$request = new Request();
Router::redirect('dashboard', $request);
```

#### Generazione URL
```php
// Ottenere l'URL root dell'applicazione
$rootUrl = Router::getRootUrl();
// Risultato: "https://example.com/app"

// Costruire URL per asset
$assetUrl = Router::getRootUrl() . '/assets/css/style.css';

// Ottenere l'URL corrente
$currentUrl = Router::getActualCleanUrl();
```

#### Gestione Meta URL
```php
// Impostare un prefisso per l'applicazione (CONCATENA al valore esistente)
Router::concatenateMetaUrl('/api/v1');

// Tutte le successive chiamate includeranno questo prefisso
$rootUrl = Router::getRootUrl(); // "https://example.com/api/v1"

// Sovrascrivere completamente il meta URL (v10.1.0+)
Router::setMetaUrl('/api/v2');
$rootUrl = Router::getRootUrl(); // "https://example.com/api/v2"

// Reset del meta URL
Router::resetMetaUrl();
```

**Differenza tra `setMetaUrl()` e `concatenateMetaUrl()`:**

- **`setMetaUrl()`**: Sostituisce completamente il meta URL esistente
- **`concatenateMetaUrl()`**: Aggiunge al meta URL esistente

```php
// Esempio della differenza
Router::setMetaUrl('/app');
Router::concatenateMetaUrl('/api');
$url = Router::getRootUrl(); // "https://example.com/app/api"

// vs

Router::setMetaUrl('/app');
Router::setMetaUrl('/api');  // Sostituisce '/app'
$url = Router::getRootUrl(); // "https://example.com/api"
```

### Casi d'Uso Avanzati

#### Sistema di Breadcrumb
```php
class BreadcrumbManager {
    public static function generateBreadcrumb(): array {
        return [
            'root' => Router::getRootUrl(),
            'controller' => Router::getControllerUrl(),
            'action' => Router::getActionUrl()
        ];
    }
}
```

#### API Versioning
```php
class ApiRouter extends Router {
    public static function setApiVersion(string $version): void {
        // Usa setMetaUrl() per sovrascrivere direttamente (v10.1.0+)
        parent::setMetaUrl("/api/{$version}");
    }
}

// Utilizzo
ApiRouter::setApiVersion('v2');
$apiUrl = ApiRouter::getRootUrl(); // "https://example.com/api/v2"

// Cambiare versione
ApiRouter::setApiVersion('v3');
$apiUrl = ApiRouter::getRootUrl(); // "https://example.com/api/v3" (sostituisce v2)
```

---

## BufferManager

Il `BufferManager` gestisce gli output buffer aperti dal framework durante la generazione della risposta. `RenderService` apre un buffer prima di includere la vista e lo invia al termine; se durante la generazione viene sollevata un'eccezione del framework, il costruttore di `BaseException` scarta l'output parziale, così che la pagina di errore non si mescoli a una vista incompleta.

### Metodi

| Metodo | Effetto |
|---|---|
| `start()` | apre un nuovo livello di output buffer |
| `flush()` | invia al client e chiude tutti i livelli aperti dal framework |
| `clear()` | scarta e chiude tutti i livelli aperti dal framework |
| `discardAll()` | scarta e chiude tutti i livelli, compresi quelli aperti prima del framework |

Il livello di base viene rilevato al primo utilizzo: `flush()` e `clear()` non chiudono i buffer aperti prima di quel momento (ad esempio dal server o da PHPUnit), e gestiscono anche i buffer annidati che una vista apre al proprio interno.

### Utilizzi Comuni

`BufferManager` non restituisce il contenuto del buffer: per catturare un output in una variabile si usano le funzioni di PHP.

```php
ob_start();
include 'template.php';
$content = ob_get_clean();
```

Nelle action non serve chiamarlo: `generateView()`, `generateData()` e `generateJson()` aprono e inviano il proprio buffer.

---

## Best Practices per l'Uso degli Helper

### 1. Caching delle Conversioni
```php
class CachedNotationManager {
    private static array $cache = [];

    public static function convertToKebabCase(string $input): string {
        if (!isset(self::$cache[$input])) {
            self::$cache[$input] = NotationManager::convertToKebabCase($input);
        }
        return self::$cache[$input];
    }
}
```

### 2. Wrapper per Routing Specifico
```php
class AppRouter extends Router {
    public static function redirectToLogin(): Response {
        return parent::redirect('auth/login');
    }

    public static function redirectToDashboard(): Response {
        return parent::redirect('user/dashboard');
    }
}
```

### 3. Cattura dell'Output con Try/Finally
```php
class OutputCapture {
    public static function capture(callable $callback): string {
        ob_start();
        try {
            $callback();
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
```

---

## Troubleshooting Comuni

### Problema: ModuleManager non trova i moduli
**Soluzione**: Verificare che i moduli siano registrati correttamente in `Config/configFramework.php`:
```php
const MODULE_FOLDERS = ['YourModule'];
```

### Problema: NotationManager conversioni sbagliate
**Soluzione**: Verificare che l'input sia nel formato corretto. Ad esempio:
```php
// SBAGLIATO
NotationManager::convertToKebabCase('already-kebab-case');

// CORRETTO
NotationManager::convertToKebabCase('CamelCaseString');
```

### Problema: Router redirect non funziona
**Soluzione**: `redirect()` imposta l'header `Location` e restituisce una `Response`, che l'action deve restituire; l'esecuzione prosegue fino al `return`. L'header non può essere inviato se dell'output è già stato inviato al client:
```php
// SBAGLIATO
echo "Debug info";
$this->router->redirect('home');

// CORRETTO
return $this->router->redirect('home');
```

---

[Indice](index.md) | Precedente: [API Reference](api-reference.md) | Successivo: [Custom Types](custom-types.md)