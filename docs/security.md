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
- **`RememberMeAuthentication`** (`Security/HttpClasses/`, v12.19.0+) — accesso persistente ("ricordami") con un cookie che ricostruisce l'accesso quando la sessione è scaduta.
- **`SessionLock`** (`Security/HttpClasses/`, v12.20.0+) — blocco della sessione per inattività o a richiesta: la sessione resta aperta, ma per riprenderla serve di nuovo la password.

### Autenticazione Form-Based (`Authentication`)

La classe `Authentication` può essere iniettata direttamente in un controller e fornisce i metodi per validare le credenziali utente in modo sicuro (inclusa la protezione CSRF).

> **Nota sulla gestione della sessione**: La classe `Authentication` si occupa esclusivamente della *validazione* delle credenziali. La persistenza dello stato di autenticazione (login/logout) va gestita manualmente tramite la classe `Session`.

#### Esempio: Creare una Pagina di Login

```php
namespace MyModule\Application\Controllers;

use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\HelperClasses\Encryptor;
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

        // Genera e salva il token CSRF per il form: checkCsrfToken()/checkAuthenticable()
        // lo verificano soltanto, non lo generano — tocca all'applicazione farlo prima
        // di renderizzare il form.
        if (Session::hasItem('csrfToken') === false) {
            Session::setItem('csrfToken', Encryptor::getSimpleRandomToken());
        }
        $this->vars['csrfToken'] = Session::getItem('csrfToken');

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

Il form di login deve inviare i campi `identifier`, `password` e `csrfToken`; quello di verifica a due fattori il campo `code`. Sono i nomi di default e si cambiano con `AUTHENTICATION_IDENTIFIER_FIELD`, `AUTHENTICATION_PASSWORD_FIELD`, `CSRF_TOKEN_KEY` e `AUTHENTICATION_MULTI_FACTOR_CODE_FIELD` (vedi [Configuration Reference](configuration-reference.md#autenticazione)).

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

> **Protezione CSRF in OAuth**: `getAuthorizationUrl()` genera automaticamente uno `state` casuale di `OAUTH_STATE_BYTES` byte (default 16) e lo persiste in sessione, nella chiave `OAUTH_STATE_KEY` (default `oauthState`). `checkCallback()` lo verifica in modo timing-safe tramite `hash_equals()`, seguendo lo stesso pattern difensivo di `checkCsrfToken()` nella classe `Authentication`.

### Accesso Persistente (`RememberMeAuthentication`)

La sessione scade dopo `SESSION_LIFETIME` secondi di inattività e si perde quando il server cancella i file di sessione (riavvio di un container, pulizia della cartella temporanea). `RememberMeAuthentication` (v12.19.0+) permette all'utente che lo chiede al login di restare riconosciuto più a lungo con un cookie persistente, fino a `REMEMBER_ME_LIFETIME` secondi (30 giorni per default) dall'accesso con la password.

Il cookie `REMEMBER_ME_COOKIE_NAME` contiene un **selettore** e un **validatore** casuali (`selettore:validatore`, in esadecimale):

- nel database si salva solo l'hash del validatore (`REMEMBER_ME_HASH_ALGORITHM`, default `sha256`), confrontato in tempo costante con `hash_equals()`: chi legge la tabella non può costruire un cookie valido. Basta un hash veloce perché il validatore è casuale (`REMEMBER_ME_VALIDATOR_BYTES`, default 32 byte) e non una password;
- il selettore serve a cercare il token senza confrontare gli hash di tutti i token;
- **ogni uso riuscito sostituisce il token** con uno nuovo, con selettore e validatore nuovi: un cookie copiato vale al più fino al successivo uso da parte dell'utente, poi il suo selettore non esiste più e il cookie viene rifiutato;
- **la scadenza è assoluta**: il token nuovo eredita la scadenza di quello che sostituisce, quindi l'accesso persistente dura al più `REMEMBER_ME_LIFETIME` dall'accesso con la password. Una scadenza che si rinnovasse a ogni uso renderebbe eterno un cookie sottratto da un dispositivo che l'utente non usa più, perché chi lo ha sottratto lo farebbe ruotare;
- il token viene cancellato prima di emettere quello nuovo, e se la cancellazione non riesce il ripristino non avviene: il token usato non resta mai valido accanto al nuovo;
- `remember()` revoca il token del cookie già presente sul dispositivo (un nuovo accesso con "ricordami"), che il cookie nuovo sostituisce; `forget()` e `remember()` revocano il token presentato solo se il validatore è corretto, così chi conosce soltanto un selettore non può farlo revocare;
- il cookie deve avere esattamente il formato atteso (selettore e validatore esadecimali della lunghezza configurata), altrimenti viene cancellato senza interrogare il database;
- un validatore sbagliato per un selettore esistente indica che qualcuno conosce il selettore (per esempio da una copia del database) e prova a indovinare il validatore: vengono **revocati tutti i token** dell'utente;
- un selettore sconosciuto (token già sostituito, scaduto o revocato) non cancella il cookie: con più richieste parallele, la risposta che lo cancella potrebbe arrivare dopo quella che ha inviato il token nuovo.

Il cookie è sempre `HttpOnly`, `Secure` quando la richiesta è in HTTPS (come il cookie di sessione, quindi coerente con `HTTPS_IS_FORCED`), con path, dominio e `SameSite` del cookie di sessione. Lo scrive la classe `Cookie` (`Core/HelperClasses/`), da iniettare come `Session` per verificare il codice senza inviare intestazioni.

Come `Authentication`, la classe **valida soltanto**: la sessione la imposta l'applicazione. Si inietta come parametro di un'action (come `Authentication`) o si crea con `new RememberMeAuthentication($request)`.

Da tenere presente:

- con l'**autenticazione a due fattori**, `remember()` va chiamato dopo la verifica del secondo fattore (`checkMultiFactor()`), non dopo la sola password: il ripristino dal cookie non chiede di nuovo il secondo fattore;
- **dietro un reverse proxy** che termina HTTPS (per esempio `tailscale serve` o un bilanciatore) la richiesta arriva in HTTP: senza `HTTPS_IS_FORCED` il cookie non riceve l'attributo `Secure`;
- due richieste **parallele** con lo stesso cookie e senza sessione possono leggere il token prima che una delle due lo cancelli: entrambe ripristinano l'accesso, e uno dei due token nuovi resta senza cookie fino alla scadenza. Non è un'escalation (vale per lo stesso utente e la stessa scadenza), ma significa che un cookie sottratto e usato nello stesso istante dell'utente non viene rifiutato;
- il ripristino non chiede la password: chi ha accesso al browser dell'utente entra fino alla scadenza o al logout. L'applicazione dovrebbe sconsigliare la casella sui computer condivisi e richiedere la password per le operazioni delicate.

#### Entità e model del token

```php
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\RememberMeInterface;

