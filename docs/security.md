# Sicurezza

SismaFramework fornisce un sistema di sicurezza completo che copre due aspetti fondamentali:

- **Autenticazione e Autorizzazione**: Gestione dell'identità utente e controllo degli accessi
- **Crittografia e Sicurezza**: Protezione dei dati attraverso encryption, hashing e token sicuri

Questo documento descrive come implementare funzionalità di sicurezza enterprise-grade nella tua applicazione.

## Autenticazione e Autorizzazione

### Gerarchia delle classi di autenticazione

Il sistema di autenticazione è fondato su una classe astratta base:

- **`BaseAuthentication`** (`Security/BaseClasses/`) — classe `@internal` che centralizza le dipendenze comuni a tutti i flussi (request, filter, session, authenticable interface).
- **`Authentication`** (`Security/HttpClasses/`) — flusso form-based classico; usa `SubmittableTrait` per la gestione di submission e degli errori di validazione.
- **`OAuthAuthentication`** (`Security/HttpClasses/`) — flusso OAuth 2.0 Authorization Code; non usa `SubmittableTrait` perché non esiste un form da sottomettere.

### Autenticazione Form-Based (`Authentication`)

La classe `Authentication` può essere iniettata direttamente in un controller e fornisce i metodi per validare le credenziali utente in modo sicuro (inclusa la protezione CSRF).

> **Nota sulla gestione della sessione**: La classe `Authentication` si occupa esclusivamente della *validazione* delle credenziali. La persistenza dello stato di autenticazione (login/logout) va gestita manualmente tramite la classe `Session`.

#### Esempio: Creare una Pagina di Login

```php
namespace MyModule\Application\Controllers;

use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Security\HttpClasses\Authentication;
use MyModule\Application\Models\UserModel;
use MyModule\Application\Models\PasswordModel;

class SecurityController extends BaseController
{
    public function login(Request $request, Authentication $auth): Response
    {
        // Se l'utente è già loggato (sessione attiva), reindirizzalo
        if (Session::hasItem('userId')) {
            return $this->router->redirect('dashboard/index');
        }

        // Se il form è stato inviato (metodo POST)
        if ($request->server['REQUEST_METHOD'] === 'POST') {
            // 1. Inietta i modelli necessari
            $auth->setAuthenticableModelInterface(new UserModel($this->dataMapper));
            $auth->setPasswordModelInterface(new PasswordModel($this->dataMapper));

            // 2. checkAuthenticable() verifica in sequenza: CSRF token,
            //    identificatore utente e password. Restituisce true solo
            //    se tutti i controlli passano.
            if ($auth->checkAuthenticable()) {
                // 3. Recupera l'entità autenticata e persisti l'ID in sessione
                $user = $auth->getAuthenticableInterface();
                Session::setItem('userId', $user->id);

                return $this->router->redirect('dashboard/index');
            }

            // Se i controlli falliscono, gli errori sono disponibili tramite getFilterErrors()
            $this->vars['errors'] = $auth->getFilterErrors();
        }

        // Genera il CSRF token per il form
        $auth->checkCsrfToken(); // inizializza la sessione CSRF se non presente

        $this->vars['pageTitle'] = 'Login';
        return $this->render->generateView('security/login', $this->vars);
    }

    public function logout(): Response
    {
        Session::end();
        return $this->router->redirect('security/login');
    }
}
```

> La classe `Authentication` gestisce automaticamente la protezione da attacchi CSRF tramite `checkCsrfToken()`, che viene chiamato internamente da `checkAuthenticable()`.

### Autenticazione OAuth 2.0 (`OAuthAuthentication`)

La classe `OAuthAuthentication` implementa il flusso **Authorization Code OAuth 2.0** ed è progettata per provider come Google, GitHub, ecc. Non usa `SubmittableTrait` perché non esiste un form da sottomettere: gli errori arrivano come parametri URL dal provider e vengono gestiti tramite valori di ritorno.

