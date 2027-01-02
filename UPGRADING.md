# Guida all'Aggiornamento di SismaFramework

Questa guida fornisce istruzioni dettagliate per aggiornare SismaFramework tra versioni major.

## Indice

- [Da 12.x a 13.x](#da-12x-a-13x)
- [Da 11.x a 12.x](#da-11x-a-12x)
- [Da 10.x a 11.x](#da-10x-a-11x)
- [Da 9.x a 10.x](#da-9x-a-10x)

---

## Da 12.x a 13.x

La versione 13.0.0 introduce un breaking change nella collocazione a modulo di `BaseForm`, `Filter` e `FilterType`, rimuove il supporto alla chiave piatta per la localizzazione dei template in sottocartelle, rimuove il metodo `configure()` dei comandi console, deprecato nella 12.5.0 a favore di `help()`, rende `CustomDateTimeInterface` un'estensione di `CustomTypeInterface`, rimuove il vettore d'inizializzazione condiviso delle proprietà cifrate, deprecato nella 12.11.0 a favore del vettore per proprietà, legge `DEVELOPMENT_ENVIRONMENT` da una variabile d'ambiente, con l'ambiente di produzione come default, rimuove l'estensione `.jsm` dalle risorse statiche, deprecata nella 12.15.0, rimuove il caricamento diretto di `Config/configFramework.php` da parte del comando `sisma`, deprecato nella 12.16.0 a favore di `Config/bootstrap.php`, rimuove dai trait delle enumerazioni gli argomenti `Language`, deprecati nella 12.17.0 a favore di `Localizator`, e, con l'introduzione dell'ODM, rinomina con il prefisso `ORM_` le costanti di configurazione del database relazionale e rinomina `REFERENCE_CACHE_PATH` in `ENTITY_REFERENCE_CACHE_PATH`, accanto alla nuova `DOCUMENT_REFERENCE_CACHE_PATH`. Sostituisce infine tre metodi: `checkCompatibility()` dei comandi console con l'attributo `#[AsCommand]`, `setEncryptedProperties()` delle entità con l'attributo `#[Encrypted]` e `setPropertyDefaultValue()` delle entità con i default nella dichiarazione e l'attributo `#[DefaultValue]`.

### Breaking Changes

#### 1. `BaseForm`, `Filter`, `FilterType` spostate dal modulo `Core` al modulo `Orm`

**Impatto**: Alto
**Componenti interessati**: Tutti i form applicativi che estendono `BaseForm` o referenziano `Filter`/`FilterType`

Le tre classi sono state spostate dal modulo `Core` al modulo `Orm` per allinearne la collocazione al dominio a cui appartengono concettualmente (`BaseForm` dipende da `BaseEntity`, `SismaCollection` e `DataMapper`, tutte classi `Orm`; `Filter`/`FilterType` esistono a supporto della validazione dei form). Nessuna firma pubblica è cambiata: è uno spostamento di namespace, non un cambio di comportamento.

**Prima (12.x)**:
```php
use SismaFramework\Core\BaseClasses\BaseForm;
use SismaFramework\Core\HelperClasses\Filter;
use SismaFramework\Core\Enumerations\FilterType;

class ProductForm extends BaseForm
{
    // ...
}
```

**Dopo (13.x)**:
```php
use SismaFramework\Orm\BaseClasses\BaseForm;
use SismaFramework\Orm\HelperClasses\Filter;
use SismaFramework\Orm\Enumerations\FilterType;

class ProductForm extends BaseForm
{
    // ...
}
```

Lo stesso vale per le classi interne di supporto, se referenziate direttamente:
- `SismaFramework\Core\BaseClasses\BaseForm\EntityResolver` → `SismaFramework\Orm\BaseClasses\BaseForm\EntityResolver`
- `SismaFramework\Core\BaseClasses\BaseForm\FilterManager` → `SismaFramework\Orm\BaseClasses\BaseForm\FilterManager`
- `SismaFramework\Core\BaseClasses\BaseForm\FormValidator` → `SismaFramework\Orm\BaseClasses\BaseForm\FormValidator`

**Azione richiesta**:
- Cercare tutte le occorrenze di `SismaFramework\Core\BaseClasses\BaseForm`, `SismaFramework\Core\HelperClasses\Filter` e `SismaFramework\Core\Enumerations\FilterType` nel codebase del progetto (inclusi gli `use` statement nei form generati da scaffolding)
- Sostituire il segmento di namespace `Core` con `Orm` per le sei classi elencate sopra
- Se si estende direttamente `EntityResolver`, `FilterManager` o `FormValidator`, aggiornare anche i relativi `use` statement

#### 2. Rimossa la chiave piatta nella localizzazione dei template

**Impatto**: Basso
**Componenti interessati**: File di localizzazione (`Locales/*.json`) che definiscono label per template in sottocartelle con una chiave contenente `/`

Dalla 12.4.0 le label dei template seguono la struttura delle sottocartelle di `Templates/`, come già avveniva per le viste. La chiave piatta con il percorso completo del template, deprecata nella 12.4.0, viene ora ignorata: le label definite in quella forma non raggiungono più il template, senza alcun errore.

**Prima (12.x)**:
```json
"templates": {
    "emails/welcome": {
        "subject": "Benvenuto"
    }
}
```

**Dopo (13.x)**:
```json
"templates": {
    "emails": {
        "welcome": {
            "subject": "Benvenuto"
        }
    }
}
```

**Azione richiesta**:
- Cercare, nella sezione `templates` di ogni file di localizzazione, le chiavi contenenti `/`
- Trasformare ciascuna in chiavi annidate, un livello per ogni segmento del percorso
- Le label comuni a più template della stessa cartella possono essere spostate in una chiave `common` di quella cartella

Questa modifica non è gestita da `sisma upgrade`, che trasforma solo il codice PHP.

#### 3. Rimosso `BaseCommand::configure()`, `help()` obbligatorio

**Impatto**: Basso
**Componenti interessati**: Comandi console dei moduli che estendono `BaseCommand`

> **Importante**: questa conversione va completata **prima** di aggiornare alla 13. All'avvio la console carica le classi di tutti i comandi dei moduli: un comando non convertito provoca un fatal error che blocca qualunque comando `sisma`, compreso `sisma upgrade`.

Dalla 12.4.2 `configure()` viene chiamato solo con l'opzione `--help`, e il suo unico compito è stampare il testo d'aiuto del comando. La 12.5.0 lo ha deprecato a favore di `help(): string`, che restituisce il testo invece di stamparlo. Nella 13 `configure()` è rimosso e `help(): string` è astratto: un comando che non lo implementa, o che dichiara ancora `configure()` con `#[\Override]`, non può essere caricato.

**Prima (12.x)**:
```php
#[\Override]
protected function configure(): void
{
    $this->output(<<<OUTPUT
Usage: php SismaFramework/Console/sisma report <module>
OUTPUT);
}
```

**Dopo (13.x)**:
```php
#[\Override]
protected function help(): string
{
    return <<<OUTPUT
Usage: php SismaFramework/Console/sisma report <module>
OUTPUT;
}
```

**Azione richiesta** (sulla 12.5.x, prima dell'aggiornamento):
- In ogni comando che estende `BaseCommand`, rinominare `configure(): void` in `help(): string` e restituire il testo d'aiuto invece di passarlo a `$this->output()`
- Sostituire eventuali chiamate esplicite `$this->configure();` con `$this->output($this->help());`
- Nei comandi che estendono un altro comando, sostituire `parent::configure()` con `parent::help()`, concatenandone il risultato al testo restituito
- Verificare con `sisma <comando> --help` che nessun comando emetta più l'avviso di deprecazione

Questa modifica non è gestita da `sisma upgrade`, che sulla 13 non può avviarsi finché i comandi non sono convertiti.

#### 4. `CustomDateTimeInterface` estende `CustomTypeInterface`

**Impatto**: Basso
**Componenti interessati**: Classi applicative che implementano direttamente `CustomDateTimeInterface`; il codice che usa `SismaDate`, `SismaDateTime` e `SismaTime` non è interessato

La 12.6.0 ha introdotto `CustomTypeInterface`, l'interfaccia dei tipi custom confrontabili tramite `equals()`, lasciandola separata da `CustomDateTimeInterface` per non rompere le implementazioni esistenti. Nella 13 `CustomDateTimeInterface` la estende e non dichiara più un proprio `equals()`: il metodo ereditato è `equals(CustomTypeInterface $other): bool`. Una classe che dichiara ancora `equals(CustomDateTimeInterface $other)` restringe il tipo del parametro e provoca un fatal error al caricamento.

**Prima (12.x)**:
```php
use SismaFramework\Orm\Interfaces\CustomDateTimeInterface;

class FiscalDate extends \DateTimeImmutable implements CustomDateTimeInterface
{
    public function equals(CustomDateTimeInterface $other): bool
    {
        return $this->format('Y-m-d') === $other->format('Y-m-d');
    }
}
```

**Dopo (13.x)**:
```php
use SismaFramework\Orm\Interfaces\CustomDateTimeInterface;
use SismaFramework\Orm\Interfaces\CustomTypeInterface;

class FiscalDate extends \DateTimeImmutable implements CustomDateTimeInterface
{
    public function equals(CustomTypeInterface $other): bool
    {
        return ($other instanceof CustomDateTimeInterface) && ($this->format('Y-m-d') === $other->format('Y-m-d'));
    }
}
```

Il controllo `instanceof` è necessario perché `equals()` può ora ricevere qualunque tipo custom, per esempio un `SismaJson`, che non espone i metodi delle date.

**Azione richiesta**:
- Cercare le classi che implementano `CustomDateTimeInterface`
- Cambiare il tipo del parametro di `equals()` in `CustomTypeInterface` e restituire `false` quando l'argomento non è un `CustomDateTimeInterface`

Sulla 12.x la firma `equals(CustomTypeInterface $other)` provoca a sua volta un fatal error, perché lì `CustomTypeInterface` non è un supertipo di `CustomDateTimeInterface`. Per preparare il codice già sulla 12.6.x, prima dell'aggiornamento, si può dichiarare il parametro con il tipo unione `CustomDateTimeInterface|CustomTypeInterface`, compatibile con entrambe le versioni, e ridurlo a `CustomTypeInterface` dopo il passaggio alla 13. Questa modifica non è gestita da `sisma upgrade`.

#### 5. Rimosso il vettore d'inizializzazione condiviso delle proprietà cifrate

**Impatto**: Alto, per le applicazioni che cifrano proprietà delle entità
**Componenti interessati**: Entità che dichiarano proprietà cifrate con `addEncryptedProperty()` e la proprietà `initializationVector`; dati già cifrati nel database

> **Importante**: la migrazione dei dati va completata **prima** di aggiornare alla 13, sulla 12.11.x. La 13 non legge più la colonna `initialization_vector`: un valore cifrato che non ha il proprio vettore viene restituito così com'è, cioè come testo cifrato, senza errori.

La 12.11.0 ha introdotto il vettore d'inizializzazione per proprietà: ogni proprietà cifrata ha una propria colonna con il vettore, rigenerato a ogni salvataggio, invece di condividere con le altre proprietà cifrate della riga la colonna `initialization_vector`. Il vettore condiviso, deprecato, è rimosso nella 13 insieme a:
- la proprietà `BaseEntity::$initializationVectorPropertyName` e il metodo `BaseEntity::getInitializationVectorPropertyName()`;
- il ripiego sul vettore condiviso in lettura;
- la protezione che, sulle entità caricate solo in parte, manteneva il vettore condiviso invece di rigenerarlo.

Una proprietà cifrata senza la proprietà del proprio vettore viene salvata in chiaro, come avveniva nella 12.x per le entità prive di `initializationVector`.

**Prima (12.x)**:
```php
class Certificate extends BaseEntity
{
    protected int $id;
    protected ?string $privateKey = null;
    protected ?string $initializationVector = null;

    protected function setEncryptedProperties(): void
    {
        $this->addEncryptedProperty('privateKey');
    }
}
```

**Dopo (13.x)**:
```php
class Certificate extends BaseEntity
{
    protected int $id;
    protected ?string $privateKey = null;
    protected ?string $privateKeyInitializationVector = null;

    protected function setEncryptedProperties(): void
    {
        $this->addEncryptedProperty('privateKey');
    }
}
```

**Azione richiesta** (sulla 12.11.x, prima dell'aggiornamento):
- Per ogni proprietà cifrata, aggiungere alla tabella la colonna `<proprietà>_initialization_vector`, binaria e nullable, e all'entità la proprietà `<proprietà>InitializationVector`, lasciando per il momento `initializationVector`
- Ricifrare tutte le righe esistenti salvando di nuovo ogni entità, caricata per intero: l'update scrive tutte le proprietà inizializzate, ciascuna con un vettore nuovo
  ```php
  foreach ($certificateModel->getEntityCollection() as $certificate) {
      $certificate->modified = true;
      $dataMapper->save($certificate);
  }
  ```
- Verificare che non resti alcuna riga da migrare, per ogni proprietà cifrata: `SELECT COUNT(*) FROM certificate WHERE private_key IS NOT NULL AND private_key_initialization_vector IS NULL` deve restituire `0`
- Dopo l'aggiornamento alla 13, rimuovere dall'entità la proprietà `initializationVector` e dalla tabella la colonna `initialization_vector`
- Nelle query con `Query::appendConditionOnEncryptedColumn()`, sostituire `initialization_vector` con la colonna del vettore della proprietà
- Rimuovere eventuali override di `$initializationVectorPropertyName` e chiamate a `getInitializationVectorPropertyName()`; il nome della proprietà del vettore si ottiene con `getPropertyInitializationVectorName()`

Questa modifica non è gestita da `sisma upgrade`, perché richiede di modificare lo schema del database e di ricifrare i dati.

#### 6. `DEVELOPMENT_ENVIRONMENT` letta dalla variabile d'ambiente, produzione come default

**Impatto**: Basso, per le nuove installazioni e per chi allinea il proprio `configFramework.php` al `config.php` del modulo
**Componenti interessati**: Costante `DEVELOPMENT_ENVIRONMENT` in `Config/config.php`

Come già avviene per le credenziali del database e per `ENCRYPTION_PASSPHRASE`, `DEVELOPMENT_ENVIRONMENT` è risolta tramite `getenv()`. Il valore viene convertito con `FILTER_VALIDATE_BOOLEAN`: `true`, `1`, `on` e `yes` attivano l'ambiente di sviluppo, qualsiasi altro valore o la variabile assente attivano l'ambiente di produzione. Il default passa quindi da `true` a `false`, così un deployment in cui la variabile non viene impostata non espone stack trace e debug bar.

**Prima (12.x)**:
```php
const DEVELOPMENT_ENVIRONMENT = true;
```

**Dopo (13.x)**:
```php
define(__NAMESPACE__ . '\DEVELOPMENT_ENVIRONMENT', filter_var(getenv('DEVELOPMENT_ENVIRONMENT'), FILTER_VALIDATE_BOOLEAN));
```

I `Config/configFramework.php` dei progetti esistenti, generati in installazione, non vengono modificati dall'aggiornamento e continuano a usare il valore che contengono.

**Azione richiesta**:
- Nei progetti installati con la 13, impostare `DEVELOPMENT_ENVIRONMENT=true` negli ambienti di sviluppo (Docker `env_file`, `SetEnv` del web server, `systemd EnvironmentFile`, export manuale, ecc.), altrimenti l'applicazione gira in modalità produzione
- Facoltativamente, nei progetti esistenti, sostituire in `Config/configFramework.php` la costante con la versione basata su `getenv()`, impostando la variabile negli ambienti di sviluppo e verificando che sia assente o `false` in produzione

Questa modifica non è gestita da `sisma upgrade`, perché riguarda la configurazione dell'ambiente di esecuzione.

#### 7. Rimossa l'estensione `.jsm` dalle risorse statiche

**Impatto**: Basso, solo per i moduli che servono file `.jsm`
**Componenti interessati**: Enumerazioni `Resource` e `ContentType`

`.jsm` era l'estensione dei moduli JavaScript proprietari di Mozilla, dismessi da Firefox a favore dei moduli ECMAScript standard, che usano `.mjs`. L'estensione, deprecata in 12.15.0, non è più gestita dal framework: le richieste di file `.jsm` non vengono servite come risorse statiche, salvo che l'estensione sia dichiarata nella configurazione del progetto.

**Azione richiesta**:
- Rinominare in `.mjs` i file `.jsm` presenti in `Assets` dei moduli, aggiornando i riferimenti nei template e negli `import` degli altri moduli JavaScript
- In alternativa, per continuare a servirli con l'estensione attuale, dichiararla in `Config/configFramework.php`:

```php
const CUSTOM_RENDERABLE_RESOURCE_TYPES = [
    'jsm' => 'text/javascript',
];
```

Questa modifica non è gestita da `sisma upgrade`, perché riguarda i file statici e non il codice PHP.

#### 8. Il comando `sisma` richiede `Config/bootstrap.php`

**Impatto**: Medio, per i progetti installati prima della 12.16.0
**Componenti interessati**: Comando `sisma`, `Config/bootstrap.php` del progetto

La 12.16.0 ha introdotto `Config/bootstrap.php`, il file del progetto che carica la configurazione del framework, quelle dei moduli e `vendor/autoload.php`, mantenendo per compatibilità il caricamento diretto di `Config/configFramework.php` quando il bootstrap manca, con un avviso di deprecazione. Quel fallback è rimosso: `sisma` carica il bootstrap del progetto e, se manca, quello del modulo SismaFramework. In un progetto senza bootstrap la console non segnala errori, ma usa la configurazione del modulo invece di quella del progetto. Le richieste web non sono interessate: `Public/index.php` carica i file che vi sono indicati.

**Azione richiesta** (prima dell'aggiornamento, sulla 12.16.x, finché `sisma` mostra l'avviso di deprecazione):
- Creare `Config/bootstrap.php` nella root del progetto:

```php
<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'configFramework.php';
if (file_exists(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php')) {
    require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
}
```

- Aggiungere in coda i `require_once` dei file di configurazione dei moduli, oggi presenti in `Public/index.php`
- Facoltativamente, sostituire in `Public/index.php` i `require_once` della configurazione e di `vendor/autoload.php` con quello del bootstrap (vedi [Bootstrap del Progetto e Configurazioni dei Moduli](docs/configuration-reference.md#bootstrap-del-progetto-e-configurazioni-dei-moduli))

Questa modifica non è gestita da `sisma upgrade`, che senza bootstrap verrebbe eseguito con la configurazione del modulo.

#### 9. I trait delle enumerazioni non accettano più `Language`

**Impatto**: Medio, per le applicazioni che leggono le label degli enum indicando la lingua
**Componenti interessati**: Trait `LocalizableEnumeration`, `SelectableEnumeration`, `ReferencedSelectableEnumeration` e `MultipleSelfReferencedEnumeration`

La 12.17.0 ha allineato le enumerazioni a viste e template: la lingua viene scelta da `Localizator`, che usa la lingua indicata per la singola chiamata, quella della richiesta impostata con `Localizator::setLanguage()` o quella di configurazione. Per compatibilità i trait accettavano ancora un `Language`, deprecato. Ora accettano solo un `Localizator`, e passare un `Language` provoca un `TypeError`.

**Prima (12.x)**:
```php
$label = $stato->getFriendlyLabel($language);
$scelte = Stato::getChoiceFromEnumerations($language);
$figli = $permesso->getChoiceByMultipleParent($language);
$citta = City::rome->getRegionChoiceBy($language, Region::north);
```

**Dopo (13.x)**, con la lingua della richiesta:
```php
Localizator::setLanguage($language);

$label = $stato->getFriendlyLabel();
$scelte = Stato::getChoiceFromEnumerations();
$figli = $permesso->getChoiceByMultipleParent();
$citta = City::rome->getRegionChoiceBy(new Localizator(), Region::north);
```

**Dopo (13.x)**, con una lingua diversa da quella della richiesta:
```php
$localizator = new Localizator($language);

$label = $stato->getFriendlyLabel([], $localizator);
$scelte = Stato::getChoiceFromEnumerations([], $localizator);
$figli = $permesso->getChoiceByMultipleParent($localizator);
$citta = City::rome->getRegionChoiceBy($localizator, Region::north);
```

**Azione richiesta** (anche prima dell'aggiornamento, sulla 12.17.x):
- Impostare la lingua della richiesta con `Localizator::setLanguage()`, tipicamente nel costruttore del controller, e omettere la lingua nelle chiamate che usano quella dell'interfaccia
- Nelle chiamate che richiedono una lingua diversa, passare un `Localizator` costruito con quella lingua
- Sostituire con `Localizator::setLanguage()` o con un `Localizator` anche le chiamate che passano `Config::getInstance()->language`

Questa modifica non è gestita da `sisma upgrade`: le applicazioni possono dichiarare metodi con gli stessi nomi e firme proprie (ad esempio un `getFriendlyLabel(Language $language, Gender $gender)` in un trait applicativo), che una riscrittura automatica romperebbe.

#### 10. Costanti del database relazionale rinominate con il prefisso `ORM_`

**Impatto**: Alto, per tutti i progetti che usano l'ORM
**Componenti interessati**: Costanti `DATABASE_*` e `DEFAULT_ADAPTER_TYPE` in `Config/config.php`, variabili d'ambiente omonime, proprietà corrispondenti di `Config`

Con l'introduzione dell'ODM la configurazione distingue il database relazionale, usato dall'ORM, da quello documentale, usato dall'ODM. Le costanti del database relazionale prendono il prefisso `ORM_`, affiancate dalle nuove costanti `ODM_`:

| 12.x | 13.x |
|---|---|
| `DATABASE_HOST` | `ORM_DATABASE_HOST` |
| `DATABASE_NAME` | `ORM_DATABASE_NAME` |
| `DATABASE_PASSWORD` | `ORM_DATABASE_PASSWORD` |
| `DATABASE_PORT` | `ORM_DATABASE_PORT` |
| `DATABASE_USERNAME` | `ORM_DATABASE_USERNAME` |
| `DEFAULT_ADAPTER_TYPE` | `DEFAULT_ORM_ADAPTER_TYPE` |

Cambiano allo stesso modo le variabili d'ambiente lette da `Config/config.php` (`DATABASE_HOST` diventa `ORM_DATABASE_HOST`, e così via) e le proprietà di `Config` (`$config->databaseHost` diventa `$config->ormDatabaseHost`, `$config->defaultAdapterType` diventa `$config->defaultOrmAdapterType`).

**Prima (12.x)**:
```php
const DEFAULT_ADAPTER_TYPE = "mysql";

define(__NAMESPACE__ . '\DATABASE_HOST', getenv('DATABASE_HOST') ?: "");
```

**Dopo (13.x)**:
```php
const DEFAULT_ORM_ADAPTER_TYPE = "mysql";

define(__NAMESPACE__ . '\ORM_DATABASE_HOST', getenv('ORM_DATABASE_HOST') ?: "");
```

Il cambiamento non produce errori: una costante con il vecchio nome dichiarata in `Config/configFramework.php` viene ignorata, `Config` usa il default del modulo, che legge la variabile d'ambiente `ORM_DATABASE_*`, e senza quella variabile l'ORM tenta la connessione con credenziali vuote.

**Azione richiesta**:
- Rinominare in `Config/configFramework.php` le costanti `DATABASE_*` e `DEFAULT_ADAPTER_TYPE`
- Rinominare le variabili d'ambiente `DATABASE_*` in tutti gli ambienti (Docker `env_file`, `SetEnv` del web server, `systemd EnvironmentFile`, pipeline di deploy, ecc.)
- Sostituire nel codice dei moduli gli eventuali accessi a `$config->databaseHost`, `$config->databaseName`, `$config->databasePassword`, `$config->databasePort`, `$config->databaseUsername` e `$config->defaultAdapterType`

Le nuove costanti `ODM_*`, `DEFAULT_ODM_ADAPTER_TYPE`, `ODM_CACHE`, `DOCUMENT_NAMESPACE` e `DOCUMENT_MODEL_NAMESPACE` non vanno aggiunte se il progetto non usa l'ODM: `Config` usa i default del modulo, e la connessione a MongoDB viene aperta solo al primo accesso.

Questa modifica non è gestita da `sisma upgrade`, che elabora i file dei moduli e non `Config/configFramework.php` del progetto né la configurazione dell'ambiente di esecuzione.

#### 11. `REFERENCE_CACHE_PATH` rinominata in `ENTITY_REFERENCE_CACHE_PATH`

**Impatto**: Basso
**Componenti interessati**: Costante `REFERENCE_CACHE_PATH` in `Config/config.php`, proprietà `referenceCachePath` di `Config`

La cache dei riferimenti tra entità dell'ORM si affianca alla mappa dei riferimenti dei documenti dell'ODM (`DOCUMENT_REFERENCE_CACHE_PATH`). Per coerenza la costante prende il prefisso `ENTITY_`, e il file predefinito diventa `entityReferenceCache.json`. La proprietà di `Config` cambia allo stesso modo (`$config->referenceCachePath` diventa `$config->entityReferenceCachePath`).

**Prima (12.x)**:
```php
const REFERENCE_CACHE_PATH = REFERENCE_CACHE_DIRECTORY . "referenceCache.json";
```

**Dopo (13.x)**:
```php
const ENTITY_REFERENCE_CACHE_PATH = REFERENCE_CACHE_DIRECTORY . "entityReferenceCache.json";
const DOCUMENT_REFERENCE_CACHE_PATH = REFERENCE_CACHE_DIRECTORY . "documentReferenceCache.json";
```

Il file contiene solo dati derivati dalle classi e viene rigenerato in automatico se manca, quindi non va migrato. Una costante con il vecchio nome dichiarata in `Config/configFramework.php` viene però ignorata senza errori: `Config` usa il default del modulo, e il file viene scritto nella cartella della cache del modulo SismaFramework invece che in quella del progetto.

**Azione richiesta**:
- Rinominare in `Config/configFramework.php` la costante `REFERENCE_CACHE_PATH` in `ENTITY_REFERENCE_CACHE_PATH`
- Aggiungere `DOCUMENT_REFERENCE_CACHE_PATH`, anche nei progetti che non usano l'ODM: il controllo sulla cancellazione delle entità che estendono `ReferencedEntity` legge anche i documenti dei moduli e scrive quel file
- Eliminare il vecchio file `referenceCache.json`
- Sostituire nel codice dei moduli gli eventuali accessi a `$config->referenceCachePath`

Questa modifica non è gestita da `sisma upgrade`, che elabora i file dei moduli e non `Config/configFramework.php` del progetto.

#### 12. `#[AsCommand]` al posto di `BaseCommand::checkCompatibility()`

**Impatto**: Basso
**Componenti interessati**: Comandi console dei moduli che estendono `BaseCommand`

> **Importante**: sulla 13 la console carica i comandi di tutti i moduli, e un comando non convertito ne blocca l'avvio: con `#[\Override]` su `checkCompatibility()` provoca un fatal error, senza attributo una `RuntimeException`. `sisma upgrade` fa eccezione: carica solo i comandi del framework, e funziona quindi anche con i comandi dei moduli non ancora convertiti.

Il nome di un comando era restituito da `checkCompatibility(string $command): bool`, e l'elenco mostrato da `sisma` senza argomenti era scritto a mano in `CommandDispatcher`, senza i comandi dei moduli. Ora ogni comando dichiara nome, descrizione e argomenti con l'attributo `SismaFramework\Console\Attributes\AsCommand`: il dispatcher legge gli attributi senza istanziare le classi, istanzia solo il comando eseguito e costruisce dagli attributi l'elenco dei comandi, compresi quelli dei moduli. `checkCompatibility()` è rimosso da `BaseCommand`, e un comando senza attributo interrompe la console con una `RuntimeException`.

**Prima (12.x)**:
```php
class ReportCommand extends BaseCommand
{

    #[\Override]
    public function checkCompatibility(string $command): bool
    {
        return $command === 'report';
    }
}
```

**Dopo (13.x)**:
```php
use SismaFramework\Console\Attributes\AsCommand;

#[AsCommand('report', 'Generate the report of a module', '<module>')]
class ReportCommand extends BaseCommand
{
}
```

**Azione richiesta**:
- Eseguire `php SismaFramework/Console/sisma upgrade <modulo> --to=13.0.0`, che converte i `checkCompatibility()` che confrontano il comando con un solo nome
- Aggiungere a ogni `#[AsCommand]` la descrizione e, se servono, gli argomenti, mostrati nell'elenco dei comandi
- Convertire a mano i `checkCompatibility()` segnalati dal report, che contengono altra logica (per esempio più nomi per lo stesso comando)
- Sostituire le chiamate a `checkCompatibility()` rimaste nel codice, per esempio nei test dei comandi, segnalate dal report, leggendo il nome dall'attributo tramite reflection: `(new \ReflectionClass(InstallCommand::class))->getAttributes(AsCommand::class)[0]->newInstance()->name`

#### 13. `#[Encrypted]` al posto di `BaseEntity::setEncryptedProperties()`

**Impatto**: Medio
**Componenti interessati**: Tutte le entità che estendono `BaseEntity`

Le proprietà cifrate erano elencate nel metodo astratto `setEncryptedProperties()` con `addEncryptedProperty()`, che ogni entità doveva implementare anche senza proprietà cifrate. Ora si marcano con l'attributo `SismaFramework\Orm\Attributes\Encrypted`, accanto alla dichiarazione della proprietà, e `setEncryptedProperties()` e `addEncryptedProperty()` sono rimossi. Per evitare che una proprietà venga salvata in chiaro senza errori, alla creazione dell'entità lanciano un'`InvalidPropertyException`:
- un'entità che dichiara ancora `setEncryptedProperties()` (con `#[\Override]` PHP la rifiuta già con un fatal error);
- una proprietà con `#[Encrypted]` senza la proprietà `<proprietà>InitializationVector`, che prima disattivava la cifratura senza errori;
- un attributo di proprietà inesistente, per esempio `#[Encripted]`, che PHP ignorerebbe.

**Prima (12.x)**:
```php
class Certificate extends BaseEntity
{
    protected ?string $privateKey = null;
    protected ?string $privateKeyInitializationVector = null;

    #[\Override]
    protected function setEncryptedProperties(): void
    {
        $this->addEncryptedProperty('privateKey');
    }
}
```

**Dopo (13.x)**:
```php
use SismaFramework\Orm\Attributes\Encrypted;

class Certificate extends BaseEntity
{
    #[Encrypted]
    protected ?string $privateKey = null;
    protected ?string $privateKeyInitializationVector = null;
}
```

**Azione richiesta**:
- Eseguire `sisma upgrade`, che rimuove `setEncryptedProperties()` e aggiunge `#[Encrypted]` alle proprietà passate ad `addEncryptedProperty()`
- Aggiungere a mano `#[Encrypted]` alle proprietà dichiarate in un'entità padre, che il report segnala, e convertire i metodi che contengono altro codice
- Verificare che ogni proprietà cifrata abbia la proprietà e la colonna del proprio vettore d'inizializzazione: un'entità che prima salvava in chiaro senza errori ora non si istanzia

#### 14. Default nella dichiarazione e `#[DefaultValue]` al posto di `setPropertyDefaultValue()`

**Impatto**: Medio
**Componenti interessati**: Tutte le entità che estendono `BaseEntity`

`setPropertyDefaultValue()` era un metodo astratto, che ogni entità doveva implementare anche senza valori di default. Il metodo è rimosso.

Il default di una proprietà scalare o di tipo enum si scrive nella dichiarazione. Per le proprietà di tipo oggetto, per le quali PHP non ammette `new` nella dichiarazione, si usa l'attributo `SismaFramework\Orm\Attributes\DefaultValue`:
- **senza argomenti** crea a ogni costruzione una nuova istanza del tipo dichiarato. Se il tipo è un'entità, la costruisce con le stesse dipendenze dell'entità che la contiene, al posto di `new Author($this->dataMapper)`, e nei test riceve quindi i mock;
- **con un argomento** assegna il valore indicato, valutato di nuovo a ogni costruzione. Gli argomenti degli attributi ammettono solo espressioni costanti e `new`: le factory statiche come `SismaDate::createFromFormat('Y-m-d', '2020-01-01')` vanno sostituite con il costruttore (`new SismaDate('2020-01-01')`).

Alla creazione dell'entità lanciano un'`InvalidPropertyException`:
- un'entità che dichiara ancora `setPropertyDefaultValue()` (con `#[\Override]` PHP la rifiuta già con un fatal error);
- `#[DefaultValue]` su una proprietà scalare o di tipo enum, il cui default va nella dichiarazione;
- `#[DefaultValue]` con un argomento su una proprietà di tipo entità, che non riceverebbe le dipendenze;
- `#[DefaultValue]` senza argomenti su un tipo che non può istanziare: tipo unione, interfaccia, classe astratta o classe il cui costruttore ha parametri obbligatori.

**Prima (12.x)**:
```php
class Article extends BaseEntity
{
    protected ArticleStatus $status;
    protected SismaDateTime $createdAt;
    protected Author $author;

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->status = ArticleStatus::draft;
        $this->createdAt = new SismaDateTime();
        $this->author = new Author($this->dataMapper);
    }
}
```

**Dopo (13.x)**:
```php
use SismaFramework\Orm\Attributes\DefaultValue;

class Article extends BaseEntity
{
    protected ArticleStatus $status = ArticleStatus::draft;
    #[DefaultValue]
    protected SismaDateTime $createdAt;
    #[DefaultValue]
    protected Author $author;
}
```

**Azione richiesta**:
- Eseguire `sisma upgrade`, che sposta nella dichiarazione i valori costanti, converte in `#[DefaultValue]` le istanze con argomenti costanti o con `$this->dataMapper` e rimuove i metodi vuoti
- Convertire a mano i default segnalati dal report: factory statiche, proprietà dichiarate in un'entità padre e metodi con altro codice. Il transformer lascia questi default in un `setPropertyDefaultValue()` senza `#[\Override]`, che l'entità rifiuta finché non viene rimosso
- Spostare nel costruttore dell'entità, dopo la chiamata a `parent::__construct($dataMapper, $processedEntitiesCollection, $config)`, i default calcolati alla creazione, come `date('Y') - 1`, che non possono stare né nella dichiarazione né in `#[DefaultValue]`. Vedi [Valori di Default](docs/orm.md#valori-di-default)

### Miglioramenti non Breaking

#### ODM per i database documentali

Il nuovo modulo `Odm`, parallelo e indipendente dall'ORM, gestisce i database documentali con documenti (`BaseDocument`), modelli e `DocumentQuery`; il primo adapter è MongoDB. Richiede l'estensione `ext-mongodb` e la libreria `mongodb/mongodb` (`^2.3`), si configura con le costanti `ODM_*` e `DOCUMENT_REFERENCE_CACHE_PATH`, e gli indici dichiarati con `#[Index]` sui documenti si creano con `sisma odm-indexes`. Vedi [Introduzione all'ODM](docs/odm.md).

**Nessuna azione richiesta** - i progetti che non usano l'ODM non hanno bisogno né dell'estensione né della libreria.

---

#### Schema del database dalle entità

Il nuovo comando `sisma orm-schema` crea le tabelle mancanti a partire dalle entità dei moduli, con chiavi primarie, chiavi esterne e indici; con `--sync` allinea anche le tabelle esistenti, applicando le sole modifiche che non perdono dati se non è indicato `--destructive`. Gli attributi `#[Column]`, `#[Index]` e `#[ForeignKey]` aggiungono le informazioni che il tipo PHP delle proprietà non esprime. Vedi [Generazione dello Schema del Database](docs/orm-schema.md).

**Nessuna azione richiesta** - il comando non viene eseguito automaticamente; prima di usarlo con `--sync` su un database esistente è consigliabile verificarne le istruzioni con `--dry-run`.

---

#### `HTTPS_IS_FORCED` letta dalla variabile d'ambiente

Come `DEVELOPMENT_ENVIRONMENT`, `HTTPS_IS_FORCED` è risolta tramite `getenv()`, con `false` come default.

**Nessuna azione richiesta** - i `Config/configFramework.php` esistenti non sono interessati; i progetti dietro un reverse proxy, un load balancer o una CDN che terminano il TLS possono impostare `HTTPS_IS_FORCED=true` nell'ambiente.

### Da 13.0.0 a 13.0.1

#### Template personalizzati di `sisma scaffold` organizzati in cartelle

I template dello scaffolding sono organizzati nelle cartelle del modulo applicativo e quelli delle entità hanno il prefisso `Entity`, come quelli dei documenti hanno il prefisso `Document`:

| Fino alla 13.0.0 | Dalla 13.0.1 |
|---|---|
| `Controller.tpl` | `Controllers/EntityController.tpl` |
| `Form.tpl` | `Forms/EntityForm.tpl` |
| `Model.tpl` | `Models/EntityModel.tpl` |
| `DocumentController.tpl` | `Controllers/DocumentController.tpl` |
| `DocumentForm.tpl` | `DocumentForms/DocumentForm.tpl` |
| `DocumentModel.tpl` | `DocumentModels/DocumentModel.tpl` |
| `Views/create.tpl`, `Views/index.tpl`, `Views/update.tpl` | `Views/crud/create.tpl`, `Views/crud/index.tpl`, `Views/crud/update.tpl` |

**Azione richiesta** (solo per chi usa `--template`):
- Spostare e rinominare i file della cartella dei template personalizzati come nella tabella

---

#### Pagine di errore del progetto

In produzione `ErrorHandler::handleBaseException()` usa come controller di default quello ricevuto come secondo argomento; senza argomento usa `SampleController` del modulo `Sample`, le cui viste non sono presenti nei progetti, e le eccezioni, compresi i 404, producono un errore 500 senza pagina. Dalla 13.0.1 `sisma install` genera nel modulo applicativo un `HomeController` che implementa `DefaultControllerInterface`, con le viste `home/index`, `home/error` e `home/notify` e il file di localizzazione, e lo passa a `handleBaseException()` nel `Public/index.php` del progetto. Vedi [Pagine di Errore del Progetto](docs/error-handling-and-logging.md#pagine-di-errore-del-progetto).

**Azione richiesta** (progetti installati prima della 13.0.1):
- Creare nel modulo applicativo un controller che implementi `DefaultControllerInterface`, con le relative viste
- Passarlo come secondo argomento a `$errorHandler->handleBaseException()` in `Public/index.php`

---

#### Registrazione del modulo applicativo

`sisma install` registra il modulo applicativo in `MODULE_FOLDERS` e ne crea la cartella `Fixtures`; fino alla 13.0.0 `MODULE_FOLDERS` restava vuota.

**Nessuna azione richiesta** - i progetti esistenti hanno già registrato a mano i propri moduli.

---

#### Modulo applicativo nei comandi console

I comandi console e le fixture impostano il modulo applicativo della propria classe, quindi leggono il file di localizzazione del proprio modulo, come le viste nel flusso web. `sisma fixtures` salta i moduli senza cartella `Fixtures` invece di interrompersi.

**Nessuna azione richiesta** - gli accorgimenti adottati nei comandi o nelle fixture per leggere le traduzioni possono essere rimossi.

### Checklist di Migrazione

- [ ] **Form applicativi che estendono `BaseForm`**
  - [ ] Aggiornati tutti gli `use SismaFramework\Core\BaseClasses\BaseForm` in `use SismaFramework\Orm\BaseClasses\BaseForm`
- [ ] **Codice che referenzia `Filter`/`FilterType`**
  - [ ] Aggiornati tutti gli `use SismaFramework\Core\HelperClasses\Filter` in `use SismaFramework\Orm\HelperClasses\Filter`
  - [ ] Aggiornati tutti gli `use SismaFramework\Core\Enumerations\FilterType` in `use SismaFramework\Orm\Enumerations\FilterType`
- [ ] **File di localizzazione**
  - [ ] Convertite in forma gerarchica tutte le chiavi con `/` nella sezione `templates`
- [ ] **Comandi console dei moduli** (prima dell'aggiornamento, sulla 12.5.x)
  - [ ] Sostituito `configure(): void` con `help(): string` in tutti i comandi che estendono `BaseCommand`
  - [ ] Sostituite le chiamate `$this->configure();` e `parent::configure()`
- [ ] **Tipi custom di data e ora** (se presenti)
  - [ ] Convertito in `equals(CustomTypeInterface $other): bool` il metodo delle classi che implementano `CustomDateTimeInterface`
- [ ] **Proprietà cifrate** (prima dell'aggiornamento, sulla 12.11.x)
  - [ ] Aggiunte le colonne `<proprietà>_initialization_vector` e le proprietà `<proprietà>InitializationVector`
  - [ ] Ricifrate tutte le righe esistenti e verificato che nessun valore cifrato abbia il vettore proprio a `NULL`
  - [ ] Dopo l'aggiornamento, rimossi la proprietà `initializationVector` e la colonna `initialization_vector`
- [ ] **Ambiente di sviluppo**
  - [ ] Impostata `DEVELOPMENT_ENVIRONMENT=true` negli ambienti di sviluppo dei progetti che leggono la costante da `getenv()`
  - [ ] Verificato che in produzione la variabile sia assente o `false`
- [ ] **File JavaScript `.jsm`** (se presenti)
  - [ ] Rinominati in `.mjs`, con i relativi riferimenti, o dichiarata l'estensione in `CUSTOM_RENDERABLE_RESOURCE_TYPES`
- [ ] **Bootstrap del progetto** (prima dell'aggiornamento, sulla 12.16.x)
  - [ ] Creato `Config/bootstrap.php` con `configFramework.php`, `vendor/autoload.php` e le configurazioni dei moduli
  - [ ] Verificato che `sisma` non mostri più l'avviso di deprecazione
- [ ] **Label delle enumerazioni** (anche prima dell'aggiornamento, sulla 12.17.x)
  - [ ] Impostata la lingua della richiesta con `Localizator::setLanguage()`
  - [ ] Rimosso o sostituito con un `Localizator` ogni `Language` passato a `getFriendlyLabel()`, `getChoiceFromEnumerations()`, `{metodo}ChoiceBy()` e `getChoiceByMultipleParent()`
- [ ] **Configurazione del database relazionale**
  - [ ] Rinominate in `Config/configFramework.php` le costanti `DATABASE_*` in `ORM_DATABASE_*` e `DEFAULT_ADAPTER_TYPE` in `DEFAULT_ORM_ADAPTER_TYPE`
  - [ ] Rinominate le variabili d'ambiente `DATABASE_*` in `ORM_DATABASE_*` in tutti gli ambienti
  - [ ] Sostituiti gli accessi a `$config->database*` e `$config->defaultAdapterType` nel codice dei moduli
- [ ] **Cache dei riferimenti**
  - [ ] Rinominata in `Config/configFramework.php` la costante `REFERENCE_CACHE_PATH` in `ENTITY_REFERENCE_CACHE_PATH` e aggiunta `DOCUMENT_REFERENCE_CACHE_PATH`
  - [ ] Eliminato il vecchio file `referenceCache.json`
- [ ] **Nomi dei comandi console**
  - [ ] Eseguito `sisma upgrade <modulo> --to=13.0.0`
  - [ ] Aggiunte descrizione e argomenti a ogni `#[AsCommand]` e convertiti a mano i `checkCompatibility()` segnalati
- [ ] **Proprietà cifrate**
  - [ ] Sostituito `setEncryptedProperties()` con `#[Encrypted]` sulle proprietà, comprese quelle ereditate segnalate dal report
  - [ ] Verificato che ogni proprietà cifrata abbia il proprio vettore d'inizializzazione
- [ ] **Valori di default**
  - [ ] Sostituito `setPropertyDefaultValue()` con i default nella dichiarazione e `#[DefaultValue]`
  - [ ] Convertite a mano le factory statiche e i default segnalati dal report
- [ ] **Pagine di errore** (13.0.1)
  - [ ] Passato a `handleBaseException()` in `Public/index.php` un controller del modulo applicativo che implementa `DefaultControllerInterface`
  - [ ] Verificato in produzione che un'eccezione, ad esempio per un'entità inesistente richiesta nell'URL, mostri la pagina di errore del progetto
- [ ] **Template personalizzati dello scaffolding** (13.0.1, se usati)
  - [ ] Spostati e rinominati i file nelle nuove cartelle
- [ ] **Testing**
  - [ ] Eseguiti tutti i test unitari
  - [ ] Verificato che tutti i form dell'applicazione validino correttamente

---

## Da 11.x a 12.x

La versione 12.0.0 introduce cinque breaking changes: la nomenclatura dei model, la firma di un metodo di `Query`, la rimozione dei metodi legacy dei model e delle classi base `LogException`/`NoLogException`, e la rimozione di costanti di configurazione non utilizzate. Il comando `sisma upgrade` corregge automaticamente le prime due e segnala i punti delle altre da rivedere a mano (vedi [Upgrade dei Moduli](docs/upgrade.md#strategia-di-upgrade-11x---1200)).

### Breaking Changes

#### 1. `SelfReferencedModel` rinominato in `SelfDependentModel`

**Impatto**: Alto
**Componenti interessati**: Tutti i model che estendono `SelfReferencedModel`

La classe è stata rinominata per allineare la nomenclatura del layer model al concetto di **dipendenza** (la presenza di chiavi esterne nell'entità gestita) anziché di referenziazione (essere puntati da altre entità, concetto proprio del layer entity). L'autoreferenziazione è bidirezionale e implica l'autodipendenza; `SelfDependentModel` rispecchia correttamente la prospettiva del layer model.

**Prima (11.x)**:
```php
use SismaFramework\Orm\ExtendedClasses\SelfReferencedModel;

class CategoryModel extends SelfReferencedModel
{
    // ...
}
```

**Dopo (12.x)**:
```php
use SismaFramework\Orm\ExtendedClasses\SelfDependentModel;

class CategoryModel extends SelfDependentModel
{
    // ...
}
```

L'enum `ModelType` è stato aggiornato di conseguenza:

**Prima (11.x)**:
```php
ModelType::selfReferencedModel // valore: "SelfReferencedModel"
```

**Dopo (12.x)**:
```php
ModelType::selfDependentModel // valore: "SelfDependentModel"
```

**Azione richiesta**:
- Cercare tutte le occorrenze di `SelfReferencedModel` nel codebase del progetto
- Nei `use` statement sostituire `SelfReferencedModel` con `SelfDependentModel`
- Nelle dichiarazioni `extends` sostituire `SelfReferencedModel` con `SelfDependentModel`
- Se si utilizza `ModelType::selfReferencedModel`, sostituire con `ModelType::selfDependentModel`
- Se si confronta il valore stringa `"SelfReferencedModel"` (es. configurazioni, scaffold), sostituire con `"SelfDependentModel"`

---

#### 2. `Query::setFulltextIndexColumn()` — Riordinamento parametri

**Impatto**: Medio
**Componenti interessati**: Codice che chiama `setFulltextIndexColumn` con argomenti posizionali oltre il secondo

I parametri sono stati riordinati per garantire coerenza con gli altri metodi della classe: `$textSearchMode` è stato spostato prima di `$columnAlias` e `$append`.

**Prima (11.x)**:
```php
// firma: (array $columns, $value, ?string $columnAlias, bool $append, TextSearchMode $textSearchMode)
$query->setFulltextIndexColumn(
    ['title', 'body'],
    Placeholder::placeholder,
    'relevance',
    false,
    TextSearchMode::inBooleanMode
);
```

**Dopo (12.x)**:
```php
// firma: (array $columns, $value, TextSearchMode $textSearchMode, ?string $columnAlias, bool $append)
$query->setFulltextIndexColumn(
    ['title', 'body'],
    Placeholder::placeholder,
    TextSearchMode::inBooleanMode,
    'relevance',
    false
);
```

**Azione richiesta**:
- Cercare tutte le chiamate a `setFulltextIndexColumn` nel codebase
- Per ogni chiamata che passa più di due argomenti, verificare e aggiornare l'ordine degli argomenti posizionali secondo la nuova firma
- Le chiamate con soli i primi due argomenti (`$columns` e `$value`) non richiedono modifiche

---

#### 3. Rimozione dei metodi legacy di `DependentModel` e `SelfDependentModel`

**Impatto**: Medio
**Componenti interessati**: Codice che usa i metodi deprecati dalla 10.1.0

`getEntityCollectionByEntity()`, `countEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()` e le varianti `...ByParentAndEntity()` sono stati rimossi. Si usano le query dinamiche:

**Prima (11.x)**:
```php
$posts = $postModel->getEntityCollectionByEntity(['author' => $user]);
```

**Dopo (12.x)**:
```php
$posts = $postModel->getByAuthor($user);
```

---

#### 4. Rimozione di `LogException` e `NoLogException`

**Impatto**: Basso
**Componenti interessati**: Eccezioni dell'applicazione che estendono queste classi

Le eccezioni estendono direttamente `BaseException`; quelle che vanno registrate nel log implementano anche `ShouldBeLoggedException`.

**Prima (11.x)**:
```php
class PaymentException extends LogException
```

**Dopo (12.x)**:
```php
use SismaFramework\Security\BaseClasses\BaseException;
use SismaFramework\Security\Interfaces\Exceptions\ShouldBeLoggedException;

class PaymentException extends BaseException implements ShouldBeLoggedException
```

---

#### 5. Costanti di configurazione rimosse

**Impatto**: Basso
**Componenti interessati**: Codice che legge direttamente le costanti rimosse

Sono state rimosse da `Config/config.php` le costanti non utilizzate dal framework: `ADAPTERS`, `ADAPTER_NAMESPACE`, `ADAPTER_PATH`, `CONFIGURATION_PASSWORD`, `CORE`, `CORE_NAMESPACE`, `CORE_PATH`, `DEFAULT_CONTROLLER`, `DEFAULT_CONTROLLER_NAMESPACE`, `DEFAULT_CONTROLLER_PATH`, `DEFAULT_META_URL`, `MODEL_PATH`, `ORM`, `ORM_NAMESPACE`, `ORM_PATH`, `PUBLIC_PATH`, `STRUCTURAL_RESOURCES_PATH`, `THIS_DIRECTORY`, `LOG_WARNING_ROW` e `LOG_DANGER_ROW`. Un modulo che le usa direttamente (`\Config\NOME`) deve dichiararle nella propria configurazione.

---

### Checklist di Migrazione

- [ ] **Model che estendono `SelfReferencedModel`**
  - [ ] Aggiornati tutti i `use SismaFramework\Orm\ExtendedClasses\SelfReferencedModel`
  - [ ] Aggiornati tutti gli `extends SelfReferencedModel`
  - [ ] Aggiornati eventuali riferimenti a `ModelType::selfReferencedModel`
  - [ ] Aggiornate eventuali stringhe `"SelfReferencedModel"` in configurazioni o scaffold

- [ ] **Chiamate a `Query::setFulltextIndexColumn()`**
  - [ ] Cercate tutte le chiamate nel codebase
  - [ ] Verificato l'ordine degli argomenti posizionali per ogni chiamata con più di 2 argomenti

- [ ] **Metodi legacy dei model**
  - [ ] Sostituite le chiamate a `...EntityCollectionByEntity()` e `...EntityCollectionByParentAndEntity()` con le query dinamiche

- [ ] **Eccezioni**
  - [ ] Sostituiti `extends LogException` ed `extends NoLogException` con `extends BaseException` (più `implements ShouldBeLoggedException` per le eccezioni da registrare)

- [ ] **Configurazione**
  - [ ] Verificato che il codice non usi le costanti rimosse

- [ ] **Testing**
  - [ ] Eseguiti tutti i test unitari
  - [ ] Verificato funzionamento dei model autoreferenziati in ambiente di sviluppo
  - [ ] Verificato funzionamento delle query fulltext

---

## Da 10.x a 11.x

La versione 11.0.0 introduce modifiche architetturali significative e breaking changes. Questa sezione fornisce una guida completa per la migrazione.

### Breaking Changes

#### 1. BaseForm::customFilter() ora ritorna bool

**Impatto**: Medio  
**Componenti interessati**: Tutti i form che estendono `BaseForm`

Il metodo astratto `customFilter()` è stato modificato per ritornare `bool` invece di `void`, permettendo di contribuire al risultato finale della validazione.

**Prima (10.x)**:
```php
class ProductForm extends BaseForm
{
    protected function customFilter(): void
    {
        if ($this->entity->startDate > $this->entity->endDate) {
            $this->formFilterError->startDateError = true;
        }
    }
}
```

**Dopo (11.x)**:
```php
class ProductForm extends BaseForm
{
    protected function customFilter(): bool
    {
        if ($this->entity->startDate > $this->entity->endDate) {
            $this->formFilterError->startDateError = true;
            return false;
        }
        return true;
    }
}
```

**Azione richiesta**:
- Aggiungere tipo di ritorno `: bool` alla firma del metodo
- Ritornare `true` quando la validazione custom ha successo
- Ritornare `false` quando la validazione custom fallisce

---

#### 2. Rimozione di Response::setResponseType()

**Impatto**: Basso  
**Componenti interessati**: Codice che modifica il response type dopo la creazione dell'oggetto

Il metodo pubblico `setResponseType()` è stato rimosso in favore dell'immutabilità tramite constructor injection.

**Prima (10.x)**:
```php
$response = new Response();
$response->setResponseType(ResponseType::httpNotFound);
```

**Dopo (11.x)**:
```php
$response = new Response(ResponseType::httpNotFound);
```

**Azione richiesta**:
- Sostituire tutte le chiamate a `setResponseType()` passando il `ResponseType` al costruttore
- Se necessario modificare il response type, creare una nuova istanza di `Response`

---

#### 3. ErrorHandler e Debugger: da metodi statici a istanze

**Impatto**: Alto  
**Componenti interessati**: File `Public/index.php` e codice che utilizza `ErrorHandler` o `Debugger`

Le classi `ErrorHandler` e `Debugger` sono state trasformate da classi con metodi statici a classi di istanza con dependency injection.

**Prima (10.x)**:
```php
// Public/index.php
ErrorHandler::disableErrorDisplay();
ErrorHandler::handleNonThrowableError();
Debugger::startExecutionTimeCalculation();
```

**Dopo (11.x)**:
```php
// Public/index.php
$errorHandler = new ErrorHandler();
$errorHandler->disableErrorDisplay();
$errorHandler->registerNonThrowableErrorHandler();
$debugger = new Debugger();
$debugger->startExecutionTimeCalculation();
$dispatcher = new Dispatcher(debugger: $debugger);
```

**Azione richiesta**:
- Aggiornare il file `Public/index.php` per creare istanze invece di usare metodi statici
- Sostituire `handleNonThrowableError()` con `registerNonThrowableErrorHandler()`
- Iniettare `$debugger` nel costruttore di `Dispatcher`
- (Opzionale) Iniettare un logger PSR-3 custom nel costruttore di `ErrorHandler` se necessario

---

#### 4. Correzione typo: Encryptor::createInitializationVector()

**Impatto**: Basso  
**Componenti interessati**: Codice che usa manualmente la crittografia

Il metodo `createInizializationVector()` è stato rinominato in `createInitializationVector()` per correggere un errore di spelling.

**Prima (10.x)**:
```php
$iv = Encryptor::createInizializationVector();
```

**Dopo (11.x)**:
```php
$iv = Encryptor::createInitializationVector();
```

**Azione richiesta**:
- Cercare tutte le occorrenze di `createInizializationVector` nel codebase
- Sostituire con `createInitializationVector` (con la "t" invece della "z")

---

### Miglioramenti non Breaking

#### Implementazione PSR-3 per il Logging

Il framework ora implementa completamente lo standard PSR-3 per il logging, permettendo l'integrazione con logger di terze parti come Monolog.

**Nuove classi**:
- `SismaLogger`: Implementa `Psr\Log\LoggerInterface`
- `SismaLogReader`: Lettura strutturata dei log
- `ShouldBeLoggedException`: Marker interface per eccezioni che devono essere loggate

**Esempio di utilizzo con logger custom**:
```php
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

$monolog = new Logger('app');
$monolog->pushHandler(new StreamHandler('path/to/your.log', Logger::WARNING));

$errorHandler = new ErrorHandler(logger: $monolog);
$errorHandler->registerNonThrowableErrorHandler();
```

**Nessuna azione richiesta** - il logger di default funziona automaticamente.

---

#### Rifattorizzazione BaseForm con Principi SOLID

La classe `BaseForm` è stata rifattorizzata estraendo responsabilità in classi dedicate:
- `FilterManager`: Gestione filtri di validazione
- `FormValidator`: Validazione completa del form
- `EntityResolver`: Risoluzione e popolamento delle entità

**Nessuna azione richiesta** - l'API pubblica rimane invariata.

---

#### Pattern Facade per Render e Router

Le classi `Render` e `Router` ora implementano il pattern Facade, delegando la logica a `RenderService` e `RouterService`.

**Nuovo utilizzo preferito nei controller**:
```php
class ProductController extends BaseController
{
    public function index(): Response
    {
        // Sintassi di istanza (nuovo, preferito):
        return $this->render->generateView('product/index', $this->vars);
        
        // Sintassi statica (legacy, ancora supportato):
        return Render::generateView('product/index', $this->vars);
    }
}
```

**Nessuna azione richiesta** - la sintassi statica continua a funzionare, ma la sintassi di istanza è preferita.

---

### Checklist di Migrazione

Utilizza questa checklist per assicurarti di aver completato tutti i passaggi necessari:

- [ ] **Form con customFilter()**
  - [ ] Aggiunto tipo di ritorno `: bool` alla firma del metodo
  - [ ] Ritornato `true` per validazioni con successo
  - [ ] Ritornato `false` per validazioni fallite
  - [ ] Testata la logica di validazione custom
  
- [ ] **Utilizzo di Response**
  - [ ] Cercate tutte le occorrenze di `->setResponseType(`
  - [ ] Sostituite con constructor injection
  
- [ ] **ErrorHandler e Debugger**
  - [ ] Aggiornato `Public/index.php` per creare istanze
  - [ ] Sostituito `handleNonThrowableError()` con `registerNonThrowableErrorHandler()`
  - [ ] Iniettato `$debugger` in `Dispatcher`
  - [ ] Verificate altre chiamate statiche a `ErrorHandler` o `Debugger`
  
- [ ] **Encryptor (se applicabile)**
  - [ ] Cercate occorrenze di `createInizializationVector`
  - [ ] Sostituite con `createInitializationVector`
  
- [ ] **Testing**
  - [ ] Eseguiti tutti i test unitari
  - [ ] Testati tutti i form in ambiente di sviluppo
  - [ ] Verificato funzionamento del logging
  - [ ] Verificato funzionamento in ambiente di staging

---

## Da 9.x a 10.x

La versione 10.0.0 introduce alcune modifiche che rompono la retrocompatibilità. Questa sezione fornisce una guida completa per la migrazione.

### Breaking Changes

#### 1. CallableController::checkCompatibility() è ora statico

**Impatto**: Medio  
**Componenti interessati**: Controller che implementano `CallableController`

Il metodo `checkCompatibility()` nell'interfaccia `CallableController` è stato modificato da metodo di istanza a metodo statico.

**Prima (9.x)**:
```php
class MyController extends BaseController implements CallableController
{
    public function checkCompatibility(array $arguments): bool
    {
        return count($arguments) === 2;
    }
}
```

**Dopo (10.x)**:
```php
class MyController extends BaseController implements CallableController
{
    public static function checkCompatibility(array $arguments): bool
    {
        return count($arguments) === 2;
    }
}
```

**Azione richiesta**:
- Aggiungere la keyword `static` alla firma del metodo `checkCompatibility()`
- Se il metodo accede a proprietà di istanza (`$this`), refactorizzare per utilizzare solo i parametri passati

---

#### 2. Rimozione dell'interfaccia CrudInterface

**Impatto**: Basso  
**Componenti interessati**: Controller che implementano `CrudInterface`

L'interfaccia `CrudInterface` è stata rimossa in quanto non forniva valore aggiunto rispetto a `BaseController`.

**Prima (9.x)**:
```php
class PostController extends BaseController implements CrudInterface
{
    // Implementazione
}
```

**Dopo (10.x)**:
```php
class PostController extends BaseController
{
    // Implementazione (nessuna modifica ai metodi)
}
```

**Azione richiesta**:
- Rimuovere `implements CrudInterface` dalla dichiarazione della classe
- Nessuna modifica ai metodi è necessaria

---

#### 3. Language::getFriendlyLabel() richiede file di localizzazione

**Impatto**: Alto  
**Componenti interessati**: Tutti i progetti che utilizzano `Language::getFriendlyLabel()`

Il metodo `getFriendlyLabel()` non utilizza più valori hardcoded ma richiede la presenza di file di localizzazione nella directory `config/locales/`.

**Prima (9.x)**:
```php
// Funzionava anche senza file di localizzazione
$label = Language::getFriendlyLabel('it');
```

**Dopo (10.x)**:
```php
// Richiede il file config/locales/it.json con:
// {
//   "language": {
//     "friendly_label": "Italiano"
//   }
// }
$label = Language::getFriendlyLabel('it');
```

**Azione richiesta**:
1. Creare la directory `config/locales/` se non esiste
2. Per ogni lingua supportata, creare un file JSON (es. `it.json`, `en.json`)
3. Aggiungere la struttura richiesta:
```json
{
  "language": {
    "friendly_label": "Nome Lingua"
  }
}
```

**Esempio di file di localizzazione**:

`config/locales/it.json`:
```json
{
  "language": {
    "friendly_label": "Italiano"
  }
}
```

`config/locales/en.json`:
```json
{
  "language": {
    "friendly_label": "English"
  }
}
```

---

### Miglioramenti non Breaking

#### Lazy Loading della connessione database

La connessione al database viene ora stabilita solo quando effettivamente necessaria, migliorando le performance per operazioni che non richiedono accesso al database.

**Nessuna azione richiesta** - funziona automaticamente.

---

#### Refactoring del DataMapper

Il sistema ORM è stato refactorizzato per migliorare la manutenibilità e la testabilità:
- Introdotto `TransactionManager` per la gestione delle transazioni
- Introdotto `QueryExecutor` per l'esecuzione delle query
- Migliorata la separazione delle responsabilità

**Nessuna azione richiesta** - l'API pubblica rimane invariata.

---

### Checklist di Migrazione

Utilizza questa checklist per assicurarti di aver completato tutti i passaggi necessari:

- [ ] **Controller con CallableController**
  - [ ] Aggiunto `static` a tutti i metodi `checkCompatibility()`
  - [ ] Verificato che `checkCompatibility()` non utilizzi `$this`
  
- [ ] **Controller con CrudInterface**
  - [ ] Rimosso `implements CrudInterface` dalle dichiarazioni delle classi
  
- [ ] **Localizzazione**
  - [ ] Creata directory `config/locales/`
  - [ ] Creati file JSON per ogni lingua supportata
  - [ ] Aggiunta struttura `language.friendly_label` in ogni file
  - [ ] Testato `Language::getFriendlyLabel()` per tutte le lingue
  
- [ ] **Testing**
  - [ ] Eseguiti tutti i test unitari
  - [ ] Eseguiti test di integrazione
  - [ ] Verificato funzionamento in ambiente di staging

---

### Supporto e Risorse

- **Changelog completo**: Vedi [CHANGELOG.md](CHANGELOG.md)
- **Policy di supporto**: Vedi [SECURITY.md](SECURITY.md)
- **Issue tracker**: [GitHub Issues](https://github.com/valentinodelapa/SismaFramework/issues)

Per domande o problemi durante la migrazione, apri una issue sul repository GitHub.
