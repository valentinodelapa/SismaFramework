# Architettura a Moduli

Una delle caratteristiche più potenti di SismaFramework è la sua **architettura modulare**. Invece di costruire un'unica applicazione monolitica, il framework ti incoraggia a suddividere la tua applicazione in **moduli** indipendenti e riutilizzabili. Questo approccio mantiene il codice organizzato, facile da navigare e da manutenere, specialmente in progetti di grandi dimensioni.

## Cos'è un modulo?

Un modulo è un'unità autocontenuta che raggruppa una specifica funzionalità dell'applicazione. Ogni modulo ha la sua struttura di cartelle, con i propri [controller](controllers.md), [modelli](orm.md), [viste](views.md), [form](forms.md), ecc.

Ad esempio, in un'applicazione complessa potresti avere moduli separati per:

* **User**: Gestione degli utenti, profili, autenticazione.
* **Blog**: Gestione di articoli, categorie, commenti.
* **Shop**: Gestione di prodotti, ordini, pagamenti.

## Struttura delle Cartelle di un Modulo

La struttura predefinita per un modulo (es. `MyBlog`) è la seguente. Non tutte le cartelle sono obbligatorie; puoi creare solo quelle che ti servono.

```bash
MyBlog/
└── Application/
    ├── Assets/
    ├── Controllers/
    ├── Entities/
    ├── Enumerations/
    ├── Forms/
    ├── Locales/
    ├── Models/
    ├── Permissions/
    ├── Templates/
    ├── Views/
    └── Voters/
```

| Cartella         | Scopo                                                                       |
|:---------------- |:--------------------------------------------------------------------------- |
| **Assets**       | Contiene file statici come CSS, JavaScript e immagini.                      |
| **Controllers**  | Contiene le classi Controller, che gestiscono le richieste HTTP.            |
| **Entities**     | Contiene le classi Entity, che rappresentano gli oggetti del dominio.       |
| **Enumerations** | Contiene le `Enum` PHP per definire set di valori costanti.                 |
| **Forms**        | Contiene le classi Form per la validazione dei dati.                        |
| **Locales**      | Contiene i file di traduzione per l'internazionalizzazione (i18n).          |
| **Models**       | Contiene le classi Model, che si occupano della persistenza dei dati.       |
| **Permissions**  | Contiene le classi per la gestione delle autorizzazioni.                    |
| **Templates**    | Contiene i template usati per generare output come il corpo di un'email.    |
| **Views**        | Contiene i file di vista (PHP/HTML) per la presentazione.                   |
| **Voters**       | Contiene le classi `Voter`, logica granulare per le decisioni di sicurezza. |

## Registrazione e Autoloading

Per far sì che il framework riconosca il tuo nuovo modulo, devi registrarlo nel file `Config/configFramework.php`.

```php
// in Config/configFramework.php
const MODULE_FOLDERS = [
    'MyBlog',         // Il tuo nuovo modulo
    // il modulo di sistema SismaFramework non va indicato
];
```

L'autoloader del framework userà questo array per trovare e caricare automaticamente le classi da tutti i moduli registrati.