#### `OAuthWrapperInterface`

Per astrarre la comunicazione con il provider OAuth, il framework fornisce l'interfaccia `OAuthWrapperInterface` (`Security/Interfaces/Wrappers/`). Ogni provider deve implementare due metodi:

```php
namespace SismaFramework\Security\Interfaces\Wrappers;

interface OAuthWrapperInterface
{
    // Costruisce l'URL di autorizzazione con il parametro state anti-CSRF
    public function getAuthorizationUrl(string $state): string;

    // Scambia il codice di autorizzazione per un identificatore utente (es. email).
    // In caso di errore (token invalido, errore di rete), propaga un'eccezione.
    public function getAuthenticableIdentifier(#[\SensitiveParameter] string $code): string;
}
```

#### Esempio: Implementare un provider OAuth (Google)

```php
namespace MyModule\Application\Wrappers;

use SismaFramework\Security\Interfaces\Wrappers\OAuthWrapperInterface;

class GoogleOAuthWrapper implements OAuthWrapperInterface
{
    private string $clientId;
    private string $clientSecret;
    private string $redirectUri;

    public function __construct(string $clientId, string $clientSecret, string $redirectUri)
    {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->redirectUri = $redirectUri;
    }

    public function getAuthorizationUrl(string $state): string
    {
        $params = http_build_query([
            'client_id'     => $this->clientId,
            'redirect_uri'  => $this->redirectUri,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
        ]);
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . $params;
    }

    public function getAuthenticableIdentifier(#[\SensitiveParameter] string $code): string
    {
        // Scambia il code per un access token, poi recupera l'email
        // (implementazione specifica del provider)
        $tokenResponse = $this->exchangeCodeForToken($code);
        $userInfo = $this->getUserInfo($tokenResponse['access_token']);
        return $userInfo['email'];
    }

    // ... metodi privati di supporto ...
}
```

#### Esempio: Controller con flusso OAuth

Il flusso OAuth si articola in due action: una che avvia il redirect verso il provider e una che gestisce il callback.

```php
namespace MyModule\Application\Controllers;

use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\Enumerations\ResponseType;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Core\HttpClasses\Request;
use SismaFramework\Core\HttpClasses\Response;
use SismaFramework\Security\HttpClasses\OAuthAuthentication;
use MyModule\Application\Models\UserModel;
use MyModule\Application\Wrappers\GoogleOAuthWrapper;

class OAuthController extends BaseController
{
    // Fase 1: Reindirizza l'utente al provider OAuth
    public function redirectToProvider(Request $request): Response
    {
        $auth = new OAuthAuthentication($request);
        $auth->setOAuthWrapperInterface($this->createWrapper());

        // getAuthorizationUrl() genera lo state anti-CSRF, lo salva in sessione
        // e restituisce l'URL completo del provider
        header('Location: ' . $auth->getAuthorizationUrl());
        return new Response(ResponseType::httpFound);
    }

    // Fase 2: Gestisce il callback del provider
    public function callback(Request $request): Response
    {
        $auth = new OAuthAuthentication($request);
        $auth->setOAuthWrapperInterface($this->createWrapper());
        $auth->setAuthenticableModelInterface(new UserModel($this->dataMapper));

        // checkCallback() verifica lo state anti-CSRF, scambia il code per
        // un identificatore e recupera l'utente dal modello
        if ($auth->checkCallback()) {
            $user = $auth->getAuthenticableInterface();
            Session::setItem('userId', $user->id);
            return $this->router->redirect('dashboard/index');
        }

        $this->vars['error'] = 'Autenticazione OAuth fallita.';
        return $this->render->generateView('security/oauth-error', $this->vars);
    }

    private function createWrapper(): GoogleOAuthWrapper
    {
        return new GoogleOAuthWrapper(
            clientId: 'YOUR_CLIENT_ID',
            clientSecret: 'YOUR_CLIENT_SECRET',
            redirectUri: 'https://myapp.com/oauth/callback',
        );
    }
}
```