class RememberMe extends BaseEntity implements RememberMeInterface
{
    protected int $id;
    protected User $user;
    protected string $selector;
    protected string $tokenHash;
    protected SismaDateTime $expirationDate;

    public function getAuthenticableInterface(): AuthenticableInterface
    {
        return $this->user;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getExpirationDate(): \DateTimeInterface
    {
        return $this->expirationDate;
    }

    protected function setEncryptedProperties(): void {}

    protected function setPropertyDefaultValue(): void {}
}
```

A differenza delle altre interfacce delle entità di sicurezza, `RememberMeInterface` dichiara i metodi di lettura: il collegamento all'utente ha il nome scelto dall'applicazione (`user`, `utente`, …), che il framework non può conoscere. Per lo stesso motivo il token lo crea il model, mentre lo salva e lo cancella il framework:

```php
use SismaFramework\Orm\CustomTypes\SismaCollection;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Security\Interfaces\Entities\AuthenticableInterface;
use SismaFramework\Security\Interfaces\Entities\RememberMeInterface;
use SismaFramework\Security\Interfaces\Models\RememberMeModelInterface;

class RememberMeModel extends DependentModel implements RememberMeModelInterface
{
    // getEntityName() e appendSearchCondition() come negli altri model

    public function getRememberMeInterfaceBySelector(string $selector): ?RememberMeInterface
    {
        foreach ($this->getBySelector($selector) as $rememberMe) {
            // solo se l'utente può ancora accedere
            return $rememberMe->user->active ? $rememberMe : null;
        }
        return null;
    }