Se il modulo ha un proprio file di configurazione, includilo in `Config/bootstrap.php` del progetto: così le sue costanti sono disponibili sia nelle richieste web sia nei comandi `sisma`. Vedi [Bootstrap del Progetto e Configurazioni dei Moduli](configuration-reference.md#bootstrap-del-progetto-e-configurazioni-dei-moduli).

### Comandi Console dei Moduli

Un modulo espone i propri comandi con le classi di `<Modulo>/Console/Commands/` che estendono `BaseCommand`. Ogni comando dichiara nome, descrizione e argomenti con l'attributo `#[AsCommand]`, letto dal dispatcher senza istanziare la classe: viene istanziato solo il comando eseguito, e `sisma` senza argomenti elenca tutti i comandi trovati con la loro descrizione.

```php
use SismaFramework\Console\Attributes\AsCommand;
use SismaFramework\Console\BaseClasses\BaseCommand;

#[AsCommand('report', 'Generate the report of a module', '<module>')]
class ReportCommand extends BaseCommand
{

    #[\Override]
    protected function help(): string
    {
        return 'Usage: php SismaFramework/Console/sisma report <module>';
    }

    #[\Override]
    protected function execute(): bool
    {
        return true;
    }
}
```

Un comando senza `#[AsCommand]` interrompe la console con una `RuntimeException`.

### Comandi Console e Moduli (`--module`)

Quando più moduli registrano un comando console con lo stesso nome (ad esempio un comando `install` proprio di un modulo), puoi selezionare esplicitamente quale modulo deve gestirlo con l'opzione globale `--module=NomeModulo`:

```bash
php SismaFramework/Console/sisma install --module=MyBlog
```

Senza `--module` il dispatcher esegue il comando del modulo più in alto, come per i controller: segue l'ordine di `MODULE_FOLDERS`, poi i moduli non configurati, poi il framework, se non compare in `MODULE_FOLDERS`. Con `--module` vengono caricati solo i comandi del modulo indicato (`--module=SismaFramework` per i comandi del framework), e se nessuno ha il nome richiesto viene lanciata una `RuntimeException` come per un comando inesistente.

L'elenco mostrato da `sisma` senza argomenti raggruppa i comandi per modulo, nello stesso ordine, e accanto a un comando coperto da quello di un altro modulo indica l'opzione `--module` con cui eseguirlo:

```
Available commands:
MyBlog
  install <projectName> - Install a new project with MyBlog
SismaFramework
  install <projectName> - Install a new project (--module=SismaFramework)
  upgrade <module> --to=VERSION - Upgrade a module to a new framework major version
```

Un comando dichiarato con `#[AsCommand(..., overridable: false)]` non può essere coperto dai comandi dei moduli. Se è un comando del framework, la console lo esegue caricando solo i comandi del framework: è il caso di `upgrade`, che deve funzionare anche quando i comandi di un modulo non si caricano, per esempio perché non ancora convertiti alla nuova major.

#### Discovery dei Moduli Non Configurati

Il dispatcher rileva automaticamente anche i moduli presenti fisicamente sul filesystem (cartelle con struttura `<Modulo>/Console/Commands/`) ma non ancora dichiarati in `MODULE_FOLDERS`. Questo risolve il problema del "bootstrap circolare": un nuovo modulo può così esporre ed eseguire il proprio comando di installazione (es. tramite `--module=NuovoModulo`) ancora prima di essere aggiunto a `MODULE_FOLDERS`, che potrà avvenire come passo finale dell'installazione stessa.

## Interazione tra Moduli

I moduli non sono isolati; possono e devono interagire tra loro.

### Routing

Il Dispatcher non fa distinzione tra moduli quando risolve un URL. Quando riceve una richiesta per `/post/show`, cercherà un `PostController` in tutti i moduli registrati, seguendo l'ordine definito in `MODULE_FOLDERS`. Il primo che trova, viene utilizzato. Questo permette a un modulo di "sovrascrivere" le rotte di un altro semplicemente posizionandolo prima nell'array di configurazione.

### Relazioni tra Entità

L'ORM gestisce senza problemi le relazioni tra entità di moduli diversi. Quando definisci una relazione in un'entità, è sufficiente usare il **namespace completo** della classe dell'entità correlata.

**Esempio:** Un'entità `Post` nel modulo `Blog` che ha una relazione con un'entità `User` nel modulo `User`.

**`Blog/Application/Entities/Post.php`**

```php
namespace Blog\Application\Entities;

use SismaFramework\Orm\BaseClasses\BaseEntity;
use User\Application\Entities\User; // Importa l'entità dall'altro modulo tramite il suo namespace

class Post extends BaseEntity
{
    // ... altre proprietà
    protected User $author; // La relazione funziona perfettamente

    // ...
}
```

---

[Indice](index.md) | Precedente: [Installazione e Configurazione](installation.md) | Successivo: [Riepilogo delle Convenzioni](conventions.md)