`OAuthAuthentication` non viene iniettata automaticamente nelle action, a differenza di `Authentication`: si crea passando la `Request`. `RouterService::redirect()` accetta solo percorsi interni all'applicazione, per cui il redirect verso il provider si fa con l'header `Location`.

> **Protezione CSRF in OAuth**: `getAuthorizationUrl()` genera automaticamente uno `state` casuale con `random_bytes(16)` e lo persiste in sessione. `checkCallback()` lo verifica in modo timing-safe tramite `hash_equals()`, seguendo lo stesso pattern difensivo di `checkCsrfToken()` nella classe `Authentication`.

### Sistema di Autorizzazione (Voters e Permissions)

Il sistema di autorizzazione si basa su due concetti: **Voters** e **Permissions**.

- **Voter**: Una classe che contiene la logica per una singola decisione di sicurezza. Risponde a una domanda con "sì" o "no" (restituisce un booleano). Ad esempio: "Questo utente è l'autore di questo post?".
- **Permission**: Una classe che usa un Voter per proteggere un'azione. Se il Voter risponde "no", la Permission lancia un'eccezione (`AccessDeniedException`), bloccando l'esecuzione.

Questo disaccoppia la logica di sicurezza (nel Voter) dal suo utilizzo (nella Permission e nel Controller).

#### Esempio: Proteggere la Modifica di un Post

**Scenario**: Solo l'autore di un `Post` può modificarlo.

##### 1. Creare il Voter

Crea un `PostVoter` nella cartella `Voters` del tuo modulo.

`MyBlog/Application/Voters/PostVoter.php`
```php
namespace MyBlog\Application\Voters;

use SismaFramework\Security\BaseClasses\BaseVoter;
use MyBlog\Application\Entities\Post;
use MyModule\Application\Entities\User; // La tua entità utente

class PostVoter extends BaseVoter
{
    // Specifica che questo Voter agisce solo su oggetti di tipo Post
    protected function isInstancePermitted(): bool
    {
        return $this->subject instanceof Post;
    }

    // Contiene la logica di autorizzazione vera e propria
    protected function checkVote(): bool
    {
        $post = $this->subject;
        $user = $this->authenticable;

        // Se l'utente non è loggato o non è un'istanza di User, nega l'accesso
        if (!$user instanceof User) {
            return false;
        }

        // L'utente è l'autore del post?
        return $post->author->id === $user->id;
    }
}
```

##### 2. Creare la Permission

Crea una `PostPermission` nella cartella `Permissions` che utilizzi il `PostVoter`.

`MyBlog/Application/Permissions/PostPermission.php`
```php
namespace MyBlog\Application\Permissions;

use SismaFramework\Security\BaseClasses\BasePermission;
use SismaFramework\Security\BaseClasses\BaseVoter;
use MyBlog\Application\Voters\PostVoter;

class PostPermission extends BasePermission
{
    // Non ci sono altre permission da chiamare prima
    protected function callParentPermissions(): void {}

    // Specifica quale Voter deve essere usato
    protected function getVoter(): BaseVoter
    {
        return new PostVoter();
    }
}
```

##### 3. Usare la Permission nel Controller

Ora, all'inizio dell'action `edit` del tuo `PostController`, invoca la `Permission`.

```php
use MyBlog\Application\Models\UserModel;
use MyBlog\Application\Permissions\PostPermission;
use SismaFramework\Core\HelperClasses\Session;
use SismaFramework\Security\Enumerations\AccessControlEntry;

class PostController extends BaseController
{
    public function edit(Request $request, Post $post): Response
    {
        // L'utente loggato si recupera dalla sessione, dove l'ha salvato il login
        $user = Session::hasItem('userId')
            ? (new UserModel($this->dataMapper))->getEntityById(Session::getItem('userId'))
            : null;

        // 1. Controlla il permesso. Se fallisce, lancia un'eccezione 403.
        PostPermission::isAllowed(
            $post,                         // Il soggetto su cui decidere
            AccessControlEntry::check,     // Il tipo di controllo
            $user                          // L'utente attualmente loggato, o null
        );

        // 2. Se il controllo passa, prosegui con la logica del form...
        $form = new PostForm($post);
        // ...
    }
}
```

## Crittografia e Protezione Dati

### Classe `Encryptor`

La classe `Encryptor` fornisce un'API unificata per tutte le operazioni crittografiche, dalla generazione di token all'encryption completa dei dati.

#### Generazione Token Casuali

Per creare token sicuri da usare in sessioni, CSRF protection o API keys:

```php
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Core\HelperClasses\Session;

// Genera un token esadecimale di 32 caratteri (16 bytes)
$token = Encryptor::getSimpleRandomToken();
// Esempio output: "a1b2c3d4e5f6789012345678901234ab"

// Uso tipico per CSRF token
Session::setItem('csrfToken', Encryptor::getSimpleRandomToken());
```

#### Hash Semplici (per checksum e integrità)

Gli hash semplici sono ideali per verifiche di integrità, checksum e confronti rapidi:

```php
// Hash con algoritmo di default (configurabile)
$hash = Encryptor::getSimpleHash('testo da hashare');

// Verifica hash
$isValid = Encryptor::verifySimpleHash('testo da hashare', $hash);

// Con configurazione personalizzata
$customConfig = Config::getInstance();
$hash = Encryptor::getSimpleHash('testo', $customConfig);
```

**Configurazione algoritmo in `Config/config.php`:**
```php
const SIMPLE_HASH_ALGORITHM = 'sha256'; // o 'sha384', 'sha512', 'sha3-256'
```

Non usare `md5` né `sha1`: sono vulnerabili alle collisioni, quindi non garantiscono che due testi diversi abbiano hash diversi. `getSimpleHash()` è comunque un hash veloce e senza sale, adatto a impronte e confronti di integrità: per le password usa `getBlowfishHash()`.

#### Hash Password (Blowfish/BCrypt)

Per l'hashing sicuro delle password utilizza sempre Blowfish/BCrypt:

```php
// Hash password (cost configurabile)
$hashedPassword = Encryptor::getBlowfishHash('password_utente');

// Verifica password
$isCorrect = Encryptor::verifyBlowfishHash('password_utente', $hashedPassword);
```

**Configurazione workload in `Config/config.php`:**
```php
const BLOWFISH_HASH_WORKLOAD = 12; // Range: 4-31 (default: 12)
```

**Note di sicurezza:**
- **Mai** usare hash semplici per le password
- BCrypt include automaticamente il salt
- Il workload determina il tempo di calcolo (più alto = più sicuro ma più lento)

#### Crittografia Simmetrica

Per crittografare dati sensibili con chiave simmetrica:

```php
// 1. Genera Initialization Vector (IV)
$iv = Encryptor::createInitializationVector();

// 2. Cifra il testo
$plaintext = 'Dati sensibili da proteggere';
$ciphertext = Encryptor::encryptString($plaintext, $iv);

// 3. Decifra il testo
$decrypted = Encryptor::decryptString($ciphertext, $iv);

// IMPORTANTE: Salva sempre IV insieme ai dati cifrati
$dataToStore = base64_encode($iv) . '|' . $ciphertext;
```

**Configurazione crittografia in `Config/config.php`:**
```php
const ENCRYPTION_ALGORITHM = 'AES-256-CBC';
const ENCRYPTION_PASSPHRASE = 'chiave-molto-lunga-e-sicura';
const INITIALIZATION_VECTOR_BYTES = 16;
```

### Interfacce di Autenticazione

`Authentication` lavora con entità e model dell'applicazione attraverso le interfacce di `Security/Interfaces/`.

