# Data Fixtures

Le Data Fixtures sono classi utilizzate per caricare un set di dati "falsi" o di default nel database. Sono uno strumento essenziale durante lo sviluppo per testare l'applicazione con dati consistenti, popolare un'installazione di default o preparare un ambiente di demo.

## A Cosa Servono?

* **Popolare un database vuoto:** Carica dati essenziali come un utente amministratore, categorie di default, ecc.
* **Creare dati per i test:** Assicura che i test automatici o manuali vengano eseguiti su un set di dati noto e prevedibile.
* **Fornire dati per lo sviluppo:** Permette di lavorare sull'interfaccia utente senza dover inserire manualmente i dati ogni volta.

## Creare una Fixture

Una fixture è una classe PHP che risiede nella cartella `Fixtures` del tuo modulo; i moduli senza questa cartella vengono ignorati. Deve estendere la classe base `SismaFramework\Core\BaseClasses\BaseFixture`.

Il `BaseFixture` astrae la logica di salvataggio e l'ordine di esecuzione attraverso due metodi principali che devi implementare:

* `setDependencies()`: Qui dichiari se la tua fixture dipende da altre. Il framework si assicurerà di eseguire prima le dipendenze.
* `setEntity()`: Qui crei l'istanza della tua entità, imposti le sue proprietà e la registri per il salvataggio con `addEntity()`.

Ogni fixture salva una sola entità: una seconda chiamata ad `addEntity()` sostituisce la prima. Per inserire più entità si crea una fixture per ciascuna.

### Esempio: Creare Utenti e Post

Vediamo come creare una fixture per un `Post` che dipende da una fixture per un `User`.

#### 1. Fixture dell'Utente (la dipendenza)

**`MyBlog/Application/Fixtures/UserFixture.php`**

```php
namespace MyBlog\Application\Fixtures;

use SismaFramework\Core\BaseClasses\BaseFixture;
use MyBlog\Application\Entities\User;

class UserFixture extends BaseFixture
{
    protected function setDependencies(): void
    {
        // Questa fixture non ha dipendenze
    }

    public function setEntity(): void
    {
        $user = new User();
        $user->username = 'Mario Rossi';
        $user->email = 'mario.rossi@example.com';

        // Aggiunge l'entità al gestore delle fixture.
        // Verrà salvata automaticamente.
        $this->addEntity($user);
    }
}
```

#### 2. Fixture del Post (che dipende dall'Utente)

**`MyBlog/Application/Fixtures/PostFixture.php`**

```php
namespace MyBlog\Application\Fixtures;

use SismaFramework\Core\BaseClasses\BaseFixture;
use MyBlog\Application\Entities\Post;

class PostFixture extends BaseFixture
{

    protected function setDependencies(): void
    {
        // Dichiara che questa fixture ha bisogno che UserFixture sia già stata eseguita
        $this->addDependency(UserFixture::class);
    }
  
    public function setEntity(): void
    {
        // Recupera l'entità User creata dalla sua fixture di dipendenza
        $author = $this->getEntityByFixtureName(UserFixture::class);
        $post = new Post();
        $post->title = 'Il mio primo articolo';
        $post->content = 'Contenuto dell\'articolo...';
        $post->author = $author; // Associa l'autore recuperato
        $this->addEntity($post);
    }
} 
```

## Eseguire le Fixtures

Le fixtures si eseguono tramite il comando CLI della console:

```bash
php SismaFramework/Console/sisma fixtures
```

Il framework troverà ed eseguirà automaticamente tutte le fixture presenti nelle cartelle `Fixtures` dei moduli registrati, rispettando l'ordine delle dipendenze dichiarate. `getEntityByFixtureName()` restituisce l'entità salvata dalla fixture indicata, che deve essere dichiarata come dipendenza.

* * *

[Indice](index.md) | Precedente: [Barra di Debug](debug-bar.md) | Successivo: [Gestione Errori e Logging](error-handling-and-logging.md)
