# Guida Introduttiva: Creare un Mini-Blog

Questa guida ti accompagnerà nella creazione di una semplice applicazione di blog da zero utilizzando SismaFramework. Imparerai a:

* Configurare un nuovo progetto.
* Creare un modulo personalizzato.
* Definire entità e relazioni con l'ORM.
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

    protected function setEncryptedProperties(): void {}
    protected function setPropertyDefaultValue(): void {}
}
```

**`Blog/Application/Entities/Post.php`**

```php
<?php
namespace Blog\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\CustomTypes\SismaDateTime;

class Post extends BaseEntity
{
    protected int $id;
    protected string $title;
    protected string $content;
    protected SismaDateTime $publicationDate;
    protected User $author; // Relazione con l'entità User

    protected function setEncryptedProperties(): void {}
    protected function setPropertyDefaultValue(): void {}
}
```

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

SismaFramework non gestisce (ancora) automaticamente le migrazioni del database. Dovrai creare le tabelle manualmente. Esegui queste query SQL sul tuo database:

```sql
CREATE TABLE `user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `post` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `publication_date` datetime NOT NULL,
  `author_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `author_id` (`author_id`),
  CONSTRAINT `post_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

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