#### Interfacce delle Entità

Le interfacce delle entità (`Security/Interfaces/Entities/`) non dichiarano metodi: identificano il ruolo di ciascuna entità. `Authentication` legge direttamente alcune proprietà:

| Interfaccia | Entità | Proprietà lette da `Authentication` |
|---|---|---|
| `AuthenticableInterface` | l'utente | — |
| `PasswordInterface` | la password dell'utente | `password`: hash prodotto da `Encryptor::getBlowfishHash()` |
| `MultiFactorInterface` | il secondo fattore dell'utente | — (lo verifica il wrapper) |
| `MultiFactorRecoveryInterface` | un codice di recupero del secondo fattore | `token`: hash del codice prodotto da `Encryptor::getBlowfishHash()`; il codice usato viene cancellato |

#### Interfacce dei Model

| Interfaccia | Metodo da implementare |
|---|---|
| `AuthenticableModelInterface` | `getValidAuthenticableInterfaceByIdentifier(string $identifier): ?AuthenticableInterface` |
| `PasswordModelInterface` | `getPasswordByAuthenticableInterface(AuthenticableInterface $authenticableIntherface): ?PasswordInterface` |
| `MultiFactorModelInterface` | `getLastActiveMultiFactorByAuthenticableInterface(AuthenticableInterface $userInterface): ?MultiFactorInterface` |
| `MultiFactorRecoveryModelInterface` | `getMultiFactorRecoveryInterfaceCollectionByMultiFactorInterface(MultiFactorInterface $multiFactorInterface): SismaCollection` |

Il secondo fattore è verificato da un `MultiFactorWrapperInterface` (`Security/Interfaces/Wrappers/`), che implementa `testCodeForLogin(MultiFactorInterface $multiFactorInterface, #[\SensitiveParameter] string $code): bool`, ad esempio con un algoritmo TOTP.

## Esempi Pratici

### 1. Entità e Model per il Login

Le entità e i model usati dall'esempio di [login](#esempio-creare-una-pagina-di-login): l'utente è identificato dall'email, e la password è un'entità separata.

```php
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\BaseClasses\BaseModel;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;
use SismaFramework\Orm\HelperClasses\Query;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\PasswordInterface;
use SismaFramework\Security\Interfaces\Models\AuthenticableModelInterface;
use SismaFramework\Security\Interfaces\Models\PasswordModelInterface;

class User extends ReferencedEntity implements AuthenticableInterface
{
    protected int $id;
    protected string $email;
    protected bool $active = true;

    protected function setEncryptedProperties(): void {}
    protected function setPropertyDefaultValue(): void {}
}

class Password extends BaseEntity implements PasswordInterface
{
    protected int $id;
    protected User $user;
    protected string $password; // hash Blowfish

    protected function setEncryptedProperties(): void {}
    protected function setPropertyDefaultValue(): void {}
}

class UserModel extends BaseModel implements AuthenticableModelInterface
{
    protected function getEntityName(): string
    {
        return User::class;
    }

    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void {}

    public function getValidAuthenticableInterfaceByIdentifier(string $identifier): ?AuthenticableInterface
    {
        return $this->getByEmailAndActive($identifier, true)[0] ?? null;
    }
}

class PasswordModel extends DependentModel implements PasswordModelInterface
{
    protected function getEntityName(): string
    {
        return Password::class;
    }

    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void {}

    public function getPasswordByAuthenticableInterface(AuthenticableInterface $authenticableIntherface): ?PasswordInterface
    {
        return $this->getByUser($authenticableIntherface)[0] ?? null;
    }
}
```

Per salvare una nuova password: `$password->password = Encryptor::getBlowfishHash($newPassword);`.

### 2. Crittografia Dati Utente

```php
class UserProfile
{
    public function encryptSensitiveData(string $data): string
    {
        $iv = Encryptor::createInitializationVector();
        $encrypted = Encryptor::encryptString($data, $iv);

        // Combina IV e dati cifrati per storage
        return base64_encode($iv) . '|' . $encrypted;
    }

    public function decryptSensitiveData(string $encryptedData): string|false
    {
        [$ivBase64, $ciphertext] = explode('|', $encryptedData, 2);
        $iv = base64_decode($ivBase64);

        return Encryptor::decryptString($ciphertext, $iv);
    }
}
```

### 3. Reset Password Sicuro

L'entità `User` dell'esempio 1 ha in più le proprietà `?string $resetTokenHash` e `?SismaDateTime $resetTokenExpiry`. Nel database si salva solo l'hash del token: chi legge la tabella non può usarlo.

```php
class PasswordResetController extends BaseController
{
    public function requestReset(Request $request): Response
    {
        $userModel = new UserModel($this->dataMapper);
        $user = $userModel->getValidAuthenticableInterfaceByIdentifier($request->input['email'] ?? '');

        if ($user instanceof User) {
            // Genera token sicuro e ne salva l'hash con la scadenza
            $token = Encryptor::getSimpleRandomToken();
            $user->resetTokenHash = Encryptor::getSimpleHash($token);
            $user->resetTokenExpiry = new SismaDateTime('+1 day');
            $this->dataMapper->save($user);

            // Invia email con link di reset
            $resetLink = "https://mysite.com/password-reset/reset-password/token/{$token}";
            // ... codice invio email
        }

        // Stessa risposta che l'utente esista o no, per non rivelare quali email sono registrate
        return $this->render->generateView('auth/reset-sent', $this->vars);
    }

    public function resetPassword(Request $request, string $token): Response
    {
        $user = (new UserModel($this->dataMapper))->getByResetTokenHash(Encryptor::getSimpleHash($token))[0] ?? null;
        $newPassword = $request->input['password'] ?? '';

        if (($user instanceof User) && ($user->resetTokenExpiry > new SismaDateTime()) && (new Filter())->isSecurePassword($newPassword)) {
            $password = (new PasswordModel($this->dataMapper))->getPasswordByAuthenticableInterface($user);
            $password->password = Encryptor::getBlowfishHash($newPassword);
            $this->dataMapper->save($password);

            // Invalida il token
            $user->resetTokenHash = null;
            $user->resetTokenExpiry = null;
            $this->dataMapper->save($user);

            return $this->router->redirect('security/login');
        }

        $this->vars['error'] = 'Token non valido o scaduto';
        return $this->render->generateView('auth/reset-error', $this->vars);
    }
}
```

## Best Practices di Sicurezza

### 1. Gestione delle Chiavi
- **Mai** hardcodare chiavi nel codice
- Usa variabili d'ambiente per configurazioni sensibili
- Ruota periodicamente le chiavi di encryption

### 2. Storage Sicuro
- Salva sempre IV insieme ai dati cifrati
- Non riutilizzare mai lo stesso IV
- Usa hash BCrypt per tutte le password

### 3. Validazione Input
- Sanifica sempre l'input utente
- Usa prepared statements per query SQL
- Implementa rate limiting per login

### 4. Gestione Errori
- Non rivelare informazioni specifiche negli errori
- Marca con `#[\SensitiveParameter]` i parametri che ricevono segreti, così il loro valore non compare negli stack trace (vedi [Dati riservati nello stack trace](error-handling-and-logging.md#dati-riservati-nello-stack-trace))
- Logga tentativi di accesso falliti
- Implementa temporary lockout dopo tentativi multipli

### 5. HTTPS e Trasporto
- Usa sempre HTTPS in produzione
- Configura header di sicurezza appropriati
- Implementa CSRF protection

## Configurazione Sicurezza Produzione

In `Config/config.php` per ambiente di produzione:

```php
// Hash e Encryption
const BLOWFISH_HASH_WORKLOAD = 12;
const ENCRYPTION_ALGORITHM = 'AES-256-CBC';
const SIMPLE_HASH_ALGORITHM = 'sha256';
```

### Cookie di Sessione

I parametri del cookie di sessione **non sono configurabili tramite costanti**: `Session::start()` li imposta direttamente via `session_set_cookie_params()`:

```php
[
    "lifetime"  => 3600,
    "path"      => "/",
    "secure"    => Communication::getCommunicationProtocol($request) === CommunicationProtocol::https,
    "httponly"  => true,
    "samesite"  => "Lax",
]
```

`domain` non viene impostato (v11.9.14+): il cookie resta legato all'host esatto che l'ha emesso, porta compresa, e non viene inviato ai sottodomini. Fino alla 11.9.13 valeva `HTTP_HOST`, che su una porta non standard (`localhost:8080`) contiene anche la porta: i browser scartavano il cookie e il login non funzionava.

`secure` viene determinato automaticamente in base al protocollo della richiesta corrente (coerente con `HTTPS_IS_FORCED`, non un flag separato); `httponly` è sempre attivo; `samesite` è sempre `Lax` (non configurabile, e non `Strict`). Per personalizzare questi valori è necessario un override della classe `Session`, non una costante.

### Rotazione dell'ID di Sessione

`Session::start()`, chiamato dal front controller a ogni richiesta, sostituisce l'ID di sessione con uno nuovo che ne eredita i dati: un ID sottratto smette presto di essere utilizzabile. La vecchia sessione non viene cancellata subito ma marcata con l'istante della rotazione e con il nuovo ID (v11.9.14+):

- una richiesta che si presenta con un ID già ruotato **entro `Session::ROTATION_GRACE_SECONDS` (30 secondi)** viene agganciata alla sessione corrente, seguendo anche più rotazioni consecutive, e non ruota di nuovo. È il caso normale delle richieste concorrenti dello stesso browser: fogli di stile, script e chiamate `fetch` di una pagina partono tutte con lo stesso cookie, e quando passano dal front controller la prima che arriva ruota l'ID;
- oltre il periodo di grazia la vecchia sessione è considerata scaduta e la richiesta riceve una sessione vuota.

Fino alla 11.9.13 la rotazione cancellava subito la vecchia sessione (`session_regenerate_id(true)`): ogni richiesta concorrente partita con il cookie precedente riceveva una sessione vuota, e l'utente risultava disconnesso già al caricamento di una pagina con un foglio di stile e uno script serviti dal front controller.

Il token anti-dirottamento (impronta di `User-Agent` e indirizzo IP) viene registrato alla creazione della sessione e non più a ogni richiesta: `Session::isValidSession($request)` restituisce `false` se la richiesta corrente proviene da un client diverso da quello che ha aperto la sessione.

### Protezione CSRF

Anche qui la chiave di sessione (`csrfToken`) è fissa e non configurabile, e il framework non applica alcuna scadenza al token. `Authentication::checkCsrfToken()` (richiamato internamente da `checkAuthenticable()`) **verifica soltanto** che `$_SESSION['csrfToken']` corrisponda al campo `csrfToken` inviato dal form — non lo genera. Genera e salva il token nella action che mostra il form, prima di renderizzarlo:

```php
use SismaFramework\Core\HelperClasses\Encryptor;
use SismaFramework\Core\HelperClasses\Session;

if (Session::hasItem('csrfToken') === false) {
    Session::setItem('csrfToken', Encryptor::getSimpleRandomToken());
}
$this->vars['csrfToken'] = Session::getItem('csrfToken');
```

e includilo nel form come campo nascosto:

```html
<input type="hidden" name="csrfToken" value="<?= htmlspecialchars($csrfToken) ?>">
```

---

[Indice](index.md) | Precedente: [Enumerazioni](enumerations.md) | Successivo: [Barra di Debug](debug-bar.md)