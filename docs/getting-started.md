# Guida Introduttiva: Creare un Mini-Blog

Questa guida ti accompagnerà nella creazione di una semplice applicazione di blog da zero utilizzando SismaFramework. Imparerai a:

* Configurare un nuovo progetto.
* Creare un modulo personalizzato.
* Definire entità e relazioni con l'ORM.
* Creare le tabelle del database a partire dalle entità.
* Popolare il database con dati di prova (fixtures).
* Creare controller, viste e testi localizzati per mostrare i contenuti.

Alla fine di questa guida, avrai una pagina che elenca tutti gli articoli del blog e una pagina per visualizzare ogni singolo articolo.

## 1. Prerequisiti

Prima di iniziare, completa l'[installazione automatica](installation.md#metodo-1-installazione-automatica-cli) di un progetto, configurando il database relazionale. Il progetto si trova nella cartella `mini-blog` e si chiama `Blog`, che è anche il nome del modulo applicativo creato dall'installazione:

```bash
mkdir mini-blog
cd mini-blog
git init
git submodule add https://github.com/valentinodelapa/SismaFramework.git
php SismaFramework/Console/sisma install Blog
composer install
```

## 2. Il Modulo `Blog`

SismaFramework è modulare. Il comando di installazione ha creato il modulo `Blog`, che conterrà tutta la logica della nostra applicazione, e lo ha registrato nell'array `MODULE_FOLDERS` di `Config/configFramework.php`:

```php
// in Config/configFramework.php
const MODULE_FOLDERS = ["Blog"];
```

Il modulo contiene già le cartelle che useremo e alcuni file:

```
Blog/
└── Application/
    ├── Controllers/
    │   └── HomeController.php   # home page e pagine di errore
    ├── Entities/
    ├── Fixtures/
    ├── Locales/
    │   └── it_IT.json           # testi localizzati delle viste
    ├── Models/
    └── Views/
        └── home/
```

Crea la cartella `Blog/Application/Views/post/`, che conterrà le viste degli articoli.

📝 **Nota**: Il modulo `'SismaFramework'` non va aggiunto a `MODULE_FOLDERS`: le classi del framework sono caricate comunque, e l'applicazione di esempio che contiene (cartella `Sample/`) è il sito del framework, non un modulo da usare nel progetto.

## 3. Creare le Entità

Le entità rappresentano i dati della nostra applicazione. Creeremo due entità: `User` e `Post`.

**`Blog/Application/Entities/User.php`**

```php
<?php
namespace Blog\Application\Entities;

use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;

class User extends ReferencedEntity
{
    protected int $id;
    protected string $username;
    protected string $email;
}
```

**`Blog/Application/Entities/Post.php`**

```php
<?php
namespace Blog\Application\Entities;

use SismaFramework\Orm\Attributes\Column;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;
use SismaFramework\Orm\Enumerations\ColumnType;

class Post extends BaseEntity
{
    protected int $id;
    #[Column(length: 150)]
    protected string $title;
    #[Column(type: ColumnType::text)]
    protected string $content;
    protected SismaDateTime $publicationDate;
    protected User $author; // Relazione con l'entità User
}
```

L'attributo `#[Column]` indica le informazioni che il tipo PHP non esprime: la lunghezza massima del titolo e il tipo `TEXT` per il contenuto, che può superare la lunghezza di default delle stringhe.

## 4. Creare i Modelli

I modelli ci aiuteranno a interagire con il database per recuperare le entità.

**`Blog/Application/Models/UserModel.php`**

```php
<?php
namespace Blog\Application\Models;

use SismaFramework\Orm\BaseClasses\BaseModel;
use SismaFramework\Orm\HelperClasses\Query;
use Blog\Application\Entities\User;

class UserModel extends BaseModel
{
    protected function getEntityName(): string
    {
        return User::class;
    }
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void {}
}
```

**`Blog/Application/Models/PostModel.php`**

```php
<?php
namespace Blog\Application\Models;

use SismaFramework\Orm\ExtendedClasses\DependentModel;
use SismaFramework\Orm\HelperClasses\Query;
use Blog\Application\Entities\Post;

class PostModel extends DependentModel
{
    protected function getEntityName(): string
    {
        return Post::class;
    }
    protected function appendSearchCondition(Query &$query, string $searchKey, array &$bindValues, array &$bindTypes): void {}
}
```

## 5. Creare lo Schema del Database

Le tabelle si creano a partire dalle entità con il comando `orm-schema`. Con `--dry-run` il comando mostra le istruzioni SQL senza eseguirle:

```bash
php SismaFramework/Console/sisma orm-schema --dry-run
php SismaFramework/Console/sisma orm-schema
```

Il comando crea le tabelle `user` e `post`, con la colonna `author_id` e la chiave esterna verso `user`. Se in seguito modifichi le entità, ad esempio aggiungendo una proprietà, `orm-schema --sync` allinea le tabelle esistenti senza perdere dati (vedi [Generazione dello Schema del Database](orm-schema.md)).

## 6. Popolare il Database con le Fixtures

Creiamo delle fixture per inserire un utente e un articolo di prova. Ogni fixture crea e salva una sola entità, e il sistema gestisce automaticamente l'ordine di creazione.

#### Fixture per l'Utente

**`Blog/Application/Fixtures/UserFixture.php`**

```php
<?php
namespace Blog\Application\Fixtures;

use SismaFramework\Core\BaseClasses\BaseFixture;
use Blog\Application\Entities\User;

class UserFixture extends BaseFixture
{
    protected function setDependencies(): void {}

    public function setEntity(): void
    {
        $user = new User();
        $user->username = 'Mario Rossi';
        $user->email = 'mario.rossi@example.com';
        $this->addEntity($user);
    }
}
```

#### Fixture per gli Articoli

**`Blog/Application/Fixtures/PostFixture.php`**

```php
<?php
namespace Blog\Application\Fixtures;

use SismaFramework\Core\BaseClasses\BaseFixture;
use Blog\Application\Entities\Post;
use SismaFramework\Orm\CustomTypes\SismaDateTime;

class PostFixture extends BaseFixture
{
    protected function setDependencies(): void
    {
        $this->addDependency(UserFixture::class);
    }

    public function setEntity(): void
    {
        $user = $this->getEntityByFixtureName(UserFixture::class);

        $post = new Post();
        $post->title = 'Il mio articolo di prova';
        $post->content = 'Questo è il contenuto dell\'articolo di test...';
        $post->publicationDate = new SismaDateTime();
        $post->author = $user;
        $this->addEntity($post);
    }
}
```

Le proprietà delle entità sono `protected`, ma si leggono e si scrivono direttamente (`$post->title`): i metodi magici di `BaseEntity` intercettano l'accesso. Per altri articoli si crea una fixture per ciascuno.

Per eseguire le fixtures, utilizza il comando CLI della console:

```bash
php SismaFramework/Console/sisma fixtures
```

Il framework eseguirà prima `UserFixture` e poi `PostFixture`, garantendo che l'utente esista prima di creare i post che lo referenziano.

## 7. Creare il Controller

Il controller gestirà le richieste per visualizzare gli articoli.

**`Blog/Application/Controllers/PostController.php`**

```php
<?php
namespace Blog\Application\Controllers;

use SismaFramework\Core\BaseClasses\BaseController;
use SismaFramework\Core\HttpClasses\Response;
use Blog\Application\Models\PostModel;
use Blog\Application\Entities\Post;

class PostController extends BaseController
{
    // URL: /post/index
    public function index(): Response
    {
        $postModel = new PostModel($this->dataMapper);
        $this->vars['posts'] = $postModel->getEntityCollection();
        $this->vars['pageTitle'] = 'Il Mio Blog';
        return $this->render->generateView('post/index', $this->vars);
    }

    // URL: /post/show/post/1
    public function show(Post $post): Response
    {
        $this->vars['post'] = $post;
        $this->vars['pageTitle'] = $post->title;
        return $this->render->generateView('post/show', $this->vars);
    }
}
```

## 8. Creare i Testi Localizzati

Ogni vista riceve le label della lingua configurata nella costante `LANGUAGE` (`it_IT` per default), lette dal file di localizzazione del modulo: il file deve esistere, altrimenti la generazione della vista fallisce. Le chiavi della sezione `pages` rispecchiano le cartelle di `Views/` (vedi [Internazionalizzazione](internationalization.md)).

Il file creato dall'installazione contiene le label delle viste `home`; aggiungiamo quelle delle viste `post`:

**`Blog/Application/Locales/it_IT.json`**

```json
{
    "pages": {
        "home": {
            "common": {
                "backToHome": "Torna alla home"
            },
            "index": {
                "welcomeMessage": "Il progetto è installato e pronto."
            },
            "error": {
                "errorTitle": "Errore"
            },
            "notify": {
                "notifyTitle": "Notifica"
            }
        },
        "post": {
            "common": {
                "writtenBy": "Scritto da"
            },
            "show": {
                "backToList": "Torna alla lista"
            }
        }
    }
}
```

## 9. Creare le Viste

Infine, creiamo i file HTML per visualizzare i dati. Le label del file di localizzazione sono disponibili come variabili: `$writtenBy` in tutte le viste della cartella `post`, `$backToList` solo nella vista `post/show`.

**`Blog/Application/Views/post/index.php`** (Elenco articoli)

```php
<h1><?= htmlspecialchars($pageTitle) ?></h1>

<?php foreach ($posts as $post): ?>
    <article>
        <h2>
            <a href="/post/show/post/<?= $post->id ?>">
                <?= htmlspecialchars($post->title) ?>
            </a>
        </h2>
        <p><?= $writtenBy ?>: <?= htmlspecialchars($post->author->username) ?></p>
    </article>
<?php endforeach; ?>
```

**`Blog/Application/Views/post/show.php`** (Dettaglio articolo)

```php
<h1><?= htmlspecialchars($post->title) ?></h1>
<p><em><?= $writtenBy ?>: <?= htmlspecialchars($post->author->username) ?></em></p>
<hr>
<div>
    <?= nl2br(htmlspecialchars($post->content)) ?>
</div>
<hr>
<a href="/post/index"><?= $backToList ?></a>
```

## Conclusione

Congratulazioni! Hai appena creato la tua prima applicazione con SismaFramework.

Visita `/post/index` nel tuo browser per vedere la lista degli articoli. Cliccando su un titolo, verrai reindirizzato alla pagina di dettaglio.

Da qui, puoi esplorare funzionalità più avanzate come:

* Creare un form per aggiungere nuovi articoli (Gestione dei Form).
* Implementare un sistema di login per proteggere la creazione degli articoli (Componente di Sicurezza).
* Aggiungere stili CSS (Gestione degli Asset Statici).

Buon divertimento con SismaFramework!

* * *

[Indice](index.md) | Successivo: [Introduzione al Framework](overview.md)