    public function createRememberMeInterface(AuthenticableInterface $authenticableInterface, string $selector, string $tokenHash, SismaDateTime $expirationDate): RememberMeInterface
    {
        $rememberMe = new RememberMe($this->dataMapper);
        $rememberMe->user = $authenticableInterface;
        $rememberMe->selector = $selector;
        $rememberMe->tokenHash = $tokenHash;
        $rememberMe->expirationDate = $expirationDate;
        return $rememberMe;
    }

    public function getRememberMeInterfaceCollectionByAuthenticableInterface(AuthenticableInterface $authenticableInterface): SismaCollection
    {
        return $this->getByUser($authenticableInterface);
    }
}
```

La colonna del selettore va resa univoca (`UNIQUE KEY`), e la chiave esterna verso l'utente può cancellare i token con l'utente (`ON DELETE CASCADE`).

#### Esempio: login, ripristino e logout

```php
public function login(Request $request, Authentication $auth, RememberMeAuthentication $rememberMe): Response
{
    if ($auth->isSubmitted()) {
        $auth->setAuthenticableModelInterface(new UserModel($this->dataMapper));
        $auth->setPasswordModelInterface(new PasswordModel($this->dataMapper));
        if ($auth->checkAuthenticable()) {
            $user = $auth->getAuthenticableInterface();
            Session::setItem('userId', $user->id);
            if ($rememberMe->isRememberMeRequested()) {   // casella del campo AUTHENTICATION_REMEMBER_ME_FIELD
                $rememberMe->setRememberMeModelInterface(new RememberMeModel($this->dataMapper));
                $rememberMe->remember($user, $this->dataMapper);
            }
            return $this->router->redirect('dashboard/index');
        }
    }
    // ...
}

// dove l'applicazione verifica l'accesso (per esempio nel controller base delle aree riservate)
if (Session::hasItem('userId') === false) {
    $rememberMe = new RememberMeAuthentication($request);
    $rememberMe->setRememberMeModelInterface(new RememberMeModel($this->dataMapper));
    if ($rememberMe->checkRememberMe($this->dataMapper)) {
        Session::setItem('userId', $rememberMe->getAuthenticableInterface()->id);
    } else {
        // reindirizza al login
    }
}

public function logout(RememberMeAuthentication $rememberMe): Response
{
    $rememberMe->setRememberMeModelInterface(new RememberMeModel($this->dataMapper));
    $rememberMe->forget($this->dataMapper);
    Session::end();
    return $this->router->redirect('security/login');
}
```

Al cambio della password o alla disattivazione dell'utente si chiama `forgetAll($user, $dataMapper)`, che revoca i token di tutti i dispositivi. Non cancella il cookie della richiesta, che può essere di un altro utente (l'amministratore che cambia la password di un collaboratore): un cookie revocato resta senza effetto. Per lasciare riconosciuto il dispositivo dell'utente che ha cambiato la propria password si chiama poi di nuovo `remember()`. I token scaduti restano nella tabella finché non vengono presentati: l'applicazione può cancellarli periodicamente in base alla data di scadenza.

### Blocco della Sessione (`SessionLock`)

`SessionLock` (v12.20.0+) blocca la sessione dopo un periodo di inattività o a richiesta dell'utente (il "blocca schermo" dell'applicazione): la sessione resta aperta, ma finché l'utente non inserisce di nuovo la propria password l'applicazione rifiuta ogni richiesta che non sia lo sblocco.

Lo stato vive solo nella sessione sul server, nelle chiavi `SESSION_LOCK_KEY` (istante del blocco), `SESSION_LOCK_LAST_ACTIVITY_KEY` (ultima attività) e `SESSION_LOCK_FAILED_ATTEMPTS_KEY` (password sbagliate): il client non può falsificarlo. Un'eventuale patina grafica nel browser è solo la parte visibile; il blocco vero è il rifiuto delle richieste sul server.

| Metodo | Effetto |
|---|---|
| `registerActivity()` | registra l'attività dell'utente; non ha effetto sulla sessione bloccata |
| `lock()` | blocca la sessione (se è già bloccata conserva l'istante del primo blocco) |
| `lockIfIdleFor(int $idleSecondsBeforeLock)` | blocca la sessione se dall'ultimo `registerActivity()` sono passati più di `$idleSecondsBeforeLock` secondi; con zero non fa nulla |
| `isLocked()` | `true` se la sessione è bloccata; non ha effetti |
| `getSecondsSinceLock()` | secondi trascorsi dal blocco, `null` se non è bloccata |
| `unlock(AuthenticableInterface $user)` | verifica il token CSRF e la password (campi `CSRF_TOKEN_KEY` e `AUTHENTICATION_PASSWORD_FIELD`) e restituisce un `SessionUnlockResult` |
| `getRemainingAttempts()` | tentativi di sblocco rimasti |

`unlock()` restituisce:
- `SessionUnlockResult::unlocked` — sessione sbloccata, tentativi azzerati, attività registrata;
- `invalidCsrfToken` — il tentativo non viene contato;
- `wrongPassword` — password sbagliata, tentativo contato;
- `attemptsExhausted` — raggiunti `SESSION_LOCK_MAXIMUM_ATTEMPTS` errori (5 per default): **l'applicazione deve chiudere la sessione**, perché da qui in poi neanche la password giusta sblocca. Senza un limite chi trova il computer bloccato potrebbe provare password all'infinito.

La password si verifica con il `PasswordModelInterface` dell'applicazione, impostato con `setPasswordModelInterface()`, e con la stessa logica di `Authentication::checkPassword()`. Come `Authentication`, `SessionLock` si inietta come parametro di un'action o si crea con `new SessionLock($request)`. A differenza delle classi di autenticazione non riceve un'istanza di `Session`: lavora sulla sessione già avviata dal front controller con i metodi statici di `Session`, perché viene creata a ogni richiesta autenticata e non deve avviarne una (per esempio nei test).

#### Esempio: controllo a ogni richiesta e sblocco

```php
$sessionLock = new SessionLock($request);
$sessionLock->lockIfIdleFor($user->idleLockMinutes * 60);
if ($sessionLock->isLocked()) {
    throw new SessionLockedException();
}
$sessionLock->registerActivity();

public function unlock(Request $request, SessionLock $sessionLock, RememberMeAuthentication $rememberMe): Response
{
    $sessionLock->setPasswordModelInterface(new PasswordModel($this->dataMapper));
    switch ($sessionLock->unlock($this->user)) {
        case SessionUnlockResult::unlocked:
            return $this->router->redirect('dashboard/index');
        case SessionUnlockResult::attemptsExhausted:
            $rememberMe->setRememberMeModelInterface(new RememberMeModel($this->dataMapper));
            $rememberMe->forget($this->dataMapper);
            Session::end();
            return $this->router->redirect('security/login');
        default:
            // di nuovo il form di sblocco, con getRemainingAttempts()
    }
}
```

Da tenere presente:

- **Accesso persistente**: con `RememberMeAuthentication`, un accesso ricostruito dal cookie va bloccato subito con `lock()` se l'utente ha il blocco attivo. Il cookie si usa solo quando la sessione non c'è più, cioè dopo un'inattività più lunga della sessione o un riavvio del server: senza `lock()` chi trova il computer bloccato aspetterebbe la scadenza della sessione e ricaricherebbe la pagina per entrare già sbloccato. Lo stesso vale se il blocco è scattato solo nel browser e il server non l'ha saputo;
- **attività senza richieste**: chi compila un modulo lungo non fa richieste al server, che lo crederebbe inattivo. L'interfaccia deve segnalare l'attività reale con una richiesta leggera che chiama `registerActivity()`, senza farlo per i timer o le chiamate automatiche, altrimenti la sessione non si bloccherebbe mai;
- **durata della sessione**: la sessione bloccata scade comunque dopo `SESSION_LIFETIME` senza richieste. Per tenerla aperta l'interfaccia può fare richieste periodiche anche da bloccata, con un tetto sulla durata del blocco letto da `getSecondsSinceLock()`, oltre il quale chiudere la sessione;
- **contenuto già caricato**: una patina sopra la pagina non toglie i dati dalla memoria del browser, leggibili dagli strumenti di sviluppo. Il blocco impedisce di navigare, salvare e scaricare, non di leggere ciò che era già sullo schermo; per toglierlo bisogna sostituire la pagina, perdendo i dati non salvati.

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

// Genera un token esadecimale di 32 caratteri (SIMPLE_RANDOM_TOKEN_BYTES = 16 byte per default)
$token = Encryptor::getSimpleRandomToken();
// Esempio output: "a1b2c3d4e5f60718293a4b5c6d7e8f90"

// Uso tipico per il token CSRF verificato da Authentication::checkCsrfToken()
Session::setItem('csrfToken', Encryptor::getSimpleRandomToken());
```

La lunghezza in byte si cambia con `SIMPLE_RANDOM_TOKEN_BYTES`; il token esadecimale è lungo il doppio.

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

**Configurazione algoritmo in `Config/configFramework.php`:**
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

**Configurazione workload in `Config/configFramework.php`:**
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

**Configurazione crittografia in `Config/configFramework.php`:**
```php
const ENCRYPTION_ALGORITHM = 'AES-256-CBC';
const INITIALIZATION_VECTOR_BYTES = 16;
```

La passphrase si imposta con la variabile d'ambiente `ENCRYPTION_PASSPHRASE`, letta dalla riga già presente nel file: `define(__NAMESPACE__ . '\ENCRYPTION_PASSPHRASE', getenv('ENCRYPTION_PASSPHRASE') ?: "");`.

#### Crittografia Asimmetrica e Certificati

Per casi d'uso che richiedono chiavi pubbliche/private reali — firma digitale di documenti, identità verificabili, catene di certificati, dati leggibili solo da un destinatario specifico — `Encryptor` fornisce un'API basata su OpenSSL completa: generazione di chiavi e certificati, verifica della catena di fiducia, firma/verifica di dati e cifratura a busta.

Tutte le operazioni funzionano senza alcuna configurazione: se `OPENSSL_CONFIG_PATH` non è valorizzata, `Encryptor` usa la configurazione OpenSSL minimale `Config/openssl.cnf` inclusa nel modulo — non serve un `openssl.cnf` di sistema risolvibile, nemmeno su ambienti (tipicamente Windows) che ne sono privi.

**Generare una coppia di chiavi:**

```php
$keyPair = Encryptor::generateAsymmetricKeyPair();
// ['privateKey' => '-----BEGIN PRIVATE KEY-----...', 'publicKey' => '-----BEGIN PUBLIC KEY-----...']
```

**Certificato self-signed** (il soggetto è al contempo titolare e garante — es. un fondatore/root of trust iniziale). Il secondo parametro booleano (default `true`) controlla l'estensione X.509v3 `basicConstraints`: `true` produce un certificato abilitato a firmare altri certificati, `false` un certificato foglia non abilitato a farlo:

```php
$certificate = Encryptor::generateSelfSignedCertificate(
    $keyPair['privateKey'],
    ['CN' => 'Mario Rossi', 'O' => 'La Mia Organizzazione']
    // true di default: root of trust abilitata a firmare altri certificati
);
```

**Certificato emesso da una CA** (il soggetto genera la propria chiave e una CSR; la CA firma la CSR con il proprio certificato/chiave, producendo un certificato con `issuer` diverso dal `subject`). Anche qui un parametro booleano (default `false`) decide se il certificato emesso è a sua volta una CA intermedia o un certificato foglia:

```php
// Lato CA: una CA self-signed già esistente
$caKeyPair = Encryptor::generateAsymmetricKeyPair();
$caCertificate = Encryptor::generateSelfSignedCertificate($caKeyPair['privateKey'], ['CN' => 'La Mia CA']);

// Lato soggetto: genera la propria chiave e la CSR
$subjectKeyPair = Encryptor::generateAsymmetricKeyPair();
$csr = Encryptor::generateCertificateSigningRequest($subjectKeyPair['privateKey'], ['CN' => 'Mario Rossi']);

// Lato CA: firma la CSR, emette il certificato del soggetto (foglia, non CA)
$subjectCertificate = Encryptor::signCertificateSigningRequest($csr, $caCertificate, $caKeyPair['privateKey']);
```

**Verificare la catena di fiducia** ("questo certificato è stato davvero emesso da questa CA?" — diverso dal verificare la firma su un documento):

```php
$isTrusted = Encryptor::verifyCertificateSignedByIssuer($subjectCertificate, $caCertificate); // true
$isTrusted = Encryptor::verifyCertificateSignedByIssuer($subjectCertificate, $unrelatedCertificate); // false
```

**Firma e verifica di dati:**

```php
$signature = Encryptor::signData('testo del documento', $subjectKeyPair['privateKey']);

// La verifica accetta sia un certificato che una chiave pubblica
$isValid = Encryptor::verifySignature('testo del documento', $signature, $subjectCertificate); // true
$isValid = Encryptor::verifySignature('testo manomesso', $signature, $subjectCertificate); // false
```

**Cifratura a busta (envelope encryption)** — a differenza della cifratura RSA diretta, non ha limiti di dimensione sul dato cifrato: la chiave pubblica cifra una chiave simmetrica generata al volo, che a sua volta cifra i dati (stesso algoritmo di `ENCRYPTION_ALGORITHM`):

```php
$envelope = Encryptor::encryptWithPublicKey('dati riservati per il destinatario', $subjectCertificate);
// ['data' => ..., 'envelopeKey' => ..., 'initializationVector' => ...] — tutti in base64

$decrypted = Encryptor::decryptWithPrivateKey($envelope, $subjectKeyPair['privateKey']);
// 'dati riservati per il destinatario'

// Con la chiave privata sbagliata: false, non un'eccezione (stesso contratto di decryptString())
$failed = Encryptor::decryptWithPrivateKey($envelope, $altraChiavePrivata); // false
```

**Configurazione in `Config/configFramework.php`:**
```php
const ASYMMETRIC_KEY_TYPE = OPENSSL_KEYTYPE_RSA;
const ASYMMETRIC_KEY_BITS = 2048;
const ASYMMETRIC_DIGEST_ALGORITHM = 'sha256';
const CERTIFICATE_VALIDITY_DAYS = 3650;

// Opzionale: necessaria solo per esigenze avanzate (es. un provider/engine OpenSSL
// specifico). Se il file indicato non contiene le sezioni [v3_ca]/[v3_leaf] usate da
// generateSelfSignedCertificate()/signCertificateSigningRequest(), l'estensione
// basicConstraints non verrà applicata ai certificati generati.
define(__NAMESPACE__ . '\OPENSSL_CONFIG_PATH', getenv('OPENSSL_CONFIG_PATH') ?: '');
```

> **Nota per progetti già installati**: `Config/configFramework.php` viene copiato da `Config/config.php` una sola volta, in fase di installazione, e non si aggiorna con gli upgrade del framework. Dalla 12.9.0 non serve aggiungere le costanti mancanti: se una costante non è dichiarata nel progetto, `Config` usa il valore di default del `config.php` del modulo. Aggiungile al tuo `configFramework.php` solo per cambiarne il valore. Fino alla 12.8.x una costante mancante sollevava `Error: Undefined constant`.

#### Cifratura con Password (v12.8.0+)

`encryptString()` cifra con la passphrase dell'applicazione: chi controlla il server può decifrare tutto. Quando un dato deve restare inaccessibile senza un segreto che conosce solo il suo titolare (una chiave privata custodita sul server ma utilizzabile solo con il PIN dell'utente, un documento protetto da password), si usa la cifratura con password:

```php
// Cifratura: la chiave AES viene ricavata dalla password
$envelope = Encryptor::encryptWithPassword($privateKeyPem, $pin);

// Decifratura: false se la password è errata o l'involucro è stato alterato
$privateKeyPem = Encryptor::decryptWithPassword($envelope, $pin);
if ($privateKeyPem === false) {
    // PIN errato
}
```

- **Algoritmi**: per default la chiave è ricavata dalla password con PBKDF2-HMAC-SHA256 (600.000 iterazioni, minimo 100.000) e un sale casuale di 16 byte; i dati sono cifrati con AES-256-GCM, che ne garantisce anche l'integrità. Hash, cifrario (purché autenticato) e lunghezze sono configurabili.
- **Involucro autodescrittivo**: il risultato è una stringa `sisma-pw2$<cifrario>$pbkdf2-<hash>$<iterazioni>$<sale>$<iv>$<tag>$<dati>` (campi binari in base64) che contiene tutto il necessario per decifrare, password esclusa: non serve conservare a parte sale o IV, e cambiare la configurazione non rende indecifrabili gli involucri esistenti. L'intestazione (versione, cifrario, hash, iterazioni, sale) è autenticata insieme ai dati, quindi un involucro con i parametri alterati non si decifra. Gli involucri `sisma-pw1` della 12.8.x non sono più supportati.
- **Configurazione**: il costo di default e l'intervallo ammesso delle iterazioni sono letti da `PASSWORD_KEY_DERIVATION_DEFAULT_ITERATIONS`, `PASSWORD_KEY_DERIVATION_MINIMUM_ITERATIONS` e `PASSWORD_KEY_DERIVATION_MAXIMUM_ITERATIONS`; il terzo argomento di `encryptWithPassword()` permette di scegliere un costo diverso per il singolo involucro. Le iterazioni effettive sono scritte nell'involucro, quindi alzare il default non rende indecifrabili gli involucri già creati.
- **Errori**: `encryptWithPassword()` solleva `InvalidArgumentException` per una password vuota o un numero di iterazioni fuori dall'intervallo ammesso; `decryptWithPassword()` non solleva eccezioni e restituisce `false`, come `decryptString()`.

La robustezza dipende dalla password: un PIN numerico corto resiste a un attacco offline solo per il costo della derivazione. Per i segreti più delicati, limitare anche i tentativi lato applicativo e preferire password lunghe.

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

`RememberMeInterface` (il token dell'accesso persistente, v12.19.0+) dichiara invece i metodi `getAuthenticableInterface()`, `getTokenHash()` e `getExpirationDate()`: vedi [Accesso persistente](#accesso-persistente-remembermeauthentication).

#### Interfacce dei Model

| Interfaccia | Metodo da implementare |
|---|---|
| `AuthenticableModelInterface` | `getValidAuthenticableInterfaceByIdentifier(string $identifier): ?AuthenticableInterface` |
| `PasswordModelInterface` | `getPasswordByAuthenticableInterface(AuthenticableInterface $authenticableIntherface): ?PasswordInterface` |
| `MultiFactorModelInterface` | `getLastActiveMultiFactorByAuthenticableInterface(AuthenticableInterface $userInterface): ?MultiFactorInterface` |
| `MultiFactorRecoveryModelInterface` | `getMultiFactorRecoveryInterfaceCollectionByMultiFactorInterface(MultiFactorInterface $multiFactorInterface): SismaCollection` |
| `RememberMeModelInterface` | `getRememberMeInterfaceBySelector(string $selector): ?RememberMeInterface`, `createRememberMeInterface(AuthenticableInterface $authenticableInterface, string $selector, string $tokenHash, SismaDateTime $expirationDate): RememberMeInterface`, `getRememberMeInterfaceCollectionByAuthenticableInterface(AuthenticableInterface $authenticableInterface): SismaCollection` |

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

In `Config/configFramework.php` per ambiente di produzione:

```php
// Hash e Encryption
const BLOWFISH_HASH_WORKLOAD = 12;
const ENCRYPTION_ALGORITHM = 'AES-256-CBC';
const SIMPLE_HASH_ALGORITHM = 'sha256';
```

### Cookie di Sessione

`Session::start()` imposta i parametri del cookie di sessione via `session_set_cookie_params()`, leggendoli dalla configurazione (v12.9.0+):

```php
[
    "lifetime"  => $config->sessionLifetime,        // SESSION_LIFETIME, default 3600
    "path"      => $config->sessionCookiePath,      // SESSION_COOKIE_PATH, default "/"
    "domain"    => $config->sessionCookieDomain,    // SESSION_COOKIE_DOMAIN, default ""
    "secure"    => Communication::getCommunicationProtocol($request) === CommunicationProtocol::https,
    "httponly"  => $config->sessionCookieHttpOnly,  // SESSION_COOKIE_HTTP_ONLY, default true
    "samesite"  => $config->sessionCookieSameSite,  // SESSION_COOKIE_SAME_SITE, default "Lax"
]
```

Per default `domain` è vuoto (v12.8.2+): il cookie resta legato all'host esatto che l'ha emesso, porta compresa, e non viene inviato ai sottodomini. Per condividere la sessione tra sottodomini si imposta `SESSION_COOKIE_DOMAIN` sul dominio comune (per esempio `example.com`, senza porta: un attributo `Domain` con la porta non è valido e il browser scarta il cookie). Fino alla 12.8.1 valeva `HTTP_HOST`, che su una porta non standard (`localhost:8080`) contiene anche la porta: i browser scartavano il cookie e il login non funzionava.

`secure` viene determinato automaticamente in base al protocollo della richiesta corrente (coerente con `HTTPS_IS_FORCED`, non un flag separato). Disattivare `httponly` rende il cookie leggibile da JavaScript, quindi esposto al furto tramite XSS; con `samesite` a `Strict` il cookie non viene inviato quando l'utente arriva da un link esterno, e con `None` serve HTTPS (i browser scartano un cookie `SameSite=None` senza `Secure`).

### Rotazione dell'ID di Sessione

`Session::start()`, chiamato dal front controller a ogni richiesta, sostituisce l'ID di sessione con uno nuovo che ne eredita i dati: un ID sottratto smette presto di essere utilizzabile. La vecchia sessione non viene cancellata subito ma marcata con l'istante della rotazione e con il nuovo ID (v12.8.2+):

- una richiesta che si presenta con un ID già ruotato **entro `SESSION_ROTATION_GRACE_SECONDS` (30 secondi per default)** viene agganciata alla sessione corrente, seguendo anche più rotazioni consecutive, e non ruota di nuovo. È il caso normale delle richieste concorrenti dello stesso browser: fogli di stile, script e chiamate `fetch` di una pagina partono tutte con lo stesso cookie, e quando passano dal front controller la prima che arriva ruota l'ID;
- oltre il periodo di grazia la vecchia sessione è considerata scaduta e la richiesta riceve una sessione vuota.

Fino alla 12.8.1 la rotazione cancellava subito la vecchia sessione (`session_regenerate_id(true)`): ogni richiesta concorrente partita con il cookie precedente riceveva una sessione vuota, e l'utente risultava disconnesso già al caricamento di una pagina con un foglio di stile e uno script serviti dal front controller.

Il token anti-dirottamento (impronta di `User-Agent` e indirizzo IP, calcolata con `SESSION_TOKEN_HASH_ALGORITHM` e registrata nella chiave `SESSION_TOKEN_KEY`) viene registrato alla creazione della sessione e non più a ogni richiesta: `Session::isValidSession($request)` restituisce `false` se la richiesta corrente proviene da un client diverso da quello che ha aperto la sessione. Il framework non chiama `isValidSession()`: la verifica spetta all'applicazione. Dietro un reverse proxy, o con utenti che cambiano rete durante la navigazione, l'indirizzo IP non identifica il client e va escluso dall'impronta impostando `SESSION_TOKEN_INCLUDES_REMOTE_ADDRESS` a `false` (v12.13.0+): il token resta legato al solo `User-Agent`.

### Protezione CSRF

Il nome del token è `CSRF_TOKEN_KEY` (default `csrfToken`, configurabile dalla v12.9.0) ed è usato sia come chiave di sessione sia come nome del campo del form; il framework non applica alcuna scadenza al token. `Authentication::checkCsrfToken()` (richiamato internamente da `checkAuthenticable()`) **verifica soltanto** che il valore in sessione corrisponda al campo omonimo inviato dal form, con un confronto a tempo costante (`hash_equals()`, dalla v12.9.0) — non lo genera. Genera e salva il token nella action che mostra il form, prima di renderizzarlo. Gli esempi usano il nome di default; se cambi `CSRF_TOKEN_KEY`, usa lo stesso nome in sessione e nel form:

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