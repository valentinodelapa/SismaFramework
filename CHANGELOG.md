# Changelog

All notable changes to this project will be documented in this file.

## [13.0.1] - 2027-01-02 - Progetto Installato Pronto all'Uso e Modulo Applicativo nei Comandi Console

Patch che rende funzionante da subito il progetto creato da `sisma install`, con il modulo applicativo registrato e un `HomeController` che gestisce anche le pagine di errore in produzione, che fa leggere ai comandi console e alle fixture il file di localizzazione del proprio modulo, che fa saltare a `sisma fixtures` i moduli senza cartella `Fixtures` e che organizza i template dello scaffolding nelle cartelle del modulo applicativo. Corregge inoltre la guida introduttiva e i riferimenti al file di configurazione nella documentazione.

### 🐛 Bug Fix

#### `Console/Services/Installation/InstallationManager` — pagine di errore assenti nei progetti installati

In produzione `ErrorHandler::handleBaseException()` mostra l'errore con il controller di default ricevuto come argomento, e il `Public/index.php` copiato da `install` non ne passava nessuno: veniva usato `SampleController`, che cerca le proprie viste nel modulo applicativo del progetto, dove non esistono. Qualunque eccezione, comprese quelle con risposta 404, produceva così un errore 500 senza pagina, e dalla 13.0.0, con la produzione come ambiente di default, accadeva in ogni progetto appena installato. `install` genera ora nel modulo applicativo un `HomeController` che implementa `DefaultControllerInterface`, con le viste `home/index`, `home/error` e `home/notify` e il file di localizzazione nella lingua configurata, e lo passa a `handleBaseException()` nel `Public/index.php` del progetto. Il nome del progetto, che diventa il namespace del modulo, viene verificato prima di creare qualunque file.

#### `Console/Services/Installation/InstallationManager` — modulo applicativo non registrato

`install` creava il modulo applicativo ma scriveva `MODULE_FOLDERS` vuota, per cui i controller, le entità e le fixture del modulo non venivano trovati finché non lo si registrava a mano. Il modulo viene ora registrato in `MODULE_FOLDERS` e ne viene creata anche la cartella `Fixtures`.

#### `Console/Services/Fixtures/FixturesManager` — `sisma fixtures` interrotto dai moduli senza fixture

Le fixture venivano cercate con `scandir()` nella cartella `Fixtures` di ogni modulo registrato: se un modulo non l'aveva, l'avviso di `scandir()` veniva trasformato in errore dalla console e il comando terminava. Le classi vengono ora cercate con `ModuleManager::getModuleClassNames()`, che ignora i moduli senza cartella e considera solo i file PHP.

#### `Console/HelperClasses/CommandDispatcher` e `Console/Services/Fixtures/FixturesManager` — file di localizzazione non trovato nei comandi console

Il modulo applicativo, da cui dipende il file di localizzazione letto da viste, template ed enumerazioni, era impostato solo nel flusso web: nei comandi console restava vuoto e ogni lettura di una label falliva con `File not found`. `CommandDispatcher` imposta ora il modulo della classe del comando prima di eseguirlo e `FixturesManager` quello di ogni fixture prima di eseguirla, così che le fixture leggano le label del proprio modulo anche se `fixtures` è un comando del framework.

### ♻️ Refactoring

#### `Console/Services/Scaffolding/Templates` — template organizzati nelle cartelle del modulo applicativo

I template dello scaffolding stavano tutti nella cartella principale, con le viste in `Views/`. Sono ora organizzati nelle cartelle del modulo in cui vengono generati i file (`Controllers/`, `Forms/`, `Models/`, `DocumentForms/`, `DocumentModels/`, `Views/crud/`) e quelli delle entità hanno il prefisso `Entity`, come quelli dei documenti hanno il prefisso `Document`: `Controller.tpl`, `Form.tpl` e `Model.tpl` diventano `Controllers/EntityController.tpl`, `Forms/EntityForm.tpl` e `Models/EntityModel.tpl`. Accanto a essi si trovano i nuovi template di `install` (`Controllers/HomeController.tpl`, `Views/home/` e `Locales/locale.tpl`). La cartella indicata con `scaffold --template` deve seguire la nuova struttura (vedi `UPGRADING.md`).

**File modificati**:
- **`Console/Services/Installation/InstallationManager.php`**: verifica del nome del progetto, registrazione del modulo in `MODULE_FOLDERS`, cartella `Fixtures`, generazione di `HomeController`, viste della home e file di localizzazione, `HomeController` passato a `handleBaseException()` nel `Public/index.php` del progetto
- **`Console/Commands/InstallationCommand.php`**: elenco dei file creati aggiornato
- **`Console/Services/Fixtures/FixturesManager.php`**: fixture cercate con `ModuleManager::getModuleClassNames()`, modulo applicativo impostato prima di eseguire ogni fixture
- **`Console/HelperClasses/CommandDispatcher.php`**: modulo applicativo impostato prima di eseguire il comando
- **`Console/Services/Scaffolding/ScaffoldingManager.php`**: nomi dei template con il percorso della cartella
- **`Console/Services/Scaffolding/Templates/`**: template spostati e rinominati; aggiunti `Controllers/HomeController.tpl`, `Views/home/index.tpl`, `Views/home/error.tpl`, `Views/home/notify.tpl` e `Locales/locale.tpl`
- **`Tests/Console/Services/Installation/InstallationManagerTest.php`**: aggiunti `testInstallCreatesDefaultController()`, `testInstallCreatesLocaleFileOfConfiguredLanguage()` e `testInstallThrowsExceptionWithInvalidProjectName()`; verificate la registrazione del modulo e le modifiche a `Public/index.php`
- **`Tests/Console/Services/Fixtures/FixturesManagerTest.php`**: aggiunti `testFixtureManagerSkipsModuleWithoutFixturesFolder()` e `testFixtureManagerSetsApplicationModuleOfExecutedFixture()`
- **`Tests/Console/HelperClasses/CommandDispatcherTest.php`**: verificato il modulo applicativo impostato durante l'esecuzione del comando
- **`Tests/Console/Services/Scaffolding/ScaffoldingManagerTest.php`**: percorsi dei template aggiornati

### 📖 Documentazione

Gli esempi della guida introduttiva e della guida all'installazione sono stati eseguiti su un progetto creato da zero.

- **`docs/getting-started.md`**: riscritta sul progetto generato da `install`: dipendenze installate nella radice del progetto, modulo già registrato, tabelle create con `sisma orm-schema` invece che con l'SQL scritto a mano, file di localizzazione completo, viste con le label localizzate
- **`docs/installation.md`**: `composer install` eseguito nella radice del progetto e non nella cartella del framework, elenco aggiornato di quanto crea `install`, requisiti del nome del progetto; nel metodo manuale `composer require psr/log` e il nuovo passo per creare il modulo applicativo
- **`docs/configuration-reference.md`**, **`docs/performance.md`**, **`docs/security.md`**: le costanti lette dalle variabili d'ambiente (`DEVELOPMENT_ENVIRONMENT`, `HTTPS_IS_FORCED`, `ENCRYPTION_PASSPHRASE`, `ORM_DATABASE_*`) sono mostrate con `define()` e `getenv()`, perché ridichiararle con `const` non ha effetto; tolto `SismaFramework` dagli esempi di `MODULE_FOLDERS`
- **`docs/best-practices.md`**, **`docs/controllers.md`**, **`docs/conventions.md`**, **`docs/debug-bar.md`**, **`docs/deployment.md`**, **`docs/helper-classes.md`**, **`docs/internationalization.md`**, **`docs/module-architecture.md`**, **`docs/static-assets.md`**, **`docs/testing.md`**, **`docs/troubleshooting.md`**: il file di configurazione del progetto è indicato come `Config/configFramework.php` invece di `Config/config.php`
- **`docs/error-handling-and-logging.md`**: aggiunta la sezione "Pagine di Errore del Progetto"
- **`docs/internationalization.md`**: modulo di cui vengono lette le label nei comandi console e nelle fixture
- **`docs/data-fixtures.md`**: moduli senza cartella `Fixtures` ignorati
- **`docs/scaffolding.md`**: nuova struttura della cartella dei template personalizzati
- **`UPGRADING.md`**: sezione "Da 13.0.0 a 13.0.1" e voci della checklist
- **`Sample/Views/home/index.php`**: passi del Quick Start allineati a `install` (dipendenze installate nella radice del progetto), namespace dell'esempio Hello World, struttura del modulo con `Fixtures/` e `HomeController`
- **`Sample/module.json`**: versione 2.0.1
- **`docs-phpdoc/`**: rigenerate tramite `composer phpdoc` le pagine di `InstallationCommand`, `CommandDispatcher`, `FixturesManager`, `InstallationManager` e `ScaffoldingManager`, con l'indice di ricerca
- **Copertura dei test**: misurata con PCOV sull'intera suite (2144 test, comprese le integrazioni MySQL e MongoDB), è del 93,02% delle righe: il badge e il sito confermano >90%

### ✅ Backward Compatibility

- **Template personalizzati dello scaffolding**: chi usa `scaffold --template` deve spostare e rinominare i file della propria cartella dei template secondo la nuova struttura. La modifica, che in una patch non sarebbe ammessa, è stata inclusa nella 13.0.1 perché la 13.0.0 è stata rilasciata lo stesso giorno
- **Progetti esistenti**: continuano a funzionare senza modifiche; per avere le pagine di errore in produzione devono passare a `handleBaseException()` un controller che implementa `DefaultControllerInterface` (vedi `UPGRADING.md`)

## [13.0.0] - 2027-01-02 - ODM, Schema del Database dalle Entità e Configurazione tramite Attributi

Versione major che introduce l'ODM per i database documentali (MongoDB), la generazione e l'allineamento dello schema del database dalle entità con il comando `orm-schema`, e la configurazione tramite attributi PHP di comandi console ed entità. Oltre a tutte le modifiche già rilasciate fino alla 12.22.12 e allo spostamento di `BaseForm`, `Filter` e `FilterType` dal modulo `Core` al modulo `Orm` della [13.0.0-alpha.1](#1300-alpha1---2026-09-15---pre-release-spostamento-baseform-filter-e-filtertype-dal-modulo-core-al-modulo-orm), comprende la rimozione del supporto alla chiave piatta per la localizzazione dei template in sottocartelle, deprecata in [12.4.0](#1240---2026-09-27---localizzazione-gerarchica-dei-template-e-label-common-facoltative-in-localizator), la rimozione del metodo `configure()` dei comandi console, deprecato in 12.5.0 a favore di `help()`, l'unificazione delle interfacce dei tipi custom introdotte con la 12.6.0, la rimozione del vettore d'inizializzazione condiviso delle proprietà cifrate, deprecato in 12.11.0 a favore del vettore per proprietà, la lettura di `DEVELOPMENT_ENVIRONMENT` da variabile d'ambiente con l'ambiente di produzione come default, la lettura di `HTTPS_IS_FORCED` da variabile d'ambiente, la rimozione dell'estensione `.jsm` dalle risorse statiche, deprecata in 12.15.0, la rimozione del caricamento diretto di `Config/configFramework.php` da parte del comando `sisma`, deprecato in 12.16.0 a favore di `Config/bootstrap.php`, la rimozione degli argomenti `Language` dei trait delle enumerazioni, deprecati in [12.17.0](#12170---2026-11-22---localizator-come-api-pubblica-trait-localizableenumeration-e-label-dei-template) a favore di `Localizator`, la sostituzione con attributi PHP di `checkCompatibility()` dei comandi console (`#[AsCommand]`) e di `setEncryptedProperties()` delle entità (`#[Encrypted]`), la sostituzione di `setPropertyDefaultValue()` delle entità con i default nella dichiarazione e l'attributo `#[DefaultValue]`, e la ridenominazione con il prefisso `ORM_` delle costanti del database relazionale e di `REFERENCE_CACHE_PATH` in `ENTITY_REFERENCE_CACHE_PATH`.

### 💥 Breaking Changes

#### `Core/HelperClasses/Localizator::getTemplateLocaleArray()` — rimossa la chiave piatta per i template in sottocartelle

La 12.4.0 ha introdotto per i template la localizzazione gerarchica, con chiavi che rispecchiano le sottocartelle di `Templates/`, mantenendo per compatibilità la forma precedente: la chiave piatta con il percorso completo del template (es. `"emails/welcome": {...}` direttamente dentro `templates`), che se presente aveva la precedenza sulla struttura gerarchica. Quella forma non è più supportata: `getTemplateLocaleArray()` segue ora esclusivamente la struttura gerarchica, e una chiave piatta viene ignorata senza errori, per cui il template riceve solo le eventuali label `common` dei livelli attraversati.

**Prima (12.x)**:
```json
"templates": {
    "emails/welcome": { "subject": "Benvenuto" }
}
```

**Dopo (13.x)**:
```json
"templates": {
    "emails": {
        "welcome": { "subject": "Benvenuto" }
    }
}
```

**File modificati**:
- **`Core/HelperClasses/Localizator.php`**: `getTemplateLocaleArray()` delega direttamente a `getHierarchicalLocaleArray()`; rimosso il metodo privato `isDeprecatedFlatTemplateKey()`
- **`Tests/Core/HelperClasses/LocalizatorTest.php`**: `testGetTemplateLocaleArraySupportsDeprecatedFlatKey()` sostituito da `testGetTemplateLocaleArrayIgnoresFlatKey()`, che verifica che la chiave piatta `"emails/reminder"` di `TestsApplication/Locales/it_IT.json` venga ignorata e che il template riceva le sole label `common`
- **`TestsApplication/Templates/emails/reminder.tpl`**: rimosso, non più referenziato
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunta la voce corrispondente a `getBreakingChanges()`; la conversione non è automatizzata perché i transformer di `sisma upgrade` operano solo sul codice PHP
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 2 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/internationalization.md`**: la nota di deprecazione è sostituita dalla nota di rimozione

**Migrazione**: Convertire in chiavi annidate, un livello per ogni segmento del percorso, tutte le chiavi contenenti `/` nella sezione `templates` dei file di localizzazione. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Console/BaseClasses/BaseCommand` — rimosso `configure()`, `help(): string` astratto

La 12.5.0 ha introdotto `help(): string`, che restituisce il testo d'aiuto del comando, deprecando `configure(): void`, che lo stampava: il nome richiamava una fase di preparazione del comando, mentre dalla 12.4.2 il metodo viene chiamato solo con l'opzione `--help`. `configure()` è ora rimosso e `help(): string` è astratto: ogni comando deve implementarlo. Con `--help`, `BaseCommand::run()` esegue `$this->output($this->help())`.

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

La conversione non è gestita da `sisma upgrade` e va eseguita **prima** dell'aggiornamento alla 13: all'avvio il dispatcher carica le classi di tutti i comandi dei moduli, e un comando che non implementa `help()`, o che dichiara `configure()` con `#[\Override]`, provoca un fatal error al caricamento, che impedisce l'esecuzione di qualunque comando `sisma`, compreso `sisma upgrade`. Sulla 12.5.x ogni comando ancora da convertire emette un avviso di deprecazione quando viene invocato con `--help`.

**File modificati**:
- **`Console/BaseClasses/BaseCommand.php`**: rimosso `configure()`; `help(): string` diventa astratto; `run()` con `--help` esegue `$this->output($this->help())`
- **`Console/Commands/FixturesCommand.php`**, **`Console/Commands/InstallationCommand.php`**, **`Console/Commands/ScaffoldCommand.php`**, **`Console/Commands/UpgradeCommand.php`**: `configure()` convertito in `help(): string`
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunta la voce corrispondente a `getBreakingChanges()`
- **`Tests/Console/BaseClasses/BaseCommandTest.php`**: nuovo test, che copre la stampa di `help()` con `--help` senza esecuzione del comando e il suggerimento in caso di fallimento
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`Tests/Console/HelperClasses/CommandDispatcherTest.php`**, **`Tests/Console/HelperClasses/Dispatcher/CommandFactoryTest.php`**: i comandi fittizi implementano `help(): string`
- **`Tests/Console/Commands/UpgradeCommandTest.php`**, **`Tests/Console/Commands/InstallationCommandTest.php`**: `testConfigureShowsHelpMessage()` rinominato in `testHelpOptionShowsHelpMessage()` e `testConfigureShowsSkipDbOption()` in `testHelpOptionShowsSkipDbOption()`
- **`UPGRADING.md`**: aggiunto il breaking change 3 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"

**Migrazione**: Prima di aggiornare alla 13, convertire `configure(): void` in `help(): string` in tutti i comandi dei moduli, eliminando gli avvisi di deprecazione della 12.5.x. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Orm/Interfaces/CustomDateTimeInterface` — estende `CustomTypeInterface`

La 12.6.0 ha introdotto `CustomTypeInterface` lasciandola separata da `CustomDateTimeInterface`, per non rompere le implementazioni esistenti di `equals(CustomDateTimeInterface $other)`, e il change tracking di `BaseEntity` doveva quindi controllare entrambe le interfacce. `CustomDateTimeInterface` estende ora `CustomTypeInterface` e non dichiara più un proprio `equals()`: il metodo ereditato è `equals(CustomTypeInterface $other): bool`, e il change tracking considera una sola interfaccia. `SismaDate`, `SismaDateTime` e `SismaTime` restituiscono `false` quando l'argomento non è un `CustomDateTimeInterface`, per esempio un `SismaJson`; il confronto tra date resta invariato.

**Prima (12.x)**:
```php
public function equals(CustomDateTimeInterface $other): bool
{
    return $this->getTimestamp() === $other->getTimestamp();
}
```

**Dopo (13.x)**:
```php
public function equals(CustomTypeInterface $other): bool
{
    return ($other instanceof CustomDateTimeInterface) && ($this->getTimestamp() === $other->getTimestamp());
}
```

**File modificati**:
- **`Orm/Interfaces/CustomDateTimeInterface.php`**: estende `CustomTypeInterface`; rimossa la dichiarazione di `equals(self $other)`
- **`Orm/CustomTypes/SismaDate.php`**, **`Orm/CustomTypes/SismaDateTime.php`**, **`Orm/CustomTypes/SismaTime.php`**: `equals()` accetta un `CustomTypeInterface` e restituisce `false` per i tipi che non sono date
- **`Orm/BaseClasses/BaseEntity.php`**: `checkCustomTypePropertyChange()` controlla solo `CustomTypeInterface`; rimosso il metodo privato `isCustomType()`
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunta la voce corrispondente a `getBreakingChanges()`
- **`Tests/Orm/CustomTypes/SismaDateTest.php`**, **`Tests/Orm/CustomTypes/SismaDateTimeTest.php`**, **`Tests/Orm/CustomTypes/SismaTimeTest.php`**: aggiunti `testIsCustomType()` e `testEqualsWithOtherCustomType()`
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 4 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"

**Migrazione**: Nelle classi applicative che implementano `CustomDateTimeInterface`, dichiarare `equals(CustomTypeInterface $other): bool` e restituire `false` quando l'argomento non è un `CustomDateTimeInterface`. Per preparare il codice sulla 12.6.x si può usare il tipo unione `CustomDateTimeInterface|CustomTypeInterface`, compatibile con entrambe le versioni. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Orm/BaseClasses/BaseEntity` — rimosso il vettore d'inizializzazione condiviso delle proprietà cifrate

La 12.11.0 ha introdotto il vettore d'inizializzazione per proprietà, deprecando quello condiviso da tutte le proprietà cifrate della riga (`initializationVector`), che rivela quando due proprietà della stessa riga iniziano con gli stessi 16 byte. Il vettore condiviso è ora rimosso: ogni proprietà cifrata usa esclusivamente la proprietà `<proprietà>InitializationVector`, e una proprietà cifrata che non la dichiara viene salvata in chiaro. In lettura la colonna `initialization_vector` non viene più consultata: un valore cifrato senza il proprio vettore viene restituito così com'è. Con il vettore condiviso è rimossa anche la protezione introdotta nella 12.11.0, che sulle entità caricate solo in parte lo manteneva invece di rigenerarlo, e il controllo `hasColumn()` in `DataMapper::parseSingleProperty()`, che serviva a non aggiungere due volte la colonna condivisa alla stessa query.

**Prima (12.x)**:
```php
protected ?string $privateKey = null;
protected ?string $initializationVector = null;
```

**Dopo (13.x)**:
```php
protected ?string $privateKey = null;
protected ?string $privateKeyInitializationVector = null;
```

**File modificati**:
- **`Orm/BaseClasses/BaseEntity.php`**: rimossi la proprietà `$initializationVectorPropertyName` e il metodo `getInitializationVectorPropertyName()`; `getPropertyInitializationVectorName()` restituisce sempre il nome del vettore della proprietà; `isInitializationVector()` riconosce solo i vettori delle proprietà cifrate; rimosso il metodo privato `getOwnInitializationVectorPropertyNames()`
- **`Orm/HelperClasses/DataMapper.php`**: `parseSingleProperty()` genera e scrive il vettore della proprietà a ogni salvataggio; rimosso il metodo privato `initializationVectorIsRenewable()`
- **`Orm/BaseClasses/BaseResultSet.php`**: `decryptValue()` legge solo la colonna del vettore della proprietà
- **`TestsApplication/Entities/EntityWithEncryptedPropertyOne.php`**, **`TestsApplication/Entities/EntityWithEncryptedPropertyTwo.php`**, **`TestsApplication/Entities/EntityWithNullableEncryptedProperty.php`**: `initializationVector` sostituito dai vettori delle singole proprietà
- **`TestsApplication/Entities/EntityWithOwnInitializationVectors.php`**: rimossa, equivalente a `EntityWithEncryptedPropertyOne`
- **`Tests/Orm/HelperClasses/DataMapperTest.php`**: `testSaveNewEntityWithEncryptedPropertyOne()` e `testSaveNewEntityWithEncryptedPropertyTwo()` delegano al nuovo metodo privato `assertInsertAndUpdateOfEncryptedProperties()`, che verifica un vettore distinto per proprietà all'insert e vettori nuovi all'update; `testSaveEntityWithNullEncryptedPropertyKeepsNull()` e `testUpdateRewritesOnlyInitializationVectorOfSavedProperty()` allineati al vettore per proprietà; rimossi `testInsertEncryptsEachPropertyWithItsOwnInitializationVector()`, coperto dai test precedenti, e `testUpdatePartiallyLoadedEntityKeepsSharedInitializationVector()`
- **`Tests/Orm/ResultSets/ResultSetMysqlTest.php`**: i test di lettura usano il vettore per proprietà; `testFetchWithOwnInitializationVectors()` e `testFetchWithOwnInitializationVectorFallsBackToSharedInitializationVector()` sostituiti da `testFetchIgnoresSharedInitializationVector()`
- **`Tests/Orm/BaseClasses/BaseEntityTest.php`**: `testPropertyInitializationVectorName()` verifica che `initializationVector` non sia più riconosciuto come vettore
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunta la voce corrispondente a `getBreakingChanges()`
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 5 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/orm.md`**: la sezione "Proprietà Cifrate" documenta il solo vettore per proprietà e rimanda alla procedura di migrazione

#### `Config/config.php` — `DEVELOPMENT_ENVIRONMENT` letta dalla variabile d'ambiente, produzione come default

`DEVELOPMENT_ENVIRONMENT` era l'unica impostazione dipendente dall'ambiente ancora scritta come letterale nel file versionato, con default `true`: un deployment che non la modificava esponeva in produzione stack trace, debug bar e log verbosi. Come le credenziali del database e `ENCRYPTION_PASSPHRASE`, la costante è ora risolta tramite `getenv()`, e il valore viene convertito con `FILTER_VALIDATE_BOOLEAN`, perché `getenv()` restituisce stringhe e `"false"` sarebbe altrimenti interpretata come vera. `true`, `1`, `on` e `yes` attivano l'ambiente di sviluppo; qualsiasi altro valore o la variabile assente attivano l'ambiente di produzione.

**Prima (12.x)**:
```php
const DEVELOPMENT_ENVIRONMENT = true;
```

**Dopo (13.x)**:
```php
define(__NAMESPACE__ . '\DEVELOPMENT_ENVIRONMENT', filter_var(getenv('DEVELOPMENT_ENVIRONMENT'), FILTER_VALIDATE_BOOLEAN));
```

**File modificati**:
- **`Config/config.php`**: `DEVELOPMENT_ENVIRONMENT` convertita da `const` a `define()` con `filter_var(getenv('DEVELOPMENT_ENVIRONMENT'), FILTER_VALIDATE_BOOLEAN)`
- **`.env.example`**: aggiunta `DEVELOPMENT_ENVIRONMENT=true` con la descrizione dei valori accettati
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunta la voce corrispondente a `getBreakingChanges()`
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 6 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/configuration-reference.md`**, **`docs/deployment.md`**, **`docs/debug-bar.md`**: documentata la lettura della costante dalla variabile d'ambiente e il nuovo default

**Migrazione**: Nei progetti installati con la 13, impostare `DEVELOPMENT_ENVIRONMENT=true` negli ambienti di sviluppo. I `Config/configFramework.php` esistenti non vengono modificati dall'aggiornamento. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

**Migrazione**: Sulla 12.11.x, prima dell'aggiornamento, aggiungere a ogni entità e tabella il vettore di ciascuna proprietà cifrata e ricifrare tutte le righe esistenti salvando di nuovo le entità, verificando che nessun valore cifrato abbia il vettore proprio a `NULL`. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Core/Enumerations/Resource` — rimossa l'estensione `jsm`

`.jsm` era l'estensione dei moduli JavaScript proprietari di Mozilla, dismessi da Firefox a favore dei moduli ECMAScript standard, che usano `.mjs`, gestita come risorsa statica dalla 12.15.0. Il caso `jsm` di `Resource` e il caso `textJsm` di `ContentType`, deprecati in 12.15.0, sono rimossi: le richieste di file `.jsm` non vengono più servite come risorse statiche, salvo che l'estensione sia dichiarata nella configurazione del progetto.

**File modificati**:
- **`Core/Enumerations/Resource.php`**: rimosso il caso `jsm` da `isRenderable()`, `isDownloadable()` e `getContentType()`
- **`Core/Enumerations/ContentType.php`**: rimosso il caso `textJsm` da `getMime()` e `toResource()`
- **`Tests/Core/Enumerations/ContentTypeTest.php`**: rimosse le verifiche su `ContentType::textJsm`
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunta la voce corrispondente a `getBreakingChanges()`
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 7 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"

**Migrazione**: Rinominare in `.mjs` i file `.jsm` dei moduli, aggiornando i riferimenti nei template e negli `import`, oppure dichiarare `'jsm' => 'text/javascript'` in `CUSTOM_RENDERABLE_RESOURCE_TYPES`. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Console/sisma` — rimosso il caricamento diretto di `Config/configFramework.php`

La 12.16.0 ha introdotto `Config/bootstrap.php`, il file del progetto che carica la configurazione del framework, quelle dei moduli e `vendor/autoload.php`, mantenendo come fallback deprecato il caricamento diretto di `Config/configFramework.php` nei progetti che non avevano ancora il bootstrap. Il fallback è rimosso: `sisma` carica `Config/bootstrap.php` del progetto e, se manca, quello del modulo SismaFramework. In un progetto senza bootstrap la console usa quindi la configurazione del modulo invece di quella del progetto, senza errori. Le richieste web non sono interessate.

**Prima (12.x)**:
```php
if (file_exists($projectBootstrap)) {
    require_once $projectBootstrap;
} elseif (file_exists($projectConfig)) {
    require_once $projectConfig;
} else {
    require_once dirname(__DIR__, 1) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'bootstrap.php';
}
```

**Dopo (13.x)**:
```php
require_once file_exists($projectBootstrap) ? $projectBootstrap : dirname(__DIR__, 1) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'bootstrap.php';
```

**File modificati**:
- **`Console/sisma`**: rimossi il ramo che caricava `Config/configFramework.php` e l'avviso di deprecazione
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunta la voce corrispondente a `getBreakingChanges()`
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 8 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/configuration-reference.md`**: l'ordine di caricamento di `sisma` non comprende più `Config/configFramework.php`, e l'adozione del bootstrap è indicata come passo da completare prima dell'aggiornamento

**Migrazione**: Sulla 12.16.x, prima dell'aggiornamento, creare `Config/bootstrap.php` nella root del progetto, includendo le configurazioni dei moduli, finché `sisma` non mostra più l'avviso di deprecazione. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Core/Traits` — rimossi gli argomenti `Language` dei trait delle enumerazioni

La 12.17.0 ha fatto ricevere ai trait delle enumerazioni un `Localizator`, come già `Templater` e `RenderService`, lasciando accettati per compatibilità gli argomenti `Language`, deprecati. Il supporto è rimosso: `getFriendlyLabel()` e `getChoiceFromEnumerations()` ricevono un percorso nella localizzazione e un `Localizator`, i metodi dinamici `{metodo}ChoiceBy()` di `ReferencedSelectableEnumeration` e `getChoiceByMultipleParent()` di `MultipleSelfReferencedEnumeration` ricevono un `Localizator`. Passare un `Language` provoca un `TypeError`.

**Prima (12.x)**:
```php
public function getFriendlyLabel(Language|string|array $path = [], Localizator $localizator = new Localizator()): string
public static function getChoiceFromEnumerations(Language|string|array $path = [], Localizator $localizator = new Localizator()): array
public function getChoiceByMultipleParent(Language|Localizator $localizator = new Localizator()): array
```

**Dopo (13.x)**:
```php
public function getFriendlyLabel(string|array $path = [], Localizator $localizator = new Localizator()): string
public static function getChoiceFromEnumerations(string|array $path = [], Localizator $localizator = new Localizator()): array
public function getChoiceByMultipleParent(Localizator $localizator = new Localizator()): array
```

**File modificati**:
- **`Core/Traits/LocalizableEnumeration.php`**: `getFriendlyLabel()` non accetta più un `Language`; rimosso il metodo privato `resolveLocalizator()`
- **`Core/Traits/SelectableEnumeration.php`**: `getChoiceFromEnumerations()` non accetta più un `Language`
- **`Core/Traits/ReferencedSelectableEnumeration.php`**, **`Core/Traits/MultipleSelfReferencedEnumeration.php`**: ricevono solo un `Localizator`
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunta la voce corrispondente a `getBreakingChanges()`
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`Tests/Core/Traits/LocalizableEnumerationTest.php`**, **`Tests/Core/Traits/SelectableEnumerationTest.php`**: rimosso il test sul `Language` deprecato; i test che indicavano la lingua usano un `Localizator`
- **`UPGRADING.md`**: aggiunto il breaking change 9 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/internationalization.md`**, **`docs/traits.md`**: le note di deprecazione sono sostituite dalla nota sulla rimozione
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc` per le nuove firme dei trait

**Migrazione**: Impostare la lingua della richiesta con `Localizator::setLanguage()` e omettere l'argomento, oppure passare un `Localizator`: `getFriendlyLabel($language)` diventa `getFriendlyLabel([], new Localizator($language))`. La migrazione si può fare già sulla 12.17.x. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Config/config.php` — costanti del database relazionale rinominate con il prefisso `ORM_`

Con l'introduzione dell'ODM la configurazione distingue il database relazionale da quello documentale. Le costanti `DATABASE_HOST`, `DATABASE_NAME`, `DATABASE_PASSWORD`, `DATABASE_PORT` e `DATABASE_USERNAME` diventano `ORM_DATABASE_*`, e `DEFAULT_ADAPTER_TYPE` diventa `DEFAULT_ORM_ADAPTER_TYPE`. Cambiano allo stesso modo le variabili d'ambiente lette da `config.php` e le proprietà di `Config` (`databaseHost` diventa `ormDatabaseHost`, `defaultAdapterType` diventa `defaultOrmAdapterType`). Una costante con il vecchio nome dichiarata nel `configFramework.php` del progetto viene ignorata senza errori, e senza la variabile d'ambiente `ORM_DATABASE_*` l'ORM tenta la connessione con credenziali vuote.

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

**File modificati**:
- **`Config/config.php`**: costanti `DATABASE_*` e `DEFAULT_ADAPTER_TYPE` rinominate in `ORM_DATABASE_*` e `DEFAULT_ORM_ADAPTER_TYPE`, lette dalle variabili d'ambiente `ORM_DATABASE_*`
- **`Core/HelperClasses/Config.php`**: proprietà `ormDatabase*` e `defaultOrmAdapterType`
- **`Orm/BaseClasses/BaseAdapter.php`**, **`Orm/HelperClasses/DataMapper.php`**, **`Orm/HelperClasses/DataMapper/QueryExecutor.php`**, **`Orm/HelperClasses/DataMapper/TransactionManager.php`**: usano le proprietà rinominate
- **`.env.example`**: variabili `ORM_DATABASE_*`
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunto il breaking change, da applicare a mano
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 10 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/configuration-reference.md`**, **`docs/installation.md`**: documentate le costanti rinominate

**Migrazione**: Rinominare le costanti in `Config/configFramework.php` e le variabili d'ambiente in tutti gli ambienti; sostituire gli accessi a `$config->database*` e `$config->defaultAdapterType` nel codice dei moduli. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Config/config.php` — `REFERENCE_CACHE_PATH` rinominata in `ENTITY_REFERENCE_CACHE_PATH`

La cache dei riferimenti tra entità dell'ORM si affianca alla mappa dei riferimenti dei documenti dell'ODM, salvata nel file `DOCUMENT_REFERENCE_CACHE_PATH`. Per coerenza la costante `REFERENCE_CACHE_PATH` diventa `ENTITY_REFERENCE_CACHE_PATH`, il file predefinito `referenceCache.json` diventa `entityReferenceCache.json` e la proprietà di `Config` `referenceCachePath` diventa `entityReferenceCachePath`. Il file viene rigenerato in automatico e non va migrato; una costante con il vecchio nome dichiarata nel `configFramework.php` del progetto viene però ignorata senza errori, e il file viene scritto nella cartella della cache del modulo SismaFramework.

**Prima (12.x)**:
```php
const REFERENCE_CACHE_PATH = REFERENCE_CACHE_DIRECTORY . "referenceCache.json";
```

**Dopo (13.x)**:
```php
const ENTITY_REFERENCE_CACHE_PATH = REFERENCE_CACHE_DIRECTORY . "entityReferenceCache.json";
```

**File modificati**:
- **`Config/config.php`**: costante `ENTITY_REFERENCE_CACHE_PATH`
- **`Core/HelperClasses/Config.php`**: proprietà `entityReferenceCachePath`
- **`Orm/HelperClasses/Cache.php`**: usa la proprietà rinominata
- **`Tests/Orm/HelperClasses/CacheTest.php`**, **`Tests/Orm/HelperClasses/DataMapperTest.php`**, **`Tests/Orm/BaseClasses/BaseFormTest.php`**, **`Tests/Orm/BaseClasses/BaseModelTest.php`**, **`Tests/Orm/ExtendedClasses/*Test.php`**, **`Tests/Orm/JoinEagerLoadingTest.php`**: configurazione dei test aggiornata
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunto il breaking change, da applicare a mano
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 11 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/configuration-reference.md`**, **`docs/orm-additional-features.md`**, **`docs/deployment.md`**, **`docs/troubleshooting.md`**, **`docs/odm.md`**: documentati il nuovo nome e il nuovo file

**Migrazione**: Rinominare la costante in `Config/configFramework.php`, aggiungere `DOCUMENT_REFERENCE_CACHE_PATH` ed eliminare il vecchio file `referenceCache.json`. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Console/BaseClasses/BaseCommand` — `#[AsCommand]` al posto di `checkCompatibility()`

Il nome di un comando era restituito da `checkCompatibility(string $command): bool`, per cui il dispatcher doveva istanziare ogni comando per trovare quello richiesto, e l'elenco mostrato da `sisma` senza argomenti era scritto a mano, senza i comandi dei moduli. Ora ogni comando dichiara nome, descrizione e argomenti con il nuovo attributo `#[AsCommand]`: `CommandDispatcher` legge gli attributi senza istanziare le classi, istanzia solo il comando eseguito e costruisce dagli attributi l'elenco dei comandi, compresi quelli dei moduli. `checkCompatibility()` è rimosso, e un comando senza attributo interrompe la console con una `RuntimeException`. Con `--module` vengono caricati solo i comandi del modulo indicato. Senza `--module`, tra comandi con lo stesso nome vince quello del modulo più in alto, come per i controller: l'ordine è quello di `MODULE_FOLDERS`, seguito dai moduli non configurati e dal framework, se non compare in `MODULE_FOLDERS`. L'elenco dei comandi è raggruppato per modulo, e accanto a un comando coperto da quello di un altro modulo indica l'opzione `--module` con cui eseguirlo. Un comando dichiarato con `overridable: false` non può essere coperto dai moduli; `upgrade` lo è, e la console lo esegue caricando solo i comandi del framework, per cui funziona anche con i comandi dei moduli non ancora convertiti.

**Prima (12.x)**:
```php
#[\Override]
public function checkCompatibility(string $command): bool
{
    return $command === 'report';
}
```

**Dopo (13.x)**:
```php
#[AsCommand('report', 'Generate the report of a module', '<module>')]
class ReportCommand extends BaseCommand
```

**File modificati**:
- **`Console/Attributes/AsCommand.php`**: nuovo attributo con nome, descrizione, argomenti del comando e `overridable`
- **`Console/BaseClasses/BaseCommand.php`**: rimosso `checkCompatibility()`
- **`Console/HelperClasses/CommandDispatcher.php`**: discovery tramite attributo, istanziazione del solo comando eseguito, elenco dei comandi costruito dagli attributi e raggruppato per modulo, discovery limitata al modulo indicato da `--module`, precedenza secondo `MODULE_FOLDERS` e comandi non sovrascrivibili eseguiti senza caricare i comandi dei moduli; nuovo parametro facoltativo `CommandFactory` del costruttore
- **`Console/HelperClasses/Dispatcher/RegisteredCommand.php`**: nuova classe con l'attributo, la classe e il modulo di un comando trovato
- **`Console/Commands/*Command.php`**: `checkCompatibility()` sostituito da `#[AsCommand]`; `UpgradeCommand` dichiarato con `overridable: false`
- **`Console/Services/Upgrade/Transformers/CommandAttributeTransformer.php`**: nuovo transformer che converte i `checkCompatibility()` che confrontano il comando con un solo nome
- **`Console/Services/Upgrade/Utils/ImportInserter.php`**: nuova classe che aggiunge uno statement `use` in ordine alfabetico, usata dai transformer
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunti il transformer e il breaking change
- **`Tests/Console/HelperClasses/CommandDispatcherTest.php`**: comandi di test con `#[AsCommand]` invece dei mock; aggiunti `testUsageShowsArgumentsAndDescriptionOfCommands()`, `testCommandWithoutAttributeIsRejected()`, `testCommandWithAnotherNameIsNotRun()`, `testModuleOptionSkipsTheCommandsOfOtherModules()`, `testCommandOfTheHighestModuleInModuleFoldersIsRun()`, `testModuleOptionRunsTheCommandOfTheGivenModule()`, `testUsageGroupsTheCommandsByModuleAndShowsTheModuleOptionOfTheOverriddenOnes()`, `testNotOverridableFrameworkCommandIsRunWithoutLoadingTheModuleCommands()`, `testNotOverridableCommandWinsOverTheCommandsOfTheModulesWhenListed()` e `testUpgradeCommandIsNotOverridable()`; `testUsageListsEveryFrameworkCommand()` confronta l'elenco con gli attributi dei comandi
- **`Tests/Console/Commands/*CommandTest.php`**: `testCommandNameIsDeclaredByAttribute()` al posto dei test di `checkCompatibility()`
- **`Tests/Console/BaseClasses/BaseCommandTest.php`**, **`Tests/Console/HelperClasses/Dispatcher/CommandFactoryTest.php`**: rimosso `checkCompatibility()` dai comandi di test
- **`Tests/Console/Services/Upgrade/Transformers/CommandAttributeTransformerTest.php`**, **`Tests/Console/Services/Upgrade/Utils/ImportInserterTest.php`**: nuovi test
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiornati i transformer, il numero atteso di breaking change e le voci attese
- **`UPGRADING.md`**: aggiunto il breaking change 12 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/module-architecture.md`**, **`docs/upgrade.md`**: documentati `#[AsCommand]`, la discovery con `--module` e la strategia 12.x -> 13.0.0

**Migrazione**: Eseguire `php SismaFramework/Console/sisma upgrade <modulo> --to=13.0.0` e aggiungere descrizione e argomenti agli attributi. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Orm/BaseClasses/BaseEntity` — `#[Encrypted]` al posto di `setEncryptedProperties()`

Le proprietà cifrate erano elencate nel metodo astratto `setEncryptedProperties()` con `addEncryptedProperty()`, che ogni entità doveva implementare anche senza proprietà cifrate. Ora si marcano con il nuovo attributo `#[Encrypted]`, accanto alla dichiarazione della proprietà, e `setEncryptedProperties()` e `addEncryptedProperty()` sono rimossi. Le proprietà cifrate di ogni classe vengono lette una volta sola, alla creazione della prima istanza, e in quel momento lanciano un'`InvalidPropertyException`, invece di lasciar salvare i dati in chiaro senza errori, un'entità che dichiara ancora `setEncryptedProperties()`, una proprietà con `#[Encrypted]` senza la proprietà del vettore d'inizializzazione e un attributo di proprietà inesistente (per esempio `#[Encripted]`).

**Prima (12.x)**:
```php
#[\Override]
protected function setEncryptedProperties(): void
{
    $this->addEncryptedProperty('privateKey');
}
```

**Dopo (13.x)**:
```php
#[Encrypted]
protected ?string $privateKey = null;
protected ?string $privateKeyInitializationVector = null;
```

**File modificati**:
- **`Orm/Attributes/Encrypted.php`**: nuovo attributo
- **`Orm/BaseClasses/BaseEntity.php`**: rimossi `setEncryptedProperties()` e `addEncryptedProperty()`; proprietà cifrate lette dagli attributi e memorizzate per classe; controlli sul metodo rimosso, sul vettore d'inizializzazione e sugli attributi inesistenti
- **`Console/Services/Upgrade/Transformers/EncryptedPropertyAttributeTransformer.php`**: nuovo transformer che sostituisce il metodo con gli attributi
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunti il transformer e il breaking change
- **`TestsApplication/Entities/*.php`**, **`Sample/Entities/*.php`**: convertite con il transformer
- **`Tests/Orm/BaseClasses/BaseEntityTest.php`**: aggiunti `testEncryptedAttributeMarksPropertyAsEncrypted()`, `testEncryptedPropertyWithoutInitializationVectorIsRejected()`, `testUnknownPropertyAttributeIsRejected()` e `testRemovedSetEncryptedPropertiesMethodIsRejected()`
- **`Tests/Console/Commands/ScaffoldCommandTest.php`**, **`Tests/Console/Services/Scaffolding/ScaffoldingManagerTest.php`**: rimosso `setEncryptedProperties()` dalle entità di test
- **`Tests/Console/Services/Upgrade/Transformers/EncryptedPropertyAttributeTransformerTest.php`**: nuovi test
- **`UPGRADING.md`**: aggiunto il breaking change 13 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/orm.md`**, **`docs/getting-started.md`**, **`docs/security.md`**, **`docs/advanced-orm.md`**, **`docs/odm.md`**, **`docs/upgrade.md`**: esempi e documentazione aggiornati

**Migrazione**: Eseguire `sisma upgrade` e aggiungere a mano `#[Encrypted]` alle proprietà ereditate segnalate dal report. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

#### `Orm/BaseClasses/BaseEntity` — `#[DefaultValue]` al posto di `setPropertyDefaultValue()`

`setPropertyDefaultValue()` era un metodo astratto, che ogni entità doveva implementare anche senza valori di default. Il metodo è rimosso.

Il default di una proprietà scalare o di tipo enum si scrive nella dichiarazione; per le proprietà di tipo oggetto, per le quali PHP non ammette `new` nella dichiarazione, c'è il nuovo attributo `#[DefaultValue]`. Senza argomenti crea a ogni costruzione una nuova istanza del tipo dichiarato, e un'entità viene costruita con le dipendenze dell'entità che la contiene (`DataMapper`, `ProcessedEntitiesCollection` e `Config`, mentre `new Author($this->dataMapper)` passava solo il primo); con un argomento assegna il valore indicato, che PHP valuta di nuovo a ogni costruzione. Le proprietà con l'attributo vengono lette una volta per classe, alla creazione della prima istanza, e in quel momento lanciano un'`InvalidPropertyException` un'entità che dichiara ancora `setPropertyDefaultValue()` e un attributo su una proprietà scalare o di tipo enum, con un argomento su una proprietà di tipo entità o senza argomenti su un tipo che non può istanziare (tipo unione, interfaccia, classe astratta, costruttore con parametri obbligatori).

**Prima (12.x)**:
```php
#[\Override]
protected function setPropertyDefaultValue(): void
{
    $this->status = ArticleStatus::draft;
    $this->createdAt = new SismaDateTime();
    $this->author = new Author($this->dataMapper);
}
```

**Dopo (13.x)**:
```php
protected ArticleStatus $status = ArticleStatus::draft;
#[DefaultValue]
protected SismaDateTime $createdAt;
#[DefaultValue]
protected Author $author;
```

**File modificati**:
- **`Orm/Attributes/DefaultValue.php`**: nuovo attributo
- **`Orm/BaseClasses/BaseEntity.php`**: rimosso `setPropertyDefaultValue()`; default letti dagli attributi e memorizzati per classe, entità costruite con le dipendenze dell'entità che le contiene; controllo sul metodo rimosso
- **`Orm/HelperClasses/PropertyAttributeReader.php`**: nuova classe interna con i controlli sugli attributi delle proprietà, condivisa con i documenti dell'ODM
- **`Console/Services/Upgrade/Utils/PropertyDefaultValueMethodParser.php`**: nuovo parser delle assegnazioni di `setPropertyDefaultValue()`, basato sui token PHP
- **`Console/Services/Upgrade/Transformers/PropertyDefaultValueAttributeTransformer.php`**: nuovo transformer che sposta i default delle entità nelle dichiarazioni e in `#[DefaultValue]`
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: aggiunti il transformer e il breaking change
- **`TestsApplication/Entities/*.php`**, **`Sample/Entities/*.php`**: convertite con il transformer; in `TestsApplication/Entities/BaseSample.php` le factory statiche di `SismaDateTime`, `SismaDate` e `SismaTime` sono state sostituite a mano con i costruttori
- **`Tests/Orm/BaseClasses/BaseEntityTest.php`**: aggiunti i test dell'attributo, delle dipendenze delle entità di default, dei valori non condivisi e dei casi rifiutati; in `testEntityWithSismaDateProperty()` le date sono costruite con `new SismaDate()`
- **`Tests/Console/Commands/ScaffoldCommandTest.php`**, **`Tests/Console/Services/Scaffolding/ScaffoldingManagerTest.php`**: rimosso `setPropertyDefaultValue()` dalle entità di test
- **`Tests/Console/Services/Upgrade/Transformers/PropertyDefaultValueAttributeTransformerTest.php`**, **`Tests/Console/Services/Upgrade/Utils/PropertyDefaultValueMethodParserTest.php`**: nuovi test
- **`UPGRADING.md`**: aggiunto il breaking change 14 e la voce corrispondente nella checklist della sezione "Da 12.x a 13.x"
- **`docs/orm.md`**: nuova sezione "Valori di Default"
- **`docs/getting-started.md`**, **`docs/security.md`**, **`docs/advanced-orm.md`**, **`docs/scaffolding.md`**, **`docs/upgrade.md`**, **`Sample/README.md`**: esempi e documentazione aggiornati

**Migrazione**: Eseguire `sisma upgrade` e convertire a mano i default segnalati dal report, come le factory statiche (`new SismaDate('2020-01-01')` al posto di `SismaDate::createFromFormat('Y-m-d', '2020-01-01')`). Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x).

### ✨ Nuove Funzionalità

#### `Odm` — Object Document Mapper per i database documentali

Nuovo modulo `Odm`, parallelo e indipendente dall'ORM, per lavorare con database documentali tramite oggetti PHP. Il primo adapter è MongoDB. Un documento estende `BaseDocument`, con i campi noti dichiarati come proprietà tipizzate, gli altri liberi e il tracciamento delle modifiche su tutti, e viene salvato nella collezione con il nome breve della classe in snake_case, come le tabelle dell'ORM (`ArticleDocument` in `article_document`); il relativo modello estende `Odm\BaseClasses\BaseModel`, con `getDocumentCollection()`, `getDocumentById()`, `getDocumentCollectionWithReferences()`, `getDocumentByIdWithReferences()`, `countDocumentCollection()`, `save()`, `saveCollection()`, `updateDocumentCollection()`, `updateArray()`, `getDistinctValues()`, `aggregate()`, `deleteDocumentById()` e i metodi dinamici `findBy…`, `countBy…` e `deleteBy…`. Le query si costruiscono con `DocumentQuery` (filtri in AND e OR, gruppi di condizioni annidabili con `whereGroup()`, `andWhereGroup()` e `orWhereGroup()`, ricerca testuale, ordinamento, limite e offset), che ogni adapter compila nel proprio formato; i metodi di lettura non modificano la query ricevuta.

`FilterOperator::like` e `notLike` usano la sintassi dell'ORM, con i caratteri jolly `%` e `_` e `\` per i caratteri letterali: il pattern deve corrispondere all'intero valore e ogni altro carattere vale per sé stesso, per cui il testo inserito dall'utente si può usare senza precauzioni. Per le espressioni regolari ci sono `FilterOperator::regex` e `notRegex`, come `ComparisonOperator::regex` dell'ORM dalla 12.21.0. Entrambi non distinguono maiuscole e minuscole.

I valori vengono salvati nei tipi nativi del database: le date (`SismaDate`, `SismaDateTime` e qualsiasi `DateTimeInterface`) come `UTCDateTime` di MongoDB, rilette come `SismaDateTime` nel fuso orario predefinito, e i booleani come booleani. Le entità vengono salvate come identificativo, i riferimenti a documenti come `ObjectId`, gli enum come valore, `SismaTime` come stringa e `SismaJson` come documento annidato; la stessa conversione si applica ai valori dei filtri, per cui `findByStato(Stato::attivo)` e `findByAutore($autore)` funzionano come nell'ORM. Un valore è un riferimento a un documento quando è un oggetto `BaseDocument` o quando il campo è dichiarato come tale: in quel caso basta anche l'identificativo come stringa, sia nel documento sia nei filtri, compresi quelli sui campi dei sotto-documenti (`comments.author`). Il riferimento arriva all'adapter come `DocumentReference`, che l'adapter MongoDB converte in `ObjectId`; nel codice l'identificativo resta una stringa. Un campo rimosso con `unset()` viene eliminato dal documento salvato.

I campi noti si dichiarano come proprietà `protected` tipizzate, come nelle entità: `int`, `float`, `bool`, `string`, `array`, enum, `SismaDate`, `SismaDateTime`, `SismaTime`, `SismaJson`, sotto-documenti incorporati, documenti ed entità; il tipo degli elementi di un `array` si indica con il nuovo attributo `#[ListOf]`. La dichiarazione è facoltativa e parziale: i campi non dichiarati restano liberi. Il valore assegnato a un campo dichiarato viene convertito subito, anche dai metodi del documento, e un valore non valido lancia `FieldTypeException`, come `null` in un campo non nullable e la lettura di un campo non nullable senza valore. I default si scrivono come nelle entità, nella dichiarazione o con `#[DefaultValue]`, e valgono anche per i campi che mancano in un documento letto dal database. Le dichiarazioni vengono lette una volta per classe, e quelle non gestibili (tipi unione, classi non supportate, campi `readonly`, `#[Encrypted]`, default sui riferimenti, attributi inesistenti) lanciano un'eccezione alla prima costruzione.

Un sotto-documento incorporato estende `BaseEmbeddedDocument`: ha campi, valori predefiniti e tipi dichiarati come un documento, ma non ha collezione né `_id`, e viene salvato come documento annidato. Le modifiche al suo interno rendono modificato il documento che lo contiene: `isModified()` controlla il documento e i suoi sotto-documenti, anche in lista, e `save()` riscrive quelli modificati. `BaseDocument` e `BaseEmbeddedDocument` estendono la classe astratta comune `BaseFieldContainer`.

I riferimenti a documenti ed entità vengono caricati in modo lazy al primo accesso. I riferimenti a documenti si possono anche caricare in anticipo, con `getDocumentCollectionWithReferences()` e `getDocumentByIdWithReferences()` o con il terzo parametro di `DocumentMapper::find()` e `findFirst()`: per ogni campo indicato i documenti riferiti vengono letti con una sola query, invece di una per documento. Con `ODM_CACHE` attiva ogni documento letto o salvato viene conservato per la durata della richiesta, come le entità con `ORM_CACHE`: leggere due volte lo stesso documento restituisce la stessa istanza.

Un documento a cui puntano altri documenti o entità non può essere eliminato: `DocumentMapper::delete()` lancia `ReferencedDocumentDeletionException`, come `DataMapper::delete()` fa per le entità che estendono `ReferencedEntity`. Il controllo, svolto da `ReferencedDocumentDeletionPermission`, considera i riferimenti dichiarati dai documenti, anche in liste e sotto-documenti, e le proprietà delle entità tipizzate con la classe del documento. Allo stesso modo `ReferencedEntityDeletionPermission` impedisce di eliminare un'entità che estende `ReferencedEntity` se un documento la dichiara come riferimento. La mappa dei riferimenti viene ricavata dai documenti e dalle entità dei moduli e salvata nel file indicato dalla nuova costante `DOCUMENT_REFERENCE_CACHE_PATH`. Come i metodi di cancellazione dei modelli dell'ORM dalla 12.22.2, i metodi magici `deleteBy…()` e il nuovo metodo protetto `deleteDocumentCollectionByQuery()` del modello controllano l'intero insieme dei documenti eliminati, con un conteggio `$in` per ogni campo referenziante, escludendo i riferimenti interni all'insieme; le entità che li referenziano vengono contate con `IN`, a blocchi della dimensione indicata dalla nuova costante `REFERENCE_CHECK_CHUNK_SIZE`. Allo stesso modo le cancellazioni dei modelli dell'ORM controllano anche i documenti che referenziano le entità eliminate, leggendone gli identificativi con il nuovo metodo `DataMapper::findColumnValues()` solo se qualche documento dichiara un riferimento alla classe. `DocumentMapper::deleteBatch()`, come `DataMapper::deleteBatch()`, resta senza controlli.

`updateArray()` aggiunge o rimuove elementi di un campo array direttamente nel database (`ArrayOperation::push`, `pull`, `addToSet`), senza riscrivere il documento. `DocumentMapper` gestisce le transazioni con `startTransaction()`, `commitTransaction()` e `rollbackTransaction()`, come il `DataMapper` dell'ORM; su MongoDB richiedono un replica set.

Gli indici si dichiarano sulla classe del documento con l'attributo ripetibile `#[Index]` (campi e direzione, unico, sparse, testuale, TTL), ereditato dalle sottoclassi, e il nuovo comando `sisma odm-indexes` crea quelli mancanti nei documenti di ogni modulo; gli indici non dichiarati vengono segnalati ed eliminati solo con `--drop-undeclared`.

Il contratto di `Odm\BaseClasses\BaseAdapter` comprende lettura, scrittura singola e multipla, operazioni sugli array, `distinct`, aggregazioni, indici e transazioni; `getLastErrorCode()` restituisce una stringa come nell'ORM. Poiché non tutti i database documentali offrono le stesse funzionalità, ogni adapter dichiara con `supports(AdapterCapability)` quelle disponibili (aggregazioni, operazioni sugli array, `distinct`, indici, offset, `like`, espressioni regolari, ricerca testuale, transazioni); `BaseAdapter` verifica la capacità nei metodi pubblici, che delegano ai metodi protetti `...ToDelegateAdapter()` come nell'ORM, e lancia `UnsupportedOperationException` prima di contattare il database. `supports()` è disponibile anche su `DocumentMapper` e sui modelli. L'adapter MongoDB supporta tutte le capacità.

L'ODM è integrato nel framework: le action ricevono i documenti come argomenti, risolti per `_id` come le entità; `BaseController` e `Orm\BaseClasses\BaseForm` accettano un `DocumentMapper` come ultimo parametro del costruttore, per cui le chiamate esistenti non cambiano; `BaseDocumentFixture` popola le collezioni; `sisma scaffold --document` genera, a partire da un documento esistente come lo scaffolding dell'ORM parte dall'entità, modello, form, controller CRUD e viste; `sisma install` chiede o accetta con `--odm-*` le credenziali del database documentale. La connessione viene aperta al primo accesso, per cui un progetto che usa solo l'ORM non ne risente.

La connessione si configura con host, porta, nome del database e, se il server richiede l'autenticazione, username e password; in alternativa `ODM_DATABASE_URI` accetta un URI completo, usato così com'è, per i servizi gestiti (`mongodb+srv://`) e per le opzioni di connessione. In ambiente di sviluppo ogni operazione compare tra le query della debug bar, nella sintassi della shell di MongoDB e con i valori sostituiti da `?`.

I documenti hanno un proprio form, `Odm\BaseClasses\BaseForm`, con la stessa struttura di quello dell'ORM: `getDocumentName()`, `setFilterFieldsMode()`, `setDocumentFromForm()`, `isValid()`, `resolveDocument()` e `getDocumentDataToStandardEntity()`. Il form gestisce i campi per cui è dichiarato un filtro, anche liberi, convertendo ogni valore nel tipo dichiarato dal documento prima di applicarlo; un valore non convertibile, come un riferimento a un documento inesistente, è un errore del campo. `addDocumentFromForm()` collega il form di un sotto-documento incorporato, singolo o in lista. Il nuovo `FilterType::isDocument` verifica che il valore sia un documento.

Lo scaffolding del form ricava i filtri dai campi dichiarati, con la corrispondenza tra tipi e filtri dell'ORM, ora esposta dal nuovo `FilterType::fromTypeName()`, a cui `fromPhpType()` delega: le liste ricevono `isArray` e i riferimenti a documenti `isDocument`, anche nelle proprietà delle entità, per cui lo scaffolding di un'entità con una proprietà tipizzata come documento genera il filtro corretto. I sotto-documenti incorporati, singoli o in lista, vengono collegati con `addDocumentFromForm()`, e il loro form viene generato se manca; un form esistente non viene sovrascritto. Per un sotto-documento incorporato viene generato solo il form. I campi non dichiarati non sono visibili allo scaffolding, e i campi nullable generano filtri facoltativi. `--template` vale anche per i documenti, mentre `--type` con `--document` è un errore; se il documento non esiste, il comando termina con `DocumentPathException`.

L'adapter MongoDB richiede l'estensione PHP `ext-mongodb` e la libreria `mongodb/mongodb`, indicate tra i pacchetti suggeriti di `composer.json`.

**Esempio**:
```php
class ArticleDocument extends BaseDocument
{
    protected string $title;
    protected ArticleStatus $status = ArticleStatus::draft;
    protected ?SismaDateTime $publishedAt;
    protected AuthorDocument $author;
    #[ListOf(CommentDocument::class)]
    protected array $comments = [];
}

$article = new ArticleDocument();
$article->title = 'Titolo';
$article->publishedAt = new SismaDateTime();
$model->save($article);

$query = (new DocumentQuery())
    ->where('status', FilterOperator::equal, 'published')
    ->orderBy('publishedAt', Indexing::desc)
    ->limit(10);
$articles = $model->getDocumentCollection($query);
```

**File modificati**:
- **`Odm/`**: nuovo modulo con `BaseFieldContainer`, `BaseDocument`, `BaseEmbeddedDocument`, `BaseModel`, `BaseForm`, `BaseAdapter`, `BaseResultSet`, `DocumentMapper`, `DocumentQuery`, `FieldDeclaration`, `FieldDeclarationReader`, `FieldTypeConverter`, `ValueNormalizer`, `DocumentReference`, `ReferenceMap`, `ReferenceChecker`, `Cache`, `AdapterMongodb`, `ResultSetMongodb`, `ReferencedDocumentDeletionPermission`, `ReferencedDocumentDeletionVoter`, le enumerazioni `AdapterCapability`, `AdapterType`, `ArrayOperation`, `FilterOperator`, `LogicalOperator` e `Indexing`, gli attributi `ListOf` e `Index`, il trait `OdmKeyword` e le eccezioni `AdapterException`, `DocumentMapperException`, `FieldTypeException`, `IndexException`, `ReferencedDocumentDeletionException` e `UnsupportedOperationException`
- **`Odm/Adapters/AdapterMongodb.php`**: una connessione fallita lancia un'`AdapterException` senza l'eccezione del driver come precedente, perché gli argomenti nello stack trace di quest'ultima, verificati con `ext-mongodb` 2.x e `mongodb/mongodb` 2.6.0, contengono l'URI con le credenziali; l'URI è marcato con `#[\SensitiveParameter]`
- **`Orm/Voters/ReferencedEntityDeletionVoter.php`**: considera anche i documenti che dichiarano un riferimento all'entità
- **`Orm/HelperClasses/ReferencedEntitiesDeletionChecker.php`**: controlla anche i documenti che referenziano le entità eliminate
- **`Orm/HelperClasses/DataMapper.php`**, **`Orm/HelperClasses/DataMapper/QueryExecutor.php`**: nuovo metodo `findColumnValues()`
- **`Config/config.php`**, **`Core/HelperClasses/Config.php`**: costanti e proprietà `ODM_DATABASE_*` (compresa `ODM_DATABASE_URI`), `DEFAULT_ODM_ADAPTER_TYPE`, `ODM_CACHE`, `DOCUMENT_PATH`, `DOCUMENT_NAMESPACE`, `DOCUMENT_MODEL_NAMESPACE`, `DOCUMENT_FORMS`, `DOCUMENT_REFERENCE_CACHE_PATH` e `REFERENCE_CHECK_CHUNK_SIZE`
- **`Console/Commands/OdmIndexesCommand.php`**, **`Console/Services/Indexes/IndexesManager.php`**: comando `odm-indexes`
- **`Console/HelperClasses/CommandDispatcher.php`**: `odm-indexes` aggiunto all'elenco dei comandi mostrato da `sisma` senza argomenti
- **`Core/HelperClasses/NotationManager.php`**: `convertDocumentNameToCollectionName()`, che ricava il nome della collezione dalla classe del documento
- **`Core/HelperClasses/Parser.php`**: `parseDocument()`; `unparseValue()` converte un documento nel suo `_id`
- **`Core/HelperClasses/Dispatcher.php`**, **`Core/HelperClasses/Dispatcher/ActionArgumentsParser.php`**, **`Core/HelperClasses/Dispatcher/ControllerFactory.php`**: risoluzione dei documenti negli argomenti delle action
- **`Core/BaseClasses/BaseController.php`**, **`Orm/BaseClasses/BaseForm.php`**, **`Orm/BaseClasses/BaseForm/FormValidator.php`**: accettano un `DocumentMapper`, nei costruttori pubblici come ultimo parametro
- **`Orm/Enumerations/FilterType.php`**, **`Orm/HelperClasses/Filter.php`**: filtro `isDocument`
- **`Core/BaseClasses/BaseDocumentFixture.php`**, **`Console/Services/Fixtures/FixturesManager.php`**: fixture dei documenti
- **`Console/Commands/ScaffoldCommand.php`**, **`Console/Services/Scaffolding/ScaffoldingManager.php`**, **`Console/Services/Scaffolding/Templates/DocumentModel.tpl`**, **`Console/Services/Scaffolding/Templates/DocumentForm.tpl`**, **`Console/Services/Scaffolding/Templates/DocumentController.tpl`**, **`Console/Services/Scaffolding/Templates/embeddedDocumentForm.tpl`**: opzione `--document`; `ScaffoldingManager::getGeneratedFiles()` restituisce i file generati, elencati dal comando
- **`Console/Exceptions/DocumentPathException.php`**, **`Structural/Templates/documentPathException.tpl`**: errore per il documento non trovato
- **`Orm/Enumerations/FilterType.php`**: `fromTypeName()`, con `isDocument` per i documenti e `isArray` per le liste; `fromPhpType()` delega a `fromTypeName()`
- **`Console/Commands/InstallationCommand.php`**: opzioni `--odm-host`, `--odm-name`, `--odm-user`, `--odm-pass` e `--odm-port` e prompt dedicato, saltato se è impostata una variabile d'ambiente `ODM_DATABASE_*`, compresa `ODM_DATABASE_URI`
- **`.env.example`**: variabili `ODM_DATABASE_*`, con la descrizione di `ODM_DATABASE_URI`
- **`composer.json`**: `ext-mongodb` e `mongodb/mongodb` tra i pacchetti suggeriti
- **`phpunit.xml`**: test e sorgenti del modulo `Odm` inclusi nella suite
- **`Tests/Odm/`**, **`TestsApplication/Documents/`**, **`TestsApplication/DocumentModels/`**, **`TestsApplication/DocumentForms/`**, **`TestsApplication/Fixtures/SampleDocumentFixture.php`**: test del modulo; la compilazione delle query di `AdapterMongodb` che non richiede il driver è verificata anche senza `ext-mongodb` da `AdapterMongodbQueryCompilationTest`; i test di `AdapterMongodb` vengono saltati senza `ext-mongodb`; i test di integrazione di `Tests/Odm/Integration` lavorano su un MongoDB reale e vengono saltati senza la variabile d'ambiente `ODM_TEST_DATABASE_URI`, quelli sulle transazioni anche se il server non è un replica set; **`Tests/Console/Commands/OdmIndexesCommandTest.php`**, **`Tests/Console/Services/Indexes/`**: test del comando `odm-indexes`; **`Tests/Console/Commands/ScaffoldCommandTest.php`**, **`Tests/Console/Services/Scaffolding/ScaffoldingManagerTest.php`**: scaffolding dei documenti e dei sotto-documenti incorporati, e filtro dei riferimenti a documenti nel form delle entità; **`Tests/Orm/Enumerations/FilterTypeTest.php`**, **`Tests/Orm/HelperClasses/FilterTest.php`**: filtro `isDocument` e `fromTypeName()`; **`TestsApplication/Entities/EntityWithDocumentReference.php`**, **`TestsApplication/Documents/ReferencedSampleNote.php`**, **`TestsApplication/DocumentModels/ReferencedSampleNoteModel.php`**: entità che referenzia un documento e documento che referenzia un'entità e sé stesso, per i test dell'integrità referenziale; **`Tests/Orm/HelperClasses/ReferencedEntitiesDeletionCheckerTest.php`**, **`Tests/Orm/BaseClasses/BaseModelTest.php`**, **`Tests/Orm/ExtendedClasses/DependentModelTest.php`**, **`Tests/Orm/ExtendedClasses/SelfDependentModelTest.php`**: controllo dei documenti nelle cancellazioni dei modelli dell'ORM e configurazione della mappa dei riferimenti
- **`docs/odm.md`**: nuova guida; **`docs/index.md`**, **`docs/configuration-reference.md`**, **`docs/enumerations.md`**, **`docs/forms.md`**, **`docs/scaffolding.md`** (nuova sezione "Scaffolding dei documenti"), **`docs/installation.md`**, **`docs/testing.md`** (esecuzione dei test di integrazione con Docker), **`docs/troubleshooting.md`**: aggiornati
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc` per il modulo `Odm` e per le nuove firme dei costruttori

#### `orm-schema` — Generazione del database dalle entità

Il nuovo comando `sisma orm-schema` crea le tabelle del database a partire dalle entità dei moduli configurati in `MODULE_FOLDERS`, con chiavi primarie, chiavi esterne e indici. Crea solo le tabelle mancanti e lascia intatte quelle esistenti; con `--dry-run` stampa le istruzioni che eseguirebbe sul database senza eseguirle, con `--output=<file>` le scrive in un file, con `--empty-database` genera lo script di tutte le tabelle per un database vuoto senza collegarsi al database, e con il nome di un modulo come argomento (`sisma orm-schema Blog`) limita l'operazione alle sue entità. Le chiavi esterne vengono aggiunte dopo aver creato tutte le tabelle, per cui l'ordine delle entità e i riferimenti circolari non sono un problema.

Le colonne si ricavano dai tipi delle proprietà, con i nomi delle convenzioni del `DataMapper`: `int`, `float`, `bool` e `string` diventano `INT`, `DOUBLE`, `TINYINT(1)` e `VARCHAR`, gli enum con valori stringa `ENUM` e quelli con valori interi `INT`, `SismaDate`, `SismaDateTime`, `SismaTime` e `SismaJson` le colonne native corrispondenti, le chiavi primarie `INT UNSIGNED AUTO_INCREMENT`, le entità `INT UNSIGNED` con chiave esterna `ON DELETE RESTRICT ON UPDATE CASCADE`, i documenti dell'ODM una colonna stringa senza vincolo, le proprietà `#[Encrypted]` `TEXT` e i loro vettori di inizializzazione `VARBINARY`. La nullabilità segue il tipo dichiarato e i valori iniziali scalari ed enum delle proprietà diventano il `DEFAULT` della colonna.

Il nuovo attributo `#[Column]` aggiunge alle proprietà `int`, `string` e `float` le informazioni che il tipo PHP non esprime: gli interi senza segno, la lunghezza del `VARCHAR`, il tipo `TEXT` per i testi lunghi, il tipo `LONGBLOB` per i dati binari e la precisione dei `DECIMAL`. Il nuovo attributo ripetibile `#[Index]`, dichiarato sulla classe come l'omonimo dell'ODM, definisce indici semplici, unici e `FULLTEXT` sulle proprietà dell'entità, ereditati dalle sottoclassi. Le chiavi esterne sono `ON DELETE RESTRICT ON UPDATE CASCADE`; il nuovo attributo `#[ForeignKey]`, sulle proprietà che referenziano un'entità, dichiara al suo posto `ON DELETE CASCADE` o `ON DELETE SET NULL` con l'enumerazione `ForeignKeyAction`. Le dichiarazioni non valide, come un indice su una proprietà inesistente, una lunghezza su un intero o `setNull` su una proprietà non nullable, fermano il comando con `SchemaException` prima di qualsiasi modifica al database. La lunghezza predefinita delle stringhe, il charset e la collation delle tabelle si impostano con le nuove costanti `ORM_SCHEMA_DEFAULT_STRING_LENGTH`, `ORM_SCHEMA_CHARACTER_SET` e `ORM_SCHEMA_COLLATION`.

La ricerca delle classi nelle cartelle dei moduli, finora ripetuta in `IndexesManager` e `ReferenceMap`, è stata spostata nel nuovo metodo `ModuleManager::getModuleClassNames()`, usato anche dal nuovo comando.

**File modificati**:
- **`Orm/Attributes/Column.php`**, **`Orm/Attributes/ForeignKey.php`**, **`Orm/Attributes/Index.php`**: nuovi attributi
- **`Orm/Enumerations/ColumnType.php`**: nuova enumerazione dei tipi di colonna, indipendente dal database; **`Orm/Enumerations/ForeignKeyAction.php`**: nuova enumerazione delle azioni delle chiavi esterne
- **`Orm/Exceptions/SchemaException.php`**: nuova eccezione per le dichiarazioni non valide
- **`Orm/HelperClasses/Schema/`**: nuovo `SchemaBuilder`, che ricava la descrizione della tabella da un'entità, e le classi `TableDefinition`, `ColumnDefinition`, `ForeignKeyDefinition` e `IndexDefinition`
- **`Orm/BaseClasses/BaseAdapter.php`**: nuovi metodi astratti `parseCreateTable()`, `parseAddForeignKey()` e `tableExists()`
- **`Orm/Adapters/AdapterMysql.php`**: implementazione dei nuovi metodi, con tabelle InnoDB e nomi di indici e chiavi esterne accorciati con un hash oltre i 64 caratteri
- **`Console/Commands/OrmSchemaCommand.php`**, **`Console/Services/Schema/SchemaManager.php`**, **`Console/Services/Schema/SchemaPlan.php`**: comando `orm-schema`
- **`Core/HelperClasses/ModuleManager.php`**: nuovo metodo `getModuleClassNames()`; **`Console/Services/Indexes/IndexesManager.php`**, **`Odm/HelperClasses/ReferenceMap.php`**: usano il nuovo metodo
- **`Config/config.php`**, **`Core/HelperClasses/Config.php`**: nuove costanti `ORM_SCHEMA_DEFAULT_STRING_LENGTH`, `ORM_SCHEMA_CHARACTER_SET` e `ORM_SCHEMA_COLLATION`
- **`TestsApplication/Entities/IndexedSample.php`**, **`TestsApplication/Enumerations/SamplePriority.php`**: nuova entità con `#[Column]` e `#[Index]` e nuovo enum con valori interi; **`TestsApplication/Entities/DeletionActionSample.php`**: nuova entità con `#[ForeignKey]`
- **`Sample/Entities/*.php`**: attributi `#[Column]` e `#[Index]` che riproducono lo schema del Sample; `SampleSelfReferencedEntity` e `SampleMultipleDependentEntity` dichiarano la proprietà `name`, presente nelle tabelle ma non nelle entità
- **`Sample/database_setup.sql`**: contiene solo i dati di esempio, perché le tabelle si creano con `php Console/sisma orm-schema SismaFramework`; **`Sample/README.md`**: istruzioni aggiornate; **`Sample/module.json`**: versione 2.0.0, che richiede SismaFramework 13.0.0
- **`Tests/Orm/HelperClasses/Schema/SchemaBuilderTest.php`**, **`Tests/Orm/Attributes/IndexTest.php`**, **`Tests/Console/Services/Schema/SchemaManagerTest.php`**, **`Tests/Console/Commands/OrmSchemaCommandTest.php`**: nuovi test; **`Tests/Orm/Adapters/AdapterMysqlTest.php`**, **`Tests/Core/HelperClasses/ModuleManagerTest.php`**: test dei nuovi metodi; **`Tests/Console/HelperClasses/CommandDispatcherTest.php`**, **`Tests/Orm/HelperClasses/ReferencedEntitiesDeletionCheckerTest.php`**: aggiornati per il nuovo comando e per la chiave esterna di `IndexedSample`
- **`Tests/Orm/Integration/SchemaIntegrationTest.php`**: nuovo test di integrazione su MySQL, saltato se `ORM_TEST_DATABASE_HOST` non è impostata, che crea le tabelle generate, vi salva e rilegge entità con il `DataMapper`, anche con proprietà cifrate, e verifica indici unici e chiavi esterne, compresi `ON DELETE RESTRICT` e `ON UPDATE CASCADE`
- **`docs/orm-schema.md`**: nuova guida; **`docs/index.md`**, **`docs/configuration-reference.md`**, **`docs/testing.md`** (esecuzione dei test di integrazione su MySQL)

**Database del Sample già creati**: le tabelle generate coincidono con quelle di `Sample/database_setup.sql` tranne che per `status`, ora `ENUM` invece di `CHAR(1)`, per le chiavi esterne di `sample_dependent_entity` e `sample_self_referenced_entity`, ora `ON DELETE RESTRICT` invece di `CASCADE`, e per i nomi degli indici. Il modo più semplice è eliminare le tabelle e ricrearle con `php Console/sisma orm-schema SismaFramework` e `Sample/database_setup.sql`; per conservare i dati:

```sql
ALTER TABLE `sample_base_entity` MODIFY `status` ENUM('D', 'P', 'A') NOT NULL DEFAULT 'D';
ALTER TABLE `sample_dependent_entity` MODIFY `status` ENUM('D', 'P', 'A') NOT NULL DEFAULT 'D';
ALTER TABLE `sample_dependent_entity` DROP FOREIGN KEY `fk_dependent_referenced`;
ALTER TABLE `sample_dependent_entity` ADD CONSTRAINT `fk_dependent_referenced` FOREIGN KEY (`sample_referenced_entity_id`) REFERENCES `sample_referenced_entity` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `sample_self_referenced_entity` DROP FOREIGN KEY `fk_self_referenced_parent`;
ALTER TABLE `sample_self_referenced_entity` ADD CONSTRAINT `fk_self_referenced_parent` FOREIGN KEY (`parent_sample_self_referenced_entity_id`) REFERENCES `sample_self_referenced_entity` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
```


#### `orm-schema --sync` — Allineamento delle tabelle esistenti

Con la nuova opzione `--sync` il comando `orm-schema` allinea anche le tabelle esistenti alle entità. Legge lo schema reale da `information_schema`, lo confronta con quello generato dalle entità e applica le modifiche che non perdono dati: colonne mancanti, tipi più ampi (`VARCHAR` più lunghi, `VARCHAR` → `TEXT`, nuovi valori degli `ENUM`, `DECIMAL` più ampi, interi più piccoli → `INT`), colonne che diventano nullable, default, indici e chiavi esterne mancanti o da ricreare. Le modifiche che possono perdere dati (colonne, indici e chiavi esterne non dichiarati, tipi più stretti, colonne che diventano `NOT NULL`, cambi di segno degli interi) vengono elencate e saltate, e si applicano solo con `--destructive`. Senza `--sync` il comportamento del comando non cambia. Lo schema viene letto sia da MySQL sia da MariaDB, comprese le tabelle con le collation `uca1400` predefinite di MariaDB; un `TINYINT` di qualsiasi larghezza vale come booleano, e un `BLOB` di qualsiasi dimensione come `ColumnType::blob`.

Le tabelle senza entità sono ignorate; indici e chiavi esterne con lo stesso contenuto ma un altro nome sono considerati presenti; i tipi più ampi di quelli generati (`BIGINT`, `MEDIUMTEXT`, `TIMESTAMP`...) restano com'erano; chiave primaria, charset e collation diversi vengono solo segnalati. Le chiavi esterne che coinvolgono una colonna da modificare vengono sospese e ricreate dopo la modifica, e una chiave esterna che dipende da una modifica saltata non viene toccata. Una colonna `DATE` o `DATETIME` obbligatoria e senza default non viene aggiunta a una tabella che contiene righe, perché MySQL non ha un valore da assegnarle. Le istruzioni vengono eseguite una alla volta, con l'ordine che garantisce le dipendenze; al primo errore il comando si ferma indicando quante ne ha eseguite.

**Esempio**:
```bash
php SismaFramework/Console/sisma orm-schema --sync --dry-run
php SismaFramework/Console/sisma orm-schema --sync
php SismaFramework/Console/sisma orm-schema --sync --destructive
```

**File modificati**:
- **`Orm/HelperClasses/Schema/SchemaComparator.php`**, **`Orm/HelperClasses/Schema/SchemaChange.php`**, **`Orm/HelperClasses/Schema/TableDifference.php`**, **`Orm/Enumerations/SchemaChangeType.php`**: confronto tra schema atteso e reale, indipendente dal database, con la classificazione delle modifiche
- **`Orm/Enumerations/ForeignKeyAction.php`**, **`Orm/HelperClasses/Schema/ForeignKeyDefinition.php`**: regole `ON DELETE` e `ON UPDATE` delle chiavi esterne; **`Orm/HelperClasses/Schema/ColumnDefinition.php`**: tipo nativo delle colonne lette dal database
- **`Orm/BaseClasses/BaseAdapter.php`**, **`Orm/Adapters/AdapterMysql.php`**: lettura dello schema (`readTable()`, `tableHasRows()`), compatibile con MySQL e MariaDB, istruzioni `ALTER TABLE` per colonne, indici e chiavi esterne, `shortenIdentifier()` pubblico; `parseAddForeignKey()` riceve il nome della tabella
- **`Console/Services/Schema/SchemaSynchronizationPlanner.php`**: ordine delle istruzioni, sospensione delle chiavi esterne e modifiche non applicabili; **`Console/Services/Schema/SchemaManager.php`**, **`Console/Services/Schema/SchemaPlan.php`**: `planSynchronization()` e piano con tabelle modificate, modifiche saltate e segnalazioni
- **`Console/Commands/OrmSchemaCommand.php`**: opzioni `--sync` e `--destructive`
- **`Tests/Orm/HelperClasses/Schema/SchemaComparatorTest.php`**, **`Tests/Console/Services/Schema/SchemaSynchronizationPlannerTest.php`**: nuovi test; **`Tests/Orm/Adapters/AdapterMysqlTest.php`**, **`Tests/Console/Services/Schema/SchemaManagerTest.php`**, **`Tests/Console/Commands/OrmSchemaCommandTest.php`**: test delle nuove istruzioni e opzioni
- **`Tests/Orm/Adapters/AdapterMysqlSchemaReadingTest.php`**: nuovi test della lettura dello schema, con result set simulati di MySQL e MariaDB
- **`Tests/Orm/Integration/SchemaSynchronizationIntegrationTest.php`**: nuovo test di integrazione su MySQL e MariaDB, che verifica che le tabelle generate da tutte le entità di test e del Sample vengano rilette senza differenze, e allinea tabelle esistenti con dati, chiavi esterne e colonne obbligatorie
- **`docs/orm-schema.md`**: nuova sezione "Allineamento delle Tabelle Esistenti"

#### `Config/config.php` — `HTTPS_IS_FORCED` letta dalla variabile d'ambiente

Come `DEVELOPMENT_ENVIRONMENT`, anche `HTTPS_IS_FORCED` dipende dall'infrastruttura su cui gira l'applicazione e non dal codice: vale `false` in sviluppo e su un server che serve direttamente HTTPS, e `true` dietro un reverse proxy, un load balancer o una CDN che terminano il TLS. La costante è ora risolta tramite `getenv()`, con la stessa conversione `FILTER_VALIDATE_BOOLEAN` di `DEVELOPMENT_ENVIRONMENT`. Il default resta `false`: senza la costante il protocollo viene rilevato dalla richiesta, mentre un default `true` renderebbe `Secure` il cookie di sessione, che il browser scarta, su qualsiasi ambiente servito in HTTP.

**Prima (12.x)**:
```php
const HTTPS_IS_FORCED = false;
```

**Dopo (13.x)**:
```php
define(__NAMESPACE__ . '\HTTPS_IS_FORCED', filter_var(getenv('HTTPS_IS_FORCED'), FILTER_VALIDATE_BOOLEAN));
```

**File modificati**:
- **`Config/config.php`**: `HTTPS_IS_FORCED` convertita da `const` a `define()` con `filter_var(getenv('HTTPS_IS_FORCED'), FILTER_VALIDATE_BOOLEAN)`
- **`.env.example`**: aggiunta `HTTPS_IS_FORCED=false` con la descrizione dei valori accettati
- **`docs/configuration-reference.md`**, **`docs/deployment.md`**: documentata la lettura della costante dalla variabile d'ambiente

#### `Console/Services/Upgrade` — breaking change della 13 riconosciute dai file del modulo

Il report di `sisma upgrade --to=13.0.0` elencava tutte le breaking change della 13 come verifiche del progetto, anche quelle che non riguardavano il modulo. Ogni breaking change dichiara ora come riconoscerla, e compare tra le azioni manuali solo se dopo le trasformazioni automatiche viene trovata. Oltre al codice PHP del modulo e della configurazione del progetto, la ricerca riguarda i file JSON delle cartelle `Locales` del modulo (chiavi piatte dei template), i nomi dei file del modulo (file `.jsm`) e i file richiesti del progetto (`Config/bootstrap.php`). Resta tra le verifiche del progetto solo `DEVELOPMENT_ENVIRONMENT`, che dipende dall'ambiente.

**File modificati**:
- **`Console/Services/Upgrade/DTO/BreakingChange.php`**: nuovi parametri `fileNameIndicators` e `requiredProjectFiles`, con i metodi `isFoundInFileNames()` e `isMissingFrom()`
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: indicatori per 16 delle 17 breaking change
- **`Console/Services/Upgrade/Utils/FileScanner.php`**: nuovi metodi `scanModuleLocaleFiles()` e `scanAllModuleFiles()`
- **`Console/Services/Upgrade/UpgradeManager.php`**: ricerca delle breaking change anche nei file di localizzazione, nei nomi dei file e tra i file richiesti del progetto
- **`Tests/Console/Services/Upgrade/DTO/BreakingChangeTest.php`**: nuovo test
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiunti `testBreakingChangeIsFoundInOutdatedCode()`, `testBreakingChangesAreNotFoundInUpgradedCode()`, `testJsmFilesAreFoundByName()`, `testMissingBootstrapIsReported()` e `testOnlyTheDevelopmentEnvironmentConcernsTheWholeProject()`
- **`Tests/Console/Services/Upgrade/Utils/FileScannerTest.php`**: aggiunti `testScanModuleLocaleFilesFindsOnlyTheJsonFilesOfTheLocalesFolders()` e `testScanAllModuleFilesFindsFilesOfEveryExtension()`
- **`Tests/Console/Services/Upgrade/UpgradeManagerTest.php`**: aggiunti `testUpgradeTo13ListsOnlyTheBreakingChangesFoundInTheModuleAndInTheProject()`, `testUpgradeTo13LooksForBreakingChangesInTheLocaleFiles()`, `testUpgradeTo13LooksForBreakingChangesInTheFileNames()` e `testUpgradeTo13ReportsTheMissingProjectBootstrap()`
- **`docs/upgrade.md`**: documentata la ricerca delle breaking change

### 🐛 Bug Fix

#### `Console/Services/Upgrade/Utils/FileScanner` — i comandi console dei moduli non venivano elaborati da `sisma upgrade`

`scanModuleFiles()` raccoglieva solo i file di `Application/` e i file critici (`Public/index.php`, `Config/`), per cui i comandi in `Console/Commands` del modulo non ricevevano le trasformazioni della strategia applicata: per esempio, un comando che usa `Filter` manteneva il vecchio namespace `SismaFramework\Core\HelperClasses\Filter` anche dopo `sisma upgrade --to=13.0.0`. La cartella `Console/Commands` viene ora scansionata, e i suoi file sono classificati nella nuova categoria `command`, elaborata da `shouldProcessFile()`.

**File modificati**:
- **`Console/Services/Upgrade/Utils/FileScanner.php`**: `scanModuleFiles()` include i file di `Console/Commands`; `categorizeFile()` restituisce `command` per i percorsi che contengono `/Console/Commands/`; `shouldProcessFile()` elabora la categoria `command`
- **`Tests/Console/Services/Upgrade/Utils/FileScannerTest.php`**: aggiunti `testScanModuleFilesFindsConsoleCommands()`, `testCategorizeFileForCommand()` e `testShouldProcessFileForCommand()`

#### `Console/Services/Upgrade/Utils/ImportInserter` — import mancanti nei file con fine riga CRLF

`ImportInserter` cercava gli `use` e il `namespace` con espressioni che terminavano con `[ \t]*$` in modalità multiriga, che non riconoscono le righe terminate da `\r`: nei file con fine riga CRLF, per esempio con `core.autocrlf=true`, `sisma upgrade --to=13.0.0` aggiungeva `#[AsCommand]`, `#[Encrypted]` e `#[DefaultValue]` senza il relativo `use`, lasciando classi senza errori di sintassi ma con attributi non risolti. `ImportInserter` riconosce ora le righe CRLF e inserisce l'import con il fine riga del file; le righe degli attributi aggiunte dai transformer vengono riportate a CRLF da `UpgradeManager`, come previsto dalla [12.22.11](#122211---2026-12-30---conversione-di-customfilter-e-formato-dei-file-in-sisma-upgrade).

**File modificati**:
- **`Console/Services/Upgrade/Utils/ImportInserter.php`**: le espressioni degli `use` e del `namespace` ammettono `\r` a fine riga, escluso dalla corrispondenza; l'import è inserito con il fine riga del contenuto
- **`Tests/Console/Services/Upgrade/Utils/ImportInserterTest.php`**: aggiunti `testImportIsAddedAmongImportsWithCrlfLineEndings()` e `testImportIsAddedAfterNamespaceWithCrlfLineEndings()`
- **`Tests/Console/Services/Upgrade/UpgradeManagerTest.php`**: aggiunto `testUpgradeTo13AddsImportsWithCrlfLineEndings()`, che converte un comando CRLF e verifica import e fine riga

#### `Console/Services/Upgrade/Strategies/Upgrade12to13Strategy` — chiamate a `checkCompatibility()` non segnalate e default calcolati senza indicazioni

Il breaking change di `checkCompatibility()` veniva segnalato solo per i comandi che dichiarano ancora il metodo, per cui le chiamate rimaste nel codice, tipicamente nei test dei comandi, passavano inosservate e fallivano solo all'esecuzione dei test. Il breaking change riconosce ora anche le chiamate `->checkCompatibility(` e indica come leggere il nome da `#[AsCommand]` tramite reflection. Per i default di `setPropertyDefaultValue()` calcolati alla creazione dell'entità, come `date('Y') - 1`, che non possono stare né nella dichiarazione né in `#[DefaultValue]`, né il report né la documentazione indicavano un'alternativa: il breaking change, l'avviso di `PropertyDefaultValueAttributeTransformer` e la documentazione indicano ora il costruttore dell'entità, dopo la chiamata a `parent::__construct()`.

**File modificati**:
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: indicatore `->checkCompatibility(` e descrizione della sostituzione nei test per il breaking change di `checkCompatibility()`; default calcolati nel costruttore nella descrizione del breaking change di `setPropertyDefaultValue()`
- **`Console/Services/Upgrade/Transformers/PropertyDefaultValueAttributeTransformer.php`**: l'avviso per i default non convertiti cita il costruttore dell'entità
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: aggiunto il caso `checkCompatibility call in a test` e la lettura del nome tramite reflection tra il codice già aggiornato
- **`docs/orm.md`**: esempio di default calcolato nel costruttore nella sezione "Valori di Default"
- **`UPGRADING.md`**: azioni richieste per le chiamate a `checkCompatibility()` nei test (breaking change 12) e per i default calcolati (breaking change 14)

#### `Security/HttpClasses/OAuthAuthentication` — `Filter` importato dal namespace precedente allo spostamento

Lo spostamento di `Filter` dal modulo `Core` al modulo `Orm` non aveva aggiornato l'import di `OAuthAuthentication`, che dichiarava ancora `SismaFramework\Core\HelperClasses\Filter`: istanziare la classe senza passare un filtro, usando il default `new Filter()` del costruttore, provocava un fatal error per classe inesistente. `BaseAuthentication` e `Authentication` erano già allineate.

**File modificati**:
- **`Security/HttpClasses/OAuthAuthentication.php`**: importa `SismaFramework\Orm\HelperClasses\Filter`
- **`Tests/Security/HttpClasses/OAuthAuthenticationTest.php`**: importa `SismaFramework\Orm\HelperClasses\Filter`; i 9 test della classe fallivano per lo stesso motivo

#### `Sample` — sito di autopromozione non allineato alla 13

Il sito presentava le sole funzionalità della 12: la sitemap non comprendeva le pagine `odm` e `orm-schema` della documentazione, la home e i meta tag non citavano l'ODM né la generazione dello schema dalle entità, e i link "Edit on GitHub" della documentazione e quello del changelog puntavano al ramo `master`, che non contiene i file della 13, per cui le pagine `odm` e `orm-schema` rimandavano a un 404. Sono state aggiunte le card "Schema dalle Entità" e "ODM Documentale" alle caratteristiche principali e le due pagine alla sitemap; la voce "ORM Potente" della home è diventata "ORM e ODM", i meta tag e i dati strutturati citano l'ODM per MongoDB, e i link puntano al ramo `release/13`.

**File modificati**:
- **`Sample/Assets/sitemap.xml`**: pagine `orm-schema` e `odm`
- **`Sample/Controllers/HomeController.php`**: card "Schema dalle Entità" e "ODM Documentale"
- **`Sample/Views/home/index.php`**: voce "ORM e ODM" in "Perché SismaFramework?"
- **`Sample/Views/commonParts/siteLayoutHeader.php`**: ODM per MongoDB in description, keywords, Open Graph, Twitter Card e JSON-LD
- **`Sample/Views/docs/viewer.php`**, **`Sample/Views/docs/changelog.php`**: link a GitHub sul ramo `release/13`

### 📖 Documentazione

- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc` per il rilascio, con le pagine del comando `orm-schema`, delle classi dello schema (`SchemaBuilder`, `SchemaComparator` e definizioni), degli attributi `Column`, `Index` e `ForeignKey` dell'ORM e `Index` dell'ODM, delle enumerazioni `ColumnType`, `ForeignKeyAction` e `SchemaChangeType` e di `BreakingChange` di `sisma upgrade`, e l'indice di ricerca
- **`UPGRADING.md`**: rimossa la nota sulla pre-release; aggiunti alla sezione "Da 12.x a 13.x" i miglioramenti non breaking (ODM, comando `orm-schema`, `HTTPS_IS_FORCED` dalla variabile d'ambiente); corretto il link all'issue tracker
- **`SECURITY.md`**: 13.x come versione stabile corrente, 12.x con le sole patch di sicurezza critiche fino al 2027-07-01, fine del supporto della 11.x dal 2027-01-01; l'ODM tra i componenti coperti
- **`CONTRIBUTING.md`**: modulo `Odm/` e comandi `orm-schema` e `odm-indexes` nella struttura del progetto, requisiti dei test dell'adapter MongoDB e dei test di integrazione; la sezione sui docblock è sostituita dalla convenzione del codice auto-esplicativo, senza commenti, seguita dal framework
- **`README.md`**: ODM, generazione dello schema dalle entità e configurazione tramite attributi tra le caratteristiche principali, requisiti dell'ODM e link a `UPGRADING.md`. La copertura dei test, misurata con PCOV sull'intera suite (2139 test, comprese le integrazioni MySQL e MongoDB), è del 93,02% delle righe: il badge e il sito confermano >90%
- **`NOTICE.md`**: `SelfReferencedModel` sostituito da `SelfDependentModel`, rinominato nella 12.0.0; corretti refusi

### ✅ Backward Compatibility

- **Breaking change per i file di localizzazione esistenti**: le label definite con la chiave piatta smettono di raggiungere il template, senza errori; i file che usano già la forma gerarchica, e i template al primo livello (nome senza `/`), non sono interessati.
- **Breaking change per i comandi console dei moduli**: un comando che non implementa `help(): string` provoca un fatal error al caricamento, che blocca l'intera console.
- **Breaking change per i tipi custom di data e ora applicativi**: una classe che implementa `CustomDateTimeInterface` dichiarando `equals(CustomDateTimeInterface $other)` provoca un fatal error al caricamento; il codice che usa soltanto `SismaDate`, `SismaDateTime` e `SismaTime` non è interessato.
- **Breaking change per le entità con proprietà cifrate**: le entità che dichiarano solo `initializationVector` non si istanziano, e i valori cifrati con il vettore condiviso vengono letti come testo cifrato, senza errori; i dati vanno migrati sulla 12.11.x prima dell'aggiornamento. `setEncryptedProperties()` va sostituito con `#[Encrypted]`, con `sisma upgrade`.
- **Breaking change per i comandi console dei moduli**: i comandi senza `#[AsCommand]` interrompono la console, tranne `sisma upgrade`, che li converte.
- **Breaking change per tutte le entità**: quelle che dichiarano ancora `setPropertyDefaultValue()` non si istanziano, e con `#[\Override]` provocano un fatal error al caricamento; `sisma upgrade` le converte.
- **Breaking change per le nuove installazioni**: senza la variabile d'ambiente `DEVELOPMENT_ENVIRONMENT` l'applicazione gira in modalità produzione; i `Config/configFramework.php` dei progetti esistenti non sono interessati.
- **`HTTPS_IS_FORCED`**: con la variabile d'ambiente assente la costante vale `false`, come il default precedente; i `Config/configFramework.php` dei progetti esistenti non sono interessati.
- **Breaking change per i moduli che servono file `.jsm`**: le richieste di questi file non vengono più servite come risorse statiche; i file `.js` e `.mjs` non sono interessati.
- **Cambiamento di comportamento di `sisma upgrade`**: i file in `Console/Commands` dei moduli vengono ora elaborati da tutti i transformer della strategia applicata.
- **Breaking change per i progetti senza `Config/bootstrap.php`**: la console usa la configurazione del modulo SismaFramework invece di quella del progetto, senza errori; le richieste web non sono interessate.
- **Breaking change per le applicazioni che passano un `Language` ai trait delle enumerazioni**: la chiamata provoca un `TypeError`; le chiamate senza argomenti o con un `Localizator` non sono interessate.
- **Breaking change per la configurazione del database relazionale**: le costanti `DATABASE_*` e `DEFAULT_ADAPTER_TYPE` e le variabili d'ambiente `DATABASE_*` vengono ignorate senza errori, e l'ORM si connette con le credenziali vuote del default; vanno rinominate con il prefisso `ORM_`.
- **ODM**: i progetti che non lo usano non devono dichiarare le nuove costanti `ODM_*`, e non richiedono `ext-mongodb` né `mongodb/mongodb`.
- **Cancellazione delle entità referenziate**: `ReferencedEntityDeletionPermission` e i metodi di cancellazione dei modelli leggono anche i documenti dei moduli, e alla prima cancellazione di un'entità che estende `ReferencedEntity` creano il file `DOCUMENT_REFERENCE_CACHE_PATH` nella cartella della cache dei riferimenti. Nei progetti senza documenti nessuna entità risulta referenziata da un documento e il comportamento non cambia.

---

## [12.22.12] - 2026-12-31 - Annullamento della Transazione in `DataMapper::save()`

Patch che fa annullare a `DataMapper::save()` la transazione quando il salvataggio lancia un'eccezione e che fa chiudere la transazione a `TransactionManager` anche quando l'annullamento non riesce.

### 🐛 Bug Fix

#### `Orm/HelperClasses/DataMapper::save()` — transazione non annullata in caso di eccezione

La transazione aperta da `save()` veniva annullata solo quando l'insert o l'update restituivano `false`, ma l'adapter PDO non restituisce mai `false` per un errore del database: lancia un'`AdapterException` o una `PDOException`. Così, per esempio dopo la violazione di un vincolo, l'eccezione usciva da `save()` lasciando la transazione aperta. Il flag della transazione attiva di `TransactionManager` restava impostato, per cui i salvataggi successivi della stessa richiesta non aprivano una nuova transazione e non eseguivano il commit, e le entità restavano nella `ProcessedEntitiesCollection`, per cui un nuovo `save()` della stessa entità veniva ignorato. Ora qualunque eccezione lanciata durante il salvataggio, anche da quello di un'entità collegata o dal commit, annulla la transazione e svuota la collezione delle entità elaborate prima di essere rilanciata invariata.

#### `Orm/HelperClasses/DataMapper/TransactionManager::rollback()` — transazione rimasta attiva se l'annullamento fallisce

Quando il `rollBack()` di PDO lanciava un'eccezione, come avviene se la connessione al database è caduta (`2006 MySQL server has gone away`), `rollback()` si interrompeva prima di azzerare il flag della transazione attiva e di svuotare la collezione delle entità elaborate: dopo la riconnessione nessun salvataggio apriva più una transazione né eseguiva il commit. Lo stato della transazione viene ora azzerato anche quando l'annullamento lancia un'eccezione, che viene comunque propagata.

**File modificati**:
- **`Orm/HelperClasses/DataMapper.php`**: la scelta tra insert e update è estratta in `persist()`, che lancia la `DataMapperException` se il salvataggio restituisce `false`; `save()` la esegue insieme al commit in un `try` che, per qualunque eccezione, annulla la transazione e rilancia l'eccezione
- **`Orm/HelperClasses/DataMapper/TransactionManager.php`**: aggiunto `close()`, eseguito da `commit()` e, in un blocco `finally`, da `rollback()`
- **`Tests/Orm/HelperClasses/DataMapperTest.php`**: aggiunti `testSaveRollbacksTransactionWhenAdapterThrowsException()`, `testSaveRollbacksTransactionWhenNestedSaveThrowsException()`, `testSaveStartsNewTransactionAfterFailedSave()` e `testSaveClosesTransactionWhenRollbackThrowsException()`
- **`docs/advanced-orm.md`**: descritto l'annullamento della transazione quando il database lancia un'eccezione
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc` la pagina di `DataMapper`, con `persist()`, e l'indice di ricerca; `TransactionManager` è `@internal` e non ha una pagina di classe. La rigenerazione ha aggiornato anche le pagine rimaste indietro rispetto alle release precedenti, soprattutto alle correzioni di `sisma upgrade` dalla 12.22.7 alla 12.22.11 e all'elenco dei comandi della 12.22.9 (`CommandDispatcher`, `UpgradeManager`, `UpgradeReport`, `BackupManager`, `FileScanner`, `ReportGenerator`, `VersionDetector`, `ReturnTypeTransformer` e le strategie di upgrade), e aggiunto la pagina di `BreakingChange`, con l'indice dei file

### ✅ Backward Compatibility

- **Nessun Breaking Change**: `save()` lancia le stesse eccezioni di prima; in più, quando le lancia, annulla la transazione.

## [12.22.11] - 2026-12-30 - Conversione di `customFilter()` e Formato dei File in `sisma upgrade`

Patch che corregge la conversione di `customFilter()` nell'upgrade dalla 10 alla 11, che produceva metodi errati quando il metodo conteneva blocchi annidati e non veniva applicata su Windows, e che fa rispettare a `sisma upgrade` il formato dei file del modulo: `module.json` non viene più riformattato e il requisito del framework viene aggiornato, le righe aggiunte nei file con fine riga CRLF usano lo stesso fine riga, e la conversione delle eccezioni conserva la riga vuota tra gli import e la classe.

### 🐛 Bug Fix

#### `Console/Services/Upgrade/Transformers/ReturnTypeTransformer` — `customFilter()` convertito in modo errato

Il corpo di `customFilter()` veniva individuato fino alla prima parentesi graffa chiusa a inizio riga, cioè fino alla chiusura del primo blocco annidato: in un metodo con un `if`, come quello dell'esempio di `UPGRADING.md`, `return true;` finiva dentro l'`if`, dopo il `return false;` aggiunto con il rientro del metodo, e il metodo restava senza `return` quando la condizione era falsa, provocando un `TypeError` a ogni validazione riuscita. Inoltre un `return false;` veniva aggiunto anche dopo un'assegnazione in un `if` senza graffe, rendendolo incondizionato. Il corpo del metodo viene ora individuato bilanciando le parentesi graffe, `return false;` viene aggiunto con il rientro dell'assegnazione solo dopo le assegnazioni su una riga propria e `return true;` in fondo al metodo. Infine `canTransform()` cercava `/Forms/` nel percorso senza normalizzare i separatori, per cui su Windows, dove i percorsi dei file contengono `\`, la conversione non veniva mai applicata.

#### `Console/Services/Upgrade/Utils/VersionDetector` — `module.json` riformattato e requisito del framework non aggiornato

`updateVersion()` decodificava `module.json` e lo riscriveva con `json_encode()`, per cui il rientro passava a 4 spazi e spariva l'a capo finale, gonfiando il diff, mentre il requisito `requires.sismaframework` restava quello della versione di partenza (per esempio `>=11.5.0` dopo l'upgrade alla 12.0.0). Il file viene ora modificato solo nei valori interessati: `framework_version` diventa la versione di destinazione, aggiunto come primo campo se manca, e `requires.sismaframework`, se presente, diventa `>=` seguito dalla stessa versione; rientro, ordine dei campi e fine riga restano invariati.

#### `Console/Services/Upgrade/UpgradeManager` — fine riga misti nei file con fine riga CRLF

Le righe aggiunte dai transformer, come gli import di `ExceptionBaseClassTransformer` e le istruzioni `return` di `ReturnTypeTransformer`, terminavano sempre con `\n`: nei file con fine riga CRLF, per esempio con `core.autocrlf=true`, i file modificati avevano fine riga misti. `UpgradeManager` riporta ora a CRLF le righe aggiunte nei file che usavano solo CRLF; i file con fine riga già misti non vengono normalizzati.

#### `Console/Services/Upgrade/Transformers/ExceptionBaseClassTransformer` — riga vuota tra gli import e la classe rimossa

L'espressione che individua l'import di `LogException` o `NoLogException` terminava con `\s*\n?`, che comprende anche le righe vuote successive: quando l'import era l'ultimo, i nuovi import di `BaseException` e `ShouldBeLoggedException` venivano scritti a ridosso della dichiarazione della classe. L'espressione comprende ora solo il fine riga dell'import.

**File modificati**:
- **`Console/Services/Upgrade/Transformers/ReturnTypeTransformer.php`**: corpo del metodo individuato bilanciando le graffe (`findClosingBraceOffset()`), return aggiunti da `addReturnStatements()`, percorso normalizzato in `canTransform()`
- **`Console/Services/Upgrade/Utils/VersionDetector.php`**: `updateVersion()` sostituisce i valori nel testo del file tramite `replaceFrameworkVersion()`, `insertFrameworkVersion()` e `replaceFrameworkRequirement()`
- **`Console/Services/Upgrade/UpgradeManager.php`**: aggiunti `preserveLineEndings()` e `usesOnlyCrlfLineEndings()`, applicati al contenuto trasformato di ogni file
- **`Console/Services/Upgrade/Transformers/ExceptionBaseClassTransformer.php`**: l'espressione dell'import rimosso si ferma al fine riga
- **`Tests/Console/Services/Upgrade/Transformers/ReturnTypeTransformerTest.php`**: aggiunti `testCanTransformAcceptsWindowsPaths()`, `testTransformAddsReturnStatementsInsideAndAfterNestedBlocks()` e `testTransformAddsReturnTrueToAnEmptyMethod()`
- **`Tests/Console/Services/Upgrade/Utils/VersionDetectorTest.php`**: aggiunti `testUpdateVersionPreservesTheFormattingOfModuleJson()`, `testUpdateVersionAddsTheFrameworkVersionWhenMissing()` e `testUpdateVersionAddsTheFrameworkVersionToAnEmptyModuleJson()`
- **`Tests/Console/Services/Upgrade/UpgradeManagerTest.php`**: aggiunti `testUpgradePreservesCrlfLineEndings()`, che converte un'eccezione CRLF e verifica import e fine riga, e `testUpgradePreservesMixedLineEndings()`
- **`Tests/Console/Services/Upgrade/Transformers/ExceptionBaseClassTransformerTest.php`**: aggiunto `testTransformKeepsTheBlankLineBetweenImportsAndClass()`
- **`docs/upgrade.md`**: descritti l'aggiornamento del requisito e la conservazione del formato di `module.json`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: cambiano solo i file scritti da `sisma upgrade`.

---

## [12.22.10] - 2026-12-29 - Allineamento del Sito di Autopromozione

Patch del sito di autopromozione che aggiunge le immagini PNG referenziate dai meta tag, rimuove la pagina `/home/features` priva di vista, allinea la home alle funzionalità del framework e aggiorna la copertura dei test dichiarata.

### 🐛 Bug Fix

#### `Sample/Assets/images` — immagini PNG mancanti

Il layout dichiarava come immagini Open Graph e Twitter Card `sisma-og-image.png` e `sisma-twitter-card.png`, e come favicon alternative `favicon-32x32.png`, `favicon-16x16.png` e `apple-touch-icon.png`, ma la cartella conteneva solo i sorgenti SVG: le anteprime dei link condivisi sui social erano prive di immagine e le richieste delle favicon PNG fallivano. I PNG sono stati generati dai rispettivi SVG.

#### `Sample/Controllers/HomeController::features()` — pagina senza vista

L'azione `/home/features` generava la vista `home/features`, che non esiste, e terminava con un errore. L'azione, non collegata da nessuna pagina del sito, è stata rimossa.

#### `Sample/Views/home/index.php` e `Sample/Controllers/HomeController::index()` — home non allineata al framework

Nella struttura del progetto prima di `sisma install` la cartella dell'ORM compariva come `ORM/` invece di `Orm/`. Le caratteristiche principali non citavano la console né la barra di debug, e quelle dell'ORM e della sicurezza non riportavano JOIN ed eager loading, subquery, colonne JSON, OAuth e accesso persistente: sono state aggiunte le card "Console CLI" e "Barra di Debug", aggiornate le descrizioni, e le card dell'ultima riga sono ora centrate.

#### Copertura dei test dichiarata non aggiornata

Il sito e il badge del README dichiaravano una copertura dei test superiore all'80%. Misurata con PCOV sull'intera suite (1328 test), la copertura delle righe è del 90,94%: il valore dichiarato è ora >90%.

**File modificati**:
- **`Sample/Assets/images/`**: aggiunti `sisma-og-image.png`, `sisma-twitter-card.png`, `favicon-32x32.png`, `favicon-16x16.png` e `apple-touch-icon.png`
- **`Sample/Assets/images/README.md`**: elenco dei PNG e note sulla rigenerazione
- **`Sample/Controllers/HomeController.php`**: rimossa `features()`; aggiunte le card "Console CLI" e "Barra di Debug", aggiornate quelle dell'ORM e della sicurezza; copertura dei test >90%
- **`Sample/Views/home/index.php`**: `Orm/` nella struttura del progetto, card centrate, sicurezza con OAuth e accesso persistente, copertura dei test >90% nelle statistiche
- **`Sample/Assets/sitemap.xml`**: data di modifica della home
- **`README.md`**: badge della copertura dei test >90%
- **`Sample/SITE_INFO.md`**: copertura dei test >90%; rimossa `/home/features`, aggiunte le pagine privacy, cookie e donazioni, struttura della documentazione letta da `docs/index.md`
- **`Sample/module.json`**: versione 1.0.1

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le modifiche riguardano solo il sito di autopromozione.

---

## [12.22.9] - 2026-12-28 - Elenco dei comandi della console

Patch che fa mostrare a `sisma` senza argomenti l'elenco dei comandi senza segnalarlo come errore.

### 🐛 Bug Fix

#### `Console/HelperClasses/CommandDispatcher` — elenco dei comandi segnalato come errore

Lanciato senza argomenti, `sisma` mostrava l'elenco dei comandi preceduto da `Error:` e terminava con il codice di uscita 1, come se il comando fosse fallito. L'elenco viene ora stampato da `run()`, che termina con successo; `CommandDispatcher` non lancia più `RuntimeException` quando non riceve argomenti.

## [12.22.8] - 2026-12-27 - Correzioni di `sisma upgrade`

Patch che corregge il ripristino del backup, il controllo di `module.json`, la scansione dei file e il report di `sisma upgrade`, che non esegue più commit Git, e che fa registrare una sola volta i comandi del framework nella console.

### 🐛 Bug Fix

#### `Console/Services/Upgrade/Utils/BackupManager` — ripristino del backup fuori dal modulo

Il backup ZIP contiene i file con i percorsi relativi alla cartella del modulo, ma `rollback()` lo estraeva nella cartella che contiene il modulo, cioè nella root del progetto: dopo un upgrade fallito la cartella del modulo spariva e i suoi file finivano nel progetto, sovrascrivendo file come `composer.json` e `.htaccess`. Il backup viene ora estratto nella cartella del modulo, ricreata vuota.

#### `Console/Services/Upgrade/Utils/BackupManager` — commit Git automatico

`createBackup()` eseguiva `git add -A` e `git commit` nel primo repository Git trovato risalendo dalla cartella del modulo, registrando anche le modifiche in corso dello sviluppatore, senza chiederlo. Il commit è stato rimosso: il backup è l'archivio ZIP, e le modifiche dell'upgrade restano nel working tree da rivedere.

#### `Console/Services/Upgrade/UpgradeManager` — `module.json` controllato dopo la modifica dei file

Con `--from`, l'assenza o l'invalidità di `module.json` veniva scoperta solo alla fine, nell'aggiornamento della versione, dopo aver modificato i file, e faceva partire il rollback. `module.json`, se presente, viene ora controllato prima di modificare qualunque file; se manca, la versione indicata con `--from` basta, e il report chiede di creare il file.

#### `Console/Services/Upgrade/Utils/FileScanner` — file fuori dalle cartelle standard ignorati

Venivano elaborati solo i file di `Application/Forms`, `Controllers`, `Models` ed `Entities` e i file critici: le trasformazioni non arrivavano a viste, classi estese, comandi e test del modulo. Vengono ora elaborati tutti i file PHP del modulo, escluse le cartelle `vendor`, `node_modules` e `.git`; i transformer intervengono solo sui file che contengono il codice da trasformare. Tra i file critici, saltati con `--skip-critical`, `index.php` conta solo in `Public/`, non tra le viste.

#### `Console/Services/Upgrade/UpgradeManager` — azioni manuali non filtrate

Il report elencava tra le azioni manuali tutte le breaking change della versione, anche quelle che non riguardavano il modulo o che le trasformazioni automatiche avevano già risolto. Ogni breaking change dichiara ora i pattern che la rivelano (`BreakingChange`), e compare tra le azioni manuali solo se il modulo, dopo le trasformazioni, o la configurazione del progetto (`Config/`) contengono ancora il codice interessato; le breaking change che non si riconoscono dai file sono elencate a parte, tra le verifiche del progetto. Nel report i file sono indicati con il percorso relativo al modulo.

#### `Console/HelperClasses/CommandDispatcher` — comandi del framework registrati più volte

La cartella del framework, che sta nella root del progetto come i moduli, veniva scansionata anche come modulo non configurato, o come modulo configurato se presente in `MODULE_FOLDERS`, oltre che come cartella di sistema: ogni comando del framework era registrato due volte. Viene ora scansionata solo come cartella di sistema.

**File modificati**:
- **`Console/Services/Upgrade/DTO/BreakingChange.php`** (nuovo): descrizione della breaking change e pattern che la rivelano
- **`Console/Services/Upgrade/DTO/UpgradeReport.php`**: proprietà `projectChecks`
- **`Console/Services/Upgrade/Strategies/UpgradeStrategyInterface.php`**, **`Upgrade10to11Strategy.php`**, **`Upgrade11to12Strategy.php`**: `getBreakingChanges()` restituisce oggetti `BreakingChange`
- **`Console/Services/Upgrade/UpgradeManager.php`**: controllo di `module.json` prima della modifica dei file, breaking change filtrate, percorsi relativi al modulo
- **`Console/Services/Upgrade/Utils/BackupManager.php`**: rollback nella cartella del modulo, rimosso il commit Git
- **`Console/Services/Upgrade/Utils/FileScanner.php`**: scansione di tutto il modulo, `scanProjectConfigurationFiles()`
- **`Console/Services/Upgrade/Utils/VersionDetector.php`**: `hasVersionFile()` e `checkVersionFile()`
- **`Console/Services/Upgrade/Utils/ReportGenerator.php`**: sezione delle verifiche del progetto
- **`Console/HelperClasses/CommandDispatcher.php`**: cartella del framework esclusa dalla scansione dei moduli
- **`docs/upgrade.md`**: file elaborati, `module.json` facoltativo con `--from`, backup senza commit, report
- **Test**: `BackupManagerTest`, `FileScannerTest`, `VersionDetectorTest`, `ReportGeneratorTest`, `UpgradeManagerTest`, `Upgrade10to11StrategyTest`, `Upgrade11to12StrategyTest`, `CommandDispatcherTest`

### ✅ Backward Compatibility

- **Nessun Breaking Change per i moduli**: `UpgradeStrategyInterface::getBreakingChanges()` restituisce oggetti `BreakingChange` invece di stringhe, ma le strategie sono usate solo da `UpgradeManager`, che le istanzia direttamente.
- **Upgrade più esteso**: le trasformazioni vengono applicate anche ai file fuori dalle cartelle standard; conviene eseguire prima `--dry-run`.

---

## [12.22.7] - 2026-12-26 - Percorso del Modulo in `sisma upgrade`

Patch che fa cercare a `sisma upgrade` il modulo da aggiornare nella cartella del progetto.

### 🐛 Bug Fix

#### `Console/Services/Upgrade/UpgradeManager` — modulo cercato nella cartella del framework

`getModulePath()` costruiva il percorso del modulo a partire dalla cartella del framework (`systemPath`) invece che dalla cartella del progetto: in un progetto reale, dove i moduli stanno accanto a `SismaFramework`, il comando non trovava mai il modulo e terminava con `Module not found: <Modulo> at <progetto>/SismaFramework//<Modulo>`. Il percorso viene ora costruito a partire da `rootPath`, come fa lo scaffolding.

**File modificati**:
- **`Console/Services/Upgrade/UpgradeManager.php`**: `getModulePath()` usa `rootPath`
- **`Tests/Console/Services/Upgrade/UpgradeManagerTest.php`**: cartella del progetto e del framework distinte nella configurazione di test; aggiunto `testUpgradeDoesNotLookForTheModuleInsideTheFrameworkFolder()`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: cambia solo la cartella in cui viene cercato il modulo.

---

## [12.22.6] - 2026-12-23 - Date Create con `SismaDate::createFromFormat()`

Patch che riporta a mezzanotte le date create con `SismaDate::createFromFormat()` e fa confrontare a `SismaDate::equals()` solo la data.

### 🐛 Bug Fix

#### `Orm/CustomTypes/SismaDate` — `createFromFormat()` manteneva l'ora corrente

`SismaDate::createFromFormat()` era il metodo ereditato da `DateTimeImmutable`, che non passa dal costruttore di `SismaDate`: con un formato senza ora, come `'Y-m-d'`, la data prendeva l'ora corrente invece della mezzanotte (`2020-01-15 13:47:43` invece di `2020-01-15 00:00:00`). Poiché `equals()` confrontava i timestamp, assegnare a un'entità una data creata così la segnava come modificata anche se la data era la stessa, e il confronto tra due date create così dipendeva dal secondo in cui erano state create. Il valore salvato nel database non era interessato, perché viene scritto con il formato `Y-m-d`. `createFromFormat()` restituisce ora la mezzanotte della data letta, nel fuso orario letto, e `equals()` confronta solo la data, come `SismaTime::equals()` confronta solo l'ora.

**File modificati**:
- **`Orm/CustomTypes/SismaDate.php`**: `createFromFormat()` ridefinito; `equals()` confronta il formato `Y-m-d`
- **`Tests/Orm/CustomTypes/SismaDateTest.php`**: aggiunti `testCreateFromFormatReturnsMidnightOfTheParsedDate()`, `testCreateFromFormatKeepsTheParsedTimezone()`, `testCreateFromFormatWithInvalidDateReturnsFalse()` e `testEqualsComparesOnlyTheDate()`
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc` la pagina di `SismaDate`, con l'indice di ricerca

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le date costruite con `new SismaDate()` non cambiano.
- **`SismaDate::equals()`**: una data confrontata con un `SismaDateTime` dello stesso giorno, con un'ora diversa dalla mezzanotte, risulta ora uguale; il tracciamento delle modifiche delle entità confronta sempre valori dello stesso tipo.

---

## [12.22.5] - 2026-12-23 - Cifratura delle Proprietà del Modulo Sample

Patch che corregge la cifratura delle proprietà riservate del modulo Sample, che venivano salvate in chiaro.

### 🐛 Bug Fix

#### `Sample/Entities` — proprietà cifrate salvate in chiaro

`SampleBaseEntity::$internalNotes` e `SampleReferencedEntity::$email` erano dichiarate cifrate, ma le entità non avevano le proprietà del vettore d'inizializzazione, e lo schema di `Sample/database_setup.sql` chiamava le colonne `internal_notes_iv` ed `email_iv`, di tipo testuale: `isEncryptedProperty()` restituiva `false` e i valori venivano salvati in chiaro, senza errori. Le entità dichiarano ora `internalNotesInitializationVector` ed `emailInitializationVector`, e le colonne si chiamano `internal_notes_initialization_vector` ed `email_initialization_vector`, binarie e nullable; i dati di esempio non hanno vettore e vengono mostrati così come sono.

**File modificati**:
- **`Sample/Entities/SampleBaseEntity.php`**, **`Sample/Entities/SampleReferencedEntity.php`**: proprietà del vettore d'inizializzazione
- **`Sample/database_setup.sql`**, **`Sample/README.md`**: colonne del vettore d'inizializzazione

### ✅ Backward Compatibility

- **Nessun Breaking Change** per le applicazioni: la correzione riguarda solo il modulo Sample.
- **Database del Sample già creati**: vanno ricreati con `Sample/database_setup.sql`, oppure vanno rinominate le colonne `email_iv` e `internal_notes_iv` in `email_initialization_vector` e `internal_notes_initialization_vector`, di tipo `VARBINARY(16) NULL`. I valori già salvati restano in chiaro e vengono cifrati al salvataggio successivo.

---

## [12.22.4] - 2026-12-21 - Dati Riservati negli Stack Trace ed Elenco dei Comandi

Patch che nasconde i dati riservati dagli argomenti degli stack trace e completa l'elenco dei comandi mostrato da `sisma`.

### 🔒 Sicurezza

#### Parametri riservati marcati con `#[\SensitiveParameter]`

`SismaLogger` e la pagina di errore di sviluppo non mostrano gli argomenti delle funzioni, ma un logger PSR-3 personalizzato o un servizio di monitoraggio poteva registrarli, con `zend.exception_ignore_args` disattivato. I parametri che contengono password, chiavi private, testi da cifrare, codici di verifica, token di accesso persistente e credenziali del database sono ora marcati con `#[\SensitiveParameter]`, e negli stack trace il loro valore è sostituito da `SensitiveParameterValue`.

#### `Orm/Adapters/AdapterMysql` — password del database tra le opzioni di `\PDO`

L'adapter passava al costruttore di `\PDO`, come opzioni del driver, l'intero array di connessione, password compresa: quel parametro non è protetto da PHP e la password compariva nello stack trace di una connessione fallita. Ora vengono passate solo le opzioni con chiave intera (`\PDO::ATTR_*`), le uniche che `\PDO` considera.

**File modificati**:
- **`Core/HelperClasses/Encryptor.php`**, **`Core/HelperClasses/Cookie.php`**, **`Core/HelperClasses/Filter.php`**: marcati i parametri riservati
- **`Security/HttpClasses/Authentication.php`**, **`Security/HttpClasses/RememberMeAuthentication.php`**, **`Security/Interfaces/Wrappers/MultiFactorWrapperInterface.php`**, **`Security/Interfaces/Wrappers/OAuthWrapperInterface.php`**: marcati codici di verifica e token
- **`Orm/BaseClasses/BaseAdapter.php`**, **`Orm/BaseClasses/BasePdoAdapter.php`**, **`Orm/Adapters/AdapterMysql.php`**: marcate le opzioni di connessione; nuovo metodo protetto `BasePdoAdapter::extractDriverOptions()`
- **`Console/Services/Installation/InstallationManager.php`**: marcata la configurazione del database
- **`Tests/Core/HelperClasses/EncryptorTest.php`**, **`Tests/Security/HttpClasses/AuthenticationTest.php`**, **`Tests/Orm/Adapters/AdapterMysqlTest.php`**: verificano che i segreti non compaiano negli stack trace e che a `\PDO` arrivino solo le opzioni del driver

### 🐛 Bug Fix

#### `Console/HelperClasses/CommandDispatcher` — elenco dei comandi incompleto

Eseguito senza argomenti, `sisma` elencava solo `scaffold`. L'elenco comprende ora anche `install`, `fixtures` e `upgrade`.

**File modificati**:
- **`Console/HelperClasses/CommandDispatcher.php`**: completato l'elenco dei comandi
- **`Tests/Console/HelperClasses/CommandDispatcherTest.php`**: aggiunto `testUsageListsEveryFrameworkCommand()`, che confronta l'elenco con i comandi presenti in `Console/Commands`

### 📖 Documentazione

- **`docs/error-handling-and-logging.md`**: nuova sezione sui dati riservati nello stack trace
- **`docs/security.md`**, **`docs/api-reference.md`**: aggiornate le firme dei wrapper e le best practices
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc` la pagina di `CommandDispatcher`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le firme restano compatibili con le implementazioni e le sottoclassi esistenti.
- **Da valutare nelle applicazioni**: l'attributo non si eredita, quindi va ripetuto nelle implementazioni di `MultiFactorWrapperInterface` e `OAuthWrapperInterface`.

---

## [12.22.3] - 2026-12-19 - Percorsi dei File Generati dallo Scaffolding

Patch che allinea i percorsi dei file generati da `sisma scaffold` alla configurazione e al controller generato.

### 🐛 Bug Fix

#### `Console/Services/Scaffolding/ScaffoldingManager` — file generati in cartelle diverse da quelle configurate

Lo scaffolding creava le cartelle del modulo e ricavava i namespace dalle costanti `MODELS`, `FORMS`, `CONTROLLERS` e `VIEWS`, ma scriveva i file in `Models`, `Forms`, `Controllers` e `Views`, nomi scritti nel codice: con valori diversi da quelli predefiniti, modello, form, controller e viste finivano in cartelle che non corrispondevano al loro namespace e che il framework non legge. I file vengono ora scritti nelle cartelle indicate dalla configurazione.

La cartella delle viste prendeva inoltre il nome dell'entità (`Views/Product/`), mentre il controller generato renderizza `product/index`, come le cartelle delle viste del framework: su un filesystem che distingue maiuscole e minuscole le viste generate non venivano trovate. La cartella usa ora il nome dell'entità in camelCase (`Views/product/`).

Il comando elencava infine percorsi fissi (`<Modulo>/Application/Models/...`), senza le viste: ora elenca i file effettivamente generati, restituiti dal nuovo `ScaffoldingManager::getGeneratedFiles()`.

**File modificati**:
- **`Console/Services/Scaffolding/ScaffoldingManager.php`**: i file vengono scritti nelle cartelle `models`, `forms`, `controllers` e `views` della configurazione; la cartella delle viste usa `lcfirst()` del nome dell'entità; nuovo metodo `getGeneratedFiles()`
- **`Console/Commands/ScaffoldCommand.php`**: elenca i file restituiti da `getGeneratedFiles()`
- **`Tests/Console/Services/Scaffolding/ScaffoldingManagerTest.php`**: aggiunto `testGenerateScaffoldingUsesConfiguredDirectories()`, con nomi di cartella diversi da quelli predefiniti
- **`Tests/Console/Commands/ScaffoldCommandTest.php`**: `testSuccessfulExecution()` verifica l'elenco dei file generati
- **`docs/scaffolding.md`**: documentati il nome della cartella delle viste, l'uso delle costanti della configurazione e l'elenco dei file generati
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc` la pagina di `ScaffoldingManager`, con l'indice di ricerca

### ✅ Backward Compatibility

- **Nessun Breaking Change nell'API**: `getGeneratedFiles()` è un metodo pubblico nuovo.
- **Comportamento**: con la configurazione predefinita modello, form e controller vengono generati negli stessi percorsi di prima; la cartella delle viste di una nuova entità è `Views/product/` invece di `Views/Product/`. Le viste già generate non vengono spostate.

---

## [12.22.2] - 2026-12-19 - Integrità Referenziale nelle Cancellazioni dei Modelli

Patch che estende il controllo sull'integrità referenziale a tutti i metodi di cancellazione dei modelli, con un controllo sull'intero insieme delle entità eliminate.

### 🐛 Bug Fix

#### `Orm/BaseClasses/BaseModel`, `Orm/ExtendedClasses/SelfDependentModel` — cancellazione di entità ancora referenziate

La 12.22.1 aveva aggiunto il controllo solo a `deleteEntityById()`. Gli altri metodi di cancellazione dei modelli, `deleteEntityCollectionByProperties()`, i metodi magici `deleteBy...()` e `deleteEntityCollectionByParent()` e `deleteByParentAnd...()` di `SelfDependentModel`, eliminavano con `DataMapper::deleteBatch()` anche le entità che estendono `ReferencedEntity` ancora referenziate da altre entità.

Ora tutti i metodi di cancellazione dei modelli passano dal nuovo metodo protetto `deleteEntityCollectionByQuery()`, che prima della `DELETE` verifica l'intero insieme delle entità eliminate: per ogni chiave esterna che punta all'entità, comprese quelle ereditate dalla classe padre, esegue un solo conteggio delle righe che referenziano una delle entità selezionate dalle stesse condizioni della cancellazione:

```sql
SELECT COUNT(*) FROM `base_sample`
WHERE `base_sample`.`referenced_sample_id` IN (SELECT `id` FROM `referenced_sample` WHERE <condizioni della cancellazione>)
```

Se trova un riferimento lancia `ReferencedEntityDeletionException` e non elimina nulla. Il numero di query non dipende dal numero di entità eliminate, e le entità non vengono caricate. Quando la chiave esterna è nella stessa tabella, come tra padre e figli in `SelfDependentModel`, le righe eliminate nella stessa operazione vengono escluse dal conteggio (`AND id NOT IN (...)`), così i riferimenti interni all'insieme non bloccano la cancellazione. `deleteEntityById()` usa lo stesso controllo al posto di quello introdotto dalla 12.22.1, che caricava l'entità e contava i riferimenti di ogni collezione con una query distinta.

`DataMapper::deleteBatch()` resta un'operazione di basso livello: riceve una `Query` qualsiasi ed esegue la `DELETE` senza controlli. Nei metodi personalizzati dei modelli si usa `deleteEntityCollectionByQuery()`.

**File modificati**:
- **`Orm/HelperClasses/ReferencedEntitiesDeletionChecker.php`**: nuova classe `@internal` che esegue il controllo sull'insieme delle entità eliminate
- **`Orm/BaseClasses/BaseModel.php`**: nuovo metodo protetto `deleteEntityCollectionByQuery()`, usato da `deleteEntityById()` e `deleteEntityCollectionByProperties()`; rimosso il metodo privato `checkReferencedEntityDeletion()` della 12.22.1
- **`Orm/ExtendedClasses/SelfDependentModel.php`**: `deleteEntityCollectionByParent()` e `deleteEntityCollectionByParentAndProperties()` usano `deleteEntityCollectionByQuery()`
- **`Orm/Exceptions/ReferencedEntityDeletionException.php`**: il costruttore accetta `null` al posto dell'entità, per le cancellazioni che non caricano le entità
- **`Tests/Orm/HelperClasses/ReferencedEntitiesDeletionCheckerTest.php`**: nuovo, verifica sull'SQL generato dall'adapter MySQL il conteggio per ogni chiave esterna, le chiavi ereditate, l'esclusione delle righe eliminate nelle chiavi verso la stessa tabella, l'interruzione al primo riferimento e la query di cancellazione non modificata
- **`Tests/Orm/BaseClasses/BaseModelTest.php`**: i test di `deleteEntityById()` della 12.22.1 verificano il controllo sull'insieme, senza caricamento delle entità
- **`Tests/Orm/ExtendedClasses/SelfDependentModelTest.php`**: i test delle cancellazioni accettano le query di conteggio del controllo
- **`docs/orm-additional-features.md`**, **`docs/orm.md`**, **`docs/advanced-orm.md`**, **`docs/performance.md`**, **`docs/api-reference.md`**: documentati il controllo sulle cancellazioni dei modelli e `deleteEntityCollectionByQuery()`; gli esempi di cancellazione in blocco usano `deleteEntityCollectionByQuery()`
- **`docs-phpdoc/`**: rigenerate le pagine di `BaseModel`, `DependentModel`, `SelfDependentModel` e `ReferencedEntityDeletionException`, l'indice dei file (con `ReferencedEntitiesDeletionChecker`, `@internal`) e l'indice di ricerca

### ✅ Backward Compatibility

- **Nessun Breaking Change nell'API**: firme e valori restituiti dei metodi di cancellazione sono invariati; `deleteEntityCollectionByQuery()` è un metodo protetto nuovo.
- **Comportamento**: per le entità che estendono `ReferencedEntity`, i metodi di cancellazione dei modelli eseguono una query di conteggio per ogni chiave esterna che punta all'entità e lanciano `ReferencedEntityDeletionException` dove prima eliminavano entità ancora referenziate. Per le altre entità le query restano invariate.
- **`ReferencedEntityDeletionException`**: lanciata da una cancellazione dei modelli, non contiene l'entità.

---

## [12.22.1] - 2026-12-19 - Integrità Referenziale in `deleteEntityById()`

Patch che applica a `deleteEntityById()` il controllo sull'integrità referenziale già svolto da `DataMapper::delete()`.

### 🐛 Bug Fix

#### `Orm/BaseClasses/BaseModel::deleteEntityById()` — eliminazione di entità ancora referenziate

`deleteEntityById()` eliminava l'entità con `DataMapper::deleteBatch()`, che non esegue il controllo di `ReferencedEntityDeletionPermission`: un'entità che estende `ReferencedEntity` veniva eliminata anche se altre entità la referenziavano ancora, mentre `DataMapper::delete()` lo impediva. Ora, se l'entità del modello estende `ReferencedEntity`, il metodo la carica e verifica che nessuna entità la referenzi; altrimenti lancia `ReferencedEntityDeletionException` e non la elimina. Per le entità che non estendono `ReferencedEntity` il comportamento e le query restano invariati; se l'id non esiste il metodo esegue la cancellazione come prima.

**File modificati**:
- **`Orm/BaseClasses/BaseModel.php`**: `deleteEntityById()` chiama il nuovo metodo privato `checkReferencedEntityDeletion()`
- **`Tests/Orm/BaseClasses/BaseModelTest.php`**: aggiunti `testDeleteEntityByIdOfReferencedEntityStillReferencedThrowsException()`, `testDeleteEntityByIdOfUnreferencedReferencedEntity()` e `testDeleteEntityByIdOfMissingReferencedEntity()`
- **`docs/orm.md`**, **`docs/orm-additional-features.md`**: documentati il controllo su `deleteEntityById()` e l'assenza del controllo nelle eliminazioni massive
- **`docs-phpdoc/`**: rigenerate le pagine di `BaseModel`, `DependentModel` e `SelfDependentModel` (numeri di riga) e l'indice di ricerca

### ✅ Backward Compatibility

- **Nessun Breaking Change nell'API**: firma e valore restituito di `deleteEntityById()` sono invariati.
- **Comportamento**: per le entità che estendono `ReferencedEntity`, `deleteEntityById()` esegue una query in più per caricare l'entità e le query di conteggio delle collezioni, e lancia `ReferencedEntityDeletionException` dove prima eliminava un'entità ancora referenziata.

---

## [12.22.0] - 2026-12-18 - Predisposizione dell'ORM a Nuovi Adapter

Minor release che separa la parte comune agli adapter basati su PDO da quella specifica di MySQL e prepara la lettura dei risultati ai driver che restituiscono tipi nativi. Non aggiunge adapter: con MySQL l'SQL generato e il comportamento restano invariati.

### ♻️ Refactoring

#### `Orm/BaseClasses/BasePdoAdapter` — parte comune agli adapter PDO

Nuova classe astratta interna tra `BaseAdapter` e `AdapterMysql`. Raccoglie quanto non dipende da MySQL: apertura e chiusura della connessione, binding dei parametri (`translateDataType()`, `parseBind()` e il rilevamento del tipo generico), esecuzione di `select()` ed `execute()`, `lastInsertId()`, transazioni, codici e messaggi d'errore, riconoscimento dei placeholder in `escapeValue()`. Un adapter PDO implementa soltanto:
- `createConnection()`, che apre la connessione `\PDO` con il DSN del proprio DBMS;
- `createResultSet()`, che restituisce il result set del proprio DBMS;
- `setAdapterType()`, l'escape degli identificatori e i metodi astratti di `BaseAdapter` specifici del DBMS (fulltext, decifratura, JSON).

Il ciclo di binding, prima ripetuto in `selectToDelegateAdapter()` ed `executeToDelegateAdapter()`, è ora un unico metodo. `BaseAdapter` resta lo strato comune anche agli eventuali adapter non basati su PDO.

#### `Orm/Adapters/AdapterMysql` — solo la parte MySQL

`AdapterMysql` estende `BasePdoAdapter` e contiene solo DSN, `SET names`, apice inverso negli identificatori, `ResultSetMysql` e le funzioni MySQL (`MATCH ... AGAINST`, `AES_DECRYPT`, `JSON_*`). `connect()` non tenta più di registrare l'adapter come adapter di default: la condizione `BaseAdapter::getDefault() === null` non era mai vera, perché `getDefault()` crea l'adapter di default se manca, e la chiamata ne provocava la creazione come effetto collaterale quando un adapter creato a mano si connetteva per primo.

#### `Orm/BaseClasses/BaseAdapter` — connessione separata per tipo di adapter

`ensureConnected()` e `setConnection()` accedono alla connessione tramite `static::` invece di `self::`. `AdapterMysql` ridichiara la proprietà statica `$connection`: tutte le istanze di `AdapterMysql` e delle sue sottoclassi continuano a condividere una sola connessione, separata da quella di un futuro adapter per un altro DBMS che ridichiari a sua volta la proprietà.

#### `Core/HelperClasses/Parser` — valori nativi dai driver

`parseValue()` accetta anche `bool`, `int` e `float`, e `parseEnumeration()` anche `int`. Alcuni driver PDO, come `pdo_pgsql`, restituiscono tipi nativi: un `false` letto da una colonna booleana veniva convertito implicitamente in `''` e, per una proprietà `?bool`, idratato come `null`. Con MySQL, che restituisce stringhe o interi, il caso non si presenta.

### 📖 Documentazione

- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc`. `BasePdoAdapter`, come `BaseAdapter`, `AdapterMysql` e `Parser`, è `@internal` e non ha una pagina di classe; compare solo nell'indice dei file. La rigenerazione ha aggiunto le pagine rimaste indietro rispetto alle release dalla 12.18.0 alla 12.21.0 (`Cookie`, `RememberMeAuthentication`, `RememberMeInterface`, `RememberMeModelInterface`, `SessionLock`, `SessionUnlockResult`) e aggiornato quelle di `BaseModel`, `BaseResultSet`, `ComparisonOperator`, `Keyword`, `DataMapper`, `Query`, `ResultSetMysql`, delle classi derivate dei model e delle entità, degli indici e della ricerca.

### 🧪 Test

- **`Tests/Core/HelperClasses/ParserTest`**: `testParseValueWithNativeBooleanAndNullableBool()`, che fallisce senza la modifica, e `testParseValueWithNativeIntegerAndNullableInt()`.
- **`Tests/Orm/Adapters/AdapterMysqlTest`**: `testConnectionIsSeparatedFromOtherAdapters()` verifica che la connessione impostata su `BaseAdapter` non sostituisca quella di `AdapterMysql`.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le classi modificate sono interne (`@internal`) e le API pubbliche (`$bindValues`, `$bindTypes`, `DataType`, `BaseAdapter::getDefault()`/`setDefault()`) non cambiano; l'SQL generato è lo stesso.
- **Cambiamento di comportamento osservabile**: `BaseAdapter::setConnection()` chiamato direttamente su `BaseAdapter` non imposta più la connessione di `AdapterMysql`; va chiamato su `AdapterMysql`, come già fanno framework e test.
- **Cambiamento di comportamento osservabile**: il messaggio dell'`AdapterException` per un ID non valido in `lastInsertId()` non cita più `AUTO_INCREMENT`.
- **Classi che estendono `AdapterMysql`**: chi accede a `self::$connection` in una sottoclasse continua a usare la connessione condivisa di `AdapterMysql`; i metodi privati spostati in `BasePdoAdapter` (`checkJsonBindValue()`, `parseGenericBindType()`, `incrementIndexedArrayKey()`) non erano accessibili alle sottoclassi.

---

## [12.21.0] - 2026-12-09 - Espressioni Regolari nelle Condizioni dell'ORM

Minor release che aggiunge all'ORM gli operatori di confronto per le espressioni regolari.

### ✨ Nuove Funzionalità

#### `Orm/Enumerations/ComparisonOperator` — `regex` e `notRegex`

Nuovi case `regex` e `notRegex`, che l'adapter MySQL traduce in `REGEXP` e `NOT REGEXP`. Si usano con `appendCondition()` come gli altri operatori a valore singolo, con il valore legato tramite placeholder:

```php
$query->setWhere()
    ->appendCondition('code', ComparisonOperator::regex, Placeholder::placeholder);
$this->dataMapper->find($this->entityName, $query, ['^[A-Z]{3}-[0-9]{4}$'], [DataType::typeString]);
```

Il confronto segue la collation della colonna, come `like`. Il valore è usato come espressione regolare senza escape: per le ricerche su testo inserito dall'utente resta indicato `like`.

### 📖 Documentazione

- **`docs/advanced-orm.md`**: nuova sezione "Espressioni regolari", con collation, differenze tra MySQL e MariaDB e uso con l'input dell'utente.
- **`docs/enumerations.md`**: nuovi case di `ComparisonOperator`.

### 🧪 Test

- **`Tests/Orm/Enumerations/ComparisonOperatorTest`**: nuovi case, conteggio e traduzione per MySQL.
- **`Tests/Orm/Adapters/AdapterMysqlTest`**: `testSelectWithRegexConditions()` verifica l'SQL generato per `regex` e `notRegex`.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: si aggiungono due case all'enumerazione; le condizioni esistenti producono lo stesso SQL.

---

## [12.20.0] - 2026-12-02 - Blocco della Sessione

Minor release che aggiunge il blocco della sessione per inattività o a richiesta dell'utente: la sessione resta aperta, ma per riprenderla serve di nuovo la password.

### ✨ Nuove Funzionalità

#### `Security/HttpClasses/SessionLock` — blocco della sessione

Nuova classe che tiene nella sessione sul server lo stato del blocco, l'ultima attività dell'utente e le password sbagliate:
- A ogni richiesta autenticata **`registerActivity()`** registra l'attività; non ha effetto sulla sessione bloccata;
- Un blocco a richiesta si ottiene con **`lock()`**, che conserva l'istante del primo blocco;
- Gli utenti inattivi da più dei secondi indicati vengono bloccati da **`lockIfIdleFor(int $idleSecondsBeforeLock)`**; con zero non fa nulla;
- Un controllo senza effetti è **`isLocked()`**, che indica soltanto se la sessione è bloccata;
- Restano leggibili con **`getSecondsSinceLock()`** i secondi trascorsi dal blocco, per porre un tetto alla sua durata;
- Il token CSRF e la password dell'utente collegato sono verificati da **`unlock()`** con il `PasswordModelInterface` impostato da `setPasswordModelInterface()`, come `Authentication::checkPassword()`;
- Finiti i `SESSION_LOCK_MAXIMUM_ATTEMPTS` tentativi, `unlock()` restituisce `attemptsExhausted` e non sblocca più, neanche con la password giusta: l'applicazione deve chiudere la sessione;
- Rimangono a disposizione i tentativi indicati da **`getRemainingAttempts()`**; un token CSRF non valido non conta come tentativo;
- Al pari di `Authentication`, `SessionLock` si può dichiarare come parametro di un'action e il dispatcher la inietta.

Non riceve un'istanza di `Session`: lavora sulla sessione già avviata dal front controller con i metodi statici, perché viene creata a ogni richiesta autenticata e non deve avviarne una.

#### `Security/Enumerations/SessionUnlockResult`

Esito dello sblocco: `unlocked`, `invalidCsrfToken`, `wrongPassword`, `attemptsExhausted`.

#### Costanti di configurazione

Nuove costanti `SESSION_LOCK_KEY` (`'__sismaSessionLockedAt'`), `SESSION_LOCK_LAST_ACTIVITY_KEY` (`'__sismaSessionLastActivity'`), `SESSION_LOCK_FAILED_ATTEMPTS_KEY` (`'__sismaSessionUnlockFailedAttempts'`) e `SESSION_LOCK_MAXIMUM_ATTEMPTS` (`5`). Le applicazioni che non le definiscono usano i valori del framework.

### 📖 Documentazione

- **`docs/security.md`**: nuova sezione sul blocco della sessione, con l'esempio del controllo a ogni richiesta e dello sblocco e i punti da curare: accesso persistente (bloccare l'accesso ricostruito dal cookie), attività senza richieste, durata della sessione bloccata, contenuto già caricato nel browser.
- **`docs/configuration-reference.md`**: costanti `SESSION_LOCK_*`.
- **`docs/api-reference.md`**: sezione `SessionLock`.

### 🧪 Test

- **`Tests/Security/HttpClasses/SessionLockTest`**: sessione nuova, attività, blocco per inattività e a richiesta, tempo zero, `registerActivity()` che non sblocca, istante del primo blocco, sblocco riuscito, token CSRF non valido non contato, tentativi esauriti anche con la password giusta, campo password assente.
- **`Tests/Core/HelperClasses/DispatcherTest`**: iniezione di `SessionLock` come parametro di un'action.

### ♻️ Pulizia Codice

#### `Security/HttpClasses/RememberMeAuthentication`, `Security/Interfaces/Entities/RememberMeInterface`, `Security/Interfaces/Models/RememberMeModelInterface` e `Core/HelperClasses/Cookie` — commenti rimossi

Rimossi i commenti descrittivi introdotti nella 12.19.0, come nel resto del framework: il comportamento è descritto in `docs/security.md`. Il metodo privato che legge il token del cookie solo con il validatore corretto si chiama ora `getPresentedRememberMeInterfaceWithCorrectValidator()`. L'API pubblica non cambia.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: classe, enumerazione e costanti nuove; le applicazioni esistenti non cambiano comportamento.

---

## [12.19.0] - 2026-11-29 - Accesso Persistente ("Ricordami")

Minor release che aggiunge l'accesso persistente: l'utente che lo chiede al login resta riconosciuto anche dopo la scadenza della sessione, con un cookie che ricostruisce l'accesso.

### ✨ Nuove Funzionalità

#### `Security/HttpClasses/RememberMeAuthentication` — accesso persistente ("ricordami")

Nuova classe di autenticazione, accanto ad `Authentication` e `OAuthAuthentication`, che gestisce un token persistente nel formato selettore:validatore:
- **`remember()`** crea il token e invia il cookie `REMEMBER_ME_COOKIE_NAME`, valido per `REMEMBER_ME_LIFETIME` secondi (30 giorni per default). Nel database si salva solo l'hash del validatore (`REMEMBER_ME_HASH_ALGORITHM`), confrontato in tempo costante. Il token del cookie già presente sul dispositivo viene revocato;
- **`checkRememberMe()`** verifica il cookie quando la sessione non c'è più. Se il token è valido lo sostituisce con uno nuovo e rende disponibile l'entità con `getAuthenticableInterface()`. Il token nuovo ha selettore e validatore nuovi, quindi un cookie copiato vale al più fino al successivo uso da parte dell'utente, e la stessa scadenza: l'accesso persistente dura al più `REMEMBER_ME_LIFETIME` dall'accesso con la password. Se il token usato non si può cancellare, il ripristino non avviene. Un validatore sbagliato per un selettore esistente (selettore noto, per esempio da una copia del database) revoca tutti i token dell'entità. Il selettore sconosciuto, per esempio un token già sostituito da una richiesta parallela, non cancella il cookie;
- **`forget()`** revoca il token presentato e cancella il cookie (logout). **`forgetAll()`** revoca tutti i token dell'entità (cambio della password, disattivazione) senza toccare il cookie della richiesta, che può essere di un'altra entità;
- **`isRememberMeRequested()`** legge la casella del form di login `AUTHENTICATION_REMEMBER_ME_FIELD`.

Il cookie è `HttpOnly`, `Secure` in HTTPS e usa path, dominio e `SameSite` del cookie di sessione; un cookie che non ha esattamente il formato atteso viene cancellato senza interrogare il database. Come `Authentication`, la classe valida soltanto: la sessione la imposta l'applicazione. `RememberMeAuthentication` si può dichiarare come parametro di un'action e il dispatcher la inietta come `Authentication`.

#### `Security/Interfaces` — `RememberMeInterface` e `RememberMeModelInterface`

- **`RememberMeInterface`** dichiara `getAuthenticableInterface()`, `getTokenHash()` e `getExpirationDate()`. A differenza delle altre interfacce delle entità di sicurezza dichiara i metodi, perché il collegamento all'entità autenticabile ha il nome scelto dall'applicazione.
- **`RememberMeModelInterface`** cerca il token per selettore (solo se l'entità autenticabile può ancora accedere), crea il token senza salvarlo e restituisce i token di un'entità. Il salvataggio e la cancellazione li fa il framework con il `DataMapper`.

#### `Core/HelperClasses/Cookie`

Nuova classe che scrive e cancella i cookie della risposta, da iniettare come `Session` per verificare il codice senza inviare intestazioni HTTP.

#### Costanti di configurazione

Nuove costanti `AUTHENTICATION_REMEMBER_ME_FIELD` (`'rememberMe'`), `REMEMBER_ME_COOKIE_NAME` (`'sismaRememberMe'`), `REMEMBER_ME_LIFETIME` (`2592000`), `REMEMBER_ME_SELECTOR_BYTES` (`12`), `REMEMBER_ME_VALIDATOR_BYTES` (`32`) e `REMEMBER_ME_HASH_ALGORITHM` (`'sha256'`). Le applicazioni che non le definiscono usano i valori del framework.

### 📖 Documentazione

- **`docs/security.md`**: nuova sezione sull'accesso persistente, con le garanzie e i limiti (secondo fattore, reverse proxy, richieste parallele), l'entità e il model del token e l'esempio di login, ripristino e logout; interfacce aggiornate.
- **`docs/configuration-reference.md`**: costante `AUTHENTICATION_REMEMBER_ME_FIELD` e sezione "Accesso Persistente".
- **`docs/api-reference.md`**: sezione `RememberMeAuthentication`.

### 🧪 Test

- **`Tests/Security/HttpClasses/RememberMeAuthenticationTest`**: emissione del token (solo l'hash nel database, cookie `Secure` in HTTPS, revoca del token già presente solo con il validatore corretto), ripristino con rotazione e scadenza invariata, ripristino annullato se il token usato non si cancella, cookie assente o malformato (separatore, caratteri, lunghezze), selettore sconosciuto, validatore sbagliato con revoca di tutti i token, token scaduto, `forget()` con validatore corretto e sbagliato, `forgetAll()`.
- **`Tests/Core/HelperClasses/DispatcherTest`**: iniezione di `RememberMeAuthentication` come parametro di un'action.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: classi, interfacce e costanti nuove; le applicazioni esistenti non cambiano comportamento.

---

## [12.18.2] - 2026-11-29 - Pagine del Sito di Autopromozione Più Larghe dello Schermo su Smartphone

Patch del sito di autopromozione che corregge le pagine che su smartphone, in particolare su iPhone, erano più larghe dello schermo e venivano tagliate sul bordo destro.

### 🐛 Bug Fix

#### `Sample/Views/commonParts/siteLayoutHeader.php` e `Sample/Views/home/index.php` — titolo e pulsanti del hero

Il titolo "SismaFramework" del hero della home aveva una dimensione fissa di `3rem`, troppo larga per lo schermo di un telefono. La dimensione si adatta ora alla larghezza dello schermo, fino a `3rem`, e i pulsanti del hero vanno a capo quando non c'è spazio.

#### `Sample/Controllers/DocsController::parseMarkdown()` — codice inline delimitato da più backtick

Il parser non riconosceva il codice inline delimitato da più backtick, usato per mostrare codice che contiene a sua volta dei backtick. Da quel punto l'abbinamento dei backtick si sfasava: nel changelog il testo fino alla fine del file veniva interpretato in modo errato, alcuni blocchi di codice non venivano ripristinati e testi come `<DEFAULT_PATH>` finivano nella pagina come tag HTML. Il parser riconosce ora le sequenze di backtick di qualsiasi lunghezza, su una sola riga, e il grassetto non si estende più su più righe.

#### Tabelle e parole lunghe nella documentazione e nel changelog

Le tabelle sono racchiuse in un contenitore che scorre orizzontalmente, e i percorsi e i nomi lunghi vanno a capo invece di allargare la pagina.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le modifiche riguardano solo il sito di autopromozione.

---

## [12.18.1] - 2026-11-25 - Incongruenze tra Documentazione e Codice

Patch della documentazione che corregge le incongruenze tra documentazione e codice emerse da una revisione completa della documentazione: esempi scritti con API, case di enumerazione e metodi inesistenti, firme non aggiornate e alcune guide da riscrivere sull'API reale. Comprende la correzione di `docs/upgrade.md` della 11.9.19.

### 📖 Documentazione

#### `docs/upgrade.md` — `ResponseType::Json` inesistente

L'esempio della conversione del costruttore di `Response` usava `ResponseType::Json`, che non esiste: i case di `ResponseType` sono i codici di stato HTTP. Sostituito con `ResponseType::httpOk`.

#### `docs/forms.md` e `docs/enumerations.md` — filtri dei form con case di `FilterType` inesistenti

Gli esempi dei filtri usavano case inesistenti (`FilterType::string`, `datetime`, `boolean`, `required`, `email`, `minLength`, …), parametri con chiavi inventate (`['minLength' => 3]`), un metodo `withValue()` e un metodo `configureFilters()` che `BaseForm` non ha; la sezione `FilterType` di `enumerations.md` descriveva un enum con valori stringa. La sezione elenca ora tutti i case reali con i loro parametri, e mostra `addFilterFieldMode()`, `applyFilter()` e `fromPhpType()`.

`docs/forms.md` è stato corretto anche nel resto del flusso:
- `isSubmitted()` richiede il campo `submitted`, che il form HTML d'esempio non inviava;
- `$errors->titleError` vale `true`/`false`, non il messaggio, e il messaggio personalizzato si imposta in `customFilter()` su `$this->formFilterError`, con i dati validati in `$this->entityData`;
- `resolveEntity()` non salva l'entità; il controller non usa più variabili non definite (`$post`) e passa a `generateView()` il codice di stato restituito da `getResponseType()`;
- le viste leggono le proprietà delle entità invece di getter inesistenti (`getTitle()`), e il messaggio standard viene dal file di localizzazione `.json`;
- `injectRequest()` legge la sessione con `Session::hasItem()`/`getItem()` invece di un `$this->session` inesistente, e imposta la chiave esterna con il nome della proprietà (`author`);
- la sezione su `Request` indica `cookie` (non `cookies`), `headers`, `data` e `input`.

#### Getter e setter inesistenti sulle entità

Gli esempi di `docs/getting-started.md`, `docs/data-fixtures.md`, `docs/views.md`, `docs/orm.md` e `docs/security.md` usavano getter e setter (`getTitle()`, `setUsername()`, `getId()`, `getAuthor()`, …) che le entità non hanno: le proprietà si leggono e si scrivono direttamente (`$post->title`).

#### `docs/getting-started.md`, `docs/data-fixtures.md` e `docs/controllers.md` — fixture e parametri delle action

- Le fixture creavano più entità in un ciclo, ma ogni fixture salva una sola entità: `addEntity()` sostituisce la precedente. `data-fixtures.md` indicava inoltre un metodo `load()` inesistente.
- `getEntityName()` del `PostModel` di `getting-started.md` era ancora `static`.
- Gli URL d'esempio usavano la chiave `id` per un parametro `Post $post`, mentre la chiave è il nome del parametro (`/post/show/post/1`); `controllers.md` dichiarava due parametri obbligatori come alternativi. Documentati anche `SismaDate` e `SismaTime` tra i tipi dei parametri.

#### `docs/enumerations.md` — esempi di `RequestType`, `ResponseType` e `AccessControlEntry`

Gli esempi usavano API inesistenti: `Request::getMethod()`, `Response::setStatusCode()`, `setContent()` e `setHeader()`, `jsonResponse()`, `MethodNotAllowedException`, un `PostVoter::vote()` che restituiva un `AccessControlEntry`, un `entityManager` e un `addError()` sui form. `AccessControlEntry` è descritto com'è usato: il tipo di accesso richiesto che il Voter legge in `$this->accessControlEntry`, con un risultato booleano.

#### `docs/security.md` — OAuth, Voter, Permission e interfacce di autenticazione

- `OAuthAuthentication` non viene iniettata nelle action, e `redirectToUrl()` non esiste: il controller d'esempio crea l'oggetto dalla `Request` e reindirizza al provider con l'header `Location`.
- `getVoter()` di `BasePermission` restituisce un'istanza di `BaseVoter`, non il nome della classe.
- L'esempio della Permission passava `getAuthenticableInterface()`, che è valorizzato solo nella richiesta di login: l'utente si recupera dalla sessione.
- La sezione "Interfacce di Autenticazione" attribuiva metodi (`getAuthIdentifier()`, `getAuthPassword()`, `isMfaEnabled()`, …) a interfacce che non ne dichiarano: descrive ora le interfacce delle entità, le proprietà lette da `Authentication` (`password`, `token`) e i metodi delle interfacce dei model e del wrapper.
- Gli esempi di login e di reset della password usano model e proprietà reali; il token di reset è salvato come hash.
- Il default di `BLOWFISH_HASH_WORKLOAD` è 12, non 10.

#### `docs/custom-types.md` — integrazione di `FormFilterError` con `BaseForm`

Gli esempi ridefinivano `getFilterErrors()` e il costruttore nei form, usavano un `DataMapper` fittizio con `$this->pdo` e attribuivano a `FormFilterErrorCollection` un controllo del tipo degli elementi che non esiste. Mostrano ora `customFilter()` con `$this->formFilterError`, gli errori dei form annidati e `StandardEntity` restituita da `select()`.

#### `docs/helper-classes.md` e `docs/api-reference.md` — `BufferManager`, `Router` e classi dell'ORM

- `BufferManager::getContents()` e `end()` non esistono: i metodi sono `start()`, `flush()`, `clear()` e `discardAll()`.
- L'indice di `api-reference.md` rimandava a una sezione `Router` inesistente, ora aggiunta.
- La sezione sulle classi dell'ORM di `api-reference.md` era inventata (`DataMapper::findBy()` e `query()`, `BaseModel::create()` e `update()`, `StandardEntity::toArray()`, namespace errati): riporta ora le firme reali di `DataMapper`, `BaseModel` e `StandardEntity`.
- Corretti anche `BaseFixture` (metodo `load()` inesistente), `BaseForm` (nessuna protezione CSRF, `resolveEntity()` non salva), `BaseController` (proprietà e costruttore), `BasePermission::getVoter()`, `Response` (nessuna proprietà pubblica) e l'esempio di `UrlGenerator`, che produceva `/user-profile-controller`.

#### `docs/testing.md` — riscrittura sull'API reale

La guida usava setter sulle entità, `Query::where()`, `BaseModel::find()` e `findAll()`, `handleRequest()` senza richiesta, voter con `vote()`, un database SQLite in memoria che l'ORM non supporta, un file `Tests/Config/config.php` con costanti inesistenti e le annotazioni `@dataProvider`, non più supportate da PHPUnit 13. È stata riscritta: stub di `Config` con `Config::setInstance()`, mock dell'adapter con `BaseAdapter::setDefault()`, SQL verificato con `AdapterMysql`, form testati valorizzando `Request::$input`, voter testati con `isAllowed()` e test di integrazione su un database MySQL configurato con le variabili `DATABASE_*`.

#### `docs/orm.md` — namespace errati

L'esempio delle query personalizzate importava `DependentModel` da `Orm\BaseClasses` e `SismaCollection` da `Orm\HelperClasses`: i namespace corretti sono `Orm\ExtendedClasses` e `Orm\CustomTypes`.

#### `docs/installation.md` e `docs/configuration-reference.md` — web server, credenziali e installazione manuale

- Il `.htaccess` proposto (`Public/index.php?url=$1`) non era quello del framework, che il comando di installazione copia già insieme a quello di `Public/`: la guida descrive ora i due file reali e aggiunge la configurazione per Nginx. L'installazione manuale copia anche il `.htaccess` della root.
- Le credenziali del database e `ENCRYPTION_PASSPHRASE` erano mostrate come costanti `const` da aggiungere, mentre `config.php` le dichiara con `define()` leggendo le variabili d'ambiente: aggiungerle accanto alle righe esistenti le dichiara due volte. Le guide spiegano ora come impostarle.
- `DATABASE_ADAPTER_TYPE` e `'mariadb'` non esistono: la costante è `DEFAULT_ADAPTER_TYPE`, e l'unico adapter è `mysql`, per MySQL e MariaDB. Rimosso anche l'esempio di configurazione per PostgreSQL, che non ha un adapter.
- L'installazione manuale non adattava il file di configurazione copiato come fa `sisma install`: `APPLICATION` restava `Sample`, `ROOT_PATH` puntava una cartella troppo in alto, cache e log restavano nel modulo del framework e `MODULE_FOLDERS` conteneva `SismaFramework`. Le modifiche da fare sono ora elencate.

#### Modulo `SismaFramework` in `MODULE_FOLDERS`

`docs/getting-started.md`, `docs/conventions.md` e `docs/configuration-reference.md` indicavano di registrare `'SismaFramework'` in `MODULE_FOLDERS`, "sempre primo", per accedere agli esempi. In un progetto `APPLICATION` vale `Application`, quindi il modulo non espone l'applicazione di esempio (`Sample/`), che è il sito del framework; le classi del framework sono caricate comunque, e l'installazione genera `MODULE_FOLDERS` vuoto. Corretto anche il commento di `APPLICATION`, che è la cartella dell'applicazione dentro ogni modulo, non il nome di un modulo.

#### Asset statici senza prefisso `/assets/`

`docs/static-assets.md`, `docs/conventions.md` e `docs/troubleshooting.md` indicavano URL come `/assets/css/style.css` per il file `Application/Assets/css/style.css`: il percorso dell'URL è relativo alla cartella `Assets`, quindi l'URL corretto è `/css/style.css`. Descritto anche l'ordine di ricerca del file (root del progetto, asset strutturali, cartella `Assets` dei moduli) e l'esclusione dei file PHP e delle cartelle bloccate.

#### Percorsi di `Logs/` e `Cache/`

`docs/deployment.md`, `docs/troubleshooting.md` e `docs/orm-additional-features.md` indicavano `SismaFramework/Application/Logs` e `SismaFramework/Application/Cache`, mentre in un progetto le cartelle sono `Logs/` e `Cache/` nella root.

#### `docs/upgrade.md` e `UPGRADING.md` — strategia 11.x → 12.0.0

La strategia applica quattro transformer, non due: aggiunti `ExceptionBaseClassTransformer` e `DeprecatedMethodUsageTransformer`, e corretto il namespace di `SelfReferencedModel`/`SelfDependentModel` (`Orm\ExtendedClasses`, non `Orm\BaseClasses`). `UPGRADING.md` elencava due breaking change della 12.0.0 su cinque: aggiunte la rimozione dei metodi legacy, di `LogException`/`NoLogException` e delle costanti di configurazione non utilizzate. Il backup ZIP viene salvato nella cartella che contiene il modulo, non al suo interno.

#### Altre correzioni

- **`docs/conventions.md`**: il controller di default non è `SampleController`, ma quello indicato da `DEFAULT_PATH`.
- **`docs/scaffolding.md`**: il flag dei campi nullable è il quarto argomento di `addFilterFieldMode()`, non il terzo, e le cartelle mancanti del modulo vengono create automaticamente, senza `--force`.
- **`docs/debug-bar.md`**: la sezione Database non mostra i tempi delle query, e il tempo di esecuzione è in millisecondi.
- **`docs/error-handling-and-logging.md`**: `LOG_VERBOSE_ACTIVE` aggiunge lo stack trace agli errori registrati, non i messaggi informativi, e `LOG_*_MAX_ROW` tronca il file alle righe più recenti invece di archiviarlo.
- **`docs/best-practices.md`** e **`docs/overview.md`**: i form non gestiscono la protezione CSRF, verificata da `Authentication::checkCsrfToken()`; i file di traduzione sono solo JSON.
- **`docs/orm-additional-features.md`**: l'Identity Map dipende da `ORM_CACHE` e riguarda `getEntityById()`, non un metodo `find(42)`.
- **`README.md`**: ripristinati i link alla documentazione e alla guida di installazione.
- **`CONTRIBUTING.md`**: `phpunit.xml` non definisce una suite `Core`; i test di un'area si eseguono indicandone la cartella.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la modifica riguarda solo la documentazione.

---

## [12.18.0] - 2026-11-24 - Subquery in IN, EXISTS e JOIN, Relazioni in `getEntityByIdWithRelations()` e Rollback delle Transazioni

Minor release che completa il supporto alle subquery nel query builder, allinea `getEntityByIdWithRelations()` a `getEntityCollectionWithRelations()` e aggiunge al `DataMapper` l'annullamento esplicito delle transazioni.

### ✨ Nuove Funzionalità

#### `Orm/HelperClasses/Query` — subquery in `IN`, `EXISTS`, confronti e JOIN

Finora una subquery poteva essere usata come colonna, come argomento delle aggregazioni, nell'ordinamento e come primo termine di una condizione (`appendSubqueryCondition()`, nella forma `(subquery) operatore valore`). Ora può essere usata anche:
- **come valore di `appendCondition()`**, che accetta una `Query` oltre a placeholder, stringhe e array: con `ComparisonOperator::in` e `notIn` genera `colonna IN (subquery)`, con gli altri operatori il confronto con una subquery scalare (`colonna > (SELECT AVG(…))`);
- **in una condizione `EXISTS`**, con il nuovo metodo `appendExistsCondition(Query $subquery)`; preceduto da `appendNot()` genera `NOT EXISTS`;
- **come tabella derivata in una JOIN**, con il nuovo metodo `appendJoinOnSubquery(JoinType $joinType, Query $subquery, string $tableAlias, string $onCondition)`. L'alias viene convertito in snake_case come quelli delle altre JOIN; le colonne della tabella derivata non corrispondono a un'entità e si leggono con `select()` dell'adapter.

I tre metodi chiudono automaticamente la subquery. I valori legati seguono l'ordine dei placeholder nel testo SQL: quelli di una subquery in JOIN precedono quelli del WHERE.

```php
$verifiedAuthors = new Query();
$verifiedAuthors->setTable(User::class)
    ->setColumn('id')
    ->setWhere()
    ->appendCondition('verified', ComparisonOperator::equal, Placeholder::placeholder);

$query = $this->initQuery();
$query->setWhere()
    ->appendCondition('author', ComparisonOperator::in, $verifiedAuthors, true);
// WHERE `post`.`author_id` IN (SELECT `id` FROM `user` WHERE `user`.`verified` = ?)
```

**File modificati**:
- **`Orm/HelperClasses/Query.php`**: `appendCondition()` accetta `Query` come valore; nuovi metodi `appendExistsCondition()` e `appendJoinOnSubquery()`; nuovo metodo privato `escapeConditionValue()`
- **`Orm/BaseClasses/BaseAdapter.php`**: nuovo metodo `opExists()`
- **`Orm/Enumerations/Keyword.php`**: nuovo caso `exists`

#### `Orm/BaseClasses/BaseModel::getEntityByIdWithRelations()` — relazioni annidate e collection

`getEntityByIdWithRelations()` accettava solo le chiavi esterne dirette dell'entità: una relazione annidata (`'author.country'`) o una collection (`'tagCollection'`) sollevavano un'`InvalidArgumentException`, e la sintassi ad array (`['author' => ['country']]`) un errore di conversione. Ora il metodo accetta le stesse relazioni di `getEntityCollectionWithRelations()`, con cui condivide la costruzione delle JOIN e il caricamento delle collection.

Se l'entità è già nella cache delle entità, viene restituita senza interrogare il database solo quando tutte le relazioni richieste sono chiavi esterne dirette già caricate. In precedenza il controllo usava `isset()` sulle relazioni, che le caricava in modo lazy con una query per ognuna.

Una relazione annidata all'interno di una collection (`'articleCollection.category'`), non supportata, solleva ora un'`InvalidArgumentException` con un messaggio esplicito, sia in `getEntityByIdWithRelations()` sia in `getEntityCollectionWithRelations()`.

**File modificati**:
- **`Orm/BaseClasses/BaseModel.php`**: nuovi metodi privati `appendRelationJoins()` e `areRelationsLoaded()`; `getEntityByIdWithRelations()`, `fetchEntityByIdWithRelations()` e `getEntityCollectionWithRelations()` li usano

#### `Orm/HelperClasses/DataMapper::rollbackTransaction()` — annullamento esplicito delle transazioni

Una transazione aperta con `startTransaction()` veniva annullata solo quando un salvataggio falliva. Se si verificava un'altra eccezione, non c'era modo di annullarla: restava aperta fino alla chiusura della connessione. Il nuovo metodo `rollbackTransaction()` la annulla; senza una transazione aperta non fa nulla.

```php
$dataMapper->startTransaction();
try {
    $dataMapper->save($post);
    $dataMapper->save($transferLog);
    $dataMapper->commitTransaction();
} catch (\Throwable $exception) {
    $dataMapper->rollbackTransaction();
    throw $exception;
}
```

Il rollback, sia esplicito sia dovuto a un salvataggio fallito, svuota ora anche l'elenco delle entità già processate, come avviene al commit: un'entità salvata nella transazione annullata può essere salvata di nuovo nella stessa richiesta.

**File modificati**:
- **`Orm/HelperClasses/DataMapper.php`**: nuovo metodo `rollbackTransaction()`
- **`Orm/HelperClasses/DataMapper/TransactionManager.php`**: `rollback()` svuota `ProcessedEntitiesCollection`

### 📖 Documentazione

#### `docs/orm.md` — aggregazioni e subquery

Le sezioni sulle funzioni di aggregazione e sulle subquery sono state riscritte:
- i risultati delle aggregazioni si leggono con `select()` dell'adapter, perché `DataMapper::find()` restituisce entità senza proprietà per i valori calcolati;
- le espressioni SQL nelle colonne si aggiungono con `appendColumn()`, perché `setColumns()` ne fa l'escape come nomi di colonna;
- le subquery sono descritte con le regole generali (chiusura, subquery correlate, alias per la stessa tabella, ordine dei valori legati) e con esempi per ogni uso: colonna, confronto, `IN`, `EXISTS`, `appendSubqueryCondition()` e JOIN.

Gli esempi precedenti usavano `setColumns()` con espressioni SQL, `ComparisonOperator::greaterThan` e `ComparisonOperator::exists`, che non esistono, e leggevano i risultati delle aggregazioni dalle entità.

#### `docs/join-eager-loading.md` e `docs/advanced-orm.md`

- **`docs/join-eager-loading.md`**: `getEntityByIdWithRelations()` con relazioni annidate e collection; limitazioni aggiornate; rimandi alle JOIN su subquery.
- **`docs/advanced-orm.md`**: transazioni con `rollbackTransaction()` e stato delle entità dopo l'annullamento; aggiornati i casi in cui serve SQL diretto.

### 🧪 Test

#### `Tests/Orm/JoinEagerLoadingTest` — `getEntityByIdWithRelations()`

Nuovi test per le relazioni annidate, il caricamento di una collection, l'eccezione sulle relazioni annidate all'interno di una collection, e l'uso dell'entità in cache con le relazioni già caricate o da caricare.

#### `Tests/Orm/Adapters/AdapterMysqlTest` — subquery

Nuovi test con l'adapter reale per `IN (subquery)`, il confronto con una subquery scalare, `NOT EXISTS` e la JOIN su subquery.

#### `Tests/Orm/HelperClasses/DataMapperTest` — rollback

Nuovi test per `rollbackTransaction()`, con lo svuotamento delle entità processate, e per la chiamata senza transazione aperta.

### ✅ Backward Compatibility

- **Nessun Breaking Change per chi usa il framework**: i nuovi metodi si aggiungono a quelli esistenti, e le chiamate esistenti producono lo stesso SQL.
- **`Query::appendCondition()`**: il parametro `$value` accetta anche `Query`. Una sottoclasse di `Query` che ridefinisce il metodo deve allargare allo stesso modo il tipo del parametro.
- **`getEntityByIdWithRelations()` su un'entità in cache**: con relazioni non ancora caricate, il metodo esegue ora la query con le JOIN invece di caricare le relazioni in modo lazy.

---

## [12.17.2] - 2026-11-23 - Query con JOIN, Eager Loading, `GROUP BY` e Documentazione delle JOIN

Patch che corregge i difetti delle query con JOIN e dell'eager loading emersi verificando l'ORM su un database MariaDB reale:
- le condizioni WHERE usavano colonne non qualificate, che MySQL rifiuta come ambigue quando la colonna esiste in più tabelle della query;
- gli alias delle JOIN non seguivano la convenzione snake_case, per cui una condizione su una colonna di una relazione con nome composto (`parentCategory.name`) non trovava la tabella;
- con l'adapter MySQL l'eager loading eseguiva la JOIN ma ne scartava i dati, e le entità collegate venivano caricate in modo lazy con una query aggiuntiva per riga;
- l'eager loading delle collection falliva sempre con un'`EntityException`;
- le relazioni annidate con un segmento in comune (`['author' => ['country']]`) ripetevano la stessa JOIN, e MySQL rifiutava la query;
- la CROSS JOIN generava una clausola `ON` vuota;
- `setGroupBy()` generava la parola chiave `GROUP_BY`, che non è SQL valido.

La documentazione delle JOIN è stata riscritta sull'API reale.

### 🐛 Bug Fix

#### `Orm/HelperClasses/Query` — colonne ambigue nelle condizioni WHERE con JOIN

Le colonne delle condizioni WHERE non erano qualificate con la tabella. In una query con JOIN, una condizione su una colonna presente in più tabelle (`id`, ma anche `name`, `text`, ecc.) veniva rifiutata da MySQL con l'errore 1052 `Column '…' in WHERE is ambiguous`. `BaseModel::getEntityByIdWithRelations()` falliva quindi sempre, perché filtra per `id` dopo aver aggiunto le JOIN:

```sql
SELECT … FROM `article` LEFT JOIN `user` AS `author` ON … WHERE `id` = ?
```

Ora le colonne delle condizioni WHERE vengono qualificate con la tabella della query, o con il suo alias quando è presente:

```sql
SELECT … FROM `article` LEFT JOIN `user` AS `author` ON … WHERE `article`.`id` = ?
```

La qualificazione riguarda `appendCondition()`, `appendConditionOnEncryptedColumn()`, `appendFulltextCondition()`, `appendJsonCondition()`, `appendJsonContainsCondition()`, `appendJsonPathExistsCondition()` e `appendJsonNullCondition()`. Inoltre:
- vale per tutte le query con una tabella impostata tramite `setTable()`, con o senza JOIN, comprese quelle di `UPDATE` e `DELETE` generate da `DataMapper`;
- non si applica alle colonne già qualificate (`appendCondition('author.country', …)`), che restano invariate;
- non si applica alle condizioni HAVING, dove le colonne sono di norma alias della `SELECT`;
- nelle subquery usa la tabella della subquery, cioè la stessa che MySQL sceglie per le colonne non qualificate: le subquery correlate continuano a funzionare.

`Query` passa all'adapter il nome della colonna già qualificato (`article.id`) e lascia all'adapter l'escape, come già avveniva per le colonne qualificate dall'utente: le firme dei metodi di `BaseAdapter` non cambiano.

#### `Orm/HelperClasses/Query::appendJoin()`, `Orm/BaseClasses/BaseAdapter` e `Orm/BaseClasses/BaseModel` — alias delle JOIN in snake_case

L'alias della tabella principale passava da `escapeTable()` e veniva quindi convertito in snake_case (`parentEvent` → `parent_event`), mentre quello delle JOIN passava da `escapeIdentifier()` e restava invariato (`parentCategory`). Una condizione su una colonna di una relazione con nome composto, come `appendCondition('parentCategory.name', …)`, veniva convertita in `` `parent_category`.`name` `` e MySQL rispondeva con l'errore 1054 `Unknown column`, perché la tabella joinata si chiamava `parentCategory`. Ora anche gli alias delle JOIN vengono convertiti in snake_case, in `appendJoin()`, in `BaseAdapter::buildJoinOnForeignKey()`, in `BaseAdapter::buildJoinedColumns()` e nelle condizioni `ON` delle JOIN annidate di `BaseModel::appendNestedRelationJoin()`:

```sql
LEFT JOIN `category` AS `parent_category` ON `category`.`parent_category_id` = `parent_category`.id
```

Il prefisso delle colonne della tabella joinata nel risultato (`parentCategory__name`) non cambia, perché serve all'idratazione.

#### `Orm/BaseClasses/BaseResultSet` — entità collegate tramite JOIN mai idratate con l'adapter MySQL

L'adapter MySQL salva l'alias delle JOIN nei metadati con i backtick (`` `author` ``), mentre le colonne della tabella collegata arrivano nel risultato con il prefisso senza backtick (`author__name`). `getEntityClassForAlias()` confrontava i due valori, non trovava corrispondenze e saltava l'entità collegata. Ogni relazione richiesta all'eager loading (`getEntityByIdWithRelations()`, `getEntityCollectionWithRelations()`) veniva poi caricata in modo lazy. I risultati erano corretti, ma ogni relazione costava una query in più per riga. Ora i metadati delle JOIN contengono anche la chiave `aliasPath`, con il nome della relazione così com'è, e `getEntityClassForAlias()` usa quella.

#### `Orm/Enumerations/Keyword::groupBy` — `GROUP_BY` al posto di `GROUP BY`

La parola chiave restituita per l'adapter MySQL era `GROUP_BY`, per cui qualunque query con `setGroupBy()` veniva rifiutata dal database. Ora è `GROUP BY`.

#### `Orm/BaseClasses/BaseModel::loadCollectionForEntities()` — eager loading delle collection sempre in errore

`getEntityCollectionWithRelations()` con una collection (`['articleCollection']`, `['sonCollection']`) passava da `loadCollectionForEntities()`, che chiama `getForeignKeyName()` sulle entità. Il metodo era `protected` in `ReferencedEntity` e `SelfReferencedEntity`: la chiamata finiva nel `__call()` dell'entità, che sollevava `EntityException: getForeignKeyName`. Ora `getForeignKeyName()` è pubblico, come `getCollectionDataInformation()`.

Per raggruppare i figli per entità padre, inoltre, `loadCollectionForEntities()` leggeva la proprietà della chiave esterna di ogni figlio, caricando in modo lazy l'entità padre. Ora legge l'id con `getForeignKeyIndexes()`, senza query aggiuntive.

#### `Orm/BaseClasses/BaseModel::appendNestedRelationJoin()` — JOIN ripetute per i segmenti condivisi

Con le relazioni annidate in forma di array (`['author' => ['country']]`) o con più percorsi che iniziano dalla stessa relazione (`['author.country', 'author.publisher']`), la JOIN del segmento comune veniva aggiunta una volta per percorso, con lo stesso alias. MySQL rifiutava la query con l'errore 1066 `Not unique table/alias`. Ora la JOIN di un segmento già presente nella query non viene ripetuta. La sola notazione puntata con un unico percorso (`['author.country']`) funzionava già.

#### `Orm/BaseClasses/BaseAdapter::buildJoinClause()` — CROSS JOIN con clausola `ON` vuota

La clausola `ON` veniva aggiunta a ogni JOIN, anche senza condizione: una CROSS JOIN diventava `` CROSS JOIN `color` AS `color` ON `` e la query non era valida. Ora `ON` viene omessa quando la condizione è vuota.

**File modificati**:
- **`Orm/HelperClasses/Query.php`**: nuova proprietà `$tableReferenceName` e nuovi metodi privati `qualifyColumn()` e `qualifyColumnForCurrentCondition()`, usati dai metodi delle condizioni; alias di `appendJoin()` convertito con `escapeTable()` e chiave `aliasPath` nei metadati
- **`Orm/BaseClasses/BaseAdapter.php`**: alias convertito con `escapeTable()` in `buildJoinOnForeignKey()` e `buildJoinedColumns()`; chiave `aliasPath` nei metadati di `buildJoinOnForeignKey()`; clausola `ON` omessa in `buildJoinClause()` per le JOIN senza condizione
- **`Orm/BaseClasses/BaseModel.php`**: alias convertiti con `escapeTable()` nelle condizioni `ON` di `appendNestedRelationJoin()`; nuovi metodi privati `isRelationJoined()` e `appendRelationSegmentJoin()`; raggruppamento dei figli in `loadCollectionForEntities()` tramite `getForeignKeyIndexes()`
- **`Orm/BaseClasses/BaseResultSet.php`**: `getEntityClassForAlias()` confronta l'alias con `aliasPath`, e con `alias` per i metadati che non hanno questa chiave
- **`Orm/ExtendedClasses/ReferencedEntity.php`** e **`Orm/ExtendedClasses/SelfReferencedEntity.php`**: `getForeignKeyName()` da `protected` a `public`
- **`Orm/Enumerations/Keyword.php`**: `GROUP BY` per `Keyword::groupBy`

### 📖 Documentazione

#### `docs/join-eager-loading.md` — riscrittura sull'API reale

Gli esempi delle query personalizzate usavano API inesistenti (`Operator::eq`, `getEntityCollection(customQuery: …)`, `setHaving()` con una condizione, `Query::build()`, `new DataMapper(Article::class)`, `DataMapper::getAdapter()`, `DataMapper::getEntityCollection()`), condizioni senza `setWhere()` e senza `appendAnd()`, e valori letterali, che l'adapter inserisce nell'SQL senza apici. Il documento è stato riscritto:
- gli esempi delle query personalizzate sono metodi del model, con `initQuery()`, `setWhere()`, placeholder e valori legati in `DataMapper::find()`;
- nuove sezioni sulle regole generali delle query personalizzate, sulla convenzione snake_case degli alias e sulla qualificazione delle colonne;
- le JOIN scritte a mano aggiungono anche le colonne con `buildJoinedColumns()`, senza le quali l'entità collegata non viene idratata;
- le aggregazioni e la CROSS JOIN usano `select()` dell'adapter, e l'esempio con la JOIN su subquery, non supportata, è sostituito da una subquery correlata;
- gli esempi di `getEntityByIdWithRelations()` usano solo chiavi esterne dirette;
- gli esempi SQL usano i nomi di tabella previsti dalle convenzioni e gli alias in snake_case;
- le limitazioni attuali sono elencate per intero.

#### `docs/advanced-orm.md` — riscrittura sull'API reale

Gli esempi costruivano le query da servizi esterni con `$this->postModel->initQuery()`, che è `protected`, e usavano API inesistenti: `ComparisonOperator::greaterThan`, `lessThanOrEqual` e `greaterThanOrEqual`, `DataType::typeArrayInteger` e `typeDateTime`, `find('Post', …)` con il nome breve dell'entità, getter e setter sulle entità (`getAuthorId()`, `setTitle()`), `beginTransaction()`, `commit()` e `rollback()` sul `DataMapper`, `DataMapper::getAdapter()`, `fetchAll()`, `getEntityCollectionByIds()`. La sezione sulle JOIN affermava che il query builder non le supporta. Il documento è stato riscritto:
- le query personalizzate sono metodi del model, con le regole su `setWhere()`, operatori logici, placeholder e nomi delle proprietà;
- `IN` usa un placeholder per ogni valore, legato singolarmente;
- i metodi magici dei model sono descritti com'è il loro comportamento: sono definiti in `BaseModel`, valgono per qualunque proprietà e accettano `null` solo per le proprietà nullable;
- `add{NomeEntità}()` delle `ReferencedEntity` è indicato come disponibile solo per la forma abbreviata della collezione;
- il problema N+1 rimanda all'eager loading con JOIN;
- le transazioni usano `startTransaction()` e `commitTransaction()`, con il rollback automatico dei salvataggi falliti e l'assenza di un metodo di rollback esplicito;
- le aggregazioni e il reporting usano `select()` dell'adapter, che restituisce `StandardEntity`.

La sezione sulle colonne JSON non cambia.

#### `docs/performance.md` — riscrittura sull'API reale

La guida usava le stesse API inesistenti di `advanced-orm.md` e altre ancora (`findRaw()`, `executeBatch()`, `Cache::getHitCount()`, `getMissCount()` e `getAllCachedEntities()`, un file `config/database.php` con chiavi non previste dal framework), proponeva un monitor delle query e un middleware che il framework non ha, e sosteneva che il framework non supporta le JOIN. Il ciclo di paginazione d'esempio leggeva la collezione dopo averla distrutta. Il documento è stato riscritto:
- il problema N+1 si risolve con l'eager loading con JOIN;
- la cache delle entità è descritta com'è il suo comportamento: per `getEntityById()` evita la query, per le altre query sostituisce le entità con l'istanza in memoria, e `Cache::clearEntityCache()` la svuota;
- le elaborazioni di grandi quantità di dati procedono a pagine, svuotando la cache delle entità a ogni pagina;
- la cache applicativa salva valori semplici e non entità;
- il monitoraggio usa la barra di debug, e la configurazione le costanti `DEVELOPMENT_ENVIRONMENT`, `ORM_CACHE` e `DATABASE_*`.

La sezione sulla cache dei metadati di reflection non cambia.

#### `docs/orm.md`, `docs/getting-started.md` e `docs/enumerations.md` — esempi dei model e degli enum dell'ORM

- **`docs/orm.md`** e **`docs/getting-started.md`**: `getEntityName()` dei model era dichiarato `static`, mentre in `BaseModel` è un metodo d'istanza; l'esempio di `appendSearchCondition()` di `orm.md` usava un metodo `where()` inesistente.
- **`docs/enumerations.md`**: `ComparisonOperator` e `LogicalOperator` erano descritti come enumerazioni con valori stringa e con casi inesistenti (`greaterThan`, `greaterThanOrEqual`, …), e gli esempi usavano un query builder immaginario. Le sezioni di `DataType`, `ComparisonOperator` e `LogicalOperator` mostrano ora l'uso reale con `Query` e la corrispondenza tra valori e `DataType`.

### 🧪 Test

#### `Tests/Orm/HelperClasses/QueryTest` — qualificazione delle condizioni WHERE

`testSelectWhere` e i test sulle condizioni fulltext verificano ora le colonne qualificate con la tabella. Nuovi test per le condizioni con alias della tabella, con colonna già qualificata, senza tabella impostata e nella clausola HAVING, che resta non qualificata.

#### `Tests/Orm/Adapters/AdapterMysqlTest` — SQL generato per le JOIN e le condizioni

Nuovi test con l'adapter reale per `buildJoinOnForeignKey()` e `buildJoinedColumns()`, per una query con JOIN e condizioni sulla tabella principale e su quella joinata, per una CROSS JOIN e per una query con alias in cui le condizioni cifrate, fulltext e JSON vengono qualificate nel WHERE e non nell'HAVING. `testParseSelect` verifica `GROUP BY`.

#### `Tests/Orm/ResultSets/ResultSetMysqlTest` — idratazione di un'entità collegata tramite JOIN

Nuovo test che idrata un'entità con JOIN su foreign key usando i metadati generati da `AdapterMysql`, con l'alias tra backtick.

#### `Tests/Orm/JoinEagerLoadingTest` — eager loading e metadati di `appendJoin()`

Nuovi test per l'eager loading di `sonCollection`, con i figli assegnati alle entità padre corrette, e per le relazioni annidate in forma di array, con una sola JOIN per il segmento comune. Verificati l'alias convertito con `escapeTable()` e la chiave `aliasPath` nei metadati di `appendJoin()`.

### ✅ Backward Compatibility

- **Nessun Breaking Change nell'API pubblica**: le firme dei metodi non cambiano; `getForeignKeyName()` di `ReferencedEntity` e `SelfReferencedEntity` passa da `protected` a `public`, e le eventuali sottoclassi che lo ridefiniscono devono dichiararlo `public`.
- **Cambiamento dell'SQL generato**: nelle condizioni WHERE le colonne sono ora qualificate con la tabella (`` `website_id` = ? `` diventa `` `event`.`website_id` = ? ``), e gli alias delle JOIN sono in snake_case. Il significato delle query non cambia.
- **Condizioni `ON` scritte a mano**: con `appendJoin()` l'alias viene ora convertito in snake_case, per cui una condizione `ON` che lo indica in camelCase (`authorCountry.id`) va riscritta in snake_case (`author_country.id`). Gli alias già in snake_case o di una sola parola non cambiano.
- **Subquery correlate**: una subquery che, con una condizione su una colonna non qualificata, intendeva riferirsi a una colonna della query esterna assente nella propria tabella deve ora qualificare quella colonna esplicitamente.
- **Metadati delle JOIN**: `Query::getJoins()` restituisce anche la chiave `aliasPath`.

---

## [12.17.1] - 2026-11-23 - Query con Alias della Tabella Principale

Patch che corregge le query costruite con un alias sulla tabella principale (`setTable('event', 'parentEvent')`). Le colonne selezionate di default e le JOIN su foreign key erano qualificate con il nome della tabella invece che con l'alias, e MySQL rifiutava la query con l'errore 1051 `Unknown table`.

### 🐛 Bug Fix

#### `Orm/HelperClasses/Query` — colonne di default qualificate con il nome della tabella invece che con l'alias

Dalla 10.1.0, con l'introduzione delle JOIN, le colonne di default di una `SELECT` vengono qualificate con la tabella (`tabella.*`) anziché essere un semplice `*`. `Query` usava però sempre il nome della tabella, anche quando `setTable()` riceveva un alias. Una volta assegnato l'alias, MySQL non riconosce più il nome della tabella in quella query:

```sql
SELECT `event`.* FROM `event` as `parent_event` WHERE ...
```

e risponde con `Unknown table 'event'`. Il difetto riguardava sia la `SELECT` senza colonne esplicite, sia i metodi che aggiungono una colonna a quelle di default: `appendColumn()` e, con `$append = true`, `setAVG()`, `setMax()`, `setMin()`, `setSum()`, `setFulltextIndexColumn()`, `setJsonExtractColumn()` e `setSubqueryColumn()`. Ora le colonne vengono qualificate con l'alias:

```sql
SELECT `parent_event`.* FROM `event` as `parent_event` WHERE ...
```

#### `Orm/HelperClasses/Query::appendJoinOnForeignKey()` — condizione `ON` non valida con l'alias

La tabella principale veniva passata a `BaseAdapter::buildJoinOnForeignKey()` comprensiva della dichiarazione dell'alias, e la condizione risultante (`` `event` as `parent_event`.`x_id` = ... ``) non era SQL valido. Ora viene passato l'alias, e la condizione diventa `` `parent_event`.`x_id` = ... ``. La correzione vale anche per le JOIN generate dall'eager loading dei model (`appendRelationJoin()`, `appendSelfReferencedJoin()`, relazioni annidate) quando la query ha un alias.

**File modificati**:
- **`Orm/HelperClasses/Query.php`**: la proprietà `$tableName` è sostituita da `$tableReference`, che contiene l'alias quando è presente e altrimenti il nome della tabella; la usano `initializeColumn()`, `build()` e `appendJoinOnForeignKey()`

### 🧪 Test

#### `Tests/Orm/HelperClasses/QueryTest` — query con alias della tabella

`testSetTableWithAlias` verifica ora che le colonne di default siano qualificate con l'alias. Nuovi test per `appendColumn()` e `appendJoinOnForeignKey()` su una query con alias.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: senza alias le query generate non cambiano.
- **Proprietà rinominata**: la proprietà protetta `Query::$tableName` diventa `$tableReference`. Riguarda solo eventuali sottoclassi di `Query` che la leggono direttamente.

---

## [12.17.0] - 2026-11-22 - Localizator come API Pubblica, Trait `LocalizableEnumeration` e Label dei Template

Minor release che rende coerente il modo in cui viste, template ed enumerazioni scelgono la lingua. `Templater` e `RenderService` ricevevano già un `Localizator` e lasciavano a quest'ultimo la scelta della lingua (lingua passata, lingua della richiesta impostata con `Localizator::setLanguage()`, lingua di configurazione), mentre i trait delle enumerazioni ricevevano un `Language` obbligatorio e costruivano al proprio interno un `Localizator` con quella lingua, scavalcando la lingua della richiesta. Ora anche i trait delle enumerazioni ricevono un `Localizator`, facoltativo; il `Language` resta accettato ma è deprecato.

`Localizator` non è più `@internal`: compariva già nelle firme pubbliche di `Templater::generateTemplate()`, `RenderService::generateView()` e `RenderService::generateData()`, e `setLanguage()`/`unsetLanguage()` esistono solo per essere chiamati dalle applicazioni. Restano `@internal` i metodi con cui i componenti del framework leggono le label, per i quali sono ora disponibili punti d'accesso pubblici: il nuovo trait `LocalizableEnumeration` per le enumerazioni e il nuovo metodo `Templater::getTemplateLabel()` per i template.

### ✨ Nuove Funzionalità

#### `Core/Traits/LocalizableEnumeration` — label e attributi localizzati delle enumerazioni

Nuovo trait per le enumerazioni i cui case hanno label nel file di localizzazione, anche se non vanno offerti come scelte di una select (ad esempio i messaggi d'errore). Fornisce:

- **`getFriendlyLabel(string|array $path = [], Localizator $localizator = new Localizator()): string`**: la label del case o dell'elemento che si trova nel punto indicato dal percorso;
- **`getLocalizedAttribute(string|array $path, Localizator $localizator = new Localizator()): string|array|null`**: il valore grezzo che si trova nel punto indicato dal percorso.

Il percorso è una stringa per un solo livello o un array di chiavi per più livelli, e permette di leggere valori composti e annidati, ad esempio declinati per genere: `getFriendlyLabel('female')`, `getLocalizedAttribute(['male', 'initial'])`. Il framework non conosce la semantica dei livelli, che resta a carico dell'applicazione.

La label segue una regola ora esplicita: ogni elemento della localizzazione di un case ha la sua rappresentazione testuale sotto la chiave riservata `label`, e una stringa è la forma abbreviata di `{"label": "…"}`.

`getFriendlyLabel()` è stato spostato in questo trait da `SelectableEnumeration`, che ora lo usa: un enum selezionabile dispone quindi anche di `getLocalizedAttribute()`.

#### `Core/Traits/SelectableEnumeration::getChoiceFromEnumerations()` — percorso e `Localizator`

La firma diventa `getChoiceFromEnumerations(string|array $path = [], Localizator $localizator = new Localizator()): array`. Con un percorso, la label di ogni case viene letta in quel punto, così ad esempio si possono costruire le scelte con le label femminili. Lo stesso `Localizator` viene usato per tutti i case.

#### `Core/HelperClasses/Templater::getTemplateLabel()` — lettura di una singola label di un template

Nuovo metodo `getTemplateLabel(string $template, string $label, Localizator $localizator = new Localizator()): string` che restituisce una label di un template senza generarlo, ad esempio l'oggetto di un'email da usare nell'intestazione del messaggio. La label viene cercata con le stesse regole di `generateTemplate()`, comprese le label `common` dei livelli superiori. Se la label non esiste viene sollevata una `LocalizatorException`. Sostituisce la lettura diretta di `Localizator::getTemplateLocaleArray()`, che diventa `@internal`.

#### `Core/Traits/ReferencedSelectableEnumeration` e `Core/Traits/MultipleSelfReferencedEnumeration` — `Localizator` al posto di `Language`

I metodi dinamici `{metodo}ChoiceBy()` di `ReferencedSelectableEnumeration` ricevono come primo argomento un `Localizator`. `getChoiceByMultipleParent()` di `MultipleSelfReferencedEnumeration` riceve un `Localizator` facoltativo e, senza argomenti, usa la lingua della richiesta.

### 🐛 Bug Fix

#### `Core/HelperClasses/Localizator::getEnumerationLocaleAttribute()` — `TypeError` sui valori `null`

Il metodo era tipizzato `string|array`, quindi un attributo valorizzato esplicitamente a `null` nel file di localizzazione (ad esempio una sigla che per alcuni case non esiste) produceva un `TypeError`. Il tipo di ritorno è ora `string|array|null`.

#### `Core/HelperClasses/Localizator` — chiavi mancanti e label assenti

Un'enumerazione, un case o un attributo assenti dal file di localizzazione producevano un warning "undefined array key" seguito, a seconda del metodo, da un `TypeError` o da un valore `null` restituito silenziosamente. Allo stesso modo, `getEnumerationLocaleLabel()` su un valore composto senza la chiave `label` produceva un warning. In tutti questi casi viene ora sollevata una `LocalizatorException` che indica l'enumerazione, il case e il percorso.

### ⚠️ Deprecazioni

- **`Language` come argomento dei trait delle enumerazioni**: deprecato dalla versione 12.17.0, sarà rimosso nella versione 13.0.0. `getFriendlyLabel()` e `getChoiceFromEnumerations()` accettano ancora un `Language` come primo argomento, e i metodi di `ReferencedSelectableEnumeration` e `MultipleSelfReferencedEnumeration` lo accettano al posto del `Localizator`. Per migrare si imposta la lingua della richiesta con `Localizator::setLanguage()` e si omette l'argomento, oppure si passa un `Localizator`: `getFriendlyLabel($language)` diventa `getFriendlyLabel([], new Localizator($language))`. Come per le deprecazioni precedenti, la deprecazione è solo documentale.

### 📖 Documentazione

- **`docs/internationalization.md`**: nuove sezioni "Localizzazione delle Enumerazioni" (struttura dei valori, regola della label, attributi) e "Scelta della Lingua" (ordine di scelta, lingua della richiesta, lingua della singola chiamata); `Templater::getTemplateLabel()` in "Utilizzo nei Template"
- **`docs/traits.md`**: nuova sezione `LocalizableEnumeration`; firme ed esempi di `SelectableEnumeration`, `ReferencedSelectableEnumeration` e `MultipleSelfReferencedEnumeration` aggiornati, con le note di deprecazione; esempio del file di localizzazione corretto in JSON, nel percorso `Application/Locales/` e con i nomi delle enumerazioni con l'iniziale minuscola, come li legge `Localizator`; rimossi i riferimenti a un caching interno dei trait che non esiste
- **`docs/enumerations.md`**: esempi di `Language` aggiornati alla lingua della richiesta e al `Localizator`
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc`. Nuove pagine per `Localizator`, che non essendo più `@internal` compare ora nella documentazione generata (senza i metodi `@internal`), e per `LocalizableEnumeration`; aggiornate le pagine di `Templater`, `RenderService` e dei trait delle enumerazioni. La rigenerazione ha aggiornato anche 32 pagine rimaste indietro rispetto a modifiche di release precedenti (es. `BaseResultSet` per la 12.16.1)

**File modificati**:
- **`Core/HelperClasses/Localizator.php`**: rimosso `@internal` dalla classe e aggiunto ai metodi `getPageLocaleArray()`, `getTemplateLocaleArray()`, `getEnumerationLocaleLabel()`, `getComposedEnumerationLocale()` e `getEnumerationLocaleAttribute()`; i tre metodi sulle enumerazioni ricevono un percorso variadico; il metodo privato `getEnumerationLocaleField()` scende lungo il percorso e solleva `LocalizatorException` per le chiavi mancanti; nuovo metodo privato `getEnumerationLocaleReference()` per i messaggi d'errore
- **`Core/HelperClasses/Templater.php`**: nuovo metodo `getTemplateLabel()`
- **`Core/Traits/LocalizableEnumeration.php`** *(nuovo)*: `getFriendlyLabel()`, `getLocalizedAttribute()` e il metodo privato `resolveLocalizator()`
- **`Core/Traits/SelectableEnumeration.php`**: usa `LocalizableEnumeration`; nuova firma di `getChoiceFromEnumerations()`
- **`Core/Traits/ReferencedSelectableEnumeration.php`**, **`Core/Traits/MultipleSelfReferencedEnumeration.php`**: `Localizator` al posto di `Language`

### 🧪 Test

- **`Tests/Core/Traits/LocalizableEnumerationTest.php`** *(nuovo)*: lingua della richiesta, `Localizator` esplicito, `Language` deprecato, label di valori semplici e composti, percorsi verso stringhe e verso valori composti, attributi annidati e nulli, eccezioni per label assenti e chiavi mancanti
- **`Tests/Core/Traits/SelectableEnumerationTest.php`**: scelte con la lingua della richiesta e con un percorso
- **`Tests/Core/HelperClasses/LocalizatorTest.php`**: percorsi, valori nulli ed eccezioni dei metodi sulle enumerazioni
- **`Tests/Core/HelperClasses/TemplaterTest.php`**: `getTemplateLabel()`, label `common` ereditate e label mancante
- **`TestsApplication/Enumerations/SampleRank.php`** *(nuovo)* e **`TestsApplication/Locales/it_IT.json`**: enumerazione di test con valori composti, annidati, declinati e nulli

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le firme di `getFriendlyLabel()`, `getChoiceFromEnumerations()`, dei metodi `{metodo}ChoiceBy()` e di `getChoiceByMultipleParent()` accettano ancora un `Language` nella stessa posizione, con lo stesso comportamento. I metodi di `Localizator` diventati `@internal` non cambiano comportamento, a parte quanto descritto nei Bug Fix, e la classe era già interamente `@internal`.
- **Cambiamento di comportamento osservabile**: chiavi mancanti e label assenti nella localizzazione delle enumerazioni sollevano ora una `LocalizatorException` invece di un warning, seguito da un `TypeError` o da un valore `null`.
- **Cambiamento di comportamento osservabile**: un enum che usa `SelectableEnumeration` dispone ora anche del metodo `getLocalizedAttribute()`. Un enum che dichiara già un metodo con questo nome mantiene il proprio, perché i metodi della classe prevalgono su quelli dei trait.

---

## [12.16.1] - 2026-11-20 - Lettura delle Proprietà Scalari che Terminano in `Id`

Patch che fa caricare dall'ORM le proprietà scalari il cui nome termina in `Id`, come gli identificativi provenienti da API esterne. In lettura ogni colonna con suffisso `_id` veniva trattata come chiave esterna, anche quando la proprietà corrispondente non era un'entità.

### 🐛 Bug Fix

#### `Orm/BaseClasses/BaseResultSet::convertToBaseEntity()` — proprietà scalari con suffisso `Id` mai caricate

In scrittura il suffisso `_id` viene aggiunto alla colonna solo se la proprietà è di tipo entità (`DataMapper`, `BaseAdapter`). Una proprietà `protected int $externalEventId;` viene quindi salvata correttamente nella colonna `external_event_id`. In lettura, invece, il nome della proprietà veniva ricavato dalla colonna con `NotationManager::convertColumnNameToPropertyName()`, che toglie sempre il suffisso `_id` senza considerare il tipo. La colonna `external_event_id` veniva cercata nella proprietà `externalEvent`. Se la proprietà non esisteva, il valore veniva scartato e `externalEventId` non veniva mai caricata. Se esisteva una proprietà scalare `externalEvent`, il valore di `external_event_id` sovrascriveva quello della colonna `external_event`.

La lettura segue ora la stessa regola della scrittura, basata sul tipo. Una colonna che termina in `_id` viene assegnata alla proprietà senza suffisso solo se questa esiste ed è di tipo entità. Altrimenti, se l'entità ha una proprietà con il nome completo della colonna (`externalEventId`), il valore viene assegnato a quella. Negli altri casi il comportamento resta quello precedente. `NotationManager::convertColumnNameToPropertyName()` non cambia.

**File modificati**:
- **`Orm/BaseClasses/BaseResultSet.php`**: nuovi metodi privati `resolvePropertyName()` e `isEntityProperty()`, usati da `convertToBaseEntity()` per ricavare il nome della proprietà dalla colonna

### 📖 Documentazione

#### `docs/conventions.md` — proprietà scalari con suffisso `Id`

Nella sezione sulle chiavi esterne è descritta la mappatura delle proprietà scalari che terminano in `Id`.

### 🧪 Test

#### `Tests/Orm/ResultSets/ResultSetMysqlTest` — proprietà scalari con suffisso `Id`

Coperti il caricamento di una proprietà scalare che termina in `Id`, la lettura di un'entità con una proprietà scalare `externalCode` e una `externalCodeId`, e la risoluzione di una chiave esterna insieme alle proprietà scalari con suffisso `Id`. Nuova entità di test `TestsApplication/Entities/EntityWithExternalIdentifiers`.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le chiavi esterne, cioè le proprietà di tipo entità, vengono lette come prima.
- **Cambiamento di comportamento osservabile**: in un'entità con una proprietà scalare `x` e una proprietà `xId`, la colonna `x_id` viene ora letta in `xId` e non sovrascrive più `x`.

---

## [12.16.0] - 2026-11-20 - Bootstrap del Progetto e Configurazioni dei Moduli nella Console

Minor release che introduce `Config/bootstrap.php`, il file del progetto che carica la configurazione del framework, quelle dei moduli e l'autoloader di Composer. `Public/index.php` e il comando `sisma` caricano ora il bootstrap invece dei singoli file. Le configurazioni dei moduli, che finora venivano incluse a mano solo in `Public/index.php`, sono così disponibili anche nei comandi della console. Il caricamento diretto di `Config/configFramework.php` da parte di `sisma`, in assenza del bootstrap, resta come fallback deprecato.

### ✨ Nuove Funzionalità

#### `Config/bootstrap.php` — composizione del progetto in un unico file

Il comando `sisma` caricava soltanto la configurazione del framework: `Config/configFramework.php` del progetto oppure, prima dell'installazione, `Config/config.php` del modulo. Le configurazioni dei moduli erano incluse solo da `Public/index.php`, quindi non erano disponibili nei comandi della console, né in quelli del framework né in quelli dei moduli.

Il nuovo file `Config/bootstrap.php` raccoglie tutto ciò che compone il progetto: la configurazione del framework, le configurazioni dei moduli (da aggiungere in coda) e `vendor/autoload.php`. `vendor/autoload.php` è incluso solo se esiste, così la console continua a funzionare anche prima di `composer install`. L'autoloader del framework (`Autoload/autoload.php`) non fa parte del bootstrap: è un meccanismo interno del framework, uguale in ogni progetto, e resta a carico dei punti d'ingresso, che lo includono subito dopo il bootstrap. Così un file che il progetto modifica a mano non contiene percorsi interni del framework.

Il modulo SismaFramework ha un proprio `Config/bootstrap.php`, che carica `Config/config.php` e il `vendor/autoload.php` del modulo: viene usato quando il framework non è ancora installato in un progetto, come accadeva prima con `Config/config.php`.

Il comando `sisma` cerca i file in quest'ordine:
1. `Config/bootstrap.php` del progetto;
2. `Config/configFramework.php` del progetto, caricato direttamente come nelle versioni precedenti (fallback deprecato, vedi sotto);
3. `Config/bootstrap.php` del modulo SismaFramework.

**File modificati**:
- **`Config/bootstrap.php`**: nuovo file, carica `config.php` e, se presente, `vendor/autoload.php`
- **`Console/sisma`**: caricamento del bootstrap del progetto con fallback a `configFramework.php` e al bootstrap del modulo
- **`Public/index.php`**: carica `Config/bootstrap.php` al posto di `Config/config.php` e `vendor/autoload.php`

#### `Console/Services/Installation/InstallationManager` — generazione di `Config/bootstrap.php`

`sisma install` genera `Config/bootstrap.php` nella root del progetto a partire da quello del modulo, sostituendo `config.php` con `configFramework.php`. Un bootstrap già presente non viene sovrascritto, perché può contenere le configurazioni dei moduli, a meno di usare `--force`. Poiché `Public/index.php` carica ora `Config/bootstrap.php`, un percorso uguale nel modulo e nel progetto, l'installazione non riscrive più il percorso della configurazione in `index.php`: rimane solo la riscrittura del percorso dell'autoloader del framework.

**File modificati**:
- **`Console/Services/Installation/InstallationManager.php`**: nuovo metodo `copyBootstrapFile()`; rimossa da `copyPublicFolder()` la sostituzione di `config.php` con `configFramework.php`
- **`Console/Commands/InstallationCommand.php`**: `Config/bootstrap.php` nell'elenco dei file creati

### 📖 Documentazione

#### `docs/configuration-reference.md`, `docs/installation.md` e `docs/module-architecture.md` — bootstrap del progetto

- **`docs/configuration-reference.md`**: nuova sezione "Bootstrap del Progetto e Configurazioni dei Moduli", con il contenuto del bootstrap, l'ordine di caricamento di `sisma`, il vincolo di non introdurre effetti collaterali nei file di configurazione e la migrazione dei progetti esistenti
- **`docs/installation.md`**: `Config/bootstrap.php` tra i file creati dall'installazione automatica e tra quelli da copiare nell'installazione manuale; in `Public/index.php` va modificato solo il percorso dell'autoloader
- **`docs/module-architecture.md`**: le configurazioni dei moduli vanno incluse in `Config/bootstrap.php`
- **`Sample/Views/home/index.php`**: `Config/bootstrap.php` nella struttura del progetto installato

### 🧪 Test

#### `Tests/Console/Services/Installation/InstallationManagerTest` — bootstrap del progetto

Coperti la generazione di `Config/bootstrap.php`, la conservazione di un bootstrap esistente senza `--force` e la sua sovrascrittura con `--force`. Due test eseguono il bootstrap generato dal `Config/bootstrap.php` reale del modulo e verificano che carichi `configFramework.php` e `vendor/autoload.php`, e che salti quest'ultimo se manca. Il test sull'ordine dei `require_once` in `Public/index.php` verifica ora che il bootstrap preceda l'autoloader del framework.

### ⚠️ Deprecazioni

- **Caricamento diretto di `Config/configFramework.php` da parte di `sisma`**: deprecato dalla versione 12.16.0, sarà rimosso nella versione 13.0.0. Se il progetto non ha `Config/bootstrap.php`, il comando continua a caricare `Config/configFramework.php` e scrive un avviso su standard error. Per adeguarsi basta creare `Config/bootstrap.php` come descritto in `docs/configuration-reference.md`. Senza bootstrap, dalla 13.0.0 `sisma` caricherebbe la configurazione interna del modulo invece di quella del progetto.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: i progetti installati prima della 12.16.0, senza `Config/bootstrap.php`, mantengono il comportamento attuale sia nella console (con l'avviso di deprecazione) sia nel web, perché il loro `Public/index.php` non cambia.
- **Migrazione graduale**: un progetto può creare `Config/bootstrap.php` e lasciare invariato `Public/index.php`. `require_once` riconosce lo stesso file anche quando viene raggiunto con percorsi diversi, quindi `configFramework.php` e `vendor/autoload.php` vengono inclusi una sola volta.
- **Cambiamento di comportamento osservabile**: con il bootstrap, `sisma` carica anche le configurazioni dei moduli e `vendor/autoload.php`. I file di configurazione con effetti collaterali (header, sessione, output) li producono anche in console.
- **Cambiamento di comportamento osservabile**: nel nuovo `Public/index.php` l'autoloader di Composer viene registrato prima di quello del framework, mentre prima veniva registrato dopo. I due autoloader non si sovrappongono: ognuno ignora le classi che non trova.
- **Cambiamento di comportamento osservabile**: nel nuovo `Public/index.php` un `vendor/autoload.php` mancante non provoca più un errore fatale all'inclusione. L'errore emerge al primo uso di una classe delle dipendenze.

---

## [12.15.1] - 2026-11-19 - Compatibilità con PHP 8.6, Versione Minima PHP da `composer.json` e Modernizzazione a PHP 8.3

Patch che sostituisce l'alias deprecato `is_integer()` con la funzione canonica `is_int()` in vista di PHP 8.6, fa leggere a `PhpVersionChecker` la versione minima di PHP direttamente da `composer.json` rimuovendo le costanti ridondanti `MINIMUM_MAJOR_PHP_VERSION`, `MINIMUM_MINOR_PHP_VERSION` e `MINIMUM_RELEASE_PHP_VERSION`, e modernizza i costrutti pre-PHP 8.3 rimasti nel framework (costanti di classe tipizzate, `match`, `$object::class`, `static::class`, first-class callable, arrow function, `str_starts_with()`, `str_contains()`, unpacking degli argomenti e tipizzazione esplicita).

### 🔧 Manutenzione

#### `Core/HelperClasses/Filter::isInteger()` e `Orm/Adapters/AdapterMysql::parseGenericBindType()` — `is_int()` al posto di `is_integer()`

PHP 8.6 depreca gli alias non canonici delle funzioni di controllo del tipo (`is_integer()`, `is_long()`, `is_double()`, `doubleval()`), emettendo un avviso `E_DEPRECATED` a ogni chiamata. Le due occorrenze di `is_integer()` sono state sostituite con `is_int()`, già usato nel resto del framework.

**File modificati**:
- **`Core/HelperClasses/Filter.php`**: `is_int()` in `isInteger()`
- **`Orm/Adapters/AdapterMysql.php`**: `is_int()` in `parseGenericBindType()`

#### `Core/HelperClasses/PhpVersionChecker` e `Core/Exceptions/PhpVersionException` — versione minima di PHP letta da `composer.json` e rimozione delle costanti `MINIMUM_*_PHP_VERSION`

Il requisito minimo di PHP del framework era duplicato tra `composer.json` (`"php": ">=8.3.0"`) e le tre costanti `MINIMUM_MAJOR_PHP_VERSION`, `MINIMUM_MINOR_PHP_VERSION` e `MINIMUM_RELEASE_PHP_VERSION` di `Config/config.php` (rimaste a `8.1.0` e copiate anche nel `Config/configFramework.php` dei progetti installati, dove avevano la precedenza sul valore del framework). `PhpVersionChecker` ricava ora la versione minima direttamente dal campo `require.php` di `composer.json` tramite il nuovo metodo `PhpVersionChecker::getMinimumPhpVersion()`, la confronta con la versione in uso tramite `version_compare()` e, se non è soddisfatta, la passa come stringa a `PhpVersionException` (marcata `@internal` come `PhpVersionChecker` e `Config`). Le tre costanti e le corrispondenti proprietà di `Config` sono state rimosse, e `docs/configuration-reference.md` non le elenca più nella sezione "Requisiti PHP".

Di conseguenza cambiano le firme delle due classi interne:
- `PhpVersionChecker::checkPhpVersion(?Config $customConfig = null)` → `checkPhpVersion(?string $customComposerJsonPath = null)`
- `PhpVersionException::__construct(?Config $customConfig = null, int $code = 0, ?\Throwable $previous = null)` → `__construct(string $minimumPhpVersion, int $code = 0, ?\Throwable $previous = null)`: l'eccezione riceve la versione minima già letta dal checker e si limita a comporre il messaggio
- rimossi `PhpVersionChecker::forceCurrentMajorVersionValue()`, `forceCurrentMinorVersionValue()` e `forceCurrentReleaseVersionValue()` e le relative proprietà statiche, usati solo dai test

Se il `composer.json` del framework non esiste o non dichiara `require.php`, `getMinimumPhpVersion()` restituisce `null` e il controllo viene saltato. La lettura del file a ogni richiesta costa circa un decimo di millisecondo, un prezzo accettabile per avere `composer.json` come unico punto di verità del requisito.

Il controllo eseguito da `Public/index.php` richiede quindi PHP 8.3.0, il requisito reale del framework, invece dell'8.1.0 delle costanti rimosse. Il controllo resta necessario: nei progetti installati il framework non è una dipendenza Composer, quindi il `platform_check.php` del progetto verifica solo i requisiti delle sue dipendenze (come `psr/log`) e non quello del framework.

**File modificati**:
- **`Core/HelperClasses/PhpVersionChecker.php`**: nuovo metodo `getMinimumPhpVersion()`, confronto con `version_compare()` e rimozione dei metodi `force*`
- **`Core/Exceptions/PhpVersionException.php`**: versione minima ricevuta come stringa dal chiamante; classe marcata `@internal`
- **`Config/config.php`**, **`Core/HelperClasses/Config.php`**: rimosse le costanti `MINIMUM_*_PHP_VERSION` e le proprietà corrispondenti
- **`docs/configuration-reference.md`**: rimosse le tre costanti dalla sezione "Requisiti PHP"

### ♻️ Refactoring e Pulizia Codice

#### Costanti di classe tipizzate (PHP 8.3)

Aggiunto il tipo esplicito a tutte le costanti di classe del framework: `FormFilterError` (`public const string`), `BaseResultSet` (`protected const string COLUMN_SEPARATOR`), `SismaJson` (`private const int ENCODE_FLAGS`), `SismaTime` (`private const string REFERENCE_DATE`) e i transformer di `Console/Services/Upgrade/Transformers/` (`ExceptionBaseClassTransformer`, `FulltextIndexColumnTransformer`, `StaticToInstanceTransformer`).

#### Risoluzione dei nomi di classe con `$object::class` e `static::class`

Sostituite tutte le chiamate a `get_class($object)` con `$object::class` (PHP 8.0+) in `FormValidator`, `ErrorHandler`, `NotationManager`, `Cache` e `DataMapper`, e tutte le chiamate a `get_called_class()` con `static::class` in `ReferencedEntity`, `SelfReferencedEntity`, `BasePermission` e `BaseVoter`.

#### Espressioni `match` al posto di `switch`

Convertiti in espressioni `match` gli `switch` di `AdapterMysql::translateDataType()`, `Query::getCommandToExecute()`, `QueryExecutor::findFirst()`, `BaseModel::__call()`, `SelfDependentModel::__call()` e `ReferencedEntityDeletionVoter::checkVote()`.

#### First-class callable, arrow function, unpacking e funzioni stringa moderne

- **`NotationManager`**: le closure di `convertToKebabCase()`, `convertToSnakeCase()` e `convertToUpperSnakeCase()` usano la sintassi first-class callable `strtolower(...)` e `strtoupper(...)`.
- **`RouteResolver::parsePath()`** e **`InstallationManager::updateConfigFile()`**: le closure a singolo `return` usano arrow function `fn()`.
- **`Dispatcher::callControllerAction()`**: sostituito `call_user_func_array()` con l'invocazione diretta tramite argument unpacking `...$arguments`.
- **`CommandDispatcher`**: sostituiti `list($key, $value)` con `[$key, $value]`, `strpos($arg, '--') === 0` con `str_starts_with($arg, '--')` e `strpos($option, '=') !== false` con `str_contains($option, '=')`.
- **`Filter::isNotNull()`** e **`FormValidator`**: sostituiti `is_null($value) ? false : true` con `$value !== null` e `array_push()` a singolo elemento con `$array[] = $propertyName`.
- **Conversioni scalari e firme**: sostituite le chiamate a `intval()` e `strval()` con cast `(int)` e `(string)` (o rimosse dove il parametro era già tipizzato in `BaseResultSet::setReturnType()`, `Query::setOffset()`, `Query::setLimit()` e `Query::setCommand()`), e aggiunti i tipi mancanti in `AdapterType::getAdapterClass(): string`, `ReferencedEntity::getCollectionNames(): array`, `Cache::scanModuleEntities()`, `Cache::clearForeighKeyDataCache(): void`, `Query::initializeColumn(): void`, `FixturesManager::executeFixture()`, `ModuleManager::initializeApplicationModule(): void`, `Filter::noFilter(mixed $value)` e `Parser::parseValue(..., bool $parseEntity = true)`.

### 🧪 Test

#### `Tests/Core/HelperClasses/PhpVersionCheckerTest` — versione minima letta da un `composer.json` di prova

I test non dipendono più dal `composer.json` del framework, dallo stub di `Config` né dai metodi `force*`: ognuno scrive un `composer.json` temporaneo con una versione minima calcolata a partire da quella di PHP in uso (major, minor o release successiva per i casi di fallimento, la versione corrente per il caso di successo) e lo passa a `checkPhpVersion()`. Coperti anche il controllo saltato in assenza di `composer.json` e `getMinimumPhpVersion()` con vincoli `>=`, `^`, `~`, alternative `||`, campo `require.php` assente e lettura dal `composer.json` del framework quando non viene passato alcun percorso.

### ✅ Backward Compatibility

- **Nessun Breaking Change sull'API pubblica**: `Config`, `PhpVersionChecker` e `PhpVersionException` sono classi interne (`@internal`); le loro firme cambiano come descritto sopra.
- **Costanti `MINIMUM_*_PHP_VERSION` nei progetti installati**: se sono ancora presenti in `Config/configFramework.php` non generano errori, ma **vengono ignorate**. Un progetto che le usava per richiedere una versione di PHP superiore a quella del framework deve ora affidarsi al vincolo `require.php` del proprio `composer.json`. Le costanti possono essere rimosse.
- **Versione minima effettiva**: il controllo all'avvio passa da 8.1.0 a 8.3.0. Su PHP 8.1 o 8.2 il controllo non passa più, mentre prima il problema emergeva solo più avanti, con errori dovuti ai costrutti PHP 8.3 già presenti nel framework.
- **Refactoring**: le altre modifiche riguardano l'implementazione interna o aggiungono tipi coerenti con i contratti esistenti su PHP >= 8.3.

---

## [12.15.0] - 2026-10-26 - Moduli JavaScript `.mjs` come Risorse Statiche

Minor release che consente di servire come risorse statiche i moduli JavaScript con estensione `.mjs`, serve i file JavaScript con il MIME standard `text/javascript`, depreca l'estensione `.jsm` e corregge l'esempio dei tipi di risorsa personalizzati nella documentazione.

### ✨ Nuove Funzionalità

#### `Core/Enumerations/Resource` — estensione `mjs`

Il dispatcher tratta una richiesta come risorsa statica solo se l'estensione del file è un caso di `Resource` o è dichiarata in `CUSTOM_RENDERABLE_RESOURCE_TYPES` o `CUSTOM_DOWNLOADABLE_RESOURCE_TYPES` (`ResourceMaker::isAcceptedResourceFile()`). L'estensione `.mjs`, usata dai moduli ECMAScript e dai build ESM di molti pacchetti npm, non era prevista: senza dichiararla nella configurazione del progetto, le richieste di questi file venivano interpretate come rotte verso un controller e non restituivano il file. Inoltre i browser rifiutano gli script `type="module"` serviti con un MIME diverso da quello JavaScript, che andava quindi indicato anche nella dichiarazione personalizzata. `Resource` include ora il caso `mjs`, renderizzabile e scaricabile come `js`, servito con `ContentType::textJavascript`.

**File modificati**:
- **`Core/Enumerations/Resource.php`**: aggiunto il caso `mjs` in `isRenderable()`, `isDownloadable()` e `getContentType()`
- **`Tests/Core/Enumerations/ResourceTest.php`**: nuovo test dell'enumerazione `Resource`

#### `Core/Enumerations/ContentType::getMime()` — `text/javascript` per i file JavaScript

I file `.js` e `.jsm`, e ora `.mjs`, venivano serviti con `Content-Type: application/javascript`. L'RFC 9239 (2022), che sostituisce l'RFC 4329, indica `text/javascript` come unico MIME standard per JavaScript e dichiara obsoleto `application/javascript`; anche la specifica HTML del WHATWG prescrive `text/javascript`. I browser accettano entrambi, quindi il caricamento degli script, compresi i moduli, non cambia. I casi `applicationJavascript` e `applicationJsm` di `ContentType`, che restituiscono ora `text/javascript`, sono rinominati in `textJavascript` e `textJsm`, coerentemente con il MIME e con gli altri casi dell'enumerazione, e `getByMime()` continua a riconoscere entrambi i MIME.

**File modificati**:
- **`Core/Enumerations/ContentType.php`**: `applicationJavascript` e `applicationJsm` rinominati in `textJavascript` e `textJsm`; `getMime()` restituisce `text/javascript` per entrambi
- **`Core/Enumerations/Resource.php`**: `getContentType()` restituisce `ContentType::textJavascript` per `js`, `jsm` e `mjs`
- **`Tests/Core/Enumerations/ContentTypeTest.php`**: aggiornati i nomi dei casi e il MIME atteso, e aggiunta la verifica di `getByMime('application/javascript')`

### 📖 Documentazione

#### `docs/configuration-reference.md` — formato di `CUSTOM_RENDERABLE_RESOURCE_TYPES` e `CUSTOM_DOWNLOADABLE_RESOURCE_TYPES`

L'esempio dichiarava le due costanti come liste di estensioni (`['xml', 'rss']`), mentre `ResourceMaker` le legge come array che associano a ogni estensione il MIME con cui servire il file: con la forma documentata le chiavi sono indici numerici, e le estensioni indicate non venivano mai riconosciute. L'esempio usava inoltre estensioni già gestite da `Resource` (`xml`, `pdf`, `docx`), che hanno la precedenza sulle dichiarazioni personalizzate. La documentazione descrive ora il formato `estensione => MIME`, con estensioni non gestite dal framework.

**File modificati**:
- **`docs/configuration-reference.md`**: corretto l'esempio della sezione "Tipi di Risorsa Personalizzati" e descritto il formato delle due costanti

### ⚠️ Deprecazioni

- **Estensione `.jsm`** (`Resource::jsm`, `ContentType::textJsm`): deprecata dalla versione 12.15.0, sarà rimossa nella versione 13.0.0. `.jsm` era l'estensione dei moduli JavaScript proprietari di Mozilla, dismessi da Firefox a favore dei moduli ECMAScript standard (`.mjs`). Rinominare i file in `.mjs` o, per continuare a servirli con l'estensione attuale, dichiararla in `CUSTOM_RENDERABLE_RESOURCE_TYPES` (`'jsm' => 'text/javascript'`). Non viene emesso alcun avviso a runtime.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le estensioni già gestite mantengono lo stesso comportamento. `ContentType` è un'enumerazione interna (`@internal`), per cui la ridenominazione dei casi non riguarda l'API pubblica.
- **Cambiamento di comportamento osservabile**: le richieste di file `.mjs` vengono servite come risorse statiche invece di essere instradate verso un controller.
- **Cambiamento di comportamento osservabile**: i file `.js` e `.jsm` vengono serviti con `Content-Type: text/javascript` invece di `application/javascript`; i browser accettano entrambi i valori.

---

## [12.14.2] - 2026-10-24 - Descrizione di `HTTPS_IS_FORCED` nella Documentazione

Patch della documentazione che corregge la descrizione di `HTTPS_IS_FORCED`, presentata come un redirect da HTTP a HTTPS.

### 📖 Documentazione

#### `docs/configuration-reference.md` e `docs/deployment.md` — `HTTPS_IS_FORCED` descritta come redirect da HTTP a HTTPS

La documentazione descriveva `HTTPS_IS_FORCED` come la costante che forza il redirect da HTTP a HTTPS, da impostare a `true` in produzione per sicurezza. La costante non esegue alcun redirect: in `Communication::getCommunicationProtocol()` fa considerare HTTPS ogni richiesta, senza leggere `$_SERVER['HTTPS']` e `SERVER_PORT`, e determina così il protocollo degli URL assoluti generati dal router e l'attributo `secure` del cookie di sessione. Senza la costante il protocollo viene già rilevato dalla richiesta: serve quindi solo quando il TLS è terminato da un reverse proxy, un load balancer o una CDN, che inoltrano a PHP la richiesta in HTTP. Su un ambiente servito in HTTP, impostarla come suggerito rendeva il cookie di sessione `Secure`, che il browser scarta, e puntava gli URL assoluti a `https://`. La documentazione descrive ora il comportamento reale e indica che il redirect va configurato nel web server.

**File modificati**:
- **`docs/configuration-reference.md`**: corretti la descrizione di `HTTPS_IS_FORCED` e il commento dell'esempio della sezione "Ambiente e Debug"
- **`docs/deployment.md`**: la sezione "Forza l'HTTPS" indica che il redirect va configurato nel web server e quando impostare `HTTPS_IS_FORCED`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la modifica riguarda solo la documentazione.

---

## [12.14.1] - 2026-10-22 - Esempi di Configurazione Non Validi nelle Best Practices

Patch della documentazione che corregge due esempi della sezione "Best Practices" di `docs/configuration-reference.md` che non compilavano.

### 📖 Documentazione

#### `docs/configuration-reference.md` — costanti dichiarate con `const` dentro un blocco `if` e con `$_ENV`

L'esempio "Configurazione per Performance" dichiarava `ORM_CACHE`, `LOG_VERBOSE_ACTIVE` e i limiti del log con `const` dentro due blocchi `if (DEVELOPMENT_ENVIRONMENT)`, mentre `const` può essere usata solo al livello più esterno di un file o di un namespace. L'esempio "Gestione Password e Chiavi" indicava come forma corretta `const DATABASE_PASSWORD = $_ENV['DB_PASSWORD'] ?? '';`, ma `const` accetta solo espressioni costanti, e `$_ENV` non lo è. Entrambi gli esempi producevano un errore fatale di compilazione.

Il primo esempio usa ora espressioni costanti su `DEVELOPMENT_ENVIRONMENT` (`const ORM_CACHE = !DEVELOPMENT_ENVIRONMENT;`) e dichiara entrambi i limiti del log, perché `Logger` e `SismaLogger` scelgono l'uno o l'altro in base all'ambiente. Il secondo usa `define()` con `getenv()`, lo stesso schema di `Config/config.php`, con i nomi delle variabili d'ambiente letti dal framework (`DATABASE_PASSWORD`, `ENCRYPTION_PASSPHRASE`).

**File modificati**:
- **`docs/configuration-reference.md`**: corretti gli esempi "Gestione Password e Chiavi" e "Configurazione per Performance" della sezione "Best Practices"

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la modifica riguarda solo la documentazione.

---

## [12.14.0] - 2026-10-20 - Numeri nei Nomi di Entità, Proprietà, Tabelle e Colonne

Minor release che abilita l'uso dei numeri nei nomi di entità, proprietà, tabelle, colonne e alias delle `JOIN`.

### ✨ Nuove Funzionalità

#### `Orm/BaseClasses/BaseAdapter::escapeIdentifier()` — cifre ammesse negli identificatori SQL

`NotationManager` trattava già i numeri come parte della parola che li precede nelle conversioni tra `StudlyCaps`/`camelCase` e `snake_case`/`kebab-case` (`Oauth2Client` ↔ `oauth2_client`, `sha256Hash` ↔ `sha256_hash`, `b2bCustomer` ↔ `b2b_customer`), ma `BaseAdapter::escapeIdentifier()` rimuoveva qualsiasi carattere diverso da lettere e underscore (`/([^a-zA-Z_]+)/`). Di conseguenza le cifre venivano eliminate dai nomi di tabelle e colonne generati da `escapeTable()` ed `escapeColumn()`, e dagli alias delle `JOIN` generati da `buildJoinOnForeignKey()`, impedendo anche l'idratazione delle entità correlate su proprietà foreign key contenenti numeri.

`escapeIdentifier()` conserva ora anche le cifre (`/([^a-zA-Z0-9_]+)/`), consentendo l'uso di numeri nei nomi di entità, proprietà, tabelle, colonne e alias, purché nel database il numero faccia parte della parola che lo precede senza un underscore aggiuntivo prima della cifra.

### 📖 Documentazione

#### `docs/conventions.md` e `docs/helper-classes.md` — convenzione sui numeri nei nomi

Documentata la regola di conversione per i nomi contenenti cifre tra `StudlyCaps`/`camelCase` e `snake_case`/`kebab-case`.

**File modificati**:
- **`Orm/BaseClasses/BaseAdapter.php`**: `escapeIdentifier()` mantiene i caratteri numerici `[0-9]` oltre a lettere e underscore
- **`Tests/Orm/Adapters/AdapterMysqlTest.php`**: aggiornato `testEscapeIdentifier()` e aggiunte le verifiche con cifre in `testEscapeTable()` e `testEscapeColumn()`
- **`Tests/Core/HelperClasses/NotationManagerTest.php`**: aggiunti i casi con cifre nei test di conversione tra notazioni e aggiunto `testConvertToUpperSnakeCase()` e `testConvertPropertyNameToColumnName()`
- **`docs/conventions.md`**, **`docs/helper-classes.md`**: documentata la convenzione sui numeri nei nomi di entità, proprietà, tabelle e colonne

### ✅ Backward Compatibility

- **Nessun Breaking Change**: i nomi privi di cifre producono gli stessi identificatori SQL di prima.
- **Cambiamento di comportamento osservabile**: `BaseAdapter::escapeIdentifier()`, `escapeTable()` ed `escapeColumn()` mantengono ora le cifre presenti nel nome invece di rimuoverle.

---

## [12.13.2] - 2026-10-19 - Comando `sisma` su un Progetto Privo di Configurazione

Patch che consente di eseguire il comando `sisma`, e in particolare `sisma install`, in un progetto che non ha ancora il file `Config/configFramework.php`.

### 🐛 Bug Fix

#### `Console/sisma` — `Undefined constant "Config\SYSTEM_PATH"` senza `configFramework.php`

Lo script carica il `Config/configFramework.php` del progetto, che dichiara le costanti nel namespace `Config`, oppure, se il file non esiste, il `Config/config.php` del framework, che le dichiara nel namespace `SismaFramework\Config`. Il controllo sulla struttura del progetto leggeva però sempre `\Config\SYSTEM_PATH`, che nel secondo caso non è definita. Ogni comando terminava quindi con `Error: Undefined constant "Config\SYSTEM_PATH"`, compreso `sisma install`, che crea proprio `configFramework.php`: su un progetto nuovo l'installazione non poteva mai essere eseguita. Lo script legge ora il percorso da `Config::getInstance()->systemPath`, che usa la costante del progetto se definita e altrimenti quella del framework, come il resto del codice.

**File modificati**:
- **`Console/sisma`**: `checkIsProjectDirectory()` riceve `Config::getInstance()->systemPath` al posto di `\Config\SYSTEM_PATH`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nei progetti con `configFramework.php` il percorso letto è lo stesso di prima.

---

## [12.13.1] - 2026-10-19 - Chiusura e Riconnessione dell'Adapter MySQL e Validazione dell'ID Generato

Patch che corregge `AdapterMysql::close()`, mai funzionante, e la riconnessione dopo la chiusura, e che rifiuta gli ID non validi restituiti dal database dopo un inserimento invece di assegnarli all'entità.

### 🐛 Bug Fix

#### `Orm/Adapters/AdapterMysql::close()` — errore a ogni chiusura

`close()` eseguiva `unset(self::$connection)`, ma PHP non consente l'`unset` di una proprietà statica: con una connessione aperta il metodo sollevava sempre `Error: Attempt to unset static property` e la connessione non veniva chiusa. Ora `close()` azzera la connessione.

#### `Orm/BaseClasses/BaseAdapter::ensureConnected()` — nessuna riconnessione dopo `close()`

La connessione è statica e condivisa da tutti gli adapter, mentre `isConnected` è una proprietà di ogni singola istanza. Dopo una chiusura `isConnected` restava `true`, sia per l'adapter che aveva chiuso sia per gli altri, e `ensureConnected()` non riapriva la connessione: le query successive restituivano `null` e le esecuzioni `false` senza sollevare errori. `ensureConnected()` verifica ora anche che la connessione condivisa sia aperta, e `close()` azzera `isConnected`. Un adapter si riconnette quindi alla prima operazione successiva a una chiusura, anche se la chiusura è stata eseguita da un altro adapter.

#### `Orm/Adapters/AdapterMysql::getLastErrorCode()` — `TypeError` prima della prima operazione

`PDO::errorCode()` restituisce `null` se sulla connessione non è ancora stata eseguita alcuna operazione, e il metodo, dichiarato `string`, sollevava un `TypeError`. Il caso non si presenta con le connessioni aperte da `connect()`, che esegue subito `SET names`, ma con una connessione impostata tramite `setConnection()`. Il metodo restituisce ora `''` in questo caso, e `'-1'` come stringa in assenza di connessione al posto dell'intero `-1`, prima convertito implicitamente.

#### `Orm/Adapters/AdapterMysql::lastInsertIdToDelegateAdapter()` — ID non validi assegnati all'entità

`DataMapper::insert()` esclude la chiave primaria dall'`INSERT` e assegna all'entità l'ID restituito da `lastInsertId()`, che non veniva verificato:

- con una tabella senza `AUTO_INCREMENT` MySQL restituisce `0`. L'entità riceveva `id = 0`, e al salvataggio successivo `DataMapper::save()` la considerava nuova e inseriva una seconda riga;
- senza connessione il metodo restituiva `-1`. L'entità riceveva `id = -1`, e al salvataggio successivo l'`UPDATE` non trovava alcuna riga ma risultava riuscito: le modifiche andavano perse senza errori;
- un driver che non supporta l'ID generato restituisce `false`, convertito in `0`;
- un ID oltre `PHP_INT_MAX` (`BIGINT UNSIGNED`) sollevava un `TypeError` non descrittivo.

Il metodo solleva ora un'`AdapterException` se l'ID non è un intero positivo o se non c'è connessione, come già avviene quando l'`INSERT` stesso fallisce.

**File modificati**:
- **`Orm/BaseClasses/BaseAdapter.php`**: `ensureConnected()` riapre la connessione anche quando quella condivisa è stata chiusa
- **`Orm/Adapters/AdapterMysql.php`**: `close()` azzera la connessione e `isConnected` senza `unset()`; `getLastErrorCode()` restituisce `'-1'` senza connessione e `''` se `PDO::errorCode()` restituisce `null`; `lastInsertIdToDelegateAdapter()` valida l'ID con `FILTER_VALIDATE_INT` e solleva `AdapterException` senza connessione o con un ID non positivo
- **`Tests/Orm/Adapters/AdapterMysqlTest.php`**: aggiunti `testCloseReleasesConnection()`, `testOperationAfterCloseReconnects()`, `testOperationAfterCloseByAnotherAdapterReconnects()`, `testGetLastErrorCodeBeforeAnyOperation()`, `testLastInsertIdWithoutConnection()` e `testInvalidLastInsertId()`, che falliscono senza le correzioni; i test che simulavano l'assenza di connessione con `setConnection(null)`, ora seguito da una riconnessione, usano un adapter il cui `connect()` non apre alcuna connessione

### ✅ Backward Compatibility

- **Nessun Breaking Change**: firme invariate.
- **Cambiamento di comportamento osservabile**: dopo `close()` la prima operazione di un adapter riapre la connessione, invece di restituire `null` o `false`.
- **Cambiamento di comportamento osservabile**: `lastInsertId()` solleva `AdapterException` invece di restituire `-1` senza connessione o un ID non positivo. Il salvataggio di un'entità in una tabella senza `AUTO_INCREMENT` fallisce ora con un'eccezione; prima riusciva, ma assegnava all'entità `id = 0` e duplicava la riga al salvataggio successivo.

---

## [12.13.0] - 2026-10-19 - Indirizzo IP Configurabile nel Token di Sessione e Letture Senza Effetti Collaterali in Session

Minor release dedicata a `Session`. L'indirizzo IP può essere escluso dal token anti-dirottamento, per le applicazioni dietro un reverse proxy o con utenti che cambiano rete durante la navigazione, e la lettura di chiavi annidate inesistenti non scrive più nella sessione.

### ✨ Nuove Funzionalità

#### `Core/HelperClasses/Session` — indirizzo IP nel token anti-dirottamento configurabile

Il token anti-dirottamento, verificato da `Session::isValidSession()`, è l'impronta di `User-Agent` e indirizzo IP del client. L'indirizzo IP non sempre identifica il client: i dispositivi mobili che cambiano rete e i client dual-stack che passano da IPv4 a IPv6 cambiano indirizzo durante la navigazione, e `isValidSession()` restituisce `false` per un utente legittimo; dietro un reverse proxy, un load balancer o una CDN `REMOTE_ADDR` è invece l'indirizzo del proxy, uguale per tutti gli utenti, e non aggiunge protezione. Con la nuova costante `SESSION_TOKEN_INCLUDES_REMOTE_ADDRESS` impostata a `false` l'impronta usa il solo `User-Agent`. Il default `true` mantiene il comportamento precedente.

- **`Config/config.php`**: nuova costante `SESSION_TOKEN_INCLUDES_REMOTE_ADDRESS` (default `true`), esposta come `Config::$sessionTokenIncludesRemoteAddress`

### 🐛 Bug Fix

#### `Core/HelperClasses/Session::hasItem()`, `getItem()` e `unsetItem()` — chiavi annidate inesistenti create in sessione

Con una chiave annidata, come `cart[items][0]`, i tre metodi passavano `$_SESSION['cart']` per riferimento ai rispettivi metodi ricorsivi, e PHP crea gli elementi inesistenti passati per riferimento: un semplice controllo come `Session::hasItem('cart[items][0]')` su una sessione vuota restituiva `false` ma lasciava in sessione `['cart' => ['items' => null]]`, e un successivo `Session::hasItem('cart')` restituiva `true`. I metodi ricorsivi di `hasItem()` e `getItem()` ricevono ora i valori per copia e trattano come assente un livello mancante; quello di `unsetItem()` scende solo nei livelli esistenti.

### ♻️ Pulizia Codice

#### `Core/HelperClasses/Session` — rimossa la proprietà `$sessionProperties`

La proprietà privata `$sessionProperties` non veniva mai inizializzata né letta.

### 📖 Documentazione

#### `docs/configuration-reference.md` — nuova costante

Documentata `SESSION_TOKEN_INCLUDES_REMOTE_ADDRESS`.

#### `docs/security.md` — token anti-dirottamento

La sezione sulla sessione precisa che il framework non chiama `isValidSession()` e quando escludere l'indirizzo IP dall'impronta.

**File modificati**:
- **`Config/config.php`**, **`Core/HelperClasses/Config.php`**: aggiunta la costante `SESSION_TOKEN_INCLUDES_REMOTE_ADDRESS`
- **`Core/HelperClasses/Session.php`**: rimossa la proprietà `$sessionProperties`; `getClientFingerprint()` include l'indirizzo IP solo se `SESSION_TOKEN_INCLUDES_REMOTE_ADDRESS` è `true`; `hasItemRecursive()` e `getItemRecursive()` ricevono i valori per copia, `unsetItemRecursive()` scende solo nei livelli esistenti, e tutti e tre partono da `$_SESSION` con la chiave base come primo livello
- **`Tests/Core/HelperClasses/SessionTest.php`**: aggiunti `testSessionTokenWithoutRemoteAddressSurvivesAddressChange()`, `testSessionTokenWithRemoteAddressIsInvalidatedByAddressChange()` e `testReadingMissingNestedItemDoesNotWriteSession()`, che fallisce con il passaggio per riferimento; lo stub di `Config` restituisce la nuova costante
- **`docs/configuration-reference.md`**: documentata la nuova costante
- **`docs/security.md`**: aggiornata la descrizione del token anti-dirottamento

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la nuova costante ha un valore di default nel `config.php` del framework, e con il default il token è invariato.
- **Cambiamento di comportamento osservabile**: `Session::hasItem()`, `getItem()` e `unsetItem()` con chiavi annidate non creano più in sessione i livelli inesistenti. Il codice che, senza saperlo, contava su quei livelli vuoti (per esempio un `hasItem('cart')` vero dopo un `hasItem('cart[items]')`) li trova ora assenti.
- **Token di sessione**: impostando `SESSION_TOKEN_INCLUDES_REMOTE_ADDRESS` a `false` con sessioni aperte, `isValidSession()` restituisce `false` per le sessioni create prima della modifica.

---

## [12.12.0] - 2026-10-18 - Riscrittura della Query String nel Dispatcher e Cache delle Risorse Statiche

Minor release che rivede la riscrittura della query string nel percorso eseguita dal dispatcher. Le richieste diverse da `GET` e `HEAD` non vengono più reindirizzate, i parametri di tracciamento restano nella query string, gli array annidati e i valori vuoti sopravvivono alla riscrittura e gli slash multipli in coda non causano più errori. Il rilascio rimuove inoltre gli header di cache pubblica applicati a tutte le risposte e introduce una cache configurabile per le sole risorse statiche.

### ✨ Nuove Funzionalità

#### `Core/HelperClasses/Dispatcher` — parametri preservati nella query string

Per le richieste `GET` e `HEAD` il dispatcher riscrive la query string nel percorso con un redirect (`/blog?page=2` diventa `/blog/page/2/`). I parametri elencati nella nuova costante `PRESERVED_QUERY_STRING_PARAMETERS` restano invece nella query string del redirect (`/blog?page=2&utm_source=x` diventa `/blog/page/2/?utm_source=x`), e una richiesta che contiene solo questi parametri non viene reindirizzata. Prima la riscrittura li spostava nel percorso: gli strumenti di analytics e di tracciamento delle conversioni, che li leggono dalla query string lato client, non li ricevevano più, e lo stesso contenuto risultava raggiungibile da un URL diverso per ogni campagna. La lista predefinita comprende i parametri `utm_*` e gli identificativi di click di Google, Meta, Microsoft e Mailchimp. I parametri restano disponibili in `$request->query` e come argomenti delle action, con il nome convertito in camelCase (`utmSource`).

- **`Config/config.php`**: nuova costante `PRESERVED_QUERY_STRING_PARAMETERS`, esposta come `Config::$preservedQueryStringParameters`

#### `Core/HelperClasses/Dispatcher/ResourceMaker` — cache delle risorse statiche configurabile

Le risorse statiche servite dal framework (CSS, JavaScript, immagini, file scaricabili) ricevono ora `Cache-Control: public, max-age=…` ed `Expires` con la durata della nuova costante `RESOURCE_CACHE_MAX_AGE`, e l'header `Pragma` impostato da `session_start()` viene rimosso. L'header `Expires` usava inoltre il formato dei cookie (`d-M-Y`), non valido per questo header e trattato dai browser come una data già scaduta: ora usa il formato HTTP.

- **`Config/config.php`**: nuova costante `RESOURCE_CACHE_MAX_AGE` (default `86400`), esposta come `Config::$resourceCacheMaxAge`

### 🛡️ Sicurezza

#### `Public/index.php` — `Cache-Control: public` su tutte le risposte

`index.php` impostava `Pragma: cache` e `Cache-control: public` su ogni richiesta, dopo `Session::start()`, sostituendo gli header anti-cache inviati da `session_start()`. Un reverse proxy o una CDN potevano quindi mettere in cache e servire ad altri utenti pagine generate con i dati della sessione. Gli header sono stati rimossi: le pagine generate dai controller mantengono gli header anti-cache della sessione, e la cache pubblica è applicata solo alle risorse statiche.

### 🐛 Bug Fix

#### `Core/HelperClasses/Dispatcher::run()` — corpo delle richieste `POST` perso con la query string

Il redirect della riscrittura veniva eseguito con qualunque metodo: una `POST` verso un URL con query string (un webhook come `/api/webhook?provider=stripe` o un form con `action` contenente parametri) veniva trasformata dal client in una `GET` e il corpo della richiesta andava perso. La riscrittura è ora eseguita solo per `GET` e `HEAD`; per gli altri metodi `ActionArgumentsParser` legge i parametri direttamente dalla query string e li unisce a quelli del percorso, che hanno la precedenza.

#### `Core/Services/RouterService::reloadWithParsedQueryString()` — errore fatale con parametri array

Un parametro array come `?tag[]=php&tag[]=orm` veniva passato a `urlencode()`, che solleva un `TypeError`. Le liste semplici sono ora riscritte ripetendo la chiave (`tag/php/tag/orm/`), come già accettato dal parser; gli array associativi e annidati, come `?filter[status]=active&filter[tags][]=php`, usano la notazione con parentesi codificata (`filter%5Bstatus%5D/active/filter%5Btags%5D%5B%5D/php/`), che `ActionArgumentsParser` ricostruisce con `parse_str()`. Prima le chiavi degli array associativi venivano perse.

#### `Core/Services/RouterService::reloadWithParsedQueryString()` — query string sulla root

Una richiesta alla root con query string, come `/?page=2`, veniva riscritta in `/page/2/` e `page` veniva interpretato come nome del controller. La root viene ora riscritta nel percorso predefinito (`/<DEFAULT_PATH>/<DEFAULT_ACTION>/page/2/`).

#### `Core/HelperClasses/Dispatcher/RouteResolver::parsePath()` — valore vuoto in coda perso

Un parametro vuoto in fondo alla query string (`?page=2&q=`) produce un percorso che termina con `q//`. `parsePath()` rimuoveva con `rtrim()` tutti gli slash finali, `q` restava senza valore e veniva scartato. Viene ora rimosso un solo slash e `q` riceve il valore `''`. `injectDefaultController()` è stato allineato: non usa più `array_pop()` per togliere l'action di default iniettata, che con un elemento vuoto in coda avrebbe rimosso quest'ultimo al posto dell'action, e gli argomenti passati ai `CallableController` sono ripuliti dagli elementi vuoti in coda come in precedenza.

#### `Core/HelperClasses/Dispatcher/ActionArgumentsParser` — `TypeError` con slash multipli in coda

Con più elementi vuoti in coda, come in `/home/index///`, `cleanArrayShift()` esauriva gli argomenti e restituiva `null` da un metodo con tipo di ritorno `string`, causando un errore 500. Il parser scarta ora gli elementi vuoti prima di ogni coppia chiave/valore e si ferma quando non ne resta una completa.

### 📖 Documentazione

#### `docs/configuration-reference.md` — nuove costanti

Documentate `RESOURCE_CACHE_MAX_AGE` e `PRESERVED_QUERY_STRING_PARAMETERS`.

### 🔧 Manutenzione

#### `.htaccess` — rimossa la regola su `fbclid`

La regola rimuoveva con un redirect `301` l'intera query string di ogni richiesta contenente `fbclid`, compresi gli altri parametri (`?page=2&fbclid=…` perdeva `page`), e impediva al tracciamento di Meta di ricevere l'identificativo di click. `fbclid` è ora gestito dalla lista dei parametri preservati. `InstallationManager` copia il `.htaccess` del framework nei nuovi progetti; nei progetti già installati la regola va rimossa a mano.

**File modificati**:
- **`.htaccess`**: rimossa la regola di redirect su `fbclid`
- **`Config/config.php`**, **`Core/HelperClasses/Config.php`**: aggiunte le costanti `PRESERVED_QUERY_STRING_PARAMETERS` e `RESOURCE_CACHE_MAX_AGE`
- **`Public/index.php`**: rimossi gli header `Pragma: cache` e `Cache-control: public`
- **`Core/HelperClasses/Dispatcher.php`**: nuovo parametro opzionale `?Config $customConfig` nel costruttore; la condizione di riscrittura, estratta nel metodo privato `hasQueryStringToParse()`, è limitata a `GET` e `HEAD` ed esclude i parametri preservati; `reloadWithParsedQueryString()` riceve la `Request` del dispatcher; `parseActionArguments()` è chiamato anche per le action senza parametri; il nuovo metodo privato `getCallableArguments()` rimuove gli elementi vuoti in coda per i `CallableController`
- **`Core/HelperClasses/Dispatcher/ActionArgumentsParser.php`**: unione della query string con gli argomenti del percorso; `cleanArrayShift()` sostituito da `removeLeadingEmptyArguments()`; il nuovo metodo privato `convertArgumentKey()` converte in camelCase il solo nome base delle chiavi con parentesi, ricostruite con `parse_str()`
- **`Core/HelperClasses/Dispatcher/RouteResolver.php`**: `parsePath()` rimuove un solo slash finale; il nuovo metodo privato `buildPathFromParts()` conserva lo slash dell'elemento vuoto in coda; `injectDefaultController()` non inietta l'action di default invece di rimuoverla con `array_pop()`
- **`Core/HelperClasses/Dispatcher/ResourceMaker.php`**: il nuovo metodo privato `sendCacheHeaders()` imposta `Cache-Control` ed `Expires` e rimuove `Pragma`
- **`Core/Services/RouterService.php`**: `reloadWithParsedQueryString()` accetta un `?Config $customConfig` opzionale, riscrive la root nel percorso predefinito, mantiene nella query string i parametri preservati e riscrive gli array con i nuovi metodi privati `appendQueryArguments()`, `isScalarList()` e `appendQueryArgument()`
- **`Tests/Core/HelperClasses/DispatcherTest.php`**: aggiunti `testPostWithQueryStringDoesNotReload()`, `testPathWithTrailingEmptyParameter()`, `testGetWithOnlyPreservedQueryStringDoesNotReload()`, `testPathWithMultipleTrailingSlashes()`, `testPathWithEmptyValueFollowedByOtherParameters()` e `testPathWithNestedArrayParameters()`; lo stub di `Config` restituisce i parametri preservati
- **`Tests/Core/Services/RouterServiceTest.php`**: aggiunti `testReloadWithParsedQueryStringHandlesArrayValues()`, `testReloadWithParsedQueryStringHandlesNestedArrayValues()`, `testReloadWithParsedQueryStringOnRootPath()` e `testReloadWithParsedQueryStringExcludesPreservedParameters()`
- **`Tests/Core/HelperClasses/RouterTest.php`**, **`Tests/Core/HelperClasses/ResourceMakerTest.php`**: lo stub di `Config` restituisce le nuove costanti
- **`Tests/Console/Services/Installation/InstallationManagerTest.php`**: il `.htaccess` di prova è allineato a quello del framework
- **`docs/configuration-reference.md`**: documentate le nuove costanti

### ✅ Backward Compatibility

- **Nessun Breaking Change**: i nuovi parametri di `Dispatcher::__construct()` e `RouterService::reloadWithParsedQueryString()` sono opzionali, e le nuove costanti hanno un valore di default nel `config.php` del framework.
- **Cambiamento di comportamento osservabile**: le richieste `POST`, `PUT`, `PATCH` e `DELETE` con query string raggiungono il controller invece di essere reindirizzate; i parametri preservati restano nella query string invece di essere spostati nel percorso.
- **Cambiamento di comportamento osservabile**: `$request->query` contiene ora, con le chiavi in camelCase, anche gli argomenti delle action senza parametri e i parametri della query string delle richieste non reindirizzate. Il codice che lo legge con le chiavi originali (`sort_order`) in questi casi deve usare il nome in camelCase (`sortOrder`) o leggere `$_GET`, che resta invariato.
- **Cambiamento di comportamento osservabile**: le pagine generate dai controller non sono più marcate come `Cache-Control: public` e mantengono gli header anti-cache di `session_start()`; le risorse statiche sono invece memorizzabili in cache per `RESOURCE_CACHE_MAX_AGE` secondi.
- **Cambiamento di comportamento osservabile**: nel percorso generato dalla riscrittura le chiavi sono codificate con `urlencode()`.

---

## [12.11.0] - 2026-10-18 - Vettore d'Inizializzazione per Ogni Proprietà Cifrata

Minor release che rivede la cifratura delle proprietà delle entità. Ogni proprietà cifrata può ora avere un proprio vettore d'inizializzazione, rigenerato a ogni salvataggio, al posto di quello condiviso da tutte le proprietà cifrate della riga, che viene deprecato. Il rilascio corregge inoltre il riuso del vettore condiviso negli update, la perdita dei valori cifrati `''` e `'0'` in lettura e adotta `random_bytes()` per la generazione dei vettori.

### ✨ Nuove Funzionalità

#### `Orm/BaseClasses/BaseEntity` — vettore d'inizializzazione per proprietà

Una proprietà cifrata usa come vettore d'inizializzazione la proprietà con lo stesso nome seguito dal suffisso `InitializationVector` (per esempio `privateKeyInitializationVector`, colonna `private_key_initialization_vector`), se l'entità la dichiara. A ogni salvataggio della proprietà l'ORM genera un nuovo vettore e lo scrive insieme al valore cifrato: proprietà diverse e versioni successive della stessa proprietà non condividono mai il vettore, e un'entità caricata solo in parte può essere salvata senza rendere illeggibili le proprietà cifrate non caricate.

In lettura il valore viene decifrato con il vettore proprio o, se questo è `NULL` o assente, con quello condiviso: le righe scritte prima dell'adozione del vettore proprio restano leggibili e vengono ricifrate al primo salvataggio.

- **`Config/config.php`**: nuova costante `ENCRYPTED_PROPERTY_INITIALIZATION_VECTOR_SUFFIX` (default `"InitializationVector"`), esposta come `Config::$encryptedPropertyInitializationVectorSuffix`
- **`BaseEntity::getPropertyInitializationVectorName()`**: nuovo metodo pubblico, restituisce il nome della proprietà che contiene il vettore di una proprietà cifrata, il vettore proprio se dichiarato e altrimenti quello condiviso
- **`BaseEntity::isInitializationVector()`**: riconosce anche i vettori propri delle proprietà cifrate, che il `DataMapper` esclude quindi dai valori ordinari come già faceva per il vettore condiviso

### 🛡️ Sicurezza

#### `Orm/HelperClasses/DataMapper::parseSingleProperty()` — vettore d'inizializzazione riusato negli update

Il vettore condiviso veniva generato solo se l'entità non ne aveva già uno: a ogni update le proprietà cifrate venivano ricifrate con lo stesso vettore e la stessa chiave. Con `AES-256-CBC` questo rivela quando due versioni di un campo iniziano con gli stessi 16 byte; con modalità a flusso come CTR esporrebbe il contenuto. Il vettore viene ora rigenerato a ogni salvataggio. Fa eccezione il vettore condiviso di un'entità caricata solo in parte: se una delle proprietà cifrate che lo usano non è inizializzata, non verrebbe ricifrata e diventerebbe illeggibile, quindi il vettore caricato viene mantenuto, come nelle versioni precedenti. Con il vettore condiviso il rischio resta inoltre tra proprietà diverse della stessa riga, che lo condividono per costruzione: per eliminarlo va adottato il vettore per proprietà, che non ha eccezioni perché ogni vettore viene scritto insieme alla sua proprietà. L'eccezione sarà rimossa nella 13.0.0 insieme al vettore condiviso.

#### `Core/HelperClasses/Encryptor::createInitializationVector()` — `random_bytes()` al posto di `openssl_random_pseudo_bytes()`

I vettori d'inizializzazione sono ora generati con `random_bytes()`, il generatore crittograficamente sicuro standard di PHP, che non dipende dall'estensione OpenSSL e solleva un'eccezione se non può produrre byte sicuri. `openssl_random_pseudo_bytes()` era già sicura dalla PHP 7.4 in poi: si tratta di un rafforzamento, non della correzione di vettori deboli.

### 🐛 Bug Fix

#### `Orm/BaseClasses/BaseResultSet::convertToBaseEntity()` — valori cifrati `''` e `'0'` letti come testo cifrato

Il risultato di `Encryptor::decryptString()` era scelto con l'operatore `?:`, che scarta tutti i valori falsy e non solo il `false` restituito in caso di errore: una proprietà cifrata con valore `''` o `'0'` veniva idratata con il testo cifrato. Il valore decifrato viene ora scartato solo se è `false`.

**File modificati**:
- **`Config/config.php`**, **`Core/HelperClasses/Config.php`**: aggiunta la costante `ENCRYPTED_PROPERTY_INITIALIZATION_VECTOR_SUFFIX`
- **`Core/HelperClasses/Encryptor.php`**: `createInitializationVector()` usa `random_bytes()`
- **`Orm/BaseClasses/BaseEntity.php`**: aggiunto `getPropertyInitializationVectorName()`; `isEncryptedProperty()` verifica il vettore della singola proprietà; `isInitializationVector()` riconosce i vettori propri
- **`Orm/BaseClasses/BaseResultSet.php`**: la decifratura, estratta nel nuovo metodo privato `decryptValue()`, usa il vettore proprio con ripiego su quello condiviso e scarta il risultato solo se è `false`
- **`Orm/HelperClasses/DataMapper.php`**: `parseSingleProperty()` usa il vettore della singola proprietà e lo rigenera a ogni salvataggio; il nuovo metodo privato `initializationVectorIsRenewable()` mantiene il vettore caricato quando una delle proprietà cifrate che lo usano non è inizializzata
- **`TestsApplication/Entities/EntityWithOwnInitializationVectors.php`**: nuova entità con due proprietà cifrate, i rispettivi vettori e il vettore condiviso
- **`Tests/Orm/BaseClasses/BaseEntityTest.php`**: aggiunto `testPropertyInitializationVectorName()`
- **`Tests/Orm/HelperClasses/DataMapperTest.php`**: aggiunti `testInsertEncryptsEachPropertyWithItsOwnInitializationVector()` e `testUpdateRewritesOnlyInitializationVectorOfSavedProperty()`, che falliscono con il vettore condiviso, e `testUpdatePartiallyLoadedEntityKeepsSharedInitializationVector()`, che fallisce se il vettore condiviso viene rigenerato anche con una proprietà cifrata non caricata; `testSaveNewEntityWithEncryptedPropertyOne()`, `testSaveNewEntityWithEncryptedPropertyTwo()` e `testSaveEntityWithNullEncryptedPropertyKeepsNull()` verificano che l'update scriva un vettore nuovo
- **`Tests/Orm/ResultSets/ResultSetMysqlTest.php`**: aggiunti `testFetchWithFalsyEncryptedPropertyValues()`, `testFetchWithOwnInitializationVectors()` e `testFetchWithOwnInitializationVectorFallsBackToSharedInitializationVector()`
- **`Tests/Orm/BaseClasses/BaseModelTest.php`**, **`Tests/Orm/ExtendedClasses/DependentModelTest.php`**, **`Tests/Orm/ExtendedClasses/SelfDependentModelTest.php`**, **`Tests/Orm/JoinEagerLoadingTest.php`**: lo stub di `Config` restituisce il suffisso del vettore
- **`docs/orm.md`**: sezione "Proprietà Cifrate" riscritta con il vettore per proprietà, il vettore condiviso deprecato, la procedura di migrazione e le query sulle colonne cifrate
- **`docs/configuration-reference.md`**: documentata `ENCRYPTED_PROPERTY_INITIALIZATION_VECTOR_SUFFIX`
- **`docs-phpdoc/`**: rigenerate le pagine di `BaseEntity`, `BaseResultSet`, `ReferencedEntity`, `SelfReferencedEntity` e `DataMapper` e l'indice di ricerca

### ⚠️ Deprecazioni

- **Vettore d'inizializzazione condiviso** (`initializationVector`): deprecato dalla versione 12.11.0, sarà rimosso nella versione 13.0.0. Dichiarare per ogni proprietà cifrata la proprietà `<proprietà>InitializationVector` e la relativa colonna, seguendo la procedura di migrazione in `docs/orm.md`. Con il vettore condiviso sarà rimossa anche l'eccezione che lo mantiene sulle entità caricate solo in parte. Non viene emesso alcun avviso a runtime.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le entità che dichiarano solo `initializationVector` continuano a funzionare con il vettore condiviso, e i dati esistenti restano leggibili senza migrazione.
- **Cambiamento di comportamento osservabile**: il vettore condiviso viene rigenerato a ogni salvataggio, salvo che una delle proprietà cifrate che lo usano non sia inizializzata, e le proprietà cifrate sono ricifrate con il nuovo vettore; per lo stesso motivo un vettore impostato a mano sull'entità prima del salvataggio viene sostituito, se tutte le proprietà cifrate che lo usano sono inizializzate.
- **Limitazione invariata**: se un'entità che usa il vettore condiviso viene caricata senza la colonna del vettore e con solo alcune delle proprietà cifrate, il salvataggio genera un vettore nuovo e le proprietà cifrate non caricate non sono più leggibili, come nelle versioni precedenti. Il vettore per proprietà non ha questa limitazione.
- **Lettura**: le proprietà cifrate con valore `''` o `'0'` vengono ora restituite decifrate.

---

## [12.10.2] - 2026-10-18 - Autoload dei Tipi Nativi e Cache di Reflection nei Punti Rimanenti dell'ORM

Patch che completa la 12.10.0 e la 12.10.1, estendendo il controllo sui tipi nativi e la cache dei metadati di reflection ai punti dell'ORM che non eseguono il controllo per ogni riga, ma per ogni classe di entità o per ogni query.

### 🚀 Performance

#### `Orm/BaseClasses/BaseEntity`, `Orm/BaseClasses/BaseAdapter`, `Orm/ExtendedClasses/DependentModel`, `Orm/HelperClasses/Cache` — autoload dei nomi dei tipi nativi

Come nei punti corretti dalla 12.10.1, questi controlli passavano il nome del tipo di ogni proprietà a `is_subclass_of()`, e per le proprietà di tipo nativo l'autoloader veniva invocato con nomi come `int` o `string`, eseguendo un `file_exists()` che fallisce sempre. I controlli verificano ora che il tipo non sia nativo prima di confrontarlo con una classe:

- `BaseEntity::getForeignKeyPropertyNames()`, alla prima istanziazione di ogni classe di entità;
- `BaseEntity::forceForeignKeyPropertySet()`, per coerenza con gli altri controlli: il ramo è raggiunto solo per le proprietà con un indice di foreign key in attesa di risoluzione, che sono sempre entità;
- `BaseAdapter::buildJoinedColumns()`, per ogni colonna delle entità in join;
- `DependentModel::buildPropertiesConditions()`, per ogni proprietà usata come condizione nelle query per proprietà;
- `Cache`, durante la costruzione della cache delle foreign key, per ogni proprietà di ogni entità dei moduli.

Un tipo nativo non può essere un'entità, quindi il risultato dei controlli non cambia.

#### `Orm/HelperClasses/Cache` — reflection delle entità ricreata

La costruzione della cache delle foreign key istanziava una `\ReflectionClass` per ogni entità dei moduli. Usa ora `BaseEntity::getFinalClassReflectionProperties()`, introdotto nella 12.10.0, filtrando le proprietà `protected` come prima: le proprietà lette restano le stesse e i metadati sono condivisi con il resto dell'ORM.

**File modificati**:
- **`Orm/BaseClasses/BaseEntity.php`**: controllo `isBuiltin()` in `getForeignKeyPropertyNames()` e `forceForeignKeyPropertySet()`
- **`Orm/BaseClasses/BaseAdapter.php`**: controllo `isBuiltin()` in `buildJoinedColumns()`
- **`Orm/ExtendedClasses/DependentModel.php`**: controllo `isBuiltin()` in `buildPropertiesConditions()`
- **`Orm/HelperClasses/Cache.php`**: proprietà lette da `BaseEntity::getFinalClassReflectionProperties()` e controllo `isBuiltin()` nella costruzione della cache delle foreign key
- **`Tests/Orm/BaseClasses/BaseEntityTest.php`**: in `testBuiltinPropertiesDoNotAutoloadTypeNames()` l'entità è istanziata dopo la registrazione dell'autoloader di controllo, così che il test copra anche la ricerca delle foreign key nel costruttore. Fallisce senza il controllo in `getForeignKeyPropertyNames()`, se la classe non è già stata istanziata da un test precedente
- **`docs-phpdoc/`**: rigenerata la pagina di `Cache` (numeri di riga)

### ✅ Backward Compatibility

- **Nessun Breaking Change**: firme e comportamento invariati.

---

## [12.10.1] - 2026-10-18 - Autoload Superfluo sui Tipi Nativi delle Proprietà delle Entità

Patch che elimina il principale costo a runtime dell'ORM: per ogni proprietà di tipo nativo (`int`, `string`, `float`, `bool`) l'idratazione, l'assegnazione, `toArray()` e il salvataggio di un'entità invocavano l'autoloader con il nome del tipo, e ogni invocazione cercava su disco un file inesistente.

### 🚀 Performance

#### `Orm/BaseClasses/BaseEntity` e `Orm/HelperClasses/DataMapper` — autoload dei nomi dei tipi nativi

Per capire se una proprietà fosse una foreign key o un tipo custom, l'ORM passava il nome del suo tipo a `is_subclass_of()` e `is_a(..., true)`. Quando ricevono una stringa, le due funzioni caricano la classe se non è già definita: per i tipi nativi l'autoloader veniva quindi invocato con nomi come `int` o `string`. Con l'autoloader del framework ogni invocazione crea un `Autoloader` ed esegue un `file_exists()` che fallisce sempre, un esito che PHP non conserva nella sua cache. Per un'entità con 10 colonne scalari, idratata e poi letta, modificata e convertita con `toArray()`, l'autoloader veniva invocato circa 23 volte per riga.

I controlli verificano ora che il tipo non sia nativo prima di confrontarlo con una classe:

- `switchSettingType()`, eseguito a ogni assegnazione e quindi per ogni colonna idratata;
- `isCustomType()`, eseguito dal tracciamento delle modifiche a ogni assegnazione;
- `parsePropterty()`, eseguito per ogni proprietà da `toArray()`;
- `DataMapper::parseSingleProperty()`, eseguito per ogni proprietà salvata.

Un tipo nativo non può essere né un'entità né un tipo custom, quindi il risultato dei controlli non cambia.

Misurato con l'autoloader del framework su un'entità con 10 colonne scalari (idratazione, due letture, un'assegnazione e `toArray()` per riga), il tempo per riga passa da ~570–710 µs a ~37 µs. Il guadagno effettivo dipende dal costo di `file_exists()` sul filesystem in uso ed è massimo su Windows e su filesystem sincronizzati o di rete.

**File modificati**:
- **`Orm/BaseClasses/BaseEntity.php`**: controllo `isBuiltin()` in `switchSettingType()`, `isCustomType()` e `parsePropterty()`
- **`Orm/HelperClasses/DataMapper.php`**: controllo `isBuiltin()` in `parseSingleProperty()`
- **`Tests/Orm/BaseClasses/BaseEntityTest.php`**: aggiunto `testBuiltinPropertiesDoNotAutoloadTypeNames()`, che registra un autoloader e verifica che assegnazioni e `toArray()` su proprietà native non richiedano classi senza namespace. Fallisce contro l'implementazione precedente
- **`Tests/Orm/HelperClasses/DataMapperTest.php`**: aggiunto `testSaveDoesNotAutoloadBuiltinTypeNames()`, la stessa verifica sul salvataggio. Fallisce contro l'implementazione precedente
- **`docs-phpdoc/`**: rigenerate le pagine di `BaseEntity`, `ReferencedEntity` e `SelfReferencedEntity` (numeri di riga)

### ✅ Backward Compatibility

- **Nessun Breaking Change**: firme e comportamento invariati.
- **Autoloader personalizzati**: un autoloader registrato dall'applicazione non riceve più richieste per i nomi dei tipi nativi.

---

## [12.10.0] - 2026-10-17 - Cache dei Metadati di Reflection delle Entità

Minor release che riduce il costo a runtime dell'ORM: gli oggetti `\ReflectionClass` e `\ReflectionProperty` delle entità, finora ricreati a ogni istanziazione, lettura, scrittura, salvataggio e idratazione, sono ora costruiti una sola volta per classe e riutilizzati per tutta la durata della richiesta. La cache è esposta da tre nuovi metodi statici pubblici di `BaseEntity`, usati da tutte le componenti dell'ORM che leggevano la struttura delle entità.

### ✨ Nuove Funzionalità

#### `Orm/BaseClasses/BaseEntity` — `getReflectionClass()`, `getReflectionProperty()` e `getFinalClassReflectionProperties()`

I tre metodi accettano il nome di una classe di entità o un'istanza (`string|BaseEntity`) e restituiscono metadati memorizzati in cache statiche indicizzate per classe:

- `getReflectionClass()` restituisce la `\ReflectionClass` dell'entità.
- `getReflectionProperty()` restituisce la `\ReflectionProperty` della proprietà indicata.
- `getFinalClassReflectionProperties()` restituisce, indicizzate per nome, le proprietà dichiarate in classi non astratte (quelle che `checkFinalClassReflectionProperty()` riconosce come colonne dell'entità), nell'ordine di dichiarazione.

Chiamate successive per la stessa classe restituiscono le stesse istanze, in qualunque ordine i tre metodi vengano invocati.

### 🚀 Performance

#### `Orm/BaseClasses/BaseEntity` — reflection ricreata a ogni istanziazione e a ogni accesso alle proprietà

Il costruttore istanziava una `\ReflectionClass` e scorreva tutte le proprietà per individuare le foreign key; `__get()` e `__set()` (tramite `checkFinalClassProperty()`, `forceForeignKeyPropertySet()` e `switchSettingType()`) creavano una nuova `\ReflectionProperty` a ogni accesso; `toArray()` ripeteva la scansione completa delle proprietà. L'elenco delle foreign key è ora calcolato una sola volta per classe e tutti gli accessi usano i metadati in cache. `forceForeignKeyPropertySet()` legge inoltre la reflection solo quando la proprietà non è valorizzata e ha un indice di foreign key in attesa di risoluzione, invece che a ogni lettura.

#### `Orm/BaseClasses/BaseResultSet`, `Orm/HelperClasses/DataMapper`, `Orm/BaseClasses/BaseModel`, `Orm/BaseClasses/BaseAdapter`, `Orm/ExtendedClasses/DependentModel` — reflection ricreata per ogni riga e per ogni proprietà

L'idratazione dei risultati creava una `\ReflectionProperty` per ogni colonna di ogni riga, il salvataggio scansionava tutte le proprietà dell'entità a ogni `save()`, e le query per proprietà e per relazione ricreavano la reflection a ogni chiamata. Tutti questi punti usano ora i metodi di `BaseEntity`; nell'idratazione il nome della colonna del vettore di inizializzazione è calcolato una volta per riga invece che per ogni colonna.

### 🐛 Bug Fix

#### `Orm/BaseClasses/BaseResultSet::convertToBaseEntity()` — colonna del vettore di inizializzazione assente dal risultato

Per una proprietà cifrata con valore non nullo, l'entità principale leggeva la colonna del vettore di inizializzazione senza verificarne la presenza: se la query non la selezionava, l'accesso sollevava il warning `Undefined property` su `\stdClass`. Il controllo `isset()` già presente nell'idratazione delle entità collegate è ora applicato anche all'entità principale; in assenza del vettore il valore è restituito così com'è.

### ♻️ Refactoring

#### `Orm/BaseClasses/BaseResultSet::hydrateRelatedEntity()` e `Orm/ExtendedClasses/ReferencedEntity::toArray()` — rimozione della logica duplicata

`hydrateRelatedEntity()` duplicava `convertToBaseEntity()` ed è stato rimosso: l'idratazione delle entità collegate usa ora `convertToBaseEntity()`, che accetta la classe dell'entità come secondo parametro opzionale (`?string $entityClass = null`, di default il tipo di ritorno del result set). `ReferencedEntity::toArray()` duplicava `BaseEntity::toArray()` e ora vi aggiunge soltanto le collezioni.

**File modificati**:
- **`Orm/BaseClasses/BaseEntity.php`**: aggiunte le cache statiche e i metodi `getReflectionClass()`, `getReflectionProperty()` e `getFinalClassReflectionProperties()`; foreign key calcolate una volta per classe; `checkFinalClassProperty()`, `forceForeignKeyPropertySet()`, `switchSettingType()` e `toArray()` usano i metadati in cache
- **`Orm/BaseClasses/BaseResultSet.php`**: `convertToBaseEntity()` accetta la classe dell'entità, usa la reflection in cache e verifica la presenza della colonna del vettore di inizializzazione; rimosso `hydrateRelatedEntity()`
- **`Orm/BaseClasses/BaseModel.php`**: risoluzione dei percorsi di relazione, `appendRelationJoin()` e costruzione delle condizioni per proprietà con la reflection in cache
- **`Orm/BaseClasses/BaseAdapter.php`**: `buildJoinedColumns()` scorre le proprietà in cache
- **`Orm/ExtendedClasses/DependentModel.php`**: `buildPropertiesConditions()` usa la reflection in cache
- **`Orm/ExtendedClasses/ReferencedEntity.php`**: `toArray()` delega a `BaseEntity::toArray()`
- **`Orm/HelperClasses/DataMapper.php`**: `parseValues()` scorre le proprietà in cache, già filtrate; rimosso il filtro corrispondente da `propertyIsParsable()`
- **`Tests/Orm/BaseClasses/BaseEntityTest.php`**: aggiunti `testReflectionMetadataIsCachedPerEntityClass()` e `testReflectionPropertyCachedBeforeFinalClassPropertiesIsReused()`, che verifica che la `\ReflectionProperty` ottenuta prima della scansione delle proprietà non venga sostituita da un'altra istanza; il `setUp()` registra un `BaseAdapter` di default, senza il quale la classe di test falliva se eseguita da sola
- **`Tests/Orm/ResultSets/ResultSetMysqlTest.php`**: il `setUp()` registra un `BaseAdapter` di default, per lo stesso motivo
- **`TestsApplication/Entities/ReflectionCacheSample.php`**: nuova entità usata solo dal test sull'ordine di accesso alla cache, perché le cache statiche non sono già popolate da altri test
- **`docs/performance.md`**: aggiunta la sezione "Cache dei Metadati di Reflection"
- **`docs/join-eager-loading.md`**: i riferimenti a `hydrateRelatedEntity()` sostituiti con `convertToBaseEntity()`
- **`docs-phpdoc/`**: rigenerate le pagine di `BaseEntity`, `BaseResultSet`, `ReferencedEntity`, `SelfReferencedEntity` e `DataMapper` e l'indice di ricerca

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le firme pubbliche esistenti sono invariate; i tre metodi di `BaseEntity` sono aggiunte, e il nuovo parametro di `convertToBaseEntity()`, metodo privato, è opzionale.
- **Cambiamento di comportamento osservabile**: un risultato che contiene una proprietà cifrata ma non la colonna del vettore di inizializzazione non solleva più un warning.

---

## [12.9.1] - 2026-10-17 - Esclusione di un'Entità nelle Query per Relazione e per Padre

Patch che corregge `DependentModel::getOtherEntityCollectionByEntity()` e `SelfDependentModel::getOtherEntityCollectionByParent()`, i metodi che restituiscono le entità collegate alla stessa entità (o allo stesso padre) di un'entità data, esclusa quest'ultima: la query generata faceva riferimento a una colonna inesistente, e il primo dei due metodi perdeva anche il valore dell'entità esclusa e non accettava `null`.

### 🐛 Bug Fix

#### `Orm/ExtendedClasses/DependentModel::getOtherEntityCollectionByEntity()` e `Orm/ExtendedClasses/SelfDependentModel::getOtherEntityCollectionByParent()` — condizione di esclusione sulla colonna `id_id`

La condizione che esclude l'entità passata veniva aggiunta con `appendCondition('id', ComparisonOperator::notEqual, Placeholder::placeholder, true)`. Il quarto parametro indica una foreign key, il cui nome colonna riceve il suffisso `Id` (`NotationManager::convertPropertyNameToColumnName()`): la condizione diventava `id_id <> ?`, su una colonna che nella tabella non esiste, e la query falliva con un errore SQL. La condizione è ora generata sulla colonna `id`, come in `BaseModel::getOtherEntityCollection()`.

#### `Orm/ExtendedClasses/DependentModel::getOtherEntityCollectionByEntity()` — valore dell'entità esclusa perso

Quando `$baseEntity` era valorizzata, il suo valore e il suo tipo sostituivano gli array `$bindValues` e `$bindTypes` invece di esservi aggiunti: la query aveva due placeholder (`id <> ? AND ..._id = ?`) e un solo valore, con un errore sul numero dei parametri o, a seconda del driver, l'entità di riferimento legata al placeholder dell'esclusione. I due valori sono ora entrambi legati, nell'ordine dei placeholder.

#### `Orm/ExtendedClasses/DependentModel::getOtherEntityCollectionByEntity()` — `null` non accettato

Il metodo prevede un ramo per `$baseEntity === null`, che genera la condizione `..._id IS NULL`, ma il parametro era dichiarato `BaseEntity`: passare `null` sollevava un `TypeError` prima di eseguire il metodo, e il ramo non era raggiungibile. Il parametro è ora `?BaseEntity $baseEntity = null`, come `$parentEntity` in `SelfDependentModel::getOtherEntityCollectionByParent()`.

I test esistenti verificavano solo il numero delle chiamate ad `appendCondition()`, senza controllarne gli argomenti né i valori passati a `DataMapper::find()`. Inoltre `testGetOtherEntityCollectionByEntityWithNullEntity()`, nonostante il nome, passava un'entità invece di `null`.

**File modificati**:
- **`Orm/ExtendedClasses/DependentModel.php`**: `getOtherEntityCollectionByEntity()` genera la condizione di esclusione sulla colonna `id`, aggiunge valore e tipo di `$baseEntity` ai bind invece di sostituirli e accetta `?BaseEntity $baseEntity = null`
- **`Orm/ExtendedClasses/SelfDependentModel.php`**: `getOtherEntityCollectionByParent()` genera la condizione di esclusione sulla colonna `id`
- **`Tests/Orm/ExtendedClasses/DependentModelTest.php`**: `testGetOtherEntityCollectionByEntity()` e `testGetOtherEntityCollectionByEntityWithNullEntity()` verificano gli argomenti di ogni chiamata ad `appendCondition()` e i valori e i tipi passati a `find()`; il secondo passa ora `null`. Entrambi falliscono contro l'implementazione precedente
- **`Tests/Orm/ExtendedClasses/SelfDependentModelTest.php`**: `testGetOtherEntityCollectionByParent()` verifica gli argomenti di `appendCondition()` e di `find()`; aggiunto `testGetOtherEntityCollectionByParentWithNullParent()`. Entrambi falliscono contro l'implementazione precedente
- **`docs/orm.md`**: documentati `getOtherEntityCollectionByEntity()` nella sezione "Metodi per Relazioni" e `getOtherEntityCollectionByParent()` nella sezione "Query Gerarchiche"
- **`docs-phpdoc/`**: rigenerate le pagine di `DependentModel` e `SelfDependentModel`, che la eredita (firma di `getOtherEntityCollectionByEntity()`)

### ✅ Backward Compatibility

- **Nessun Breaking Change per le chiamate**: la firma di `getOtherEntityCollectionByEntity()` passa da `BaseEntity $baseEntity` a `?BaseEntity $baseEntity = null`, un allargamento compatibile con tutte le chiamate esistenti.
- **Sottoclassi che ridefiniscono il metodo**: un override che dichiara ancora `BaseEntity $baseEntity` restringe il tipo del parametro e PHP lo rifiuta con un errore fatale al caricamento della classe; va allineato a `?BaseEntity $baseEntity = null`.
- **Cambiamento di comportamento osservabile**: i due metodi, che prima fallivano con un errore SQL, restituiscono ora le entità attese.

---

## [12.9.0] - 2026-10-15 - Valori di Default della Configurazione dal Modulo e Parametri di Sessione e Cifratura con Password in Config

Minor release che risolve alla radice il problema delle costanti di configurazione introdotte dopo l'installazione di un progetto: `Config` usa ora come valori di default quelli del `config.php` del modulo SismaFramework, quindi un progetto che aggiorna il framework non deve più aggiungere le nuove costanti al proprio `configFramework.php`. Su questa base, i parametri di `Session` e della cifratura con password di `Encryptor`, che la 12.8.x aveva introdotto come costanti di classe, sono spostati in `Config/config.php`, come tutti gli altri parametri del framework; l'involucro della cifratura con password passa al formato `sisma-pw2`, che dichiara tutti i propri parametri.

### ✨ Nuove Funzionalità

#### `Core/HelperClasses/Config` — valori di default dal `config.php` del modulo

`Config/configFramework.php` viene copiato da `Config/config.php` una sola volta, in fase di installazione: le costanti aggiunte al framework dopo l'installazione mancavano nel progetto, e la prima lettura sollevava `Error: Undefined constant` (vedi la 12.3.0, dove l'aggiunta manuale era documentata come azione richiesta).

Il `config.php` del modulo dichiara ora le costanti nel namespace `SismaFramework\Config`, che corrisponde alla sua posizione nel modulo, e l'installazione lo copia in `configFramework.php` riscrivendo il namespace in `Config`. Entrambi i file possono quindi essere caricati insieme: `Config` cerca ogni costante prima in `Config\` (il progetto) e, se non la trova, carica il `config.php` del modulo e la legge da `SismaFramework\Config\`. Se la costante manca anche lì, l'errore resta `Error: Undefined constant`. Il file del modulo viene caricato solo quando manca una costante: un progetto con la configurazione completa non lo legge mai.

Il default è il valore calcolato nel file del modulo. Per le costanti scalari (durate, iterazioni, algoritmi) è il valore corretto; una costante derivata da altre costanti o da `__DIR__` (path, namespace) avrebbe invece il valore calcolato sulla cartella del modulo e sull'applicazione `Sample`, e va dichiarata nel progetto.

#### `Core/HelperClasses/Session` — durata e rotazione configurabili

La durata e gli attributi del cookie di sessione, il token anti-dirottamento e i parametri della rotazione dell'ID introdotti nella 12.8.2 erano scritti nella classe: per cambiarli bisognava modificare il framework, e l'aggiornamento successivo li riportava al valore originale. Sono ora costanti di configurazione:

- **`SESSION_LIFETIME`** (`3600`): durata del cookie di sessione, a cui `start()` allinea `session.gc_maxlifetime`
- **`SESSION_COOKIE_PATH`** (`/`), **`SESSION_COOKIE_HTTP_ONLY`** (`true`), **`SESSION_COOKIE_SAME_SITE`** (`Lax`): attributi del cookie di sessione, prima modificabili solo con un override di `Session`
- **`SESSION_COOKIE_DOMAIN`** (`""`): attributo `Domain` del cookie. Vuoto, come dalla 12.8.2, il cookie resta legato all'host esatto; impostato su un dominio, la sessione è condivisa con i sottodomini, cosa che la 12.8.2 permetteva solo con un override di `Session`
- **`SESSION_TOKEN_KEY`** (`token`), **`SESSION_TOKEN_HASH_ALGORITHM`** (`sha512`): chiave e algoritmo del token anti-dirottamento, prima ripetuti in `start()` e `isValidSession()`
- **`SESSION_ROTATION_GRACE_SECONDS`** (`30`): periodo in cui un ID già ruotato resta agganciato alla sessione che lo ha sostituito
- **`SESSION_MAXIMUM_ROTATION_HOPS`** (`10`): numero massimo di rotazioni consecutive seguite
- **`SESSION_ROTATED_AT_KEY`** (`__sismaSessionRotatedAt`), **`SESSION_NEXT_SESSION_ID_KEY`** (`__sismaNextSessionId`): chiavi con cui la sessione ruotata registra l'istante della rotazione e il nuovo ID, prima costanti pubbliche di `Session`

#### `Core/HelperClasses/Encryptor` — cifratura con password configurabile e involucro `sisma-pw2`

I parametri della cifratura con password introdotta nella 12.8.0 erano costanti di classe. Sono ora costanti di configurazione:

- **`PASSWORD_KEY_DERIVATION_DEFAULT_ITERATIONS`** (`600000`), **`PASSWORD_KEY_DERIVATION_MINIMUM_ITERATIONS`** (`100000`), **`PASSWORD_KEY_DERIVATION_MAXIMUM_ITERATIONS`** (`10000000`): costo di default e intervallo ammesso di PBKDF2
- **`PASSWORD_KEY_DERIVATION_HASH_ALGORITHM`** (`sha256`), **`PASSWORD_KEY_DERIVATION_SALT_BYTES`** (`16`): hash di PBKDF2 e lunghezza del sale
- **`PASSWORD_ENCRYPTION_ALGORITHM`** (`aes-256-gcm`), **`PASSWORD_ENCRYPTION_INITIALIZATION_VECTOR_BYTES`** (`12`), **`PASSWORD_ENCRYPTION_TAG_BYTES`** (`16`): cifrario e lunghezze di IV e tag
- **`PASSWORD_ENCRYPTION_MINIMUM_TAG_BYTES`** (`12`): lunghezza minima del tag accettata
- **`PASSWORD_ENVELOPE_VERSION`** (`sisma-pw2`), **`PASSWORD_ENVELOPE_SEPARATOR`** (`$`), **`PASSWORD_ENVELOPE_KEY_DERIVATION_PREFIX`** (`pbkdf2-`): definizione del formato dell'involucro. A differenza degli altri parametri, valgono anche in decifratura: cambiarli rende illeggibili gli involucri creati con i valori precedenti finché non vengono ripristinati

L'involucro `sisma-pw1` dichiarava iterazioni e sale ma non il cifrario, e la decifratura confrontava le lunghezze di IV e tag con valori fissi: con questi parametri configurabili, cambiarne uno avrebbe reso indecifrabili gli involucri esistenti. I nuovi involucri usano quindi il formato `sisma-pw2$<cifrario>$pbkdf2-<hash>$<iterazioni>$<sale>$<iv>$<tag>$<dati>`: `decryptWithPassword()` legge cifrario, hash e iterazioni dall'intestazione, IV e tag dai dati, e ricava la lunghezza della chiave dal cifrario. La configurazione decide solo come vengono creati i nuovi involucri, e modificarla non rende indecifrabili quelli esistenti; dalla configurazione vengono letti in decifratura solo i limiti (iterazioni minime e massime, tag minimo), così un involucro alterato non può imporre una derivazione troppo debole o troppo onerosa né indebolire la verifica di integrità troncando il tag. L'intestazione, cifrario compreso, resta autenticata insieme ai dati. Gli involucri `sisma-pw1` non sono più supportati: il formato è stato sostituito il giorno dopo l'uscita della 12.8.0, e continuare a leggerlo avrebbe richiesto di conservare nel codice i suoi parametri fissi.

`encryptWithPassword()` solleva `InvalidArgumentException` anche se la configurazione indica un hash non supportato da `hash_hmac_algos()`, un cifrario che non è un cifrario autenticato supportato da OpenSSL (`aes-128/192/256-gcm`, `-ccm`, `-ocb`, `chacha20-poly1305`) o un tag più corto del minimo.

Anche la lunghezza dei token di `getSimpleRandomToken()`, prima fissa a 16 byte, è ora la costante **`SIMPLE_RANDOM_TOKEN_BYTES`** (`16`); il metodo accetta `?Config $customConfig = null` come gli altri metodi di `Encryptor`.

#### `Security/HttpClasses/Authentication` — token CSRF e campi del form configurabili

I nomi del token CSRF e dei campi da cui `Authentication` legge le credenziali erano scritti nella classe. Sono ora costanti di configurazione:

- **`CSRF_TOKEN_KEY`** (`csrfToken`): chiave di sessione e campo del form del token CSRF, verificati da `checkCsrfToken()`
- **`AUTHENTICATION_IDENTIFIER_FIELD`** (`identifier`), **`AUTHENTICATION_PASSWORD_FIELD`** (`password`), **`AUTHENTICATION_MULTI_FACTOR_CODE_FIELD`** (`code`): campi letti da `checkAuthenticable()`, `checkPassword()` e `checkMultiFactor()`

Il costruttore accetta un `?Config $customConfig = null` opzionale, come le altre classi che leggono la configurazione.

#### `Security/HttpClasses/OAuthAuthentication` — chiave di sessione dello `state` configurabile

La chiave di sessione in cui `getAuthorizationUrl()` salva lo `state` anti-CSRF, e da cui `checkCallback()` lo rilegge, era `oauthState`, scritta nella classe. È ora la costante di configurazione **`OAUTH_STATE_KEY`** (`oauthState`), e la lunghezza dello `state`, prima fissa a 16 byte, è **`OAUTH_STATE_BYTES`** (`16`); il costruttore accetta `?Config $customConfig = null` come `Authentication`. I parametri `error`, `code` e `state` della richiesta di callback restano invariati: sono definiti dal protocollo OAuth 2.0.

### 🛡️ Sicurezza

#### `Security/HttpClasses/Authentication::checkCsrfToken()` — confronto del token non a tempo costante

Il token inviato dal form era confrontato con quello in sessione tramite `===`, il cui tempo di esecuzione dipende dalla posizione del primo carattere diverso. Il confronto usa ora `hash_equals()`, come già `checkOAuthState()` di `OAuthAuthentication` e `Session::isValidSession()`. La documentazione di `OAuthAuthentication` affermava già che i due controlli seguivano lo stesso schema: ora è vero.

### ♻️ Refactoring

#### `Core/HelperClasses/Session` — rotazione dell'ID con nomi espressivi

`followRotation()` e `rotate()`, introdotti nella 12.8.2 con due docblock esplicativi, sono sostituiti da `followRotationChainOfPresentedId()` e `rotateIdKeepingPreviousSessionDuringGracePeriod()`, scomposti in `isCurrentSessionRotated()`, `isRotationStillFollowable()`, `replaceWithEmptySession()`, `markCurrentSessionAsRotatedTo()` e `switchToSession()`. I docblock sono rimossi. Il comportamento non cambia.

### 📖 Documentazione

#### `docs/configuration-reference.md` — esempi di configurazione errati

- Gli esempi "Configurazione Minimale" e "Configurazione Completa per Produzione" terminavano con `require_once 'config.defaults.php'`, un file che non esiste: la riga è rimossa, e l'esempio minimale spiega quali costanti possono essere omesse grazie ai valori di default del modulo.
- L'esempio di produzione e la sezione "Configurazione Sicura" suggerivano `ENCRYPTION_ALGORITHM = 'AES-256-GCM'`: `encryptString()` non passa il tag di autenticazione a `openssl_encrypt()`, che con GCM emette un warning e restituisce `false`, quindi la cifratura delle proprietà falliva. Il suggerimento è rimosso e sostituito da una nota.

#### `docs/security.md` — algoritmi deboli suggeriti per `SIMPLE_HASH_ALGORITHM`

L'esempio di configurazione proponeva `md5` e `sha1` come alternative a `sha256`. Sono sostituiti da `sha384`, `sha512` e `sha3-256`, con una nota che sconsiglia gli algoritmi vulnerabili alle collisioni e ricorda di usare `getBlowfishHash()` per le password.

#### `docs/security.md` — esempio del token CSRF salvato nella chiave sbagliata

L'esempio di `getSimpleRandomToken()` salvava il token CSRF in `$_SESSION['csrf_token']`, mentre `checkCsrfToken()` lo cerca in `csrfToken`: un'applicazione che seguiva l'esempio non superava mai il controllo. L'esempio usa ora `Session::setItem('csrfToken', ...)`. Corretto anche il token d'esempio, lungo 40 caratteri invece di 32.

**File modificati**:
- **`Config/config.php`**: namespace `SismaFramework\Config`; aggiunte le costanti `SESSION_*`, `PASSWORD_*`, `SIMPLE_RANDOM_TOKEN_BYTES`, `CSRF_TOKEN_KEY`, `AUTHENTICATION_*` e `OAUTH_STATE_*` elencate sopra
- **`Config/openssl.cnf`**: nuovo file con la configurazione OpenSSL minimale usata quando `OPENSSL_CONFIG_PATH` non è valorizzata, prima contenuta nella costante `Encryptor::MINIMAL_OPENSSL_CONFIG`
- **`Core/HelperClasses/Config.php`**: aggiunto `getProjectOrFrameworkValue()`, che legge la costante del progetto o, in sua assenza, quella del modulo; aggiunte le proprietà delle nuove costanti
- **`Core/HelperClasses/Session.php`**: durata e attributi del cookie, token e parametri della rotazione letti da `Config`; il calcolo del token, prima ripetuto in `start()` e `isValidSession()`, è estratto in `getClientFingerprint()`; rimosse le costanti pubbliche `ROTATION_GRACE_SECONDS`, `ROTATED_AT_KEY` e `NEXT_SESSION_ID_KEY` e la costante privata `MAXIMUM_ROTATION_HOPS`; rotazione scomposta come descritto sopra
- **`Core/HelperClasses/Encryptor.php`**: involucro `sisma-pw2` con parametri letti da `Config`, senza supporto ai `sisma-pw1`; configurazione OpenSSL di ripiego letta da `Config/openssl.cnf` invece che scritta in un file temporaneo; rimosse le costanti pubbliche `PASSWORD_KEY_DERIVATION_DEFAULT_ITERATIONS` e `PASSWORD_KEY_DERIVATION_MINIMUM_ITERATIONS`, tutte le costanti private (parametri e formato dell'involucro, `MINIMAL_OPENSSL_CONFIG`) e il metodo `getMinimalOpensslConfigPath()`; `encryptWithPassword()` accetta `?int $iterations = null` e `?Config $customConfig = null`, `decryptWithPassword()` e `getSimpleRandomToken()` accettano `?Config $customConfig = null`; `getSimpleRandomToken()` legge la lunghezza del token da `Config`
- **`Security/HttpClasses/Authentication.php`**: `checkCsrfToken()`, `checkAuthenticable()`, `checkPassword()` e `checkMultiFactor()` leggono i nomi del token e dei campi da `Config`; `switchMultiFactorOptions()` riceve il codice come argomento invece di rileggerlo dalla richiesta; `checkCsrfToken()` confronta i token con `hash_equals()`; il costruttore accetta `?Config $customConfig = null`
- **`Security/HttpClasses/OAuthAuthentication.php`**: `getAuthorizationUrl()` e `checkCallback()` leggono chiave di sessione e lunghezza dello `state` da `Config`; il costruttore accetta `?Config $customConfig = null`
- **`Console/Services/Installation/InstallationManager.php`**: `copyConfigFolder()` riscrive il namespace del file copiato in `Config`
- **`TestsApplication/HelperClasses/ConfigWithUndeclaredParameter.php`**: nuova fixture con un parametro senza costante né nel progetto né nel modulo
- **`TestsApplication/Entities/EntityWithNullableEncryptedProperty.php`**: rimossa la descrizione dal docblock di classe
- **`Tests/Core/HelperClasses/ConfigTest.php`**: aggiunti `testProjectConstantTakesPrecedenceOverFrameworkConfiguration()`, `testUndeclaredProjectConstantFallsBackToFrameworkConfiguration()` (entrambi in un processo separato) e `testConstantDeclaredNowhereThrowsError()`
- **`Tests/Core/HelperClasses/EncryptorTest.php`**: lo stub di `Config` include i nuovi parametri; i test esistenti adeguati al formato `sisma-pw2`; aggiunti `testDecryptWithPasswordRejectsReleasedVersion1Envelope()` (involucro prodotto dalla 12.8.2), `testEnvelopeStaysDecryptableAfterEncryptionParametersChange()`, `testEnvelopeFormatIsReadOnlyWithSameFormatConfiguration()`, `testEncryptWithPasswordRejectsCipherWithoutAuthentication()`, `testEncryptWithPasswordRejectsUnsupportedHashAlgorithm()`, `testEncryptWithPasswordRejectsTagShorterThanMinimum()` e `testDecryptWithPasswordRejectsTruncatedTag()`; `testGetSimpleRandomToken()` verifica la lunghezza del token con il default e con un valore personalizzato
- **`Tests/Core/HelperClasses/SessionTest.php`**: lo stub di `Config`, costruito da `setConfiguration()`, include i nuovi parametri e accetta valori personalizzati; aggiunto `testSessionCookieAndTokenFollowConfiguration()`; `testStaleSessionIdWithinGracePeriodFollowsCurrentSession()` diviso in `testConcurrentRequestWithStaleSessionIdWithinGracePeriodJoinsCurrentSession()` e `testStaleSessionIdFollowsRotationChainToLatestSession()`, con metodi di supporto al posto dei commenti
- **`Tests/Security/HttpClasses/AuthenticationTest.php`**: lo stub di `Config` include i nomi del token e dei campi ed è passato al costruttore; aggiunti `testCheckCsrfTokenUsesConfiguredKey()`, `testCheckAuthenticableUsesConfiguredFieldNames()` e `testCheckMultiFactorUsesConfiguredFieldName()`, con i metodi di supporto `createConfigStubWith()` e `createFilterAcceptingStrings()`
- **`Tests/Security/HttpClasses/OAuthAuthenticationTest.php`**: uno stub di `Config` con chiave e lunghezza dello `state` è passato al costruttore, invece di dipendere dall'istanza globale; aggiunto `testStateIsStoredAndCheckedUnderConfiguredKey()`, che verifica anche la lunghezza dello `state`
- **`Tests/Core/HelperClasses/DispatcherTest.php`**: lo stub di `Config` include i parametri di sessione, letti da `Session::start()` attraverso `Authentication`
- **`Tests/Console/Services/Installation/InstallationManagerTest.php`**: il `config.php` di prova dichiara il namespace del modulo; `testInstallCopiesConfigFile()` verifica la riscrittura del namespace
- **`docs/configuration-reference.md`**: nuova sezione "Configurazione del Progetto e Valori di Default", nuove sezioni "Sessione" e "Autenticazione", nuove costanti della cifratura con password e `SIMPLE_RANDOM_TOKEN_BYTES`, esempi corretti come descritto sopra
- **`docs/installation.md`**: l'installazione manuale copia solo `config.php` (come `configFramework.php`) invece dell'intera cartella `Config`, e include la sostituzione del namespace nel file copiato
- **`docs/security.md`**: aggiornate le sezioni "Cookie di Sessione", "Rotazione dell'ID di Sessione", "Cifratura con Password" e "Protezione CSRF", la nota per i progetti già installati, l'esempio di `SIMPLE_HASH_ALGORITHM` e quello di `getSimpleRandomToken()`; aggiunti i nomi dei campi dei form di login e di verifica a due fattori
- **`docs/api-reference.md`**: aggiornate firme e formato dell'involucro di `encryptWithPassword()`/`decryptWithPassword()`; aggiunti i costruttori di `Authentication` e `OAuthAuthentication`, i nomi configurabili del token CSRF e dei campi del form, chiave e lunghezza dello `state` OAuth e la firma di `getSimpleRandomToken()`; corretta la firma di `checkMultiFactor()`, che non riportava il default di `$dataMapper`
- **`docs-phpdoc/`**: rigenerate le pagine di `Encryptor`, `Session`, `Authentication`, `OAuthAuthentication` e `InstallationManager` e l'indice di ricerca

### ✅ Backward Compatibility

- **Costanti pubbliche rimosse**: `Encryptor::PASSWORD_KEY_DERIVATION_DEFAULT_ITERATIONS`, `Encryptor::PASSWORD_KEY_DERIVATION_MINIMUM_ITERATIONS`, `Session::ROTATION_GRACE_SECONDS`, `Session::ROTATED_AT_KEY` e `Session::NEXT_SESSION_ID_KEY`, introdotte nella 12.8.x, non esistono più: il codice che le referenzia solleva `Error: Undefined constant`. I valori si leggono da `Config` (`passwordKeyDerivationDefaultIterations`, `passwordKeyDerivationMinimumIterations`, `sessionRotationGraceSeconds`, `sessionRotatedAtKey`, `sessionNextSessionIdKey`).
- **Firme compatibili**: i chiamanti di `encryptWithPassword()` e `decryptWithPassword()` non devono cambiare nulla, anche se passano le iterazioni per nome.
- **Progetti già installati**: nessuna azione richiesta. Il loro `configFramework.php` dichiara già il namespace `Config`, e le costanti nuove arrivano dal modulo. Per cambiarne il valore basta aggiungerle al proprio `configFramework.php`.
- **Installazioni manuali**: chi copia `Config/config.php` a mano deve sostituire `namespace SismaFramework\Config;` con `namespace Config;` (vedi `docs/installation.md`); lasciando il namespace del modulo, ogni costante viene dichiarata due volte e PHP emette un warning.
- **Codice che include direttamente `Config/config.php` del modulo**: le costanti sono ora in `SismaFramework\Config\` e non più in `Config\`. Il framework non le referenzia per nome, solo tramite `Config`.
- **Cambiamento di comportamento osservabile — configurazione**: una costante assente nel progetto ma presente nel modulo non solleva più `Error: Undefined constant` e assume il valore di default del modulo.
- **Involucri `sisma-pw1` non più supportati**: `decryptWithPassword()` restituisce `false` per gli involucri creati con la 12.8.x. Chi ne avesse salvati deve decifrarli con la 12.8.x e cifrarli di nuovo dopo l'aggiornamento.
- **Cambiamento di comportamento osservabile — involucri**: `encryptWithPassword()` produce involucri `sisma-pw2`, che la 12.8.x non sa decifrare: tornando a una versione precedente, gli involucri creati con la 12.9.0 restano illeggibili fino al nuovo aggiornamento.
- **Configurazione OpenSSL di ripiego**: senza `OPENSSL_CONFIG_PATH` viene usato `Config/openssl.cnf` del modulo, con lo stesso contenuto del file temporaneo generato fino alla 12.8.x; il framework non scrive più nella cartella temporanea di sistema.

---

## [12.8.2] - 2026-10-13 - Sessione: Richieste Concorrenti, Cookie su Porte Non Standard, Token Anti-Dirottamento

Patch che corregge tre difetti di `Session`: la rotazione dell'ID a ogni richiesta disconnetteva l'utente al caricamento di una normale pagina, il cookie di sessione veniva scartato dai browser sulle porte non standard, e il token anti-dirottamento veniva riscritto a ogni richiesta, rendendo `isValidSession()` sempre vero.

### 🐛 Bug Fix

#### `Core/HelperClasses/Session::start()` — sessione persa con richieste concorrenti

Dalla patch che ha introdotto `session_regenerate_id(true)`, ogni richiesta ruotava l'ID cancellando subito la sessione precedente. Il compromesso era documentato per i casi di tab multipli e chiamate `fetch` in parallelo, ma riguarda anche il caso più comune: quando fogli di stile e script passano dal front controller, il browser li richiede in parallelo con lo stesso cookie della pagina; la prima richiesta servita ruota l'ID e cancella la sessione, le altre ricevono una sessione vuota e il cookie che il browser conserva è quello dell'ultima risposta arrivata. L'utente risultava disconnesso già al caricamento di una pagina con un foglio di stile e uno script.

La rotazione a ogni richiesta resta, ma con un periodo di grazia, secondo lo schema indicato dal manuale di PHP per `session_regenerate_id()` e senza un session handler dedicato: `rotate()` crea il nuovo ID con `session_regenerate_id(false)`, che ne eredita i dati, e marca la vecchia sessione con l'istante della rotazione e il nuovo ID (`Session::ROTATED_AT_KEY`, `Session::NEXT_SESSION_ID_KEY`). Una richiesta che si presenta con un ID già ruotato da meno di `Session::ROTATION_GRACE_SECONDS` (30 secondi) viene agganciata alla sessione corrente, seguendo anche più rotazioni consecutive (`followRotation()`), e non ruota di nuovo; oltre il periodo di grazia riceve una sessione vuota, come prima. Entrambe le sessioni esistono quando vengono riaperte, quindi la rotazione funziona anche con `session.use_strict_mode` attivo.

#### `Core/HelperClasses/Session::start()` — cookie scartato sulle porte non standard

Il parametro `domain` del cookie valeva `HTTP_HOST`, che su una porta diversa da 80 e 443 contiene anche la porta (`localhost:8080`): un attributo `Domain` con la porta non è valido e i browser scartavano il cookie, per cui il login non funzionava in sviluppo né in qualunque installazione su porta non standard. Anche senza porta, un `Domain` esplicito estende il cookie a tutti i sottodomini. `domain` non viene più impostato: il cookie resta legato all'host esatto che l'ha emesso.

#### `Core/HelperClasses/Session::start()` — token anti-dirottamento riscritto a ogni richiesta

`start()` registrava a ogni richiesta l'impronta di `User-Agent` e indirizzo IP del client corrente, e `isValidSession()` la confrontava con l'impronta della stessa richiesta: il confronto era sempre vero e non poteva rilevare una sessione usata da un altro client. Il token viene ora registrato solo alla creazione della sessione.

**File modificati**:
- **`Core/HelperClasses/Session.php`**: `start()` non imposta più `domain`, ruota con periodo di grazia e registra il token solo se assente; aggiunti i metodi privati `followRotation()` e `rotate()` e le costanti pubbliche `ROTATION_GRACE_SECONDS`, `ROTATED_AT_KEY` e `NEXT_SESSION_ID_KEY`
- **`Tests/Core/HelperClasses/SessionTest.php`**: `testSessionRegenerateIdInvalidatesPreviousId()` sostituito da `testSessionRotationKeepsDataAlongLegitimateChain()`, `testStaleSessionIdWithinGracePeriodFollowsCurrentSession()` e `testStaleSessionIdAfterGracePeriodGetsEmptySession()`; aggiunti `testSessionCookieIsBoundToExactHost()` e `testSessionTokenIsBoundToFirstRequest()`. I test sul periodo di grazia, sul cookie e sul token falliscono contro l'implementazione precedente
- **`docs/security.md`**: aggiornata la sezione "Cookie di Sessione" e aggiunta la sezione "Rotazione dell'ID di Sessione"
- **`docs-phpdoc/`**: rigenerata la pagina di `Session` (nuove costanti pubbliche) e l'indice di ricerca

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica è cambiata; sono state aggiunte solo costanti pubbliche.
- **Cambiamento di comportamento osservabile — rotazione**: una richiesta concorrente con un cookie appena superato ritrova la sessione corrente invece di riceverne una vuota; un ID ruotato resta utilizzabile per al massimo 30 secondi, invece di diventare subito inutilizzabile.
- **Cambiamento di comportamento osservabile — cookie**: il cookie di sessione non ha più l'attributo `Domain` e non viene inviato ai sottodomini dell'host che l'ha emesso. Un'applicazione che condivideva la sessione tra sottodomini deve impostare `domain` con un override di `Session`.
- **Cambiamento di comportamento osservabile — token**: `isValidSession()` restituisce `false` quando `User-Agent` o indirizzo IP del client sono cambiati dall'apertura della sessione (per esempio un dispositivo mobile che cambia rete). Il framework non chiama `isValidSession()`: il comportamento cambia solo per le applicazioni che la usano.

---

## [12.8.1] - 2026-10-13 - Proprietà Cifrate con Valore Nullo

Patch che permette di salvare e leggere un'entità con una proprietà cifrata facoltativa che vale `null`: fino alla 12.8.0 entrambe le operazioni sollevavano un `TypeError`.

### 🐛 Bug Fix

#### `Orm/HelperClasses/DataMapper::parseSingleProperty()` — cifratura di un valore nullo

Al salvataggio, una proprietà dichiarata con `addEncryptedProperty()` veniva passata a `Encryptor::encryptString()` qualunque fosse il suo valore. Per una proprietà nullable che vale `null` (per esempio una chiave privata custodita altrove, quindi assente) la chiamata falliva con `TypeError: Encryptor::encryptString(): Argument #1 ($plainText) must be of type string, null given`, e l'entità non poteva essere salvata. Un valore `null` viene ora scritto come `NULL` senza cifratura; il vettore d'inizializzazione viene generato solo quando c'è effettivamente un valore da cifrare, e resta quello già presente se l'entità ne ha uno.

#### `Orm/BaseClasses/BaseResultSet` — decifratura di un valore nullo

Alla lettura, `convertToBaseEntity()` e `hydrateRelatedEntity()` (entità caricate con join) chiamavano `Encryptor::decryptString()` su ogni proprietà cifrata quando la riga aveva un vettore d'inizializzazione, anche se il valore della colonna era `NULL`: stesso `TypeError`, sollevato leggendo un'entità che aveva un'altra proprietà cifrata valorizzata. Un valore `NULL` viene ora restituito come `null` senza decifratura.

**File modificati**:
- **`Orm/HelperClasses/DataMapper.php`**: `parseSingleProperty()` cifra solo i valori diversi da `null`
- **`Orm/BaseClasses/BaseResultSet.php`**: `convertToBaseEntity()` e `hydrateRelatedEntity()` decifrano solo i valori diversi da `null`
- **`TestsApplication/Entities/EntityWithNullableEncryptedProperty.php`**: nuova entità di test con una proprietà cifrata facoltativa e una obbligatoria
- **`Tests/Orm/HelperClasses/DataMapperTest.php`**: aggiunto `testSaveEntityWithNullEncryptedPropertyKeepsNull()`, che salva l'entità con la proprietà facoltativa nulla (scritta come `NULL`, vettore d'inizializzazione generato per l'altra) e poi la aggiorna valorizzandola (cifrata con lo stesso vettore); fallisce contro l'implementazione precedente
- **`Tests/Orm/ResultSets/ResultSetMysqlTest.php`**: aggiunto `testFetchWithEntityWithNullEncryptedProperty()`, che legge una riga con la colonna cifrata facoltativa a `NULL` e l'altra cifrata; fallisce con `TypeError` contro l'implementazione precedente
- **`docs/orm.md`**: nuova sezione "Proprietà Cifrate" (dichiarazione, vettore d'inizializzazione obbligatorio, passphrase, valori nulli)

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma è cambiata.
- **Cambiamento di comportamento osservabile**: il salvataggio e la lettura di una proprietà cifrata nulla, che prima sollevavano un `TypeError`, ora riescono. Le proprietà cifrate valorizzate sono trattate esattamente come prima.

---

## [12.8.0] - 2026-10-13 - Cifratura con Password in Encryptor

Minor release che aggiunge a `Encryptor` la cifratura simmetrica con una chiave ricavata da una password, indipendente dalla passphrase dell'applicazione. Serve quando un dato conservato sul server deve restare inutilizzabile senza un segreto che conosce solo il suo titolare, per esempio una chiave privata di firma custodita sul server ma sbloccabile solo con il PIN dell'utente.

### ✨ Nuove Funzionalità

#### `Core/HelperClasses/Encryptor` — `encryptWithPassword()` e `decryptWithPassword()`

`encryptString()` usa `ENCRYPTION_PASSPHRASE`: chiunque controlli il server può decifrare. I due nuovi metodi ricavano invece la chiave dalla password passata dal chiamante:

- **`encryptWithPassword(string $plainText, string $password, int $iterations = self::PASSWORD_KEY_DERIVATION_DEFAULT_ITERATIONS): string`** — ricava una chiave di 256 bit con PBKDF2-HMAC-SHA256 (sale casuale di 16 byte, 600.000 iterazioni per default) e cifra con AES-256-GCM (IV casuale di 12 byte, tag di 16 byte). Solleva `InvalidArgumentException` se la password è vuota o le iterazioni sono fuori dall'intervallo ammesso (da 100.000 a 10.000.000).
- **`decryptWithPassword(string $envelope, string $password): string|false`** — restituisce `false`, senza eccezioni, se la password è errata o l'involucro è malformato, di una versione o di un algoritmo non supportati, con iterazioni fuori intervallo o alterato: stesso contratto di `decryptString()`.

Il risultato è un involucro autodescrittivo, `sisma-pw1$pbkdf2-sha256$<iterazioni>$<sale>$<iv>$<tag>$<dati>`, con i campi binari in base64: contiene tutto il necessario per decifrare tranne la password, quindi chi lo usa non deve conservare a parte sale e IV. L'intestazione (versione, algoritmo di derivazione, iterazioni, sale) è passata ad AES-GCM come dato autenticato aggiuntivo: alterare i parametri rende l'involucro indecifrabile invece di indebolirlo. Il limite massimo delle iterazioni impedisce che un involucro manipolato imponga una derivazione arbitrariamente costosa.

I parametri non sono letti da `Config` ma scritti nell'involucro, per due ragioni: un progetto già installato non riceve le nuove costanti di `Config/config.php` (vedi la 12.3.0), e con le costanti la prima chiamata solleverebbe `Error: Undefined constant`; inoltre un involucro deve restare decifrabile anche dopo che il costo di default è stato alzato. Il terzo argomento di `encryptWithPassword()` permette di scegliere un costo diverso per i nuovi involucri. Le costanti pubbliche `PASSWORD_KEY_DERIVATION_DEFAULT_ITERATIONS` e `PASSWORD_KEY_DERIVATION_MINIMUM_ITERATIONS` espongono i valori.

PBKDF2 e AES-GCM usano solo le estensioni `hash` e `openssl`, già richieste dal framework: nessuna nuova dipendenza (Argon2id avrebbe richiesto `sodium`).

**File modificati**:
- **`Core/HelperClasses/Encryptor.php`**: aggiunti `encryptWithPassword()`, `decryptWithPassword()` e le costanti dell'involucro
- **`Tests/Core/HelperClasses/EncryptorTest.php`**: aggiunti 9 test (round-trip con il costo di default, dati binari e Unicode, involucri diversi a parità di input, password errata o vuota, dati alterati, intestazione alterata, involucri malformati o non supportati, rifiuto di password vuota e di iterazioni insufficienti)
- **`docs/security.md`**: nuova sezione "Cifratura con Password"; **`docs/api-reference.md`**: aggiunti i due metodi; **`docs/configuration-reference.md`**: nota sull'assenza di costanti di configurazione
- **`docs-phpdoc/`**: rigenerata la pagina di `Encryptor` e l'indice di ricerca

### ✅ Backward Compatibility

- **Nessun Breaking Change**: solo metodi e costanti additive; nessuna firma esistente è cambiata.
- **Nessuna azione richiesta**: nessuna nuova costante di configurazione, i metodi funzionano anche nei progetti già installati.

---

## [12.7.0] - 2026-10-06 - Query sulle Colonne JSON

Minor release che estende al query builder il supporto alle colonne JSON introdotto con la 12.6.0: condizioni, selezione e ordinamento sui valori contenuti nei documenti, con conversione del tipo dei valori gestita nell'SQL.

### ✨ Nuove Funzionalità

#### `Orm/HelperClasses/Query` — condizioni, selezione e ordinamento su documenti JSON

Con la 12.6.0 una colonna JSON poteva essere letta e scritta, ma non interrogata nel contenuto. `Query` espone ora sei metodi:

| Metodo | SQL generato |
|---|---|
| `appendJsonCondition($column, $path, $operator, $value, $jsonValueType)` | `JSON_UNQUOTE(JSON_EXTRACT(col, path)) <operatore> ?`, con l'eventuale conversione del tipo |
| `appendJsonContainsCondition($column, $jsonValueType, $value, $path)` | `JSON_CONTAINS(col, <valore>, path)` |
| `appendJsonPathExistsCondition($column, $path)` | `JSON_CONTAINS_PATH(col, 'one', path)` |
| `appendJsonNullCondition($column, $path)` | `CAST(JSON_TYPE(JSON_EXTRACT(col, path)) AS BINARY) = 'NULL'` |
| `setJsonExtractColumn($column, $path, $jsonValueType, $columnAlias, $append)` | il valore estratto come colonna della `SELECT` |
| `appendOrderByJsonPath($column, $path, $indexing, $jsonValueType)` | il valore estratto come criterio di `ORDER BY` |

Le condizioni vanno nel `WHERE` o nell'`HAVING` secondo la clausola attiva, come `appendCondition()`. Le funzioni usate sono disponibili sia in MySQL sia in MariaDB, che non supporta gli operatori `->` e `->>`, e l'SQL generato è stato verificato su MySQL 8.4 e MariaDB 11.8. In `appendJsonNullCondition()` il risultato di `JSON_TYPE` è convertito in `BINARY` prima del confronto: in MariaDB la sua collation e quella del letterale, derivata dalla connessione, hanno la stessa coercibilità, e il confronto diretto fallisce con l'errore 1267 (*Illegal mix of collations*).

```php
$query->setWhere()
    ->appendJsonCondition('attributes', '$.price', ComparisonOperator::greater, Placeholder::placeholder, JsonValueType::decimal)
    ->appendAnd()
    ->appendJsonContainsCondition('attributes', JsonValueType::string, Placeholder::placeholder, '$.tags');
$bindValues = [10.5, 'sale'];
$bindTypes = [DataType::typeDecimal, DataType::typeString];
```

Il path si passa come stringa, inserita come letterale dopo la validazione contro la grammatica `$`, `.chiave`, `[indice]` (un path non conforme solleva un'`AdapterException` alla costruzione della query), oppure come `Placeholder::placeholder`, legato come parametro nella posizione in cui compare nell'SQL, prima del valore del confronto.

#### `Orm/Enumerations/JsonValueType` — tipo dei valori nei documenti

Un valore estratto da un documento è testo: un confronto `>` con un decimale legato come stringa sarebbe lessicografico (`'9.5' > '10.5'`), e il booleano JSON `true` estratto è la stringa `'true'`, diversa dall'`1` con cui MySQL rappresenta un booleano SQL. Il nuovo enum (`string`, `integer`, `decimal`, `boolean`, `json`) indica il tipo del valore nel documento, e l'adapter genera la conversione nell'SQL: `CAST(... AS SIGNED)`, `CAST(... AS DECIMAL(65,30))` e `(... = 'true')` sul valore estratto, `JSON_QUOTE(?)`, `CAST(? AS CHAR)` e `IF(?, 'true', 'false')` sul valore cercato da `JSON_CONTAINS`. I valori si legano con il `DataType` naturale, come nelle condizioni sulle colonne ordinarie. `JsonValueType::json` lascia il valore invariato, per cercare oggetti e array legati come `SismaJson`; non è ammesso nei confronti di `appendJsonCondition()`, dove solleva un'`AdapterException`.

**File modificati**:
- **`Orm/Enumerations/JsonValueType.php`**: nuovo enum
- **`Orm/HelperClasses/Query.php`**: aggiunti `setJsonExtractColumn()`, `appendOrderByJsonPath()`, `appendJsonCondition()`, `appendJsonContainsCondition()`, `appendJsonPathExistsCondition()`, `appendJsonNullCondition()` e il metodo privato `appendToCurrentCondition()`
- **`Orm/BaseClasses/BaseAdapter.php`**: aggiunti `escapeJsonPath()`, che valida i path letterali, `opJsonCondition()`, che compone le condizioni di confronto, e i metodi astratti `opJsonExtract()`, `opJsonContains()`, `opJsonContainsPath()` e `opJsonIsNull()`
- **`Orm/Adapters/AdapterMysql.php`**: implementati i metodi astratti, con i metodi privati `opJsonExtractFunction()` e `opJsonUnquoteFunction()`
- **`Tests/Orm/Adapters/AdapterMysqlTest.php`**: test dell'SQL generato per ogni metodo e tipo di valore e della validazione dei path
- **`Tests/Orm/HelperClasses/QueryTest.php`**: test della delega all'adapter e della collocazione in `WHERE`, `HAVING`, colonne e ordinamento
- **`docs/advanced-orm.md`**: nuova sezione "Query su Colonne JSON"; **`docs/orm.md`**: aggiornata la limitazione sulle query; **`docs/enumerations.md`**: aggiunto `JsonValueType`

### 🐛 Bug Fix

#### `Orm/Adapters/AdapterMysql::parseBind()` — booleani e array legati come `typeJson`

`DataType::typeJson` presuppone un valore già serializzato, `SismaJson` o stringa JSON, e lo lega come stringa. Un booleano subiva il cast di PHP, per cui `true` arrivava al database come `'1'`, cioè il numero JSON `1`, e `false` come stringa vuota, che non è JSON valido; un array non era convertibile. Questi valori sollevano ora un'`AdapterException` che indica il tipo ricevuto.

**File modificati**:
- **`Orm/Adapters/AdapterMysql.php`**: `parseBind()` verifica il valore tramite il nuovo metodo privato `checkJsonBindValue()`
- **`Tests/Orm/Adapters/AdapterMysqlTest.php`**: aggiunti `testSelectWithBooleanBoundAsJson()` e `testSelectWithArrayBoundAsJson()`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: i metodi aggiunti a `Query` e l'enum `JsonValueType` sono nuovi; i metodi astratti sono aggiunti a `BaseAdapter`, classe `@internal`.
- **Cambiamento di comportamento osservabile**: un booleano o un array legati come `DataType::typeJson` sollevano un'`AdapterException` invece di essere inviati al database come valori errati.

---

## [12.6.0] - 2026-10-04 - Tipo `SismaJson` per le Colonne JSON

Minor release che introduce nell'ORM il tipo `SismaJson`, per mappare le colonne `JSON` di MySQL e MariaDB su proprietà delle entità decodificate e tracciate dal change tracking come gli altri tipi custom.

### ✨ Nuove Funzionalità

#### `Orm/CustomTypes/SismaJson` — proprietà JSON nelle entità

Finora una colonna JSON poteva essere mappata solo su una proprietà `string`, lasciando all'applicazione la codifica e la decodifica e facendo rilevare come modifica qualunque differenza testuale, anche solo nell'ordine delle chiavi che MySQL normalizza in fase di salvataggio. Una proprietà tipizzata `SismaJson` viene ora decodificata in lettura (`Parser::parseValue()`) e serializzata in scrittura (`Parser::unparseValue()`), sia nell'ORM sia nel parsing di form e argomenti delle action, che accettano la stringa JSON o un array.

```php
protected SismaJson $attributes;

$product->attributes = new SismaJson(['color' => 'red']);
$product->attributes = $product->attributes->with('size', 'M');
echo $product->attributes['color'];
```

`SismaJson` contiene un oggetto o un array JSON, decodificato in array associativo, e implementa `ArrayAccess`, `IteratorAggregate`, `Countable` e `JsonSerializable`. È immutabile: `with()` e `without()` restituiscono una nuova istanza, mentre l'assegnazione tramite indice solleva una `LogicException`. Un oggetto mutabile modificato in place non passerebbe da `BaseEntity::__set()` e la modifica non verrebbe salvata. `equals()` confronta i documenti ignorando l'ordine delle chiavi degli oggetti ma non quello degli elementi delle liste, con confronto stretto sui tipi.

#### `Orm/Interfaces/CustomTypeInterface` — interfaccia per i tipi custom confrontabili

Nuova interfaccia con il metodo `equals(self $other): bool`, implementata da `SismaJson`. Il change tracking di `BaseEntity` usa `equals()` per le proprietà il cui tipo implementa `CustomDateTimeInterface` o `CustomTypeInterface`. `CustomDateTimeInterface` resta invariata e non estende la nuova interfaccia: renderla figlia di `CustomTypeInterface` amplierebbe il parametro di `equals()`, e le implementazioni esistenti che lo dichiarano come `CustomDateTimeInterface` violerebbero la controvarianza dei parametri, con un fatal error.

#### `DataType::typeJson` e `FilterType::isJson`

- **`DataType::typeJson`**: restituito da `DataType::fromReflection()` per le proprietà `SismaJson` e dal rilevamento automatico del tipo di binding di `AdapterMysql`; l'adapter lo lega come `PDO::PARAM_STR`.
- **`FilterType::isJson`** e **`Filter::isJson()`**: verificano che il valore sia un'istanza di `SismaJson`. `FilterType::fromPhpType()` lo restituisce per le proprietà `SismaJson`, per cui lo scaffolding genera il filtro corretto invece di fallire con un `TypeError`.

**File modificati**:
- **`Orm/CustomTypes/SismaJson.php`**: nuova classe
- **`Orm/Interfaces/CustomTypeInterface.php`**: nuova interfaccia
- **`Orm/BaseClasses/BaseEntity.php`**: `checkCustomDateTimeInterfacePropertyChange()` rinominato in `checkCustomTypePropertyChange()`, che tramite il nuovo metodo privato `isCustomType()` considera anche `CustomTypeInterface`
- **`Orm/Enumerations/DataType.php`**: aggiunto il case `typeJson` e il relativo ramo in `fromReflection()`
- **`Orm/Adapters/AdapterMysql.php`**: `typeJson` tradotto in `PDO::PARAM_STR`; `parseGenericBindType()` riconosce `SismaJson`
- **`Core/HelperClasses/Parser.php`**: `parseValue()` gestisce `SismaJson` tramite il nuovo metodo `parseJson()`, che converte una `JsonException` in `InvalidArgumentException` e restituisce `null` per il letterale JSON `null` se la proprietà è nullable; `unparseValue()` serializza `SismaJson` con `toJson()`
- **`Core/Enumerations/FilterType.php`**: aggiunto il case `isJson` e il relativo ramo in `fromPhpType()`
- **`Core/HelperClasses/Filter.php`**: aggiunto `isJson()`
- **`TestsApplication/Entities/BaseSample.php`**: aggiunte le proprietà `jsonWithoutInitialization`, `jsonWithInitialization` e `jsonNullableWithInitialization`
- **`Tests/Orm/CustomTypes/SismaJsonTest.php`**: nuovo test
- **`Tests/Orm/BaseClasses/BaseEntityTest.php`**, **`Tests/Core/HelperClasses/ParserTest.php`**, **`Tests/Orm/Enumerations/DataTypeTest.php`**, **`Tests/Orm/Adapters/AdapterMysqlTest.php`**, **`Tests/Core/Enumerations/FilterTypeTest.php`**, **`Tests/Core/HelperClasses/FilterTest.php`**: test per il nuovo tipo
- **`Tests/Orm/HelperClasses/DataMapperTest.php`**: valori e tipi di binding attesi aggiornati con le nuove proprietà di `BaseSample`
- **`docs/orm.md`**, **`docs/scaffolding.md`**, **`docs/enumerations.md`**: documentato il nuovo tipo

### ⚠️ Limitazioni Note

- Sono supportati solo oggetti e array JSON: un JSON scalare solleva una `JsonException` in `SismaJson::fromJson()` e una `InvalidArgumentException` durante l'idratazione, per cui un'entità con un JSON scalare nella colonna non può essere caricata. Fa eccezione il letterale JSON `null`, che su una proprietà nullable viene idratato come `null`, e che un successivo salvataggio della colonna riscrive come `NULL` SQL.
- Poiché la decodifica produce array PHP, un oggetto vuoto `{}` viene riscritto come `[]`.
- Una proprietà `SismaJson` cifrata viene salvata come stringa cifrata, che non è JSON valido: la colonna deve essere testuale e non `JSON`.
- Le query sul contenuto dei documenti (`JSON_EXTRACT`, `->>`) non sono supportate dal query builder.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le proprietà `string` mappate su colonne JSON continuano a funzionare come prima; il nuovo comportamento si attiva solo per le proprietà tipizzate `SismaJson`.
- **Nuovi case negli enum**: `DataType::typeJson` e `FilterType::isJson` si aggiungono ai case esistenti. Un `match` esaustivo senza ramo `default` su `DataType` o `FilterType` scritto nel codice applicativo solleverebbe un `UnhandledMatchError` per i nuovi case.

---

## [12.5.0] - 2026-10-04 - Metodo `help()` nei Comandi Console e Deprecazione di `configure()`

Minor release che introduce nei comandi console il metodo `help(): string`, che restituisce il testo d'aiuto del comando, e depreca `configure(): void`, che lo stampava. `configure()` sarà rimosso nella 13.0.0, dove `help()` diventerà obbligatorio: la release permette di convertire i comandi dei moduli prima dell'aggiornamento.

### ✨ Nuove Funzionalità

#### `Console/BaseClasses/BaseCommand::help()` — testo d'aiuto restituito invece che stampato

Il nome `configure()` richiamava una fase di preparazione del comando, sul modello di Symfony, ma per convenzione il metodo stampava soltanto il testo d'aiuto, e dalla 12.4.2 viene chiamato esclusivamente con l'opzione `--help`: un comando che vi inserisse una preparazione vera la vedrebbe eseguita solo con `--help` e mai durante l'esecuzione normale. Il nuovo metodo `help(): string` restituisce il testo d'aiuto, e la stampa è a carico di `BaseCommand::run()`.

**Prima**:
```php
#[\Override]
protected function configure(): void
{
    $this->output(<<<OUTPUT
Usage: php SismaFramework/Console/sisma report <module>
OUTPUT);
}
```

**Dopo**:
```php
#[\Override]
protected function help(): string
{
    return <<<OUTPUT
Usage: php SismaFramework/Console/sisma report <module>
OUTPUT;
}
```

Con `--help`, `run()` stampa il risultato di `help()`. Se il comando implementa ancora soltanto `configure()`, `run()` chiama `configure()` come in precedenza e stampa in coda un avviso di deprecazione che indica la classe da convertire. Se il comando implementa entrambi i metodi, viene usato `help()`.

I quattro comandi del framework (`fixtures`, `install`, `scaffold`, `upgrade`) implementano ora `help()`.

### ⚠️ Deprecazioni

- **`BaseCommand::configure()`**: deprecato dalla versione 12.5.0, sarà rimosso nella versione 13.0.0. Implementare `help(): string`. Il metodo non è più astratto: `BaseCommand` ne fornisce un'implementazione vuota, per cui i comandi nuovi non devono dichiararlo. L'avviso di deprecazione è una riga stampata in console e non un `E_USER_DEPRECATED`, perché `ErrorHandler::handleCommandLineInterfaceNonThrowableError()` termina il processo con codice 1 a qualunque errore registrato, deprecazioni incluse.

La conversione va completata prima di aggiornare alla 13.0.0: nella 13 la console carica all'avvio le classi di tutti i comandi dei moduli, e un comando che non implementa `help()`, o che dichiara `configure()` con `#[\Override]`, provoca un fatal error che impedisce l'esecuzione di qualunque comando `sisma`, compreso `sisma upgrade`.

**File modificati**:
- **`Console/BaseClasses/BaseCommand.php`**: `configure()` non più astratto, con implementazione vuota e annotazione `@deprecated`; aggiunto `help(): string`, che restituisce una stringa vuota; `run()` con `--help` delega al nuovo metodo privato `printHelp()`, che usa `help()` o, per i comandi non convertiti, `configure()` seguito dall'avviso di deprecazione; il nuovo metodo privato `isOverridden()` verifica tramite reflection se un metodo è ridefinito dal comando
- **`Console/Commands/FixturesCommand.php`**, **`Console/Commands/InstallationCommand.php`**, **`Console/Commands/ScaffoldCommand.php`**, **`Console/Commands/UpgradeCommand.php`**: `configure()` convertito in `help(): string`
- **`Tests/Console/BaseClasses/BaseCommandTest.php`**: nuovo test, che copre la stampa di `help()` con `--help` senza esecuzione del comando, il ripiego su `configure()` con l'avviso di deprecazione, la precedenza di `help()` quando il comando implementa entrambi i metodi e il suggerimento in caso di fallimento
- **`Tests/Console/HelperClasses/CommandDispatcherTest.php`**, **`Tests/Console/HelperClasses/Dispatcher/CommandFactoryTest.php`**: i comandi fittizi implementano `help(): string` invece di `configure()`
- **`Tests/Console/Commands/UpgradeCommandTest.php`**, **`Tests/Console/Commands/InstallationCommandTest.php`**: `testConfigureShowsHelpMessage()` rinominato in `testHelpOptionShowsHelpMessage()` e `testConfigureShowsSkipDbOption()` in `testHelpOptionShowsSkipDbOption()`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: i comandi che implementano `configure()` continuano a funzionare senza modifiche, anche se lo dichiarano con `#[\Override]`.
- **Cambiamento di comportamento osservabile**: con `--help`, un comando non ancora convertito stampa, dopo il proprio testo d'aiuto, una riga `Deprecated: …` che indica la classe da convertire.

---

## [12.4.2] - 2026-10-04 - Codice d'Uscita della Console e Testo d'Aiuto Solo su Richiesta

Patch che fa uscire il comando `sisma` con un codice diverso da zero quando un comando fallisce e che stampa il testo d'aiuto dei comandi solo con l'opzione `--help`, invece che a ogni esecuzione.

### 🐛 Bug Fix

#### `Console/sisma` — codice d'uscita 0 anche quando il comando falliva

Un comando segnala il fallimento restituendo `false` da `execute()`, e il valore risaliva correttamente fino a `CommandDispatcher::run()`. Lo script `sisma`, però, ignorava il valore restituito: il processo usciva con codice 1 solo per le eccezioni non catturate, mentre un comando che gestiva l'errore (argomento mancante, opzione non valida, file non scrivibile) terminava con codice 0, come se fosse andato a buon fine. Di conseguenza `make`, script con `set -e`, catene con `&&`, cron e job CI non rilevavano il fallimento. Lo script esce ora con `exit($commandDispatcher->run() ? 0 : 1)`.

#### `Console/BaseClasses/BaseCommand::run()` — il testo d'aiuto veniva stampato a ogni esecuzione

`run()` chiamava sempre `configure()` prima di `execute()`. Poiché per convenzione `configure()` stampa il blocco «Usage / Arguments / Options / Example», il testo d'aiuto compariva anche quando il comando era invocato correttamente e andava a buon fine, sporcando l'output e i log dei comandi eseguiti da cron o da script.

`run()` si comporta ora così:
- con l'opzione `--help` chiama solo `configure()` e restituisce `true`, senza eseguire il comando;
- senza `--help` chiama solo `execute()`;
- se `execute()` restituisce `false` stampa una sola riga, `Use --help for usage information.`, al posto dell'intero blocco d'aiuto.

#### `Console/HelperClasses/CommandDispatcher` — suggerimento d'uso allineato

Il messaggio mostrato quando `sisma` è invocato senza argomenti indica ora `sisma <command> --help` per ottenere informazioni su un comando, invece di `sisma <command>`.

**File modificati**:
- **`Console/sisma`**: il valore restituito da `CommandDispatcher::run()` determina il codice d'uscita
- **`Console/BaseClasses/BaseCommand.php`**: `run()` chiama `configure()` solo con `--help` e stampa un suggerimento in caso di fallimento
- **`Console/HelperClasses/CommandDispatcher.php`**: messaggio d'uso aggiornato
- **`Tests/Console/Commands/UpgradeCommandTest.php`**, **`Tests/Console/Commands/InstallationCommandTest.php`**, **`Tests/Console/Commands/ScaffoldCommandTest.php`**: i test sul testo d'aiuto impostano l'opzione `help`; `InstallationCommandTest::testExecuteWithMissingProjectName()` verifica ora l'assenza del blocco d'aiuto e la presenza del suggerimento; aggiunti a `ScaffoldCommandTest` i test `testFailedExecutionShowsHelpHintWithoutUsage()` e `testHelpOptionDoesNotExecuteCommand()`, ed estesa `testSuccessfulExecution()` per verificare l'assenza del testo d'aiuto

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica è cambiata; `configure()` resta astratto e i comandi dei moduli non richiedono modifiche.
- **Cambiamento di comportamento osservabile**: il testo d'aiuto di un comando non viene più stampato a ogni esecuzione, ma solo con `--help`. Chi lanciava un comando senza argomenti per leggerne l'uso deve ora aggiungere `--help`.
- **Cambiamento di comportamento osservabile**: un comando che fallisce restituendo `false` fa uscire `sisma` con codice 1 invece di 0. Gli script che invocano `sisma` vedono ora i fallimenti che prima venivano ignorati.

---

## [12.4.1] - 2026-10-03 - Tipografia della Barra di Debug Indipendente dallo Stile della Pagina

Patch che rende la tipografia della barra di debug indipendente dai fogli di stile dell'applicazione, corregge l'apertura dei pannelli al primo click e rimuove dagli asset strutturali due file della barra non più utilizzati.

### 🐛 Bug Fix

#### `Structural/Templates/debugBar.tpl` — la tipografia della barra di debug ereditava lo stile della pagina

Il blocco `<style>` del template definiva layout e colori della barra, ma nessuna proprietà tipografica: font, dimensione e interlinea erano ereditati dal `body` della pagina in cui la barra viene iniettata. Di conseguenza l'aspetto della barra cambiava da un'applicazione all'altra, e regole come un `font-size` elevato o un font decorativo sul `body` potevano renderla poco leggibile o alterarne l'altezza. Anche il contenuto dei pannelli (`<pre>`) dipendeva dalle eventuali regole dell'applicazione sui `pre`.

Il template dichiara ora esplicitamente:
- su `.debug-bar`: font di sistema sans-serif, `font-size: 12px`, `line-height: 1.4`;
- sui contatori di intestazione (query, log, form, variabili, memoria, tempo): `font-weight: 600` e cifre a larghezza fissa (`font-variant-numeric: tabular-nums`), per evitare spostamenti del layout al variare dei valori;
- su `.debug-bar-body` e sui relativi `<pre>`: font monospace di sistema, `font-size: 12px`, `line-height: 1.5`.

#### `Structural/Templates/debugBar.tpl` — il primo click su un'etichetta della barra non apriva il pannello

Lo script del template decideva se mostrare o nascondere il pannello confrontando `style.display` con `'none'`. Al caricamento della pagina, però, il pannello è nascosto dalla regola CSS `.debug-bar-body { display: none; }` e non da uno stile inline, quindi `style.display` vale `''`: il confronto falliva e il primo click impostava `display: none` su un pannello già nascosto, senza alcun effetto visibile. Il pannello si apriva solo al secondo click. Lo stato viene ora letto con `getComputedStyle()`, che tiene conto anche delle regole CSS.

### ♻️ Pulizia Codice

#### `Structural/Assets/` — rimossi `css/debugBar.css` e `javascript/jquery.debugBar.js`

I due file erano residui della prima implementazione della barra di debug: stili e comportamento sono da tempo incorporati in `debugBar.tpl` (con JavaScript nativo, senza dipendenza da jQuery) e nessuna parte del framework li referenziava. `DispatcherTest::testStructuralFileFopen()` usava `debugBar.css` come file di esempio per il servizio degli asset strutturali: ora usa `svg/logo.svg`.

**File modificati**:
- **`Structural/Templates/debugBar.tpl`**: aggiunte le proprietà tipografiche descritte sopra; il toggle dei pannelli usa `getComputedStyle(targetDebugBarBody).display` invece di `targetDebugBarBody.style.display`
- **`Structural/Assets/css/debugBar.css`**, **`Structural/Assets/javascript/jquery.debugBar.js`**: eliminati
- **`Tests/Core/HelperClasses/DispatcherTest.php`**: `testStructuralFileFopen()` richiede `/svg/logo.svg` invece di `/css/debugBar.css`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica è cambiata.
- **Cambiamento di comportamento osservabile**: la barra di debug, visibile solo in ambiente di sviluppo, non eredita più font, dimensione e interlinea dalla pagina.
- **Asset rimossi**: gli URL `/css/debugBar.css` e `/javascript/jquery.debugBar.js` non sono più serviti dagli asset strutturali. Non erano documentati né usati dal framework; un'applicazione che li includesse esplicitamente nel proprio layout riceverà ora un 404.

---

## [12.4.0] - 2026-09-27 - Localizzazione Gerarchica dei Template e Label `common` Facoltative in Localizator

Minor release che estende ai template il meccanismo di localizzazione gerarchica già usato per le viste: le chiavi della sezione `templates` del file di localizzazione possono ora rispecchiare, a profondità arbitraria, la struttura delle sottocartelle di `Templates/`, con label `common` condivise a ogni livello. La chiave piatta con il percorso completo del template, finora l'unica forma supportata per i template in sottocartelle, resta supportata ma è deprecata.

### ✨ Nuove Funzionalità

#### `Core/HelperClasses/Localizator::getTemplateLocaleArray()` — struttura gerarchica e label `common` per i template

`getTemplateLocaleArray()` cercava le label del template come chiave letterale all'interno di `templates`: per un template in una sottocartella (es. `emails/welcome`, la forma usata nella documentazione) la chiave doveva essere l'intero percorso (`"emails/welcome": {...}`), senza possibilità di condividere label tra template della stessa cartella. Il metodo segue ora lo stesso algoritmo di `getPageLocaleArray()`: suddivide il nome del template su `/`, scende di un livello nella sezione `templates` per ogni parte e unisce le label `common` incontrate a ogni livello, con precedenza al livello più specifico.

```json
"templates": {
    "common": { "signature": "Il team" },
    "emails": {
        "common": { "greeting": "Ciao" },
        "account": {
            "activation": { "subject": "Attiva il tuo account" }
        }
    }
}
```

Per `emails/account/activation` vengono restituite `signature`, `greeting` e `subject`.

La logica è estratta nel metodo privato `getHierarchicalLocaleArray()`, condiviso da `getPageLocaleArray()` e `getTemplateLocaleArray()`.

### 🐛 Bug Fix

#### `Core/HelperClasses/Localizator` — sezioni e `common` radice obbligatori

`getPageLocaleArray()` leggeva `$locale['pages']['common']` senza verificarne l'esistenza, e `getTemplateLocaleArray()` passava `$locale['templates']` direttamente ad `array_key_exists()`: un file di localizzazione privo di `pages.common`, di `pages` o di `templates` produceva un warning seguito da un `TypeError`. Tutti e tre sono ora facoltativi, e la loro assenza equivale a una sezione vuota.

### ⚠️ Deprecazioni

- **Chiave piatta con il percorso completo del template** (es. `"emails/welcome": {...}` direttamente dentro `templates`): deprecata dalla versione 12.4.0, sarà rimossa nella versione 13.0.0. Per preservare il comportamento esistente, se il nome del template contiene `/` e la chiave piatta corrispondente esiste, `getTemplateLocaleArray()` restituisce il suo contenuto così com'è, con precedenza sulla struttura gerarchica e senza unire alcuna label `common`. La deprecazione è solo documentale: nessun `E_USER_DEPRECATED` viene sollevato a runtime, perché `ErrorHandler::registerNonThrowableErrorHandler()` in ambiente di sviluppo sostituisce l'output della pagina con la pagina di dettaglio per qualsiasi errore registrato, deprecazioni incluse.

### 📖 Documentazione

#### `docs/internationalization.md` — struttura del file di localizzazione allineata al codice

La guida descriveva un file di localizzazione piatto (chiavi direttamente alla radice), non corrispondente alla struttura letta da `Localizator` (sezioni `pages` e `templates`), dichiarava il supporto a file `.php` (`Localizator` legge solo file `.json`) e l'esempio di vista usava una variabile inesistente (`$edit_post`). Riscritte le sezioni "Come Funziona", "Creare un File di Lingua" e "Utilizzo nelle Viste"; aggiunte le sezioni "Utilizzo nei Template" (con la nota di deprecazione) e "Precedenza tra Label e Variabili".

#### `docs/views.md` e `docs/conventions.md` — estensioni e struttura dei file allineate al codice

`docs/views.md` indicava per il template di esempio l'estensione `.html`, mentre `Templater` cerca file `.tpl`; aggiunto inoltre un rimando alla localizzazione dei template. `docs/conventions.md` dichiarava il supporto a file di lingua `.php`; aggiunta la descrizione della struttura gerarchica di `pages` e `templates`.

#### `docs-phpdoc/` — Rigenerazione

Rigenerata tramite `composer phpdoc`. `Localizator` è `@internal` e non compare nella documentazione generata, e le firme pubbliche di `Templater` sono invariate; la rigenerazione corregge due anomalie preesistenti:
- rimosse da `SismaFramework-Core-HelperClasses-Encryptor.html` 46 righe spurie accodate dopo `</html>`, residuo di una generazione precedente;
- rimosse le pagine `files/scannerwork-*.html` (5 file), generate da file PHP vuoti presenti nella cartella locale `.scannerwork/` (workdir di SonarQube, ignorata da git ma non da phpDocumentor) e mai elencate nell'indice dei file. La cartella, che conteneva solo quei file vuoti e il report di un'analisi del 2023, è stata eliminata.

**File modificati**:
- **`Core/HelperClasses/Localizator.php`**: `getPageLocaleArray()` e `getTemplateLocaleArray()` delegano al nuovo metodo privato `getHierarchicalLocaleArray()`; aggiunto il metodo privato `isDeprecatedFlatTemplateKey()` per il supporto alla chiave piatta deprecata
- **`TestsApplication/Locales/it_IT.json`**: aggiunte label `common` a livello radice e di cartella in `pages`, e una sezione `templates` gerarchica su tre livelli con una chiave piatta deprecata
- **`TestsApplication/Templates/`**: nuova cartella con i template `emails/welcome.tpl`, `emails/reminder.tpl` ed `emails/account/activation.tpl`
- **`Tests/Core/HelperClasses/LocalizatorTest.php`**: aggiunti sei test su `getPageLocaleArray()` e `getTemplateLocaleArray()` con il file di localizzazione reale di `TestsApplication` (unione dei `common` di ogni livello, precedenza del livello più specifico, vista/template senza label proprie, chiave piatta deprecata)
- **`Tests/Core/HelperClasses/TemplaterTest.php`**: aggiunto `testGenerateNestedTemplateWithHierarchicalLocale()`, che genera un template annidato su tre livelli con `Localizator` reale
- **`docs/internationalization.md`**, **`docs/views.md`**, **`docs/conventions.md`**, **`docs-phpdoc/classes/SismaFramework-Core-HelperClasses-Encryptor.html`**, **`docs-phpdoc/files/scannerwork-*.html`** (eliminati): vedi sopra

### 🔧 Manutenzione

#### PHPUnit aggiornato alla 13.3.5 — `recordTestRunHistory` non riconosciuto dalla versione installata

In [12.2.0](#1220---2026-09-05---rinominazione-api-di-localizator-correzione-typeerror-e-nuovo-metodo-getenumerationlocaleattribute) l'attributo `cacheResult` di `phpunit.xml` era stato sostituito con `recordTestRunHistory`, ma quest'ultimo è stato introdotto solo in PHPUnit 13.3.0 (che contestualmente depreca `cacheResult`), mentre il vincolo `^13.0` di `composer.json` e il `composer.lock` fissavano PHPUnit 13.2.2. La versione installata non riconosceva quindi l'attributo e ogni esecuzione della suite terminava con "OK, but there were issues" per un warning di validazione della configurazione, invece che con un esito pulito.

**File modificati**:
- **`composer.json`**: vincolo `phpunit/phpunit` da `^13.0` a `^13.3`, per impedire l'installazione di una versione che non riconosce l'attributo
- **`phpunit.xml`**: schema di riferimento da `13.0/phpunit.xsd` a `13.3/phpunit.xsd`

La suite è verificata con PHPUnit 13.3.5.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica è cambiata; `getPageLocaleArray()` restituisce lo stesso risultato per ogni file di localizzazione valido in precedenza.
- **Chiavi piatte dei template in sottocartelle**: continuano a funzionare invariate fino alla 13.0.0.
- **Cambiamento di comportamento osservabile**: ogni template riceve ora anche le label di `templates.common` e dei `common` delle cartelle che lo contengono. Prima una chiave `common` in `templates` poteva esistere solo come localizzazione di un template chiamato `common`: solo in quel caso le sue label vengono ora estese anche agli altri template.

---

## [12.3.1] - 2026-09-27 - Correzione Precedenza tra Variabili e Label di Localizzazione in Templater

Patch che allinea `Templater::generateTemplate()` alla regola di precedenza già applicata al rendering delle view: le variabili passate dal codice applicativo prevalgono sulle label del file di localizzazione con la stessa chiave, e non viceversa.

### 🐛 Bug Fix

#### `Core/HelperClasses/Templater::generateTemplate()` — le label di localizzazione sovrascrivevano le variabili passate dal codice

`generateTemplate()` combinava le variabili e le label restituite da `Localizator::getTemplateLocaleArray()` con `array_merge($vars, $locale)`: poiché `array_merge()` dà precedenza al secondo array, a parità di chiave la label del file di localizzazione sostituiva la variabile passata dal chiamante. Il comportamento era l'opposto di quello di `RenderService`, che esegue `extract()` prima sulle label (`getPageLocaleArray()`) e poi sulle variabili, lasciando l'ultima parola allo sviluppatore. La conseguenza era duplice: non era possibile specializzare una label per un singolo utilizzo del template (es. un oggetto email personalizzato) senza modificare il file di localizzazione, valido per tutti; e l'aggiunta al file di localizzazione di una chiave omonima a una variabile dinamica (es. `name`, `url`) ne sostituiva silenziosamente il valore nel template generato.

L'ordine degli argomenti di `array_merge()` è stato invertito, rendendo le label valori di default sovrascrivibili dalle variabili, come per le view.

Nessun test esistente copriva `generateTemplate()`: `TemplaterTest` verificava solo `parseTemplate()` e l'esistenza dei metodi.

**File modificati**:
- **`Core/HelperClasses/Templater.php`**: `generateTemplate()` usa ora `array_merge($localizator->getTemplateLocaleArray($template), $vars)` invece di `array_merge($vars, $localizator->getTemplateLocaleArray($template))`
- **`Tests/Core/HelperClasses/TemplaterTest.php`**: aggiunto `testGenerateTemplateVarsOverrideLocaleLabels()`, che fornisce una label in conflitto con una variabile (`name`) e una label senza conflitto (`site`) e asserisce che la prima sia sovrascritta dalla variabile e la seconda applicata; fallisce contro l'implementazione precedente

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma è cambiata; la precedenza delle label sulle variabili nei template non era documentata e contraddiceva quella, stabilita, del rendering delle view.
- **Cambiamento di comportamento osservabile**: le chiamate a `Templater::generateTemplate()` che passano una variabile con la stessa chiave di una label definita in `templates` nel file di localizzazione producono ora il valore della variabile anziché quello della label. Le chiamate senza chiavi in conflitto producono lo stesso output di prima.

---

## [13.0.0-alpha.1] - 2026-09-15 - Pre-release: Spostamento `BaseForm`, `Filter` e `FilterType` dal modulo Core al modulo Orm

Prima pre-release (alpha) della versione 13. Contiene tutte le modifiche già rilasciate fino alla 12.3.0 più un breaking change architetturale: lo spostamento di `BaseForm`, `Filter` e `FilterType` dal modulo `Core` al modulo `Orm`. Trattandosi di una pre-release, l'API non è da considerarsi stabile: ulteriori breaking change (inclusa, eventualmente, l'integrazione della feature ODM ancora in valutazione) possono essere introdotti prima del rilascio definitivo di 13.0.0.

### 💥 Breaking Changes

#### `BaseForm`, `Filter`, `FilterType` — spostate dal modulo `Core` al modulo `Orm`

Le tre classi sono state spostate dal modulo `Core` al modulo `Orm` per allineare la loro collocazione al dominio a cui appartengono concettualmente: `BaseForm` dipende strutturalmente da `BaseEntity`, `SismaCollection` e `DataMapper` (tutte classi `Orm`), e `Filter`/`FilterType` esistono esclusivamente a supporto della validazione dei form. La precedente collocazione in `Core` non rifletteva questa dipendenza.

**Namespace modificati**:
- `SismaFramework\Core\BaseClasses\BaseForm` → `SismaFramework\Orm\BaseClasses\BaseForm`
- `SismaFramework\Core\BaseClasses\BaseForm\EntityResolver` → `SismaFramework\Orm\BaseClasses\BaseForm\EntityResolver`
- `SismaFramework\Core\BaseClasses\BaseForm\FilterManager` → `SismaFramework\Orm\BaseClasses\BaseForm\FilterManager`
- `SismaFramework\Core\BaseClasses\BaseForm\FormValidator` → `SismaFramework\Orm\BaseClasses\BaseForm\FormValidator`
- `SismaFramework\Core\Enumerations\FilterType` → `SismaFramework\Orm\Enumerations\FilterType`
- `SismaFramework\Core\HelperClasses\Filter` → `SismaFramework\Orm\HelperClasses\Filter`

Nessuna firma pubblica delle classi è cambiata: si tratta esclusivamente di uno spostamento di namespace.

**File modificati**:
- **`Orm/BaseClasses/BaseForm.php`**, **`Orm/BaseClasses/BaseForm/EntityResolver.php`**, **`Orm/BaseClasses/BaseForm/FilterManager.php`**, **`Orm/BaseClasses/BaseForm/FormValidator.php`**, **`Orm/Enumerations/FilterType.php`**, **`Orm/HelperClasses/Filter.php`**: spostati da `Core/`, namespace aggiornato
- **`Console/Services/Scaffolding/ScaffoldingManager.php`**, **`Console/Services/Scaffolding/Templates/Form.tpl`**: riferimenti aggiornati al nuovo namespace di `BaseForm`
- **`Security/BaseClasses/BaseAuthentication.php`**, **`Security/HttpClasses/Authentication.php`**, **`Security/HttpClasses/OAuthAuthentication.php`**: `use` statement aggiornati
- **`Tests/Orm/BaseClasses/BaseFormTest.php`**, **`Tests/Orm/Enumerations/FilterTypeTest.php`**, **`Tests/Orm/HelperClasses/FilterTest.php`**: spostati da `Tests/Core/`, namespace aggiornato
- **`docs/api-reference.md`**, **`docs/enumerations.md`**, **`docs/forms.md`**: esempi e riferimenti aggiornati al nuovo namespace

**Migrazione**: Sostituire, in tutti i form applicativi e nel codice che referenzia `Filter`/`FilterType`, gli `use` statement da `SismaFramework\Core\...` a `SismaFramework\Orm\...` per le sei classi elencate sopra. Vedi [UPGRADING.md](UPGRADING.md#da-12x-a-13x). Il comando `sisma upgrade` supporta la migrazione automatica di questo breaking change (vedi sotto).

### ✨ Nuove Funzionalità

#### Supporto upgrade automatico 12.x → 13.x nel comando `sisma upgrade`

Aggiunta `Upgrade12to13Strategy`, registrata in `UpgradeManager::selectStrategy()` insieme alle strategy già esistenti per 10→11 e 11→12. Prima di questa modifica, `sisma upgrade <module> --to=13.0.0` falliva sempre con `VersionMismatchException: No upgrade strategy found`, indipendentemente dal contenuto del modulo.

**Transformer `ClassRenameTransformer`** (confidence: 95%, riutilizzato dalla strategy 11→12):
- Riscrive gli `use` statement (e ogni altro riferimento testuale) che puntano ai vecchi namespace `SismaFramework\Core\BaseClasses\BaseForm`, `SismaFramework\Core\HelperClasses\Filter` e `SismaFramework\Core\Enumerations\FilterType` verso i corrispondenti namespace `Orm`
- Il rename sul prefisso `...BaseClasses\BaseForm` copre automaticamente anche `BaseForm\EntityResolver`, `BaseForm\FilterManager` e `BaseForm\FormValidator`, senza bisogno di voci separate
- Nessun intervento manuale richiesto per questo specifico breaking change

**File aggiunti**:
- **`Console/Services/Upgrade/Strategies/Upgrade12to13Strategy.php`**: nuova strategy per l'upgrade 12.x → 13.0.0
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade12to13StrategyTest.php`**: test della nuova strategy

**File modificati**:
- **`Console/Services/Upgrade/UpgradeManager.php`**: aggiunta `Upgrade12to13Strategy` all'array delle strategy in `selectStrategy()`
- **`Tests/Console/Services/Upgrade/UpgradeManagerTest.php`**: aggiunto test che verifica la risoluzione della strategy per la coppia 12.0.0 → 13.0.0

### ✅ Backward Compatibility

- **Breaking change per il codice applicativo esistente**: qualunque `use SismaFramework\Core\BaseClasses\BaseForm` (o le altre cinque classi spostate) smette di risolvere e va aggiornato al nuovo namespace `Orm`. Il comando `sisma upgrade` automatizza questo aggiornamento.

---

## [12.3.0] - 2026-09-09 - Crittografia Asimmetrica Completa in Encryptor (Chiavi, CSR, Certificati, Catena di Fiducia, Cifratura a Busta)

Minor release che estende `Encryptor` — finora limitato ad hash e cifratura simmetrica — con un set completo di primitive di crittografia asimmetrica: coppie di chiavi, richieste di firma certificato, certificati self-signed o firmati da CA (con controllo esplicito dell'estensione X.509v3 `basicConstraints`), verifica della catena di fiducia, firma/verifica di dati e cifratura a busta (envelope encryption). Le nuove funzioni sono generiche e riusabili da qualunque progetto basato sul framework, non legate a un caso d'uso applicativo specifico — non è stata rilasciata una prima versione ridotta (solo self-signed) perché, trattandosi di codice di libreria condiviso e non di un caso d'uso applicativo puntuale, un set di primitive incompleto (mancava, ad esempio, il corrispettivo di "firma" per la sola verifica del certificato, o l'analogo asimmetrico di `encryptString()`) avrebbe significato lasciare un lavoro a metà.

### ✨ Nuove Funzionalità

#### `Core/HelperClasses/Encryptor` — dieci nuovi metodi per crittografia asimmetrica reale (OpenSSL)

Aggiunti dieci metodi statici, nello stesso stile di quelli già esistenti (`?Config $customConfig = null` come ultimo parametro):

**Chiavi e certificati**:
- **`generateAsymmetricKeyPair(?Config $customConfig = null): array`** — genera una coppia di chiavi (`openssl_pkey_new`), ritorna `['privateKey' => string, 'publicKey' => string]` in formato PEM.
- **`generateCertificateSigningRequest(string $privateKeyPem, array $distinguishedName, ?Config $customConfig = null): string`** — genera una CSR (`openssl_csr_new`) a partire da una chiave privata e un distinguished name (es. `['CN' => 'Mario Rossi', 'O' => 'Aurunci']`).
- **`generateSelfSignedCertificate(string $privateKeyPem, array $distinguishedName, bool $certificationAuthority = true, ?Config $customConfig = null): string`** — genera una CSR e la autofirma (`openssl_csr_sign` con emittente `null`), per un soggetto che è al contempo titolare e garante del proprio certificato (root of trust). `$certificationAuthority` controlla l'estensione X.509v3 `basicConstraints` (`CA:TRUE`/`CA:FALSE`) del certificato risultante.
- **`signCertificateSigningRequest(string $certificateSigningRequestPem, string $issuerCertificatePem, string $issuerPrivateKeyPem, bool $certificationAuthority = false, ?Config $customConfig = null): string`** — firma la CSR di un soggetto terzo con il certificato e la chiave di un emittente (una CA), producendo un certificato con `issuer` ≠ `subject`. `$certificationAuthority` decide se il certificato emesso è a sua volta una CA intermedia (default: no, certificato foglia).

**Verifica**:
- **`signData(string $data, string $privateKeyPem, ?Config $customConfig = null): string`** — firma dei dati con una chiave privata (`openssl_sign`), ritorna la firma in base64.
- **`verifySignature(string $data, string $base64Signature, string $certificateOrPublicKeyPem, ?Config $customConfig = null): bool`** — verifica una firma (`openssl_verify`) contro un certificato o una chiave pubblica.
- **`verifyCertificateSignedByIssuer(string $certificatePem, string $issuerCertificateOrPublicKeyPem): bool`** — verifica la catena di fiducia (`openssl_x509_verify`): "questo certificato è stato davvero emesso da questo emittente?", a differenza di `verifySignature()` che verifica la firma su un dato applicativo, non il certificato stesso.

**Cifratura a busta**:
- **`encryptWithPublicKey(string $data, string $certificateOrPublicKeyPem, ?Config $customConfig = null): array`** — cifratura a busta (`openssl_seal`): la chiave pubblica cifra una chiave simmetrica generata al volo, che a sua volta cifra i dati con l'algoritmo di `ENCRYPTION_ALGORITHM`. A differenza della cifratura RSA diretta (`openssl_public_encrypt`), non ha il limite di dimensione legato alla lunghezza della chiave asimmetrica (~245 byte per RSA 2048 bit con padding PKCS1). Ritorna `['data' => string, 'envelopeKey' => string, 'initializationVector' => string]`, tutti in base64.
- **`decryptWithPrivateKey(array $encryptedEnvelope, string $privateKeyPem, ?Config $customConfig = null): string|false`** — decifra una busta prodotta da `encryptWithPublicKey()` (`openssl_open`). Ritorna `false` (non un'eccezione) se la decifratura fallisce, es. chiave privata errata — stesso contratto di `decryptString()` per lo stesso scenario.

#### Configurazione OpenSSL autosufficiente — nessun `openssl.cnf` di sistema richiesto

`generateAsymmetricKeyPair()`, `generateCertificateSigningRequest()`, `generateSelfSignedCertificate()` e `signCertificateSigningRequest()` passano tutte alle funzioni OpenSSL sottostanti l'opzione `config`, risolta da `resolveOpensslConfigPath()`: se `Config::opensslConfigPath` non è valorizzata, viene generato — una sola volta per processo, tramite `tempnam()`, ripulito a fine richiesta con `register_shutdown_function()` — un file di configurazione OpenSSL minimale (costante privata `Encryptor::MINIMAL_OPENSSL_CONFIG`) contenente le sezioni `[req]`/`[req_distinguished_name]` necessarie alle operazioni di base e le sezioni `[v3_ca]`/`[v3_leaf]` (rispettivamente `basicConstraints critical,CA:TRUE`/`CA:FALSE`) usate da `generateSelfSignedCertificate()`/`signCertificateSigningRequest()` per l'estensione X.509v3. Questo elimina la dipendenza da un `openssl.cnf` di sistema risolvibile automaticamente (assente per default su alcune installazioni PHP su Windows, dove altrimenti `openssl_pkey_new()`/`openssl_csr_new()`/`openssl_csr_sign()` falliscono silenziosamente ritornando `false`) — `OPENSSL_CONFIG_PATH` resta disponibile come override esplicito solo per esigenze avanzate (es. un provider/engine OpenSSL specifico).

**Nuove proprietà di `Config`/costanti di `Config/config.php`** (sezione "Encryptor Constants"):

| Costante | Proprietà `Config` | Tipo | Default |
|---|---|---|---|
| `ASYMMETRIC_KEY_TYPE` | `asymmetricKeyType` | `int` | `OPENSSL_KEYTYPE_RSA` |
| `ASYMMETRIC_KEY_BITS` | `asymmetricKeyBits` | `int` | `2048` |
| `ASYMMETRIC_DIGEST_ALGORITHM` | `asymmetricDigestAlgorithm` | `string` | `"sha256"` |
| `CERTIFICATE_VALIDITY_DAYS` | `certificateValidityDays` | `int` | `3650` |
| `OPENSSL_CONFIG_PATH` | `opensslConfigPath` | `string` | `""` (via `getenv('OPENSSL_CONFIG_PATH')`) |

**File modificati**:
- **`Core/HelperClasses/Encryptor.php`**: aggiunti i dieci metodi pubblici e i metodi privati di supporto `resolveOpensslConfigPath()`/`getMinimalOpensslConfigPath()`/`buildOpensslOptions()`/`createCertificateSigningRequestResource()`
- **`Core/HelperClasses/Config.php`**: aggiunte le cinque proprietà `readonly` sopra elencate
- **`Config/config.php`**: aggiunte le cinque costanti sopra elencate
- **`Tests/Core/HelperClasses/EncryptorTest.php`**: aggiunti 21 test (incl. verifica delle estensioni `basicConstraints` per entrambi i booleani su entrambi i metodi, catena di fiducia positiva/su certificato self-signed/negativa, round-trip di cifratura a busta con payload oltre il limite RSA diretto, fallimento con chiave privata errata) — l'intera suite passa senza necessità di impostare `OPENSSL_CONFIG_PATH`, confermando l'autosufficienza della nuova configurazione minimale

### ✅ Backward Compatibility

- **Nessun Breaking Change per il codice applicativo esistente**: solo metodi e proprietà additive rispetto alla 12.2.1; nessuna firma di metodo preesistente è stata modificata.
- **Cambio di firma rispetto alla prima stesura di questa stessa minor** (mai rilasciata separatamente): `generateSelfSignedCertificate()` e `signCertificateSigningRequest()` guadagnano il parametro `bool $certificationAuthority` prima di `?Config $customConfig`. Non è una breaking change verso versioni precedenti pubblicate — è la forma con cui questi due metodi vengono introdotti in questa release.
- **Installazioni Esistenti**: `Config/configFramework.php` viene copiato da `Config/config.php` una sola volta, in fase di installazione (`InstallationManager::copyConfigFolder()`), e non viene mai risincronizzato automaticamente da un successivo aggiornamento del framework via composer. Un progetto già installato che aggiorna la dipendenza continua a funzionare senza modifiche — le nuove proprietà di `Config` sono risolte in modo lazy e nessun codice esistente le referenzia. Per poter usare i nuovi metodi di `Encryptor`, è necessario aggiungere manualmente le cinque costanti sopra elencate al proprio `Config/configFramework.php`: in assenza, la prima chiamata a uno dei nuovi metodi solleva `Error: Undefined constant`.
- **Nuove Installazioni**: le costanti sono già incluse nel template `Config/config.php` copiato da `InstallationManager::copyConfigFolder()`, nessuna azione richiesta.

---

## [12.2.1] - 2026-09-08 - Correzione Rilevamento Foreign Key Null in buildPropertiesConditions()

Patch che corregge un difetto di `DependentModel::buildPropertiesConditions()`, il metodo che traduce le proprietà passate ai finder magici generati dal framework (`findByProperties()`, le varianti `countBy...()`/`deleteBy...()` generate da `__callStatic`/`__call`, ecc.) in condizioni SQL: per una proprietà foreign key (dichiarata come sottoclasse di `ReferencedEntity`) valorizzata con `null`, il metodo generava una condizione sulla colonna sbagliata, priva del suffisso `Id` richiesto dalla convenzione di naming dell'ORM.

### 🐛 Bug Fix

#### `Orm/ExtendedClasses/DependentModel::buildPropertiesConditions()` — ricerca per foreign key null risolta sulla colonna sbagliata

Il quarto parametro di `Query::appendCondition()` (`bool $foreignKey`) indica all'adapter se il nome colonna va risolto con il suffisso `Id` (`NotationManager::convertPropertyNameToColumnName($name, true)`, es. `relatedEntity` → `related_entity_id`) invece che come proprietà scalare (`relatedEntity` → `related_entity`). `buildPropertiesConditions()` determinava questo flag con `$propertyValue instanceof ReferencedEntity` — un controllo sul valore a runtime, non sul tipo dichiarato della proprietà. Per qualunque proprietà foreign key interrogata con valore `null` (il caso d'uso esplicito di una ricerca "dove la relazione è assente"), `null instanceof ReferencedEntity` è sempre `false`, indipendentemente dal tipo dichiarato della proprietà sull'entità: il metodo trattava quindi la colonna come se fosse scalare, generando una condizione `WHERE related_entity IS NULL` invece di `WHERE related_entity_id IS NULL` — una colonna che nella tabella non esiste, con conseguente errore SQL a runtime per qualunque ricerca su una foreign key nullable valorizzata a `null`.

`buildPropertiesConditions()` determina ora se una proprietà è una foreign key leggendo il tipo dichiarato tramite `ReflectionProperty::getType()` e `is_subclass_of(..., ReferencedEntity::class)`, indipendentemente dal valore effettivo — corretto sia per il ramo `null` che per quello non-null, ed eliminando la necessità di istanziare una seconda volta `ReflectionProperty` nel ramo non-null (già usata per calcolare `$bindTypes`).

Nessun test esistente copriva questo percorso: gli unici test che invocano un finder con valore `null` su una proprietà foreign key (`testMagicMethodCountByNullableEntityWithNullValue`, `testMagicMethodCountByMultiplePropertiesWithNullValues`) verificano solo che `appendCondition()` venga chiamato, senza asserire il valore del quarto parametro.

**File modificati**:
- **`Orm/ExtendedClasses/DependentModel.php`**: `buildPropertiesConditions()`, il rilevamento foreign key usa ora `is_subclass_of($reflectionProperty->getType()->getName(), ReferencedEntity::class)` invece di `$propertyValue instanceof ReferencedEntity`, in entrambi i rami (null e non-null)
- **`Tests/Orm/ExtendedClasses/DependentModelTest.php`**: aggiunto `testBuildPropertiesConditionsPassesCorrectFourthParameterForNullForeignKeyValue()`, che invoca un finder con `null` su una proprietà `?ReferencedEntity` e asserisce che il quarto parametro di `appendCondition()` sia `true`; fallisce contro l'implementazione precedente

### ✅ Backward Compatibility

- **Nessun Breaking Change**: `buildPropertiesConditions()` è `protected` e non fa parte del contratto pubblico consumato direttamente dalle applicazioni; nessuna firma è cambiata.
- **Cambiamento di comportamento osservabile**: le ricerche sui finder magici generati dal framework per proprietà foreign key nullable valorizzate a `null` (es. `countByRelatedEntityWithInitialization(null)` su una proprietà `?ReferencedEntity`), che prima fallivano con un errore SQL per colonna inesistente, ora restituiscono il risultato corretto.

---

## [12.2.0] - 2026-09-05 - Rinominazione API di Localizator, Correzione TypeError e Nuovo Metodo getEnumerationLocaleAttribute()

Minor release che rinomina due metodi pubblici di `Localizator` i cui nomi non riflettevano più il tipo di ritorno effettivo (e, nel caso di `getComposedEnumerationLocale()`, erano diventati troppo simili al metodo privato sottostante), corregge un bug introdotto in [12.1.0](#1210---2026-08-11---supporto-chiavi-enum-composte-in-localizator), e aggiunge un nuovo metodo per leggere un singolo attributo da un valore di localizzazione composto.

### ♻️ Refactoring

#### `Core/HelperClasses/Localizator` — Rinominati `getEnumerationLocaleArray()` e `getComposedEnumerationLocaleArray()`

Entrambi i nomi risalivano a un paradigma precedente (commit `20eb7a15`, dic 2024) in cui il primo metodo restituiva davvero un `array`; da allora restituisce una singola stringa (la label), ma il nome non era mai stato aggiornato. Con l'introduzione in 12.1.0 di un secondo metodo per il valore composto, la coppia di nomi (`getEnumerationLocaleArray()` → stringa, `getComposedEnumerationLocaleArray()` → array) era diventata fuorviante. Rinominati per riflettere il tipo di ritorno effettivo:

- `getEnumerationLocaleArray(): string` → **`getEnumerationLocaleLabel(): string`**
- `getComposedEnumerationLocaleArray(): array` → **`getComposedEnumerationLocale(): array`**

Il secondo nome evita deliberatamente la parola "Field/Fields": il metodo privato sottostante, `getEnumerationLocaleField()`, esegue il lookup grezzo (`string|array`) per un case dell'enum, mentre il metodo pubblico pretende e garantisce la forma composta (`array`). Chiamarlo `getEnumerationLocaleFields()` — come nome scelto in un primo momento — li rendeva praticamente indistinguibili a colpo d'occhio pur avendo contratti diversi (uno può restituire una stringa, l'altro lancia un'eccezione se non trova un array).

**File modificati**:
- **`Core/HelperClasses/Localizator.php`**: rinominati i due metodi
- **`Core/Traits/SelectableEnumeration.php`**: `getFriendlyLabel()` aggiornato per chiamare `getEnumerationLocaleLabel()`
- **`Tests/Core/HelperClasses/LocalizatorTest.php`**: test di esistenza metodo aggiornati ai nuovi nomi

### 🐛 Bug Fix

#### `Core/HelperClasses/Localizator::getEnumerationLocaleLabel()` — `TypeError` quando il valore di localizzazione dell'enum è un array

Da quando, in 12.1.0, `getEnumerationLocaleField()` è diventato `string|array` per supportare le chiavi di localizzazione composte, questo metodo (allora `getEnumerationLocaleArray()`) — dichiarato `: string` — continuava a restituire il valore così com'era. Se il case dell'enum ha un valore locale composto (es. `{"label": "...", "description": "..."}`), la chiamata sollevava `TypeError: Return value must be of type string, array returned`.

Il metodo ora verifica il tipo del valore restituito da `getEnumerationLocaleField()` e, se è un array, estrae la chiave `'label'`.

**File modificati**:
- **`Core/HelperClasses/Localizator.php`**: gestione esplicita del caso array estraendo `$field['label']`

#### `Core/HelperClasses/Localizator::getComposedEnumerationLocale()` — Errore nativo poco chiaro quando l'enum non ha un valore locale composto

Stesso difetto del punto precedente, presente fin dall'introduzione del metodo in 12.1.0 (allora `getComposedEnumerationLocaleArray()`): dichiarato `: array`, restituiva `getEnumerationLocaleField()` senza verificarne il tipo. Se il case dell'enum ha un valore locale semplice (stringa), la chiamata sollevava un `TypeError` a carico del tipo di ritorno.

Il metodo ora verifica il tipo del valore restituito da `getEnumerationLocaleField()` e, se non è un array, solleva una `LocalizatorException` esplicita — già prevista nel framework (`Core/Exceptions/LocalizatorException.php`) ma finora mai utilizzata — invece del `TypeError`/"illegal string offset" nativo di PHP.

**File modificati**:
- **`Core/HelperClasses/Localizator.php`**: `getComposedEnumerationLocale()` gestisce esplicitamente il caso non-array

### ✨ Nuove Funzionalità

#### `Core/HelperClasses/Localizator::getEnumerationLocaleAttribute()` — Lettura di un singolo attributo da un valore di localizzazione composto

Aggiunto un nuovo metodo pubblico che, dato un enum e il nome di un attributo, restituisce direttamente il valore di quell'attributo dal campo di localizzazione composto, senza dover passare per `getComposedEnumerationLocale()` e indicizzare manualmente l'array risultante. Internamente delega a `getComposedEnumerationLocale()`, ereditandone la `LocalizatorException` quando l'enum non ha un valore locale composto.

Il tipo di ritorno è `string|array` e non `mixed`: i file di locale sono file di linguaggio, il cui unico scopo è contenere testo (eventualmente organizzato in strutture annidate, come si vede in `Aurunci/Application/Locales/it_IT.json` con voci a più livelli, es. `nobleQualification.don.male.label`); un numero o un booleano al loro interno sarebbe un errore di contenuto, non un caso d'uso legittimo da rappresentare nel tipo. Poiché il framework non dichiara `strict_types` da nessuna parte, un simile errore verrebbe comunque coercito silenziosamente a stringa da PHP anziché sollevare un `TypeError`; il vantaggio pratico del tipo esplicito è invece sul lookup di una chiave `$attribute` inesistente, che con `string|array` (non nullable) fallisce subito con un `TypeError` invece di propagarsi silenziosamente come `null`.

**File modificati**:
- **`Core/HelperClasses/Localizator.php`**: aggiunto `getEnumerationLocaleAttribute(\UnitEnum $enumeration, string $attribute): string|array`

### 📖 Documentazione

#### `docs-phpdoc/` — Rigenerazione completa

`Localizator` è marcata `@internal`, quindi phpDocumentor non genera per essa (né per le altre classi `@internal` del framework) una pagina pubblica: le modifiche di questa release non compaiono nella documentazione generata. La rigenerazione ha comunque aggiornato 14 pagine rimaste indietro rispetto a modifiche di release precedenti mai propagate alla documentazione (es. `Session` per la 12.1.1, `MultipleSelfReferencedEnumeration` per la 12.1.2).

### 🔧 Manutenzione

#### `phpunit.xml` — Sostituito l'attributo deprecato `cacheResult`

PHPUnit 13 segnala `cacheResult` come deprecato e ne annuncia la rimozione in PHPUnit 14 (`vendor/phpunit/phpunit/src/TextUI/Configuration/Xml/Loader.php`), in favore di `recordTestRunHistory` (stesso significato, nuovo nome). Sostituito nell'attributo radice `<phpunit>`.

**File modificati**:
- **`phpunit.xml`**: `cacheResult="true"` → `recordTestRunHistory="true"`

### ✅ Backward Compatibility

- **Nessun Breaking Change sull'API pubblica stabile**: `Localizator` è marcata `@internal` (non è API consumabile dall'esterno del framework, coerentemente con il trattamento già riservato in passato a classi come `Submittable` in 11.6.0 e `TransactionManager`/`QueryExecutor` in 10.0.5); il rename dei due metodi è quindi documentato come modifica interna, non come breaking change.
- **Cambio di comportamento su input malformato**: chiamare `getComposedEnumerationLocale()` o `getEnumerationLocaleAttribute()` su un enum privo di valore locale composto ora solleva `LocalizatorException` invece di un `TypeError`/warning nativo di PHP — un errore più esplicito, non un nuovo modo di fallire.
- L'unico chiamante interno (`SelectableEnumeration::getFriendlyLabel()`) è stato aggiornato nello stesso commit.
- Il nuovo metodo `getEnumerationLocaleAttribute()` è puramente additivo.

---

## [12.1.2] - 2026-09-05 - Correzione Import Mancante in MultipleSelfReferencedEnumeration

Patch che corregge un fatal error latente nel trait `MultipleSelfReferencedEnumeration`: il metodo `getChoiceByMultipleParent()` dichiara il parametro `Language $language`, ma il file non importava la classe `SismaFramework\Core\Enumerations\Language`.

### 🐛 Bug Fix

#### `Core/Traits/MultipleSelfReferencedEnumeration::getChoiceByMultipleParent()` — `Language` referenziata senza `use`, fatal error a runtime

Il parametro `Language $language` viene risolto da PHP, in assenza di un `use` esplicito, nel namespace corrente del file (`SismaFramework\Core\Traits`). Poiché la classe `Language` vive in `SismaFramework\Core\Enumerations`, qualsiasi enum concreto che utilizza il trait e invoca `getChoiceByMultipleParent()` solleva un `Error: Class "SismaFramework\Core\Traits\Language" not found`. Il difetto era presente fin dall'introduzione della firma tipizzata del metodo e non è mai emerso perché nessun test in `Tests/` esercita questo trait.

Aggiunta la dichiarazione `use SismaFramework\Core\Enumerations\Language;` in testa al file.

**File modificati**:
- **`Core/Traits/MultipleSelfReferencedEnumeration.php`**: aggiunto `use SismaFramework\Core\Enumerations\Language;`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la firma pubblica del metodo non cambia; viene risolto un fatal error che rendeva il metodo inutilizzabile in qualsiasi enum concreto.

---

## [12.1.1] - 2026-08-27 - Correzione Bug in appendItem() e Rafforzamento della Sicurezza delle Sessioni

Patch che raggruppa un insieme di correzioni alla classe `Session`, emerse da una revisione mirata della gestione delle sessioni nel framework: un bug di ricorsione in `appendItem()` che ne vanificava silenziosamente il comportamento sulle chiavi annidate a più livelli, un disallineamento tra la durata del cookie di sessione e quella dei dati lato server, un confronto non timing-safe del token anti-hijacking, e una rotazione dell'ID di sessione ad ogni richiesta che non invalidava mai realmente l'ID precedente.

### 🐛 Bug Fix

#### `Core/HelperClasses/Session::appendItemRecursive()` — l'append su chiavi annidate a più livelli degradava silenziosamente a un overwrite

Per una chiave con un solo livello di annidamento (es. `test[one]`), `appendItem()` funziona correttamente: verifica se il valore è già presente nell'array di destinazione e, in caso contrario, lo accoda. Per una chiave con due o più livelli (es. `test[one][two]`), il ramo ricorsivo di `appendItemRecursive()` richiamava però `setItemRecursive()` invece di se stesso: il risultato, per qualunque profondità superiore a uno, era che il valore più profondo veniva sovrascritto come farebbe `setItem()` — perdendo l'array esistente, il controllo dei duplicati e la semantica di append che il metodo promette dalla sua firma. L'unico test esistente per l'append su chiavi annidate copriva un solo livello di profondità, motivo per cui il difetto è rimasto silente.

`appendItemRecursive()` richiama ora se stessa nel ramo ricorsivo, esattamente come già fanno `setItemRecursive()`, `unsetItemRecursive()`, `getItemRecursive()` e `hasItemRecursive()`.

**File modificati**:
- **`Core/HelperClasses/Session.php`**: `appendItemRecursive()`, la chiamata ricorsiva richiama ora `appendItemRecursive()` invece di `setItemRecursive()`
- **`Tests/Core/HelperClasses/SessionTest.php`**: aggiunto `testSessionAppendDeeplyNestedItem()`, che esercita `appendItem()` su una chiave a due livelli di annidamento e fallisce contro l'implementazione precedente

#### `Core/HelperClasses/Session::start()` — la sessione lato server poteva scadere prima del cookie del client

Il cookie di sessione viene emesso con `lifetime: 3600` (un'ora), ma nessun punto del framework allineava `session.gc_maxlifetime` — il parametro PHP che determina quando i dati di sessione diventano eleggibili per la garbage collection — a quello stesso valore. Con l'`ini` di default di molte distribuzioni (tipicamente 1440 secondi, 24 minuti), i dati di sessione potevano essere ripuliti dal server ben prima della scadenza dichiarata al client: l'utente restava con un cookie ancora "valido" ma privo di sessione corrispondente, con un logout inatteso e difficile da riprodurre perché dipendente dalla configurazione dell'hosting.

`start()` imposta ora esplicitamente `ini_set('session.gc_maxlifetime', 3600)`, in modo che la vita dei dati lato server sia sempre coerente con quella del cookie, indipendentemente dalla configurazione di `php.ini` dell'ambiente di destinazione.

**File modificati**:
- **`Core/HelperClasses/Session.php`**: `start()`, aggiunta `ini_set('session.gc_maxlifetime', 3600)` prima di `session_set_cookie_params()`

### 🛡️ Sicurezza

#### `Core/HelperClasses/Session::isValidSession()` — confronto del token incoerente rispetto a `start()` e non timing-safe

`start()` calcola il token anti-hijacking con `($request->server['HTTP_USER_AGENT'] ?? null) . ($request->server['REMOTE_ADDR'] ?? null)`, tollerando l'assenza di uno dei due header. `isValidSession()` eseguiva lo stesso calcolo senza l'operatore di null coalescing, sollevando un warning "Undefined array key" nei contesti in cui uno dei due valori non è presente (client senza `User-Agent`, proxy che lo rimuovono, ambienti di test). Il confronto finale tra token atteso e token calcolato, inoltre, usava `===` anzichè un confronto a tempo costante, esponendo — sebbene in modo marginale, trattandosi di un hash SHA-512 non direttamente controllabile da un attaccante — a un timing attack in stile OWASP su una funzione dedicata proprio a rilevare sessioni dirottate.

`isValidSession()` è ora allineato a `start()` sull'uso di `?? null`, e il confronto finale utilizza `hash_equals()` invece di `===`.

**File modificati**:
- **`Core/HelperClasses/Session.php`**: `isValidSession()`, allineato l'uso di `?? null` a `start()` e sostituito il confronto `===` con `hash_equals()`

#### `Core/HelperClasses/Session::start()` — l'ID di sessione precedente restava valido dopo la rotazione

`start()` viene invocato dal front controller (`Public/index.php`) ad ogni richiesta, e rigenera sempre l'ID di sessione tramite `session_regenerate_id()`. Chiamato senza l'argomento `delete_old_session`, però, il vecchio ID non viene invalidato: resta pienamente utilizzabile fino a quando non interviene la garbage collection di PHP (probabilistica, e ora fino a un'ora di distanza per effetto dell'allineamento di `gc_maxlifetime` sopra descritto). La rotazione ad ogni richiesta è una difesa in profondità riconosciuta contro il furto di sessione — riduce la finestra in cui un ID sottratto resta utile — ma senza l'invalidazione immediata del vecchio ID quel beneficio non si realizzava: l'ID rubato restava valido esattamente quanto se la rotazione non fosse mai avvenuta.

`start()` chiama ora `session_regenerate_id(true)`, invalidando immediatamente l'ID precedente ad ogni rotazione.

**File modificati**:
- **`Core/HelperClasses/Session.php`**: `start()`, `session_regenerate_id()` → `session_regenerate_id(true)`
- **`Tests/Core/HelperClasses/SessionTest.php`**: aggiunto `testSessionRegenerateIdInvalidatesPreviousId()`, che verifica sia la continuità dei dati lungo una catena legittima di rotazioni sia l'effettiva invalidazione di un ID già ruotato via

### 🚀 Performance

#### `Core/HelperClasses/Session` — `preg_match_all()` eseguito anche per chiavi semplici senza annidamento

`setItem()`, `getItem()`, `appendItem()`, `unsetItem()` e `hasItem()` eseguivano incondizionatamente `preg_match_all("/\\[([^\\]]*)\\]/", $key, $matches)` per rilevare la sintassi di chiave annidata (`foo[bar][baz]`), anche quando la chiave passata era una semplice stringa priva di parentesi quadre — il caso di gran lunga più comune nell'uso tipico della classe.

Ciascuno dei cinque metodi esegue ora `preg_match_all()` solo se la chiave contiene effettivamente `[`, evitando il costo della regex nel percorso comune.

**File modificati**:
- **`Core/HelperClasses/Session.php`**: `setItem()`, `getItem()`, `appendItem()`, `unsetItem()`, `hasItem()` — `preg_match_all()` eseguito solo se `str_contains($key, '[')`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica è stata modificata; tutte le modifiche sono correzioni di comportamento o hardening interno.
- **Cambiamento di comportamento osservabile — rotazione dell'ID di sessione**: con `session_regenerate_id(true)`, una richiesta concorrente che si presenta con un cookie già superato da una rotazione precedente (tab multipli, chiamate `fetch`/AJAX in parallelo dallo stesso client) riceve ora una sessione vuota invece di continuare silenziosamente a leggere i dati residui del vecchio ID. È il prezzo esplicito del beneficio di sicurezza descritto sopra; un'implementazione con periodo di grazia (mappatura vecchio→nuovo ID per una finestra di pochi secondi) richiederebbe un session handler dedicato e non rientra in questa patch.
- **Cambiamento di comportamento osservabile — `appendItem()` su chiavi annidate a più livelli**: chi si affidava (involontariamente) al comportamento precedente per sovrascrivere un valore annidato tramite `appendItem()` invece di `setItem()` vedrà ora la semantica di append effettivamente applicata.
- **`session.gc_maxlifetime`**: ora forzato a 3600 secondi per l'intera esecuzione dello script da `Session::start()`; se l'applicazione ospitante si affida a un valore diverso per scopi indipendenti dalla sessione del framework, questa impostazione lo sovrascrive.

---

## [12.1.0] - 2026-08-11 - Supporto Chiavi Enum Composte in Localizator

Minor release che estende `Localizator` con un nuovo metodo dedicato alla lettura di valori di localizzazione strutturati (array) per i case degli enum, mantenendo `getEnumerationLocaleArray()` invariato per l'uso corrente (label singola come stringa).

### ✨ Nuove Funzionalità

#### `Core\HelperClasses\Localizator::getComposedEnumerationLocaleArray()` — Lettura di chiavi di localizzazione composte per enum

Introdotto un nuovo metodo pubblico per leggere, per un case di enum, un valore di localizzazione strutturato come array (es. `{"label": "...", "description": "..."}`), accanto al metodo esistente `getEnumerationLocaleArray()` che continua a restituire una singola stringa.

**Motivazione**: `getEnumerationLocaleArray()` è tipizzato `string` ed è usato da `SelectableEnumeration::getFriendlyLabel()` per costruire le choice delle select — un ritorno `string|array` avrebbe costretto ogni chiamante a discriminare il tipo. Un metodo dedicato, sempre `array`, evita questo problema e resta esplicito su cosa aspettarsi.

**Implementazione**:
- La logica di lettura del campo dal file di localizzazione (`$locale['enumerations'][lcfirst($enumerationName)][$enumeration->name]`) è stata estratta nel metodo privato `getEnumerationLocaleField(): string|array`
- `getEnumerationLocaleArray(): string` e `getComposedEnumerationLocaleArray(): array` delegano entrambi a `getEnumerationLocaleField()`

**File modificati**:
- **`Core\HelperClasses\Localizator.php`**: aggiunto `getComposedEnumerationLocaleArray()` e il metodo privato `getEnumerationLocaleField()`

### 🧪 Test

#### `Tests\Core\HelperClasses\LocalizatorTest` — Copertura nuovo metodo

Aggiunto `testGetComposedEnumerationLocaleArrayMethodExists()`, sullo stesso modello del test esistente per `getEnumerationLocaleArray()`.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: `getEnumerationLocaleArray()` non cambia firma né comportamento; il nuovo metodo è puramente additivo.
- **Nessun impatto sui file di locale esistenti**: i JSON con case enum come stringa singola (es. `Sample/Locales/it_IT.json`) restano validi; il nuovo metodo va usato solo quando la chiave dell'enum è effettivamente un array nel JSON.

---

## [12.0.9] - 2026-08-11 - Correzione Firma getParent() in SelfReferencedEnumeration

Patch che corregge il contratto del trait `SelfReferencedEnumeration`, il cui metodo astratto `getParent()` era dichiarato con tipo di ritorno non nullable (`self`), impedendo di rappresentare correttamente la radice di una gerarchia di case enum.

### 🐛 Bug Fix

#### `Core/Traits/SelfReferencedEnumeration::getParent()` — impossibile rappresentare l'assenza di un padre

Un enum che implementa il trait per modellare una struttura gerarchica (analoga a una tabella auto-referenziata) ha sempre almeno un case radice privo di padre. Con `getParent(): self`, quel case è costretto a restituire un valore fittizio — tipicamente se stesso o un altro case a caso — perché il tipo di ritorno non ammette `null`. Il problema è lo stesso, concettualmente, di una foreign key auto-referenziata dichiarata `NOT NULL`.

Il metodo astratto è ora dichiarato `getParent(): ?self`, permettendo alle implementazioni di restituire `null` per il case radice.

**File modificati**:
- **`Core/Traits/SelfReferencedEnumeration.php`**: `getParent()`, tipo di ritorno da `self` a `?self`
- **`docs/traits.md`**: esempio aggiornato per restituire `null` sul case radice invece di un riferimento fittizio a se stesso

### ✅ Backward Compatibility

- **Nessun Breaking Change**: PHP ammette la covarianza sui tipi di ritorno nelle implementazioni di un metodo astratto; le classi che già dichiarano `getParent(): self` restano override validi di `getParent(): ?self` (un tipo più stretto è sempre accettato). Nessuna implementazione esistente smette di funzionare; solo le nuove implementazioni (o quelle corrette per gestire la radice) potranno dichiarare `?self` e restituire `null`.

---

## [12.0.8] - 2026-08-05 - Ripristino della Propagazione dell'Istanza Debugger Condivisa

Patch che corregge un difetto architetturale introdotto con la conversione di `Debugger` da classe statica a classe di istanza (11.0.0), per cui la maggior parte dei punti che dipendono da `Debugger` — `BaseForm`, `BaseController`, `Dispatcher`, `ControllerFactory`, `RenderService::generateView()` e `BaseAdapter` — riceveva silenziosamente un'istanza nuova e isolata (tramite il valore di default `new Debugger()`) invece dell'istanza effettivamente in uso per la richiesta corrente (creata in `Public/index.php` e propagata tramite `Dispatcher`/`ControllerFactory` fino al controller).

### 🐛 Bug Fix

#### `Core/HelperClasses/Debugger` — nessun punto di accesso condiviso all'istanza della richiesta corrente

Ogni classe che dipende da `Debugger` lo riceve come parametro di costruttore/metodo con valore di default `new Debugger()` (reso possibile dal supporto di PHP 8.1 a `new` negli inizializzatori). Quando il chiamante omette il parametro — la norma, non l'eccezione, in tutto il codice applicativo esistente: nessun esempio in `Sample/`, `TestsApplication/`, nei template di scaffolding o nella documentazione passa esplicitamente l'istanza corretta a `RenderService::generateView()` — ciascuna di queste classi finisce con una propria istanza isolata. `BaseController` riceve correttamente l'istanza condivisa tramite `ControllerFactory` (che la inietta esplicitamente via reflection), ma quell'istanza non arriva mai a `RenderService::generateView()` (dove la debug bar viene effettivamente generata), né a `BaseAdapter`/`DataMapper` (dove vengono conteggiate le query eseguite), né a `BaseForm` (dove `isValid()` chiama `setFormFilter()`), perché nessuno di questi punti la passa esplicitamente. L'effetto pratico, mai notato perché silenzioso: la debug bar non ha mai mostrato dati reali in nessuno scenario realistico.

`Debugger` espone ora `getInstance()`/`setInstance()`/`resetInstance()`, sul modello già in uso in `Config` e `RenderService`. I punti di wiring elencati sotto sostituiscono il parametro `Debugger $debugger = new Debugger()` con `?Debugger $debugger = null` e delegano il fallback a `Debugger::getInstance()` nel corpo del metodo — necessario perché PHP consente `new` ma non chiamate a metodi statici arbitrari come valore di default di un parametro. La dependency injection resta intatta: chi passa già un'istanza esplicita (o un mock, nei test) continua a poterlo fare esattamente come prima.

**File modificati**:
- **`Core/HelperClasses/Debugger.php`**: aggiunti i metodi statici `getInstance()`, `setInstance()`, `resetInstance()`
- **`Public/index.php`**: `$debugger = Debugger::getInstance()` al posto di `new Debugger()`
- **`Core/HelperClasses/Dispatcher.php`**: parametro `$debugger` reso nullable con fallback a `Debugger::getInstance()`
- **`Core/HelperClasses/Dispatcher/ControllerFactory.php`**: idem
- **`Core/BaseClasses/BaseController.php`**: idem (rimossa la constructor property promotion su `$debugger` per consentire il fallback)
- **`Core/BaseClasses/BaseForm.php`**: idem
- **`Core/Services/RenderService.php`**: `generateView()`, idem
- **`Orm/BaseClasses/BaseAdapter.php`**: idem
- **`Tests/Core/HelperClasses/DebuggerTest.php`**: aggiunti `testGetInstanceReturnsSameInstance()`, `testSetInstanceAllowsInjectingCustomInstance()`, `testResetInstanceCreatesNewInstanceOnNextGet()`; `setUp()`/`tearDown()` resettano l'istanza singleton
- **`Tests/Core/BaseClasses/BaseFormTest.php`**, **`Tests/Core/BaseClasses/BaseControllerTest.php`**, **`Tests/Core/HelperClasses/DispatcherTest.php`**: `setUp()`/`tearDown()` chiamano `Debugger::resetInstance()` per evitare che lo stato del singleton si propaghi da un test al successivo

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica viene ristretta. I parametri toccati passano da `Debugger` (con default `new Debugger()`) a `?Debugger` (con default `null`) — un allargamento del tipo accettato, non una restrizione: chi passava già un'istanza esplicita continua a farlo senza modifiche. I tre nuovi metodi statici su `Debugger` sono puramente additivi.
- **Cambiamento di comportamento osservabile**: la debug bar (attiva solo con `developmentEnvironment` a `true`) mostra ora query eseguite, errori di validazione dei form e variabili di vista realmente accumulati durante la richiesta, laddove prima veniva sempre generata da un'istanza vuota. Nessun impatto in produzione.
- **Ciclo di vita**: lo stato del singleton è delimitato alla singola esecuzione dello script (PHP-FPM/Apache mod_php/CLI, il modello di deploy assunto da `Public/index.php`); non ci sono implicazioni in ambienti a processo persistente (Swoole, RoadRunner), che il framework non supporta attualmente.

---

## [12.0.7] - 2026-08-01 - Correzione Gestione Valori Non Stringa in Filter::customFilter()

Patch che corregge un difetto di `Filter::customFilter()`, l'unico metodo della classe `Filter` che passava il valore da validare direttamente a una funzione nativa di stringa (`preg_match()`) senza verificarne preventivamente il tipo, a differenza di tutti gli altri metodi (`isString()`, `isEmail()`, `isSecurePassword()`, ecc.) che già gestiscono in modo uniforme i valori non stringa restituendo `false`.

### 🐛 Bug Fix

#### `Core/HelperClasses/Filter::customFilter()` — valori non stringa passati direttamente a `preg_match()`

`customFilter()` dichiara `$value` come `mixed` ma lo passa senza controlli al parametro `$subject` di `preg_match()`, tipizzato internamente come `string` non nullable. Quando questo filtro viene collegato tramite `FilterType::customFilter` a un campo opzionale di un `BaseForm` (ad esempio uno slug che rispetta un pattern di caratteri consentiti), `FormValidator` valorizza il dato a validare con `null` per un campo lasciato vuoto e lo passa comunque al filtro: `preg_match()` riceve quindi direttamente `null`, che PHP 8.1+ segnala come deprecato e può risultare in un comportamento non controllato, invece del fallimento di validazione pulito (`false`) che ci si aspetterebbe in analogia con gli altri metodi della classe.

`customFilter()` ora verifica esplicitamente `is_string($value)` prima di invocare `preg_match()`, e confronta l'esito con `=== 1` invece di affidarsi alla conversione implicita int→bool del valore restituito da `preg_match()` (che vale anche `false` in caso di espressione regolare non valida). Qualunque valore non stringa, incluso `null`, produce ora un fallimento di validazione esplicito e coerente con il resto della classe.

**File modificati**:
- **`Core/HelperClasses/Filter.php`**: `customFilter()`, aggiunta guardia `is_string($value)` e confronto stretto `=== 1` sul risultato di `preg_match()`
- **`Tests/Core/HelperClasses/FilterTest.php`**: `testCustomFilter()`, aggiunta copertura per valori non stringa (`null`, `int`, `bool`, `array`)

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la firma del metodo resta invariata (`mixed $value, string $regularExpression`). L'unico cambiamento di comportamento osservabile riguarda i valori non stringa passati a `customFilter()`: prima raggiungevano `preg_match()` così come sono, ora restituiscono `false` in modo esplicito, coerentemente con `isString()` e gli altri metodi di validazione della classe.

---

## [12.0.6] - 2026-07-23 - Correzione Corruzione Slug Numerici nel Dispatch verso CallableController

Patch che corregge un difetto nell'inoltro delle richieste verso i controller che implementano `CallableController` (routing dinamico via `__call()`), per cui la porzione di slug numerica-con-trattini di un URL veniva irrimediabilmente corrotta prima di raggiungere il metodo magico del controller.

### 🐛 Bug Fix

#### `Core/HelperClasses/Dispatcher::executeCallableController()` — slug con parti numeriche separate da trattino decodificati in modo errato

`executeCallableController()` invocava sempre il controller usando `parsedAction`, la versione dello slug convertita in camelCase da `NotationManager::convertToCamelCase()` (pensata per i nomi di metodo reali, non per i segmenti di uno slug arbitrario). Per uno slug come `slug-with-2000-01-01-day`, la conversione produce `slugWith20000101Day`: i trattini tra cifre vengono rimossi senza lasciare alcun separatore, rendendo impossibile ricostruire a valle il valore originale (`2000-01-01` diventa indistinguibile da `20000101`). Poiché il controller non definisce un metodo reale con quel nome, la chiamata ricadeva su `__call()`, che riceveva quindi il nome già corrotto.

`executeCallableController()` ora chiama il controller con `parsedAction` solo se corrisponde a un metodo realmente definito sulla classe (`ReflectionClass::hasMethod()`); altrimenti utilizza `pathAction`, il segmento di URL originale, non trasformato — lo stesso valore già usato da `isCallableController()` per la verifica di compatibilità tramite `checkCompatibility()`, ripristinando la coerenza tra i due controlli.

**File modificati**:
- **`Core/HelperClasses/Dispatcher.php`**: `executeCallableController()` sceglie tra `parsedAction` e `pathAction` in base a `ReflectionClass::hasMethod()`
- **`Tests/Core/HelperClasses/DispatcherTest.php`**: aggiornate le asserzioni di `testSimpleSlug`, `testGerarchicSlug`, `testMultipleGerarchicSlug` sul valore atteso (slug non più convertito in camelCase); aggiunto `testSlugWhithNumericPart` a copertura della regressione
- **`TestsApplication/Controllers/SlugController.php`**: `checkCompatibility()`, aggiunto il caso di slug con parte numerica

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica modificata. Per i `CallableController` che si affidano a `__call()`, il valore ricevuto come nome del metodo cambia da una versione camelCase corrotta al segmento di URL originale — un fix di comportamento, non una modifica di contratto pubblico.

---

## [12.0.5] - 2026-07-17 - Correzione Permessi Cache/Logs/filesystemMedia Mai Applicati in Installazione

Patch che corregge un difetto della procedura di installazione (`sisma install`) per cui le cartelle scrivibili a runtime (`Cache`, `Logs`, `filesystemMedia`) non ricevevano mai i permessi di scrittura previsti dal codice, lasciando l'applicazione priva di accesso in scrittura subito dopo l'installazione.

### 🐛 Bug Fix

#### `Console/Services/Installation/InstallationManager` — permessi `0777` su `Cache`, `Logs`, `filesystemMedia` mai applicati

`install()` chiama `createProjectStructure()`, che creava già tutte e cinque le cartelle previste (`Config`, `Public`, `Cache`, `Logs`, `filesystemMedia`) con `mkdir(..., 0755, true)`. La successiva chiamata a `createAdditionalFolders()` — pensata apposta per portare `Cache`, `Logs` e `filesystemMedia` a `0777`, le uniche tre che l'applicazione deve poter scrivere a runtime, a differenza di `Config` e `Public` — eseguiva `mkdir()`/`chmod()` solo `if (!is_dir($path))`: condizione sempre falsa, perché le tre cartelle esistevano già per effetto di `createProjectStructure()`. Il blocco pensato per garantire la scrittura era quindi sempre inattivo, codice morto fin dalla sua introduzione.

L'effetto pratico: subito dopo l'installazione, `Cache`/`Logs`/`filesystemMedia` restavano a `0755`, di proprietà dell'utente che ha eseguito `sisma install` — tipicamente diverso dall'utente sotto cui gira il server web — impedendo a quest'ultimo di scrivere cache, log e media fino a un eventuale intervento correttivo esterno alla procedura di installazione stessa.

`createProjectStructure()` ora crea solo `Config` e `Public`; la creazione di `Cache`, `Logs` e `filesystemMedia` resta di esclusiva competenza di `createAdditionalFolders()`, che a questo punto le trova sempre assenti ed esegue realmente `mkdir(0777, true)` + `chmod(0777)`.

**File modificati**:
- **`Console/Services/Installation/InstallationManager.php`**: `createProjectStructure()`, rimosse `Cache`, `Logs`, `filesystemMedia` dall'elenco delle directory create

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica modificata; l'unico effetto osservabile è che `Cache`, `Logs` e `filesystemMedia` risultano ora scrivibili (`0777`) subito dopo l'installazione, come già previsto — ma mai applicato — dal codice preesistente.

---

## [12.0.4] - 2026-07-14 - Buffer-Involucro per il Recovery degli Errori Residui in Sviluppo

Patch che completa la correzione avviata in 12.0.3. La guardia `headers_sent()` introdotta in quella release per evitare la cascata di pagine d'errore duplicate in produzione impediva, come effetto collaterale non voluto, anche la visualizzazione della pagina di dettaglio per i warning residui in ambiente di sviluppo: da quando `RenderService` scarica realmente l'output a fine rendering (12.0.2), all'avvio della shutdown function registrata da `registerNonThrowableErrorHandler()` (che PHP esegue solo alla terminazione effettiva dello script) gli header risultavano ormai quasi sempre già inviati per qualunque richiesta completata con successo, facendo uscire la guardia prima ancora di controllare l'ambiente. Il risultato era la contraddizione esplicitamente esclusa dal changelog 12.0.3: un warning residuo, anche in sviluppo, non generava più `visibleError`.

### 🐛 Bug Fix

#### `Core/HelperClasses/ErrorHandler::registerNonThrowableErrorHandler()` — warning residui non mostravano più la pagina di dettaglio in sviluppo

La causa non era l'ordine dei controlli nella shutdown function, ma il fatto che il contenuto della risposta fosse già stato scaricato per davvero (quindi irrecuperabile) ben prima che la shutdown function avesse la possibilità di intervenire. PHP mantiene invece aperti i buffer di output durante l'esecuzione delle shutdown function, scaricandoli automaticamente solo al termine di tutte — la stessa proprietà su cui si basava implicitamente il comportamento (corretto) precedente alla chiusura esplicita del buffer introdotta in 12.0.2.

`registerNonThrowableErrorHandler()` apre ora un buffer-involucro (`ob_start()` grezzo, non tracciato da `BufferManager`) non appena viene invocato, prima ancora di registrare la shutdown function: essendo aperto fuori dal livello base tracciato da `BufferManager`, i normali cicli `start()`/`flush()` di `RenderService` — inclusi quelli innescati da rendering completati con successo — vi trasferiscono il contenuto senza mai scaricarlo realmente all'esterno, lasciandolo recuperabile fino alla reale terminazione dello script. Quando la shutdown function deve sostituire integralmente la risposta (sempre in sviluppo; solo per errori realmente fatali in produzione, dopo la consueta verifica `headers_sent()`), il nuovo metodo `BufferManager::discardAll()` scarta anche questo involucro — cosa che il precedente `clear()`, vincolato a non retrocedere sotto il livello base per non toccare buffer esterni al framework, non poteva fare — e resetta il livello base, cosicché il rendering della pagina d'errore che segue venga effettivamente consegnato come unico output della richiesta.

**File modificati**:
- **`Core/HelperClasses/BufferManager.php`**: aggiunto il metodo statico `discardAll()`
- **`Core/HelperClasses/ErrorHandler.php`**: `registerNonThrowableErrorHandler()` apre il buffer-involucro; sostituito `BufferManager::clear()` con `BufferManager::discardAll()` nel ramo di sostituzione della risposta

#### `Core/HelperClasses/Dispatcher::run()` — warning di deprecazione residuo su `QUERY_STRING` assente

Portato alla luce testando la correzione precedente: `strlen($this->request->server['QUERY_STRING'])` generava un warning di deprecazione (`strlen(): Passing null...`) ogni volta che la richiesta non aveva query string e la chiave non risultava valorizzata nell'array `$_SERVER` (caso riscontrato con il server PHP integrato). Il warning, residuo a fine richiesta, veniva finora silenziato dal difetto descritto sopra; una volta corretto quest'ultimo, avrebbe fatto scattare la pagina di dettaglio ad ogni richiesta priva di query string.

**File modificati**:
- **`Core/HelperClasses/Dispatcher.php`**: `run()`, `strlen($this->request->server['QUERY_STRING'] ?? '')`

### 📖 Documentazione

#### `docs-phpdoc/` — Rigenerazione completa

Rigenerata tramite `composer phpdoc` per riflettere il nuovo metodo `BufferManager::discardAll()`.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le firme pubbliche esistenti restano invariate; `BufferManager::discardAll()` è una nuova aggiunta puramente additiva.

---

## [12.0.3] - 2026-07-04 - Correzione Ordine `http_response_code()`/Flush e Cascata di Pagine d'Errore Duplicate

Patch che corregge due difetti resi visibili dalla chiusura esplicita del buffer introdotta in 12.0.2: impostare il codice di risposta HTTP dopo aver già scaricato l'output al client, e una shutdown function che non distingueva un errore fatale reale da un semplice warning residuo né verificava se una risposta fosse già stata inviata.

### 🐛 Bug Fix

#### `Core/Services/RenderService` — `http_response_code()` impostato dopo l'invio dell'output

Da quando `BufferManager::flush()` chiude realmente tutti i livelli di buffer del framework fino al floor (12.0.2), invocarlo durante il rendering scarica per davvero il contenuto al client, gli header compresi. `generateView()`, `generateData()` e `generateJson()` costruivano però l'oggetto `Response` — il cui costruttore chiama `http_response_code()` per impostare il codice desiderato (es. `500` per una pagina d'errore) — solo *dopo* aver chiamato `BufferManager::flush()`. A quel punto gli header erano già stati inviati, e PHP generava il warning `http_response_code(): Cannot set response code - headers already sent (output started at .../BufferManager.php:55)`.

Spostata la costruzione di `Response` prima di `BufferManager::flush()` in tutti e tre i metodi: il codice di stato viene ora impostato mentre l'output è ancora bufferizzato, prima che gli header vengano effettivamente inviati.

**File modificati**:
- **`Core/Services/RenderService.php`**: `generateView()`, `generateData()`, `generateJson()`

#### `Core/HelperClasses/ErrorHandler::registerNonThrowableErrorHandler()` — cascata di pagine d'errore duplicate

Il warning descritto sopra, in quanto ultimo errore PHP della richiesta, veniva intercettato da `error_get_last()` nella shutdown function registrata da `registerNonThrowableErrorHandler()`. Questa si limitava a verificare `is_array($error)`, senza distinguere un errore realmente fatale da un semplice warning né controllare se una risposta fosse già stata inviata per la richiesta corrente: trattava quindi il warning come un crash non catturato e tentava di renderizzare un'ulteriore pagina d'errore completa, la quale — generando a sua volta lo stesso warning — poteva ripetere la cascata una terza volta, questa volta mostrata "nuda" da PHP perché `display_errors` era già stato riattivato da `showErrorInDevelopmentEnvironment()` (chiamato nel blocco `finally` di `Public/index.php`, eseguito prima della shutdown function).

Aggiunte due guardie alla shutdown function:
- se gli header sono già stati inviati (`headers_sent()`), l'errore viene solo loggato, senza tentare di renderizzare un'altra pagina che si limiterebbe ad accodarsi all'output già in volo;
- in produzione, la pagina generica d'errore (`callInternalServerErrorAction()`) viene ora invocata solo se l'errore appartiene ai livelli realmente fatali (`E_ERROR`, `E_PARSE`, `E_CORE_ERROR`, `E_COMPILE_ERROR`, `E_USER_ERROR`, `E_RECOVERABLE_ERROR`), tramite il nuovo metodo privato `isFatalError()`; un warning residuo viene loggato ma non genera più una pagina di errore al posto della risposta già prodotta.

In ambiente di sviluppo il comportamento resta volutamente invariato: qualsiasi errore residuo, warning incluso, continua a generare la pagina di dettaglio (`nonThrowableError()`), scelta progettuale per rendere visibile ogni anomalia durante lo sviluppo.

**File modificati**:
- **`Core/HelperClasses/ErrorHandler.php`**: `registerNonThrowableErrorHandler()`, aggiunto il metodo privato `isFatalError()`

### ♻️ Pulizia Codice

#### `Core/HelperClasses/Dispatcher/ControllerFactory::createController()` — rimossa condizione "fast path" ridondante

Il metodo selezionava un "fast path" (`new $controllerClassName($this->dataMapper, $this->debugger)`) per i costruttori senza parametri, con un solo parametro `DataMapper`, o con `DataMapper` seguito da `Debugger`. Per tutti e tre i casi, il percorso generico `resolveConstructorArguments()` produce però esattamente lo stesso risultato: PHP ignora silenziosamente gli argomenti posizionali passati in eccesso rispetto ai parametri dichiarati da un costruttore, quindi passare sempre `$dataMapper`/`$debugger` a un costruttore che ne dichiara meno (o nessuno) equivaleva già a quanto fa `resolveConstructorArguments()` valutando i tipi dichiarati uno per uno. La condizione non copriva inoltre alcun caso non già gestito dal percorso generico: era codice morto.

Rimossa la condizione: `createController()` passa ora sempre attraverso `resolveConstructorArguments()`.

**File modificati**:
- **`Core/HelperClasses/Dispatcher/ControllerFactory.php`**

### 📖 Documentazione

#### `docs-phpdoc/` — Rigenerazione completa

Rigenerata tramite `composer phpdoc`. Nessuna modifica di rilievo: le correzioni di questa release non toccano segnature pubbliche né aggiungono classi, l'unico file con differenze (`SismaFramework-Core-Services-RenderService.html`) riflette esclusivamente lo spostamento dei numeri di riga dovuto al riordino del codice in `RenderService.php`.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le firme pubbliche di `RenderService`, `ErrorHandler` e `ControllerFactory` restano invariate; tutte le correzioni intervengono solo sulla logica interna.

---

## [12.0.2] - 2026-07-04 - Chiusura Esplicita del Buffer di Rendering in RenderService

Patch che rende esplicita la chiusura del buffer di output aperto da `RenderService` durante il rendering, invece di fare affidamento sullo scaricamento implicito a fine script. La correzione ha permesso di eliminare un workaround diventato necessario nella suite di test e ha reso visibili due difetti preesistenti che il workaround mascherava.

### 🐛 Bug Fix

#### `Core/Services/RenderService` — Buffer di rendering non chiuso esplicitamente

`assemblesComponents()` (usato da `generateView()` e `generateData()`) e `generateJson()` aprono un livello di buffer tramite `BufferManager::start()` ma non lo richiudevano mai esplicitamente: il contenuto renderizzato restava bufferizzato fino alla chiusura naturale dello script PHP, che scarica automaticamente i buffer residui a fine richiesta. Questo comportamento implicito funziona in un normale ciclo richiesta/risposta (un processo per richiesta), ma lascia il buffer indefinitamente "in sospeso" in qualunque contesto che riutilizzi lo stesso processo per più cicli logici — come la suite di test, dove PHPUnit esegue centinaia di test nello stesso processo.

Aggiunta una chiamata esplicita a `BufferManager::flush()` al termine di `generateView()`, `generateData()` e `generateJson()`, subito prima di restituire la `Response`: il buffer aperto da ciascuna chiamata viene ora sempre chiuso nello stesso punto logico in cui viene aperto, senza fare affidamento sullo scaricamento implicito di fine script. Valutata anche l'aggiunta della stessa chiamata in `Dispatcher::run()`: verificato che è superflua, perché `BufferManager::start()` viene invocato solo da `RenderService`, che ora si chiude sempre da solo.

**File modificati**:
- **`Core/Services/RenderService.php`**: `generateView()`, `generateData()` e `generateJson()` chiudono il proprio buffer con `BufferManager::flush()` prima di ritornare

### 🧪 Test

#### Allineamento della suite dei test alla nuova gestione del buffer

Con `BufferManager::flush()` ora invocato esplicitamente da `RenderService`, la suite di test ha smesso di richiedere il workaround manuale (`\ob_end_clean()` a inizio test) precedentemente necessario per compensare il buffer di rendering mai chiuso. Rimosse le chiamate manuali a `\ob_end_clean()` in `DispatcherTest`, `RenderTest` e `RenderServiceTest`, e unificate le chiamate multiple a `expectOutputRegex()` per singolo test (non supportate da PHPUnit oltre la prima) in un'unica regex con lookahead.

La correzione ha inoltre reso visibili due difetti preesistenti, prima mascherati dal workaround:
- le view di test (`TestsApplication/Views/**/*.php`) includevano i partial comuni (`baseHead.php`, `menu.php`, `footer.php`, `header.php`) con `require_once`: nel processo unico condiviso da PHPUnit, solo il primo render dell'intera suite li includeva realmente, lasciando `<head>` vuoto in tutti i render successivi. Cambiato in `require`.
- `DispatcherTest::testNotifyPath` verificava un titolo di pagina errato (`sample - index` invece di `sample - notify`, azione effettivamente instradata).

**File modificati**:
- **`Tests/Core/HelperClasses/DispatcherTest.php`**, **`Tests/Core/HelperClasses/RenderTest.php`**, **`Tests/Core/Services/RenderServiceTest.php`**: rimossi gli `\ob_end_clean()` manuali, unificate le `expectOutputRegex()` multiple, corretta l'asserzione di `testNotifyPath`
- **`TestsApplication/Views/controllerWithSlug/index.php`**, **`TestsApplication/Views/other/*.php`**, **`TestsApplication/Views/sample/*.php`**: `require_once` → `require` per l'inclusione dei partial comuni

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la firma pubblica di `RenderService` resta invariata; la correzione interviene solo sulla logica interna.

---

## [12.0.1] - 2026-07-03 - Fix: Copertura Incompleta Comando `sisma upgrade` (11.x → 12.0.0) e Miglioramenti al Sito di Autopromozione

### 🐛 Bug Fix

#### Estensione copertura comando `sisma upgrade` (11.x → 12.0.0)

La strategy `Upgrade11to12Strategy` copriva solo 2 delle 3 breaking change della 12.0.0 (rinomina `SelfReferencedModel` e riordino parametri di `setFulltextIndexColumn`), lasciando silenziosa la rimozione dei metodi deprecati e delle classi `LogException`/`NoLogException`.

**File aggiunti**:
- **`Console/Services/Upgrade/Transformers/ExceptionBaseClassTransformer.php`**: Riscrive `extends LogException`/`extends NoLogException` in `extends BaseException` (aggiungendo `implements ShouldBeLoggedException` per `LogException`) e aggiorna gli `use` statement corrispondenti; segnala per revisione manuale i casi non gestibili automaticamente (riferimento senza `extends`, `use` mancante)
- **`Console/Services/Upgrade/Transformers/DeprecatedMethodUsageTransformer.php`**: Rileva le chiamate ai metodi rimossi da `DependentModel`/`SelfDependentModel` (`countEntityCollectionByEntity()`, `getEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()`, e le controparti `...ByParentAndEntity()`) e le segnala per la migrazione manuale ai metodi magici, poiché il nome del metodo di destinazione dipende dal nome della proprietà usato a runtime e non può essere riscritto in modo sicuro con una trasformazione testuale

**File modificati**:
- **`Console/Services/Upgrade/Strategies/Upgrade11to12Strategy.php`**: Aggiunti i due nuovi transformer e ampliato `getBreakingChanges()` con la rimozione dei metodi deprecati, la rimozione di `LogException`/`NoLogException` e la rimozione delle costanti inutilizzate da `Config/config.php`
- **`Console/Services/Upgrade/UpgradeManager.php`**: I warning raccolti dai transformer vengono ora inclusi nel report anche per i file che non hanno subito modifiche automatiche di contenuto (prima erano scartati se `changesCount` restava a 0, es. per un transformer di sola rilevazione)

#### `robots.txt` e `sitemap.xml` non raggiungibili (404) sul sito di autopromozione

Le richieste a `/robots.txt` e `/sitemap.xml` restituivano la pagina di errore generica del sito (`Errore` seguito dal path grezzo) invece del contenuto atteso. I due file erano posizionati nella root del modulo `Sample/`, ma `ResourceHandler::handleResourceFile()` risolve i file statici solo in tre percorsi: la root di progetto, gli assets strutturali del framework e la cartella `Assets/` del modulo applicativo (`Sample/Assets/`) — mai la root del modulo stesso, che è riservata all'albero di classi/viste (`Controllers/`, `Models/`, `Views/`, ecc.). Non trovando il file in nessuno dei tre percorsi, il dispatcher lanciava una `PageNotFoundException` con il path richiesto come messaggio, gestita da `SampleController::error()` come una pagina di errore qualsiasi.

**File spostati**:
- **`Sample/robots.txt`** → **`Sample/Assets/robots.txt`**
- **`Sample/sitemap.xml`** → **`Sample/Assets/sitemap.xml`**

#### `Config/config.php` — La root del sito (`/`) serviva la pagina degli esempi invece della homepage

`DEFAULT_PATH` era impostato su `sample`: `RouteResolver::parsePath()` lo usa come controller quando l'URL è vuoto, quindi ogni richiesta a `/` risolveva a `SampleController::index()` (la lista di articoli demo) invece che a `HomeController::index()` (la landing page del framework). `HomeController::welcome()`, il cui docblock dichiara `URL: /`, era di fatto irraggiungibile da quel path — mentre `sitemap.xml` e `robots.txt` indicavano `/` come homepage con priorità massima.

**File modificati**:
- **`Config/config.php`**: `DEFAULT_PATH` da `"sample"` a `"home"` — la root ora risolve direttamente a `HomeController::index()`

#### `Core/HelperClasses/Dispatcher/ControllerFactory.php` — Istanziazione errata dei controller con parametri di costruttore aggiuntivi dopo `DataMapper`

`createController()` decideva se usare la "fast path" di istanziazione (`new $controllerClassName($this->dataMapper, $this->debugger)`) controllando solo che il primo parametro del costruttore fosse di tipo `DataMapper`, senza verificare che il secondo fosse effettivamente `Debugger`. Per un controller con firma `__construct(DataMapper $dataMapper, XxxService $xxxService)` — come `Sample/Controllers/HomeController.php`, `DocsController.php` e `SampleController.php`, che accettano `FrameworkInfoService` come secondo parametro — veniva comunque intrapresa la fast path, passando un'istanza di `Debugger` al posto del servizio atteso: il dispatcher reale falliva con un `TypeError` all'istanziazione del controller.

Il controllo ora enumera esplicitamente i soli casi ammessi per la fast path: costruttore senza parametri, un solo parametro di tipo `DataMapper`, oppure esattamente due parametri rispettivamente `DataMapper` e `Debugger`. Qualsiasi altra combinazione (inclusi eventuali costruttori con tre o più parametri) passa sempre dalla risoluzione generica `resolveConstructorArguments()`, che istanzia ogni parametro in base al proprio tipo — più robusta anche di un controllo basato solo su "il secondo parametro è `Debugger`?", che avrebbe comunque richiamato la fast path (con soli due argomenti posizionali) anche in presenza di un eventuale terzo parametro obbligatorio.

**File modificati**:
- **`Core/HelperClasses/Dispatcher/ControllerFactory.php`**

#### `Sample/Controllers/SampleController::protected()` — Metodi inesistenti su `Authentication`

L'azione chiamava `$auth->isLogged()`, `$auth->getAuthenticatedUser()` e `$auth->getUserIdentifier()` su `Security\HttpClasses\Authentication`: nessuno di questi tre metodi esiste, né su quella classe né sulla base `BaseAuthentication` (che espone solo `getAuthenticableInterface()`, utilizzabile esclusivamente nella stessa richiesta in cui `checkAuthenticable()` ha già validato le credenziali). Qualunque richiesta a `/sample/protected` falliva con un `Error: Call to undefined method`. Mancava inoltre la view `sample/protected.php`, mai creata.

Come documentato in `docs/security.md`, `Authentication` si occupa solo della *validazione* delle credenziali in fase di login; la persistenza dello stato di autenticazione tra richieste va gestita tramite `Session`. Riscritta l'azione per verificare `Session::hasItem('userId')`, coerente con l'esempio di login già presente nella documentazione. Il modulo demo non include un flusso di login (nessuna entity implementa `AuthenticableInterface`), quindi l'azione dimostra il pattern di guardia ma reindirizza sempre alla pagina di errore in assenza di sessione.

**File aggiunti**:
- **`Sample/Views/sample/protected.php`**

**File modificati**:
- **`Sample/Controllers/SampleController.php`**: `protected()` non richiede più `Authentication` come parametro, usa `Session::hasItem()`/`Session::getItem()`

#### `Core/HelperClasses/BufferManager` — `clear()`/`flush()` non gestivano output buffer annidati

`clear()` e `flush()` operavano solo sul livello di output buffer più interno (`ob_clean()`/`ob_flush()` agiscono su un singolo livello), mentre diverse view che si appoggiano a `siteLayout.php` aprono un proprio buffer annidato (`ob_start()` per catturare `$content` prima di includere il layout condiviso) dentro quello già aperto da `RenderService::assemblesComponents()`. Se un'eccezione (ogni `BaseException`, incluse tutte le eccezioni HTTP del framework, chiama `BufferManager::clear()` nel proprio costruttore) veniva sollevata mentre il buffer della view era ancora aperto, `clear()` ripuliva solo quel livello interno, lasciando aperto e non azzerato il livello esterno del framework — una correttezza che si è retta finora solo sul fatto che quel livello esterno risultava sempre vuoto in pratica, non su una garanzia del codice.

`clear()`/`flush()` ora svuotano in loop tutti i livelli di buffer aperti dal framework, tramite `ob_end_clean()`/`ob_end_flush()`. Per evitare di richiudere buffer non di proprietà del framework (es. quello di PHPUnit durante i test, o un eventuale buffer aperto dal server prima dell'avvio della richiesta), la classe memorizza ora un livello di base (`$baseLevel`), rilevato al primo utilizzo, sotto il quale i due metodi non scendono mai. Una prima versione che svuotava incondizionatamente fino al livello 0 assoluto è stata scartata perché rompeva l'isolamento dei buffer di PHPUnit (57 test segnalati come "risky" nella suite completa).

**File modificati**:
- **`Core/HelperClasses/BufferManager.php`**

### 📖 Documentazione

#### `docs-phpdoc/` — Rigenerazione completa

Rigenerata tramite `composer phpdoc` per includere le nuove classi introdotte in questa release (`ExceptionBaseClassTransformer`, `DeprecatedMethodUsageTransformer`) e riflettere le modifiche a `Upgrade11to12Strategy` e `UpgradeManager`. `Sample/`, `Config/` e `Tests/` restano esclusi dalla generazione (`phpdoc.xml`), quindi le modifiche al sito di autopromozione e alla configurazione di questa release non compaiono in questa documentazione API.

### 🎨 Miglioramenti Sito di Autopromozione (Sample)

#### Rimosso l'uso di `ob_start()`/`ob_get_clean()` dalle view (`commonParts/siteLayout.php` sostituito da header/footer)

Le view basate sul layout condiviso (`home/*`, `docs/*`, quasi tutte le `sample/*`) catturavano il proprio contenuto con `ob_start()`/`ob_get_clean()` in una variabile `$content`, poi interpolata a metà di `siteLayout.php` tra navbar e footer — un buffer annidato dentro quello già aperto da `RenderService::assemblesComponents()`. Non è il pattern documentato dal framework: `docs/views.md` indica esplicitamente di dividere il layout in `header.php`/`footer.php` e usare `require` sequenziali, proprio per evitare qualunque trucco di output buffering nelle view. Le view più vecchie del sito (`error.php`, `notify.php`) seguivano già correttamente questo pattern.

`Sample/Views/commonParts/siteLayout.php` è stato sostituito da `siteLayoutHeader.php` (tutto fino alla chiusura della navbar) e `siteLayoutFooter.php` (dal footer alla chiusura di `</html>`). Le 12 view interessate ora fanno `require` del primo prima del contenuto e del secondo dopo, senza alcun output buffering proprio. Verificato con rendering reale (PHP built-in server) di tutte le pagine coinvolte, oltre alla suite PHPUnit completa.

**File aggiunti**:
- **`Sample/Views/commonParts/siteLayoutHeader.php`**, **`Sample/Views/commonParts/siteLayoutFooter.php`**

**File rimossi**:
- **`Sample/Views/commonParts/siteLayout.php`**

**File modificati**:
- **`Sample/Views/home/index.php`**, **`home/privacy.php`**, **`home/cookies.php`**, **`docs/index.php`**, **`docs/changelog.php`**, **`docs/viewer.php`**, **`sample/index.php`**, **`sample/articlesByAuthor.php`**, **`sample/filterByStatus.php`**, **`sample/search.php`**, **`sample/showArticle.php`**, **`sample/protected.php`**
- **`Sample/README.md`**, **`Sample/SITE_INFO.md`**: riferimenti a `siteLayout.php` aggiornati

#### Versione e data di rilascio visibili nel sito

La versione corrente del framework e la data di rilascio non erano visibili in nessuna pagina del sito di autopromozione (`Sample`), se non nel `CHANGELOG.md`. Aggiunto un badge versione in navbar (linkato a `/docs/changelog`) e una riga "Versione X.Y.Z — rilasciata il ..." nel footer; corretto anche il campo `softwareVersion` nel JSON-LD della homepage, rimasto hardcoded a `10.0.3` per diverse major.

Le informazioni vengono ricavate automaticamente da `composer.json` (versione) e dal primo blocco datato del `CHANGELOG.md` (data di rilascio corrispondente), tramite un nuovo Service iniettato nei controller — coerente con il pattern di dependency injection già usato per `DataMapper`/`Debugger` — evitando così di doverle allineare manualmente ad ogni rilascio.

**File aggiunti**:
- **`Sample/Services/FrameworkInfoService.php`**: legge la versione da `composer.json` e la data di rilascio corrispondente dal `CHANGELOG.md`

**File modificati**:
- **`Sample/Controllers/HomeController.php`**, **`Sample/Controllers/DocsController.php`**, **`Sample/Controllers/SampleController.php`**: iniettato `FrameworkInfoService` e valorizzate le var `frameworkVersion`/`frameworkReleaseDate`
- **`Sample/Views/commonParts/siteLayout.php`**: badge versione in navbar, riga versione/data nel footer, `softwareVersion` dinamico nel JSON-LD

#### Rimozione codice di debug residuo

Rimossi gli script usati per diagnosticare il bug del parser Markdown risolto in 11.8.1, mai ripuliti dopo il fix, incluso un metodo di controller raggiungibile pubblicamente via URL.

**File rimossi**:
- **`Sample/test_parser.php`**, **`Sample/test_regex.php`**, **`Sample/debug_markdown.php`**

**File modificati**:
- **`Sample/Controllers/DocsController.php`**: rimosso il metodo `debugRegex()` (azione pubblica non referenziata da alcuna vista o link)

#### `Sample/module.json` — Allineamento versione

`framework_version` e `requires.sismaframework` erano rimasti fermi a `11.0.0`; allineati a `12.0.1`.

**File modificati**:
- **`Sample/module.json`**

#### `Sample/Assets/sitemap.xml` — Allineamento con le pagine reali del sito

La sitemap indicizzava solo 2 delle 31 pagine di documentazione (`getting-started`, `api-reference`), non includeva `/docs/changelog`, ed elencava tutte le pagine con `<lastmod>` fermo al `2025-01-15`. Riscritta per includere l'intero albero di `docs/index.md`, raggruppato per sezione con priorità decrescente, e aggiornate le date.

**File modificati**:
- **`Sample/Assets/sitemap.xml`**

### ✅ Backward Compatibility

- **Nessun Breaking Change**: tutte le modifiche di questa sezione riguardano esclusivamente il sito demo/autopromozione (`Sample`); non toccano alcuna API pubblica del framework.

## [12.0.0] - 2026-07-02 - Breaking Changes: Rinomina `SelfReferencedModel` e Riordinamento Parametri `Query`

### 💥 Breaking Changes

#### `SelfReferencedModel` → `SelfDependentModel`

La classe `SelfReferencedModel` è stata rinominata in `SelfDependentModel` per allineare la nomenclatura del layer model al concetto di **dipendenza** (anziché referenziazione). Nel layer model la chiave classificatoria è la presenza di chiavi esterne nell'entità gestita (dipendenza), non il fatto di essere referenziata da altre entità (referenziazione, concetto proprio del layer entity). L'autoreferenziazione è bidirezionale, quindi un'entità autoreferenziata è anche autodipendente; il nome `SelfDependentModel` riflette correttamente la prospettiva del layer model.

**File modificati**:
- **`Orm/ExtendedClasses/SelfDependentModel.php`**: Rinominato da `SelfReferencedModel.php`; classe rinominata da `SelfReferencedModel` a `SelfDependentModel`
- **`Console/Enumerations/ModelType.php`**: Case `selfReferencedModel` → `selfDependentModel`, valore `"SelfReferencedModel"` → `"SelfDependentModel"`
- **`Console/Commands/ScaffoldCommand.php`**: Aggiornati i riferimenti stringa
- **`Sample/Models/SampleSelfReferencedEntityModel.php`**: `use` e `extends` aggiornati
- **`Tests/Orm/ExtendedClasses/SelfDependentModelTest.php`**: Rinominato da `SelfReferencedModelTest.php`; aggiornati `use` e nome classe

**Migrazione**: Sostituire ogni occorrenza di `SelfReferencedModel` con `SelfDependentModel` nei `use` statement e nelle dichiarazioni `extends` dei propri model.

#### `Query::setFulltextIndexColumn()` — Riordinamento parametri

I parametri del metodo `setFulltextIndexColumn` della classe `Query` sono stati riordinati per garantire coerenza con la firma degli altri metodi della classe.

**File modificati**:
- **`Orm/HelperClasses/Query.php`**: Riordinati i parametri di `setFulltextIndexColumn`
- **`Tests/Orm/HelperClasses/QueryTest.php`**: Aggiornate le chiamate di test

**Migrazione**: Verificare e aggiornare l'ordine degli argomenti in ogni chiamata a `setFulltextIndexColumn`.

#### Rimozione metodi e classi deprecati

Come pianificato, i metodi e le classi deprecati con rimozione prevista in questa versione sono stati eliminati.

**`DependentModel`** — rimossi i metodi deprecati dalla v10.1.0:
- `countEntityCollectionByEntity()`, `getEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()` → usare i metodi magici `countBy{PropertyName}()`, `getBy{PropertyName}()`, `deleteBy{PropertyName}()`

**`SelfDependentModel`** — rimossi i metodi deprecati dalla v10.1.0:
- `countEntityCollectionByParentAndEntity()`, `getEntityCollectionByParentAndEntity()`, `deleteEntityCollectionByParentAndEntity()` → usare i metodi magici `countByParentAnd{PropertyName}()`, `getByParentAnd{PropertyName}()`, `deleteByParentAnd{PropertyName}()`

**`Security/ExtendedClasses/LogException`** e **`Security/ExtendedClasses/NoLogException`** — rimosse interamente, deprecate dalla v11.0.0. `AccessDeniedException` ora estende direttamente `BaseException` implementando `ShouldBeLoggedException`.

**File modificati**:
- **`Orm/ExtendedClasses/DependentModel.php`**, **`Orm/ExtendedClasses/SelfDependentModel.php`**: rimossi i metodi deprecati
- **`Orm/ExtendedClasses/ReferencedEntity.php`**: aggiornato l'uso interno dei metodi deprecati con chiamate dinamiche ai metodi magici corrispondenti
- **`Core/Exceptions/AccessDeniedException.php`**: estende ora `BaseException` implementando `ShouldBeLoggedException` direttamente
- **`Sample/Models/SampleDependentEntityModel.php`**: rimosso l'esempio basato sui metodi deprecati
- **`Tests/Orm/ExtendedClasses/DependentModelTest.php`**, **`Tests/Orm/ExtendedClasses/SelfDependentModelTest.php`**: test aggiornati per usare i metodi magici

**File rimossi**:
- **`Security/ExtendedClasses/LogException.php`**
- **`Security/ExtendedClasses/NoLogException.php`**

**Migrazione**: Sostituire ogni chiamata ai metodi rimossi con l'equivalente metodo magico; sostituire `extends LogException`/`extends NoLogException` con `extends BaseException` (implementando `ShouldBeLoggedException` se la classe deve essere loggata).

### ✨ Nuove Funzionalità

#### Supporto upgrade automatico 11.x → 12.x nel comando `sisma upgrade`

Il sistema di upgrade automatico dei moduli ora copre anche la migrazione dalla versione 11 alla 12. Le due breaking change di questa versione vengono gestite tramite due nuovi transformer, integrati nella nuova strategy `Upgrade11to12Strategy`.

**Transformer `ClassRenameTransformer`** (confidence: 95%):
- Rinomina identificatori (classi, enum case, stringhe letterali) usando word boundary
- Gestisce `use` statement, dichiarazioni `extends` e riferimenti a enum case
- Usato per `SelfReferencedModel` → `SelfDependentModel` e `selfReferencedModel` → `selfDependentModel`
- Nessun intervento manuale richiesto

**Transformer `FulltextIndexColumnTransformer`** (confidence: 70%):
- Riordina automaticamente i 5 argomenti posizionali di `setFulltextIndexColumn()` alla nuova firma
- Chiama con ≤ 2 argomenti: nessuna modifica
- Chiama con 5 argomenti: reorder automatico
- Chiama con 3 o 4 argomenti: nessuna modifica automatica, flag `requiresManualReview` con warning

**File aggiunti**:
- **`Console/Services/Upgrade/Transformers/ClassRenameTransformer.php`**: Nuovo transformer generico per rinominare identificatori
- **`Console/Services/Upgrade/Transformers/FulltextIndexColumnTransformer.php`**: Nuovo transformer per il riordino parametri di `setFulltextIndexColumn()`
- **`Console/Services/Upgrade/Strategies/Upgrade11to12Strategy.php`**: Nuova strategy per l'upgrade 11.x → 12.0.0
- **`Tests/Console/Services/Upgrade/Strategies/Upgrade11to12StrategyTest.php`**: Test della nuova strategy
- **`Tests/Console/Services/Upgrade/Transformers/ClassRenameTransformerTest.php`**: Test del `ClassRenameTransformer`
- **`Tests/Console/Services/Upgrade/Transformers/FulltextIndexColumnTransformerTest.php`**: Test del `FulltextIndexColumnTransformer`

**File modificati**:
- **`Console/Services/Upgrade/UpgradeManager.php`**: Aggiunta `Upgrade11to12Strategy` all'array delle strategy in `selectStrategy()`

#### `Console/Traits/InteractiveInputTrait` — Iniezione dello stream di input per i test

Il trait espone ora il metodo pubblico `setInputStream()`, che permette di sostituire lo stream `php://stdin` usato da `ask()`, `askConfirmation()` e `askSecret()` con uno stream arbitrario (es. `php://memory`), rendendo testabili i comandi interattivi senza dover simulare un vero input da terminale. Lo stream, se non iniettato esplicitamente, viene aperto una sola volta e riutilizzato tra le chiamate successive (in precedenza veniva aperto e richiuso ad ogni singola richiesta).

**File modificati**:
- **`Console/Traits/InteractiveInputTrait.php`**: aggiunti i metodi `setInputStream()` e `getInputStream()`; lo stream è ora conservato nella proprietà `$inputStream` invece di essere aperto/chiuso ad ogni chiamata
- **`Tests/Console/Traits/InteractiveInputTraitTest.php`**: nuovi test basati su stream di input iniettati
- **`Tests/Console/Commands/InstallationCommandTest.php`**: nuovi test del flusso di configurazione interattiva del database basati su stream di input iniettati

### 🔧 Pulizia Configurazione

#### `Config/config.php` e `Core/HelperClasses/Config.php` — Rimozione costanti non utilizzate

Rimosse le costanti dichiarate in `Config/config.php` (e le relative proprietà esposte da `Core/HelperClasses/Config.php`) non più referenziate da alcuna classe del framework: `ADAPTERS`, `ADAPTER_NAMESPACE`, `ADAPTER_PATH`, `CONFIGURATION_PASSWORD`, `CORE`, `CORE_NAMESPACE`, `CORE_PATH`, `DEFAULT_CONTROLLER`, `DEFAULT_CONTROLLER_NAMESPACE`, `DEFAULT_CONTROLLER_PATH`, `DEFAULT_META_URL`, `MODEL_PATH`, `ORM`, `ORM_NAMESPACE`, `ORM_PATH`, `PUBLIC_PATH`, `STRUCTURAL_RESOURCES_PATH`, `THIS_DIRECTORY`.

Rimosse anche `LOG_WARNING_ROW` e `LOG_DANGER_ROW`: non erano lette da alcuna classe del framework (che usa invece `LOG_VERBOSE_ACTIVE`, `LOG_DEVELOPMENT_MAX_ROW` e `LOG_PRODUCTION_MAX_ROW` per la rotazione dei log), ma solo da moduli applicativi esterni per colorare un indicatore nella dashboard di back-end. La loro dichiarazione va spostata nel file di configurazione del modulo consumatore, secondo il pattern già seguito da costanti equivalenti (es. soglie di warning/danger per la dimensione dei media).

**File modificati**:
- **`Config/config.php`**: rimosse le costanti sopra elencate
- **`Core/HelperClasses/Config.php`**: rimosse le proprietà `readonly` corrispondenti
- **`docs/configuration-reference.md`**, **`docs/controllers.md`**: aggiornati i riferimenti alle costanti rimosse

**Migrazione**: chi facesse riferimento diretto a una di queste costanti tramite `\Config\NOME_COSTANTE` in un modulo applicativo deve dichiararla nel file di configurazione del proprio modulo.

---

## [11.9.0] - 2026-06-27 - Configurazione Database e Crittografia tramite Variabili d'Ambiente

Questa minor release permette di configurare le credenziali del database e la passphrase di cifratura tramite variabili d'ambiente, evitando di doverle scrivere come valori letterali in `Config/configFramework.php` — file che, a differenza di `Config/config.php`, viene generato durante l'installazione e tipicamente committato nel progetto applicativo. L'installer rileva automaticamente quando queste variabili sono già presenti nell'ambiente e salta la richiesta interattiva/CLI corrispondente.

### ✨ Nuove Funzionalità

#### `Config/config.php` — Costanti database e cifratura risolte tramite `getenv()`

Le costanti `DATABASE_HOST`, `DATABASE_NAME`, `DATABASE_USERNAME`, `DATABASE_PASSWORD`, `DATABASE_PORT` ed `ENCRYPTION_PASSPHRASE` non sono più dichiarate con `const` ma con `define(__NAMESPACE__ . '\NOME_COSTANTE', getenv('NOME_COSTANTE') ?: "")`. Questo era necessario perché PHP non ammette chiamate a funzione (`getenv()`) all'interno di un'espressione costante dichiarata con `const`; `define()` accetta invece un'espressione valutata a runtime. Il namespace va qualificato esplicitamente (`__NAMESPACE__ . '\...'`) perché, a differenza di `const`, `define()` non eredita automaticamente il namespace del file.

Se la variabile d'ambiente non è impostata, il fallback resta la stringa vuota `""`, identico al valore di default precedente: il comportamento per chi non adotta variabili d'ambiente è invariato.

**File modificati**:
- **`Config/config.php`**: le sei costanti elencate sopra convertite da `const` a `define()` con fallback a `getenv()`

#### `Console/Commands/InstallationCommand::collectDatabaseConfiguration()` — Skip automatico con variabili d'ambiente già presenti

Aggiunto il metodo privato `hasDatabaseConfigFromEnvironment()`, che verifica se almeno una tra `DATABASE_HOST`, `DATABASE_NAME`, `DATABASE_USERNAME`, `DATABASE_PASSWORD`, `DATABASE_PORT` è già impostata nell'ambiente del processo. Il controllo viene eseguito dopo quello sulle opzioni CLI (`--db-host` e affini, che restano prioritarie se esplicitamente fornite) e prima del prompt interattivo: se l'ambiente fornisce già la configurazione, l'installer stampa un messaggio informativo e prosegue senza chiedere nulla, evitando di scrivere un fallback letterale — e quindi un potenziale segreto — in `Config/configFramework.php`.

Aggiornato anche il testo di `--help` del comando per documentare il nuovo comportamento.

**File modificati**:
- **`Console/Commands/InstallationCommand.php`**: aggiunto `hasDatabaseConfigFromEnvironment()`; `collectDatabaseConfiguration()` lo invoca prima del prompt interattivo; aggiornato il testo di `configure()`

#### `.env.example` — Documentazione delle variabili d'ambiente consultate dal framework

Aggiunto un file `.env.example` nella root del framework che elenca le sei variabili d'ambiente lette via `getenv()` in `Config/config.php`. Il file è puramente documentale: il framework non effettua alcun parsing di file `.env` (nessuna nuova dipendenza, nessun loader interno) — le variabili devono essere rese disponibili come variabili d'ambiente del processo PHP da chi gestisce il deployment (Docker `env_file`, direttive del web server, `systemd EnvironmentFile`, export manuale, ecc.).

**File creati**:
- **`.env.example`**

### 🔧 Modifiche Interne

#### `Console/Services/Installation/InstallationManager::updateConfigFile()` — Supporto al nuovo pattern `define()+getenv()`

La sostituzione dei valori raccolti da CLI/prompt interattivo in `Config/configFramework.php` riconosceva solo il pattern `const NOME = "valore";`. Aggiunto un secondo pattern che riconosce `define(__NAMESPACE__ . '\NOME', getenv('NOME') ?: "valore")` e aggiorna soltanto il valore di fallback dopo `?:`, lasciando intatta la chiamata a `getenv()` — così l'ambiente continua ad avere priorità anche su un valore scritto in fase di installazione.

**File modificati**:
- **`Console/Services/Installation/InstallationManager.php`**: `updateConfigFile()` applica entrambi i pattern (`const` e `define()+getenv()`) per ciascuna chiave di configurazione

### ✅ Backward Compatibility

- **Nessun Breaking Change**: il nome, il namespace e le modalità di utilizzo delle costanti (`Config\DATABASE_HOST`, ecc.) restano identici per chi le consulta; cambia solo il meccanismo interno di dichiarazione (`define()` invece di `const`).
- **Comportamento di default invariato**: senza variabili d'ambiente impostate, il fallback è la stessa stringa vuota `""` di prima — installazioni standalone esistenti non notano differenze.
- **Funzionalità opt-in**: il rilevamento automatico in fase di installazione si attiva solo se l'ambiente fornisce già la configurazione; il flusso CLI/interattivo esistente resta invariato in tutti gli altri casi.

---

## [11.8.1] - 2026-06-25 - Correzione Parsing Code Block Annidati nelle Blockquote (Sample)

Patch che corregge il parser Markdown del sito di autopromozione/documentazione (`Sample/Controllers/DocsController.php`): i fenced code block annidati in una blockquote venivano interpretati in modo scorretto, corrompendo il rendering di tutto il contenuto successivo del documento. Corretto anche un fence orfano nel file `docs/advanced-orm.md`.

### 🐛 Bug Fixes

#### `Sample/Controllers/DocsController::parseMarkdown()` — Code block annidati in blockquote

La regex che estrae i fenced code block (sequenza di tre backtick) cercava i marcatori ovunque nel testo, senza considerare un eventuale prefisso `> ` di blockquote. Quando un code block era annidato in una blockquote (es. una riga `> ` seguita dai tre backtick e dal nome del linguaggio), il marcatore di chiusura — anch'esso prefissato da `> ` — non veniva riconosciuto come tale: la regex continuava ad espandersi non-greedy fino ai successivi tre backtick "nudi" (non prefissati da `> `) nel documento, inghiottendo tutto il contenuto intermedio (inclusi altri code block, header e liste) in un unico blocco corrotto con lingua errata.

Aggiunto un nuovo step, eseguito prima dell'estrazione dei code block "normali" e dello step delle blockquote, che riconosce specificamente i fenced code block prefissati da `> ` su ogni riga (apertura, contenuto e chiusura), rimuove il prefisso dal contenuto e li converte in `<pre><code>` esattamente come gli altri code block. Le righe di blockquote senza code block annidato continuano a essere gestite dallo step esistente.

**File modificati**:
- **`Sample/Controllers/DocsController.php`**: aggiunto step di estrazione per i code block annidati in blockquote in `parseMarkdown()`

#### `docs/advanced-orm.md` — Fence di chiusura orfano

Un marcatore di chiusura (tre backtick) senza apertura corrispondente era stato lasciato per errore dopo una lista (sezione "Best Practices" del capitolo sul lazy loading). Da quel punto in poi, l'alternanza apertura/chiusura dei fence successivi nel documento risultava sfasata, producendo blocchi di codice corrotti che inghiottivano header e sezioni successive.

**File modificati**:
- **`docs/advanced-orm.md`**: rimosso il fence orfano

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la modifica riguarda esclusivamente il rendering del sito demo/documentazione (`Sample`) e un file Markdown di documentazione; non tocca alcuna API pubblica del framework.

---

## [11.8.0] - 2026-06-23 - Miglioramento Flessibilità `addRequest()` in BaseForm e Standardizzazione Formattazione

Questa minor release estende la flessibilità del metodo `addRequest()` della classe `BaseForm` permettendo il controllo esplicito sulle sovrascritture di valori nella request. Inoltre, standardizza la formattazione del codice con miglior indentazione e trailing comma secondo le best practice PHP moderne.

### ✨ Nuove Funzionalità

#### `Core/BaseClasses/BaseForm::addRequest()` — Controllo esplicito sulle sovrascritture

Il metodo `addRequest()` è stato esteso con due miglioramenti:

**Ampliamento tipi di `$value`**:
- ❌ **Prima**: `string|array $value`
- ✅ **Dopo**: `string|int|float|bool|array|null $value`

Consente di iniettare nella request dati di diversi tipi primitivi, non solo stringhe e array.

**Aggiunta parametro `$override` con controllo sulle sovrascritture**:
- ❌ **Prima**: `protected function addRequest(string $propertyName, string|array $value): self` — sovrascrive sempre il valore
- ✅ **Dopo**: `protected function addRequest(string $propertyName, string|int|float|bool|array|null $value, bool $override = true): self`

Il parametro `$override = true` (default) mantiene il comportamento precedente: sovrascrive sempre. Passando `false`, il metodo scrive il valore **solo se** la proprietà non esiste ancora in `request->input`.

**Caso d'uso**:
```php
// Inietta un valore di default che non sovrascrive l'input dell'utente
$this->addRequest('email', 'default@example.com', override: false);
```

**File modificati**:
- **`Core/BaseClasses/BaseForm.php`**: Firma di `addRequest()` aggiornata; logica di controllo sulla sovrascrittura implementata

### 🎨 Miglioramenti Formattazione Codice

#### Standardizzazione Indentazione e Trailing Comma

Standardizzate le convenzioni di formattazione secondo PSR-12:

**Costruttore di `BaseForm`**:
- Apertura parentesi su nuova riga dopo `__construct(`
- Indentazione coerente dei parametri (4 spazi)
- Trailing comma dopo l'ultimo parametro
- Chiusura parentesi e apertura brace sulla stessa riga

**Metodi con parametri multipli**:
- Aggiunta trailing comma dopo l'ultimo parametro anche in `validate()` e `resolveEntity()`

**Vantaggi della trailing comma**:
- Migliora la diff nei version control (meno noise su modifiche EOL)
- Facilita l'aggiunta di nuovi parametri senza modificare la riga precedente
- Stile coerente con il resto del codebase moderno

**File modificati**:
- **`Core/BaseClasses/BaseForm.php`**: Formattazione costruttore e indentazione parametri standardizzate

### 🧪 Test

#### `Tests/Core/BaseClasses/BaseFormTest` — Copertura nuovo parametro `$override`

Aggiunti tre test per verificare il comportamento del nuovo parametro `$override` in `addRequest()`:

- `testAddRequestWithOverrideTrueShouldOverwriteExistingValue()`: Verifica che con `override = true` (default), un valore esistente viene sovrascritto dalla logica di `injectRequest()`
- `testAddRequestWithOverrideFalseShouldNotOverwriteExistingValue()`: Verifica che con `override = false`, un valore preesistente in `request->input` non viene sovrascritto
- `testAddRequestWithOverrideFalseShouldInjectMissingValue()`: Verifica che con `override = false`, un valore mancante viene comunque iniettato

**File creati**:
- **`TestsApplication/Forms/SimpleEntityWithAddRequestOverrideFalseForm.php`**: Form di test che utilizza `addRequest(..., override: false)`

**File modificati**:
- **`Tests/Core/BaseClasses/BaseFormTest.php`**: Aggiunti tre nuovi test

### ✅ Backward Compatibility

- **Nessun Breaking Change**: Il default `$override = true` mantiene il comportamento precedente per tutto il codice esistente
- **API Estensibile**: Chi ha esigenze specifiche di controllo sulle sovrascritture può ora passare `false` per ottenere il comportamento conservativo
- **Formattazione**: Le modifiche di formattazione non impattano il comportamento a runtime

---

## [11.7.0] - 2026-06-18 - Opzione `--module` e Discovery dei Moduli Non Configurati

Introduce l'opzione `--module=NomeModulo` per selezionare esplicitamente quale modulo deve gestire un comando quando più moduli registrano lo stesso nome. Aggiunge contestualmente la discovery automatica dei moduli fisicamente presenti su filesystem ma non ancora dichiarati in `MODULE_FOLDERS`, risolvendo il problema di bootstrap circolare per cui un modulo non poteva registrarsi tramite il proprio comando di installazione perché non ancora configurato.

### ✨ Nuove Funzionalità

#### `Console/HelperClasses/CommandDispatcher` — Opzione `--module` per selezione esplicita del modulo

Aggiunta l'opzione globale opzionale `--module=NomeModulo` al dispatcher dei comandi console. Quando specificata, il dispatcher filtra la lista dei comandi compatibili e ne esegue solo uno appartenente al modulo indicato; se nessun comando di quel modulo è compatibile, viene lanciata `RuntimeException` come per un comando sconosciuto. Senza l'opzione il comportamento rimane invariato (primo match vince, nell'ordine di priorità della discovery).

Per supportare il filtro, ogni comando scoperto viene ora associato al proprio modulo di appartenenza tramite un array parallelo `$commandModules[]`. La firma di `discoverFromDirectory()` include il parametro `string $module` e `addCommandStrategy()` accetta un secondo parametro opzionale `string $module = ''` per retrocompatibilità con i chiamanti esistenti.

**File modificati**:
- **`Console/HelperClasses/CommandDispatcher.php`**: aggiunto `$commandModules[]`; `run()` chiama `extractModuleOption()` prima del loop; `discoverFromDirectory()` riceve e salva il modulo; `addCommandStrategy()` accetta `module` opzionale

#### `Console/HelperClasses/CommandDispatcher` — Discovery automatica dei moduli non configurati

Il metodo privato `discoverUnconfiguredModules()` esegue un glob su `{rootPath}/*/Console/Commands/` e restituisce le cartelle modulo che hanno quella struttura ma non sono ancora presenti in `MODULE_FOLDERS`. Questi moduli vengono scansionati dopo quelli configurati e prima del framework, con priorità inferiore rispetto ai moduli dichiarati nella configurazione. La combinazione con `--module=` permette di eseguire il comando di installazione di un modulo anche prima che sia stato aggiunto a `MODULE_FOLDERS`.

**File modificati**:
- **`Console/HelperClasses/CommandDispatcher.php`**: aggiunto `discoverUnconfiguredModules()`; `discoverCommands()` lo invoca tra il loop su `moduleFolders` e la discovery del framework

### 🧪 Test

#### `Tests/Console/HelperClasses/CommandDispatcherTest` — Copertura opzione `--module` e moduli non configurati

- `testAddCommandStrategyWithModuleRunsNormally`: verifica che `addCommandStrategy()` con parametro modulo non alteri il comportamento di base
- `testModuleFilterRunsOnlyMatchingModuleCommand`: due comandi compatibili da moduli diversi — con `--module=ModuleA` solo il primo viene eseguito
- `testModuleFilterSkipsAllCommandsWhenModuleNotFound`: `--module=NonExistent` → `RuntimeException("Unknown command")`
- `testModuleFilterWithoutModuleOptionIgnoresModuleOwnership`: senza `--module` la logica "primo match vince" rimane invariata
- `testDiscoveryFindsCommandsInUnconfiguredModuleFolders`: crea su filesystem un modulo assente da `MODULE_FOLDERS` e verifica che il suo comando sia comunque scoperto ed eseguito
- `testModuleFilterSelectsUnconfiguredModuleOverConfiguredOne`: con due moduli che espongono lo stesso comando, `--module=UnconfiguredModule` esegue il comando del modulo non configurato ignorando quello configurato

**File modificati**:
- **`Tests/Console/HelperClasses/CommandDispatcherTest.php`**: aggiunti sei test

### ✅ Backward Compatibility

- **Nessun Breaking Change**: `addCommandStrategy()` aggiunge il parametro `module` con default `''` — tutti i chiamanti esistenti compilano senza modifiche. Senza `--module` il comportamento di `run()` è identico a prima. I comandi che non usano `--module` non ricevono l'opzione in modo diverso rispetto alle altre opzioni (finisce in `$options['module']` come qualsiasi altra opzione `--key=value`).

---

## [11.6.3] - 2026-06-17 - Correzione Input Password e Sostituzione Valori Numerici nel File di Configurazione

Patch che corregge due bug nel comando di installazione CLI: `askSecret()` emetteva un errore `stty` su ambienti senza TTY reale (IDE, pipe, container), e `updateConfigFile()` troncava i valori numerici come la porta del database a causa di un'ambiguità nelle backreference PCRE della stringa di sostituzione.

### 🐛 Bug Fixes

#### `Console/Traits/InteractiveInputTrait` — Errore `stty` su stdin non-TTY

Il metodo `askSecret()` chiamava `system('stty -echo')` condizionato solo al check `PHP_OS === 'WIN'`, che non copre i casi in cui stdin non è un terminale reale anche su Linux/macOS (IDE come VS Code o PhpStorm, esecuzione via pipe, container Docker, ambienti CI). In questi contesti `stty` stampava l'errore `stty: 'standard input': Inappropriate ioctl for device` subito dopo il prompt della password.

Il check è stato sostituito con `stream_isatty($handle)`, che verifica correttamente se il file descriptor è collegato a un TTY reale indipendentemente dal sistema operativo. Se stdin non è un TTY, la password viene letta senza tentare di disabilitare l'echo.

**File modificati**:
- **`Console/Traits/InteractiveInputTrait.php`**: `askSecret()` — rimosso il check `PHP_OS === 'WIN'`, sostituito con `stream_isatty($handle)`

#### `Console/Services/Installation/InstallationManager` — Troncamento valori numerici in `updateConfigFile()`

Il metodo `updateConfigFile()` costruiva la stringa di sostituzione per `preg_replace()` interpolando il valore direttamente in una stringa PHP: `"$1$2{$value}$2"`. Quando `$value` iniziava con una cifra (es. la porta `3306`), l'interpolazione produceva la stringa `$1$23306$2`, che PCRE interpretava come `$1` + `$23` (backreference al gruppo 23, inesistente → stringa vuota, consumando la prima cifra) + `306` (letterale) + `$2` (la virgoletta). Il risultato nel file di configurazione era `DATABASE_PORT = 306"` — valore troncato e virgoletta di chiusura mancante.

Il metodo è stato riscritto usando `preg_replace_callback()`: il valore di sostituzione viene concatenato direttamente nella closure PHP, senza mai passare per il parser delle backreference PCRE. Questo risolve anche il caso analogo di password contenenti `$` o `\`.

**File modificati**:
- **`Console/Services/Installation/InstallationManager.php`**: `updateConfigFile()` — `preg_replace()` sostituito con `preg_replace_callback()`

### 🧪 Test

#### `Tests/Console/Services/Installation/InstallationManagerTest` — Copertura regressione valori numerici

- `testInstallWithDatabaseConfig`: aggiunta asserzione su `DATABASE_PORT`; il template di config ora usa valori vuoti (`""`) per `DATABASE_PASSWORD` e `DATABASE_PORT`, replicando lo scenario reale che innescava il bug
- `testUpdateConfigFileWithNumericValueDoesNotMangle` (nuovo, con data provider): verifica che il valore `DATABASE_PORT` non venga troncato sia con il valore di default (`3306`) sia con un valore inserito dall'utente (`5432`); include una negative assertion che esclude la presenza del valore troncato

### ✅ Backward Compatibility

- **Nessun Breaking Change**: `askSecret()` mantiene la stessa firma e comportamento visibile; su TTY reale il comportamento (echo disabilitato) rimane invariato. `updateConfigFile()` è un metodo privato interno.

---

## [11.6.2] - 2026-06-09 - Correzione Ordine di Discovery dei Comandi Console

Patch che corregge un comportamento anomalo nel `CommandDispatcher`: i comandi dei moduli venivano scoperti dopo quelli del framework, impedendo ai moduli di estendere o sovrascrivere i comandi nativi. L'ordine è stato invertito — moduli prima (nell'ordine di `MODULE_FOLDERS`), framework come fallback — allineando il `CommandDispatcher` alla stessa logica di precedenza già adottata dal web `Dispatcher`.

### 🐛 Bug Fixes

#### `Console/HelperClasses/CommandDispatcher` — Ordine di discovery dei comandi

Il metodo `discoverCommands()` scansionava prima la directory dei comandi del framework (`SismaFramework/Console/Commands/`) e poi quella dei moduli, nell'ordine inverso rispetto al comportamento atteso. Poiché `run()` si ferma al primo comando compatibile, qualsiasi comando di un modulo con lo stesso nome di un comando del framework veniva silenziosamente ignorato, rendendo impossibile estendere o sovrascrivere i comandi nativi dall'esterno del framework.

L'ordine è stato corretto: i moduli vengono scansionati per primi, rispettando la sequenza dichiarata in `MODULE_FOLDERS`; il framework viene aggiunto per ultimo come fallback. Questo rispecchia esattamente la logica di precedenza del web `Dispatcher` e permette ai moduli di estendere i comandi del framework tramite ereditarietà, chiamando `parent::execute()` dopo aver aggiunto la propria logica.

**File modificati**:
- **`Console/HelperClasses/CommandDispatcher.php`**: in `discoverCommands()`, il `foreach ($this->config->moduleFolders ...)` spostato prima della chiamata a `discoverFromDirectory()` sul path di sistema

### ✅ Backward Compatibility

- **Nessun Breaking Change**: i progetti che non hanno comandi omonimi nei moduli non subiscono alcuna variazione di comportamento. I progetti che avevano un comando con lo stesso nome sia nel framework sia in un modulo vedranno ora eseguito quello del modulo anziché quello del framework — il che è il comportamento corretto e atteso.

---

## [11.6.1] - 2026-05-26 - Compatibilità phpDocumentor, Fix SismaLogger e Correzione Documentazione

Patch di manutenzione che allarga il vincolo su `psr/log` per consentire l'installazione di phpDocumentor come dipendenza di sviluppo, corregge un potenziale `TypeError` in `SismaLogger::interpolate()` con messaggi `\Stringable`, aggiorna la documentazione Markdown (esempi API errati, sezione OAuth mancante) e rigenera la documentazione phpDocumentor allineandola alle classi introdotte in 11.6.0.

### 🐛 Bug Fixes

#### `Core/HelperClasses/SismaLogger` — Gestione `\Stringable` in `interpolate()`

Il metodo privato `interpolate()` dichiarava `string $message` come tipo del parametro. Poiché `LoggerInterface` (psr/log 2.x/3.x) consente di passare oggetti `\Stringable` ai metodi di log, qualsiasi chiamata con un `\Stringable` avrebbe generato un `TypeError` prima di raggiungere il metodo. Il tipo è stato aggiornato a `\Stringable|string` e viene applicato un cast `(string)` all'inizio del metodo, garantendo la compatibilità con l'intera gamma di messaggi ammessi dall'interfaccia PSR-3.

**File modificati**:
- **`Core/HelperClasses/SismaLogger.php`**: Firma `interpolate()` aggiornata a `\Stringable|string $message`; aggiunto `$message = (string) $message` come prima istruzione

#### `Console/Services/Installation/InstallationManager` — Vincolo `psr/log` nei nuovi progetti

Il metodo che inietta la dipendenza `psr/log` nel `composer.json` dei nuovi progetti impostava il vincolo a `^3.0`. Aggiornato a `^2.0 || ^3.0` per allinearlo al vincolo del framework e consentire la coesistenza con phpDocumentor anche nei progetti installati.

**File modificati**:
- **`Console/Services/Installation/InstallationManager.php`**: Vincolo iniettato aggiornato da `^3.0` a `^2.0 || ^3.0`

### 🔧 Dipendenze e Tooling

#### `composer.json` — Allargamento vincolo `psr/log` e aggiunta phpDocumentor

Il vincolo `"psr/log": "^3.0"` impediva l'installazione di phpDocumentor come `require-dev`, poiché le sue dipendenze indirette richiedono `psr/log ^2.0`. Il vincolo è stato allargato a `^2.0 || ^3.0`: il codice del framework non usa alcuna API specifica di psr/log 3.x (i metodi `LoggerInterface` sono implementati senza type hint espliciti su `$message`, compatibili con tutte e tre le major), quindi l'allargamento non introduce alcun rischio regressivo.

Aggiunto inoltre `"config": {"platform": {"php": "8.4.99"}}` per permettere la risoluzione delle dipendenze su PHP 8.5 (dove `phpdocumentor/json-path` — dipendenza indiretta — non dichiara ancora supporto esplicito, pur funzionando correttamente). Aggiunto script `"phpdoc": "php vendor/bin/phpdoc --config phpdoc.xml"` per semplificare la rigenerazione della documentazione API.

**File modificati**:
- **`composer.json`**: `psr/log` aggiornato a `^2.0 || ^3.0`; aggiunto `phpdocumentor/phpdocumentor: ^3.10` in `require-dev`; aggiunte sezioni `config` e `scripts`

### 🧪 Test

#### `Tests/Console/Services/Installation/InstallationManagerTest` — Allineamento asserzioni

Le due asserzioni che verificavano il valore del vincolo `psr/log` iniettato da `InstallationManager` sono state aggiornate da `'^3.0'` a `'^2.0 || ^3.0'`.

**File modificati**:
- **`Tests/Console/Services/Installation/InstallationManagerTest.php`**: Due `assertEquals('^3.0', ...)` aggiornati

### 📖 Documentazione

#### `docs/security.md` — Correzione esempi API e aggiunta sezione OAuth

La sezione di esempio per l'autenticazione form-based conteneva riferimenti a metodi inesistenti nell'API pubblica (`isLogged()`, `login()`) e a un pattern logicamente scorretto (`checkAuthenticable() && checkPassword()`, dove `checkPassword()` è già chiamato internamente da `checkAuthenticable()`). Corretti anche gli accessi alle proprietà di `Request` (da notazione ad oggetto `->get()` a accesso array `['key']`, coerente con la definizione della classe) e il nome del metodo `getAuthenticable()` → `getAuthenticableInterface()`.

Aggiunta sezione completa **Autenticazione OAuth 2.0** che documenta `OAuthAuthentication`, `OAuthWrapperInterface`, il flusso Authorization Code in due fasi e un esempio di implementazione di un wrapper provider.

**File modificati**:
- **`docs/security.md`**: Corretti esempi form-based; aggiunta sezione OAuth

#### `docs/forms.md` — Correzione nome metodo `getFilterErrors()`

L'esempio del controller utilizzava `$form->returnFilterErrors()`, metodo inesistente. Corretto in `$form->getFilterErrors()` (metodo ereditato da `SubmittableTrait`).

**File modificati**:
- **`docs/forms.md`**: `returnFilterErrors()` → `getFilterErrors()`

#### `docs/controllers.md` — Correzione esempio autowiring `Authentication`

L'esempio di autowiring utilizzava `$auth->isLogged()` (metodo inesistente), il namespace errato `SismaFramework\Security\Authentication` e l'accesso alle proprietà di `Request` tramite `->get()`. Corretti namespace, metodo di verifica sessione e accesso array.

**File modificati**:
- **`docs/controllers.md`**: Namespace, controllo sessione e accesso `Request` corretti

#### `docs/api-reference.md` — Correzione firme `BaseForm` e aggiunta sezioni Security/HTTP

`getErrors(): FormFilterErrorCollection` era il nome errato del metodo (corretto in `getFilterErrors(): FormFilterError`); la firma di `handleRequest()` mancava del parametro `Request $request`. Aggiunte le sezioni **Security Classes** (`Authentication`, `OAuthAuthentication`, `OAuthWrapperInterface`, `BaseVoter`, `BasePermission`) e **HTTP Classes** (`Response`), che erano elencate nell'indice del documento ma mai implementate nel corpo.

**File modificati**:
- **`docs/api-reference.md`**: Firme `BaseForm` corrette; sezioni Security e HTTP aggiunte

#### `docs-phpdoc/` — Rigenerazione completa

Rigenerata da zero tramite `composer phpdoc` per includere le nuove classi introdotte in 11.6.0 (`OAuthAuthentication`, `OAuthWrapperInterface`, `BaseAuthentication`, `SubmittableTrait`) ed eliminare il file orfano `SismaFramework-Core-AbstractClasses-Submittable.html`, rimasto dalla generazione precedente dopo la rimozione del file PHP sorgente.

#### Correzione annotazioni `@deprecated` — versione di introduzione e rimozione

Quattro classi/metodi presentavano annotazioni `@deprecated` incomplete o errate: mancavano la versione in cui la deprecazione era stata introdotta, la versione di rimozione pianificata, oppure il testo era in inglese anziché italiano, creando incoerenza con il resto della codebase.

**`Orm/ExtendedClasses/DependentModel`** e **`Orm/ExtendedClasses/SelfReferencedModel`** — i tre metodi deprecati (`countEntityCollectionByEntity`, `getEntityCollectionByEntity`, `deleteEntityCollectionByEntity`) riportavano `dalla versione 11.0.0`, ma la deprecazione era stata introdotta in `v10.1.0` (commit `9c9f5ed4`, 2025-11-21). Corretto in `dalla versione 10.1.0`; aggiunta la versione di rimozione pianificata `12.0.0`.

**`Security/ExtendedClasses/LogException`** e **`Security/ExtendedClasses/NoLogException`** — le annotazioni erano in inglese e prive di numeri di versione. La deprecazione è stata introdotta in `v11.0.0` (commit `87843e03`, 2025-12-18). Aggiunta versione di introduzione `11.0.0`, versione di rimozione `12.0.0`; testo armonizzato in italiano coerentemente con gli altri messaggi di deprecazione del framework.

**File modificati**:
- **`Orm/ExtendedClasses/DependentModel.php`**: versione `@deprecated` corretta da `11.0.0` a `10.1.0`; aggiunto `sarà rimosso nella versione 12.0.0` (3 metodi)
- **`Orm/ExtendedClasses/SelfReferencedModel.php`**: stessa correzione (3 metodi)
- **`Security/ExtendedClasses/LogException.php`**: annotazione `@deprecated` riscritta con versioni e in italiano
- **`Security/ExtendedClasses/NoLogException.php`**: annotazione `@deprecated` riscritta con versioni e in italiano

### ✅ Backward Compatibility

- **Nessun Breaking Change**: tutte le modifiche sono correzioni di bug, aggiornamenti di documentazione o aggiunta di tooling di sviluppo. Le firme pubbliche di `SismaLogger` rimangono invariate; il comportamento di `interpolate()` è identico per input di tipo `string` (il 100% dei casi d'uso interni).

---

## [11.6.0] - 2026-05-04 - Rifattorizzazione Gerarchia di Autenticazione, Introduzione SubmittableTrait e Supporto OAuth

Rifattorizzazione interna del sistema di autenticazione: la classe astratta `Submittable` è stata convertita in un trait, e il comportamento comune a tutte le classi di autenticazione è stato estratto nella nuova classe astratta `BaseAuthentication`. Il refactoring ha abilitato l'implementazione di `OAuthAuthentication`, che supporta il flusso Authorization Code OAuth 2.0 senza `SubmittableTrait` poiché in OAuth non esiste un form da sottomettere né errori di validazione da riportare al template.

### ♻️ Refactoring

#### `Core/Traits/SubmittableTrait` — Conversione da classe astratta a trait

`Submittable` era una classe astratta `@internal` usata come base sia da `Authentication` che da `BaseForm`, pur non rappresentando un tipo condiviso tra le due gerarchie, bensì un comportamento ortogonale (rilevamento form submission). È stata convertita in un trait e spostata in `Core/Traits/`.

Il trait espone:
- `protected FormFilterError $formFilterError`
- `protected function initSubmittable(): void` — da chiamare nel costruttore della classe utilizzatrice
- `public function isSubmitted(): bool`
- `public function getFilterErrors(): FormFilterError`

**File modificati**:
- **`Core/Traits/SubmittableTrait.php`** *(nuovo)*: Implementazione del trait, marcato `@internal`
- **`Core/AbstractClasses/Submittable.php`** *(eliminato)*

#### `Security/BaseClasses/BaseAuthentication` — Nuova classe astratta base per l'autenticazione

Estratta da `Authentication` la logica comune a qualsiasi flusso di autenticazione (form-based, OAuth, ecc.). La nuova classe astratta `BaseAuthentication`, marcata `@internal`, centralizza:

- `protected Request $request`
- `protected Filter $filter`
- `protected Session $session`
- `protected ?AuthenticableInterface $authenticableInterface`
- `public function getAuthenticableInterface(): AuthenticableInterface`

`SubmittableTrait` non è incluso in `BaseAuthentication` perché non tutti i flussi di autenticazione hanno un form: `Authentication` (form-based) lo usa, `OAuthAuthentication` no.

**File modificati**:
- **`Security/BaseClasses/BaseAuthentication.php`** *(nuovo)*: Classe astratta base, marcata `@internal`

#### `Security/HttpClasses/Authentication` — Adeguamento alla nuova gerarchia

`Authentication` passa da `extends Submittable` a `extends BaseAuthentication` con `use SubmittableTrait`. Le property `$filter`, `$session`, `$authenticableInterface` e il metodo `getAuthenticableInterface()` sono stati spostati in `BaseAuthentication`. Il costruttore chiama `parent::__construct()` e `$this->initSubmittable()`.

**File modificati**:
- **`Security/HttpClasses/Authentication.php`**: Aggiornamento gerarchia e rimozione membri ora in `BaseAuthentication`

#### `Core/BaseClasses/BaseForm` — Adeguamento al SubmittableTrait

`BaseForm` passa da `extends Submittable` a `use SubmittableTrait`, dichiarando `protected Request $request` direttamente nella classe. Il costruttore sostituisce `parent::__construct()` con `$this->initSubmittable()`.

**File modificati**:
- **`Core/BaseClasses/BaseForm.php`**: Sostituzione ereditarietà con trait; dichiarazione esplicita di `$request`

### ✨ Nuove Funzionalità

#### `Security/HttpClasses/OAuthAuthentication` — Autenticazione OAuth 2.0 Authorization Code Flow

Nuova classe `OAuthAuthentication extends BaseAuthentication` che implementa il flusso Authorization Code OAuth 2.0. Non usa `SubmittableTrait` perché in OAuth non esiste un form da sottomettere: gli errori arrivano come parametri URL dal provider e vengono gestiti tramite valori di ritorno ed eccezioni, non tramite `FormFilterError`.

Il flusso si articola in due fasi:

**Fase 1 — Redirect al provider**:
- `getAuthorizationUrl(): string` genera uno `state` casuale con `random_bytes`, lo persiste in sessione e delega la costruzione dell'URL a `OAuthWrapperInterface::getAuthorizationUrl()`.

**Fase 2 — Callback dal provider**:
- `checkCallback(): bool` verifica la presenza di errori del provider (`$request->query['error']`), convalida lo `state` in modo timing-safe tramite `hash_equals()`, scambia il `code` per un identificatore utente tramite `OAuthWrapperInterface::getAuthenticableIdentifier()` e recupera l'entità autenticabile tramite `AuthenticableModelInterface`.

La protezione CSRF del callback segue lo stesso pattern difensivo di `Authentication::checkCsrfToken()`: verifica sequenziale con early return.

**File modificati**:
- **`Security/HttpClasses/OAuthAuthentication.php`** *(nuovo)*

#### `Security/Interfaces/Wrappers/OAuthWrapperInterface` — Contratto per i provider OAuth

Nuova interfaccia che astrae la comunicazione con il provider OAuth. Ogni provider (Google, GitHub, ecc.) implementa:
- `getAuthorizationUrl(string $state): string` — costruisce l'URL di autorizzazione con il parametro `state`
- `getAuthenticableIdentifier(string $code): string` — scambia il codice di autorizzazione per un identificatore utente (es. email); eventuali errori di rete o token invalidi propagano come eccezioni al chiamante

**File modificati**:
- **`Security/Interfaces/Wrappers/OAuthWrapperInterface.php`** *(nuovo)*

### 🧪 Test

#### `Tests/Security/HttpClasses/OAuthAuthenticationTest` — Copertura completa del flusso OAuth

Sette test che coprono tutti i percorsi di `checkCallback()` e `getAuthorizationUrl()`:

- `testGetAuthorizationUrl` — verifica che lo `state` venga scritto in sessione e che l'URL venga restituito dal wrapper
- `testCheckCallbackWithProviderError` — early return `false` in presenza di `error` nella query string
- `testCheckCallbackWithMissingSessionState` — `false` se lo `state` non è presente in sessione
- `testCheckCallbackWithMissingRequestState` — `false` se lo `state` manca nella query string
- `testCheckCallbackWithMismatchedState` — `false` se gli `state` non corrispondono
- `testCheckCallbackWithMissingCode` — `false` se il `code` manca dalla query string
- `testCheckCallbackWithUserNotFound` — `false` se il modello non trova l'utente
- `testCheckCallbackSuccess` — `true` con verifica di `getAuthenticableInterface()`

**File modificati**:
- **`Tests/Security/HttpClasses/OAuthAuthenticationTest.php`** *(nuovo)*

### ✅ Backward Compatibility

- **Nessun Breaking Change sull'API pubblica**: Le firme pubbliche di `Authentication` e `BaseForm` sono invariate. `Submittable` era marcata `@internal` by design e non esposta come API consumabile dall'esterno del framework.
- **`OAuthAuthentication` e `OAuthWrapperInterface`** sono addizioni pure: nessuna classe esistente è modificata dalla loro introduzione.

---

## [11.5.2] - 2026-04-04 - Rifattorizzazione Template Controller nello Scaffolding

Piccola rifattorizzazione del template del controller generato dal comando di scaffolding, per semplificare eventuali personalizzazioni post-generazione.

### ♻️ Refactoring

#### `Console/Services/Scaffolding/Templates/Controller.tpl` — Estrazione variabile entità prima del salvataggio

Nelle azioni `create` e `update`, la chiamata a `resolveEntity()` era concatenata direttamente come argomento di `$this->dataMapper->save()` su un'unica riga. L'entità risolta viene ora assegnata a una variabile dedicata prima di essere passata al DataMapper.

- ❌ **11.5.1**: `$this->dataMapper->save(${{entityShortNameLower}}Form->resolveEntity());`
- ✅ **11.5.2**:
  ```php
  ${{entityShortNameLower}} = ${{entityShortNameLower}}Form->resolveEntity();
  $this->dataMapper->save(${{entityShortNameLower}});
  ```

Questo rende il codice generato più leggibile e facilita eventuali personalizzazioni (es. manipolare l'entità tra `resolveEntity()` e `save()`), senza alcuna modifica al comportamento a runtime.

Rimossi inoltre i trailing whitespace sulle righe vuote tra i metodi della classe.

**File modificati**:
- **`Console/Services/Scaffolding/Templates/Controller.tpl`**: Estrazione variabile entità nelle azioni `create` e `update`; pulizia trailing whitespace

### ✅ Backward Compatibility

- **Nessun Breaking Change**: La modifica impatta esclusivamente il codice generato dallo scaffolding per nuovi controller. I controller già generati non sono influenzati.

---

## [11.5.1] - 2026-04-01 - Correzione Template Controller nello Scaffolding

Questa patch corregge due bug nel template del controller generato dal comando di scaffolding.

### 🐛 Bug Fixes

#### `Console/Services/Scaffolding/Templates/Controller.tpl` — Namespace modello errato e metodo form scorretto

**Bug 1 — Namespace `use` del modello con segmento `Models` duplicato**

Il namespace nell'istruzione `use` includeva un segmento `\Models\` ridondante: poiché `{{modelNamespace}}` contiene già il segmento `Models`, il risultato era una duplicazione (es. `…\Models\Models\{{entityShortName}}Model`), producendo un'istruzione non valida nel controller generato.

- ❌ **11.5.0**: `use {{modelNamespace}}\Models\{{entityShortName}}Model;`
- ✅ **11.5.1**: `use {{modelNamespace}}\{{entityShortName}}Model;`

**Bug 2 — Uso di `getEntity()` al posto di `resolveEntity()` nelle azioni `create` ed `edit`**

Il salvataggio dell'entità nelle azioni `create` ed `edit` chiamava `getEntity()`, che non risolve correttamente le relazioni del form. Il metodo corretto è `resolveEntity()`.

- ❌ **11.5.0**: `$this->dataMapper->save(${{entityShortNameLower}}Form->getEntity());`
- ✅ **11.5.1**: `$this->dataMapper->save(${{entityShortNameLower}}Form->resolveEntity());`

**File modificati**:
- **`Console/Services/Scaffolding/Templates/Controller.tpl`**: Corretto namespace `use` del modello; sostituito `getEntity()` con `resolveEntity()` nelle azioni `create` ed `edit`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: La modifica impatta esclusivamente il codice generato dallo scaffolding per nuovi controller. I controller già generati non sono influenzati.

---

## [11.5.0] - 2026-03-15 - Supporto Cross-Platform per il Comando `sisma`

Questa minor aggiunge il supporto nativo al comando `sisma` su Windows e semplifica l'avvio su Linux/macOS tramite shebang.

### ✨ Nuove Funzionalità

#### `Console/sisma` — Aggiunto shebang `#!/usr/bin/env php`

Lo script `sisma` può ora essere invocato direttamente da terminale su Linux e macOS (es. `sisma fixtures`) senza anteporre `php`, grazie alla riga shebang. PHP ignora la riga `#!` quando il file viene eseguito tramite `php sisma`, garantendo piena retrocompatibilità.

**File modificati**:
- **`Console/sisma`**: Aggiunta riga `#!/usr/bin/env php` come prima riga del file

#### `Console/sisma.bat` — Nuovo wrapper per Windows

Aggiunto file `sisma.bat` nella stessa directory di `sisma`, che consente di invocare il comando come `sisma fixtures` anche su Windows nativo (senza Docker). Windows riconosce automaticamente l'estensione `.bat` quando il nome del comando è nel `PATH`.

**File aggiunti**:
- **`Console/sisma.bat`**: Wrapper `@php "%~dp0sisma" %*`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: `php sisma <comando>` continua a funzionare invariato su qualsiasi piattaforma.

---

## [11.4.1] - 2026-03-11 - Consolidamento Bootstrap e Estrazione `enableErrorDisplay()` in `ErrorHandler`

Questa patch consolida la gestione del bootstrap nei due entry point del framework. Il `require_once` dell'autoload di Composer viene spostato direttamente nello skeleton di `index.php`, semplificando la procedura d'installazione. La logica di abilitazione degli errori viene estratta in un metodo statico di `ErrorHandler`, eliminando la dipendenza da `LoggerInterface` nel contesto di bootstrap della console.

### ♻️ Refactoring

#### `ErrorHandler` — Estrazione di `enableErrorDisplay()` come metodo statico

La versione 11.4.0 aveva introdotto `showErrorInDevelopmentEnvironment()` come metodo d'istanza, usato anche nello script `sisma`. Questo richiedeva l'istanziazione di `ErrorHandler` e quindi la dipendenza da `Psr\Log\LoggerInterface` (via vendor autoload) già in fase di bootstrap della console, prima ancora di qualsiasi comando. Il blocco `ini_set` è stato estratto nel nuovo metodo statico `enableErrorDisplay()`, senza dipendenze esterne, riutilizzabile sia da `sisma` che internamente da `showErrorInDevelopmentEnvironment()`.

**Modifica**:

- ❌ **11.4.0**: `$errorHandler = new ErrorHandler(); $errorHandler->showErrorInDevelopmentEnvironment();` in `sisma` (richiede vendor autoload)
- ✅ **11.4.1**: `ErrorHandler::enableErrorDisplay();` in `sisma` (metodo statico, nessuna istanza, nessuna dipendenza vendor); `showErrorInDevelopmentEnvironment()` delega internamente a `self::enableErrorDisplay()`

**File modificati**:
- **`Core/HelperClasses/ErrorHandler.php`**: Aggiunto metodo statico `enableErrorDisplay()`; `showErrorInDevelopmentEnvironment()` ora chiama `self::enableErrorDisplay()` al posto del blocco `ini_set` inline
- **`Console/sisma`**: Sostituito blocco `ini_set` con `ErrorHandler::enableErrorDisplay()`; rimosso `require_once vendor/autoload.php`

#### `Public/index.php` — `vendor/autoload.php` incluso nello skeleton

Il `require_once` dell'autoload di Composer veniva iniettato dinamicamente da `InstallationManager::copyPublicFolder()` tramite manipolazione di stringa sul file copiato. Poiché il percorso relativo `dirname(__DIR__) . '/vendor/autoload.php'` è invariante sia nello skeleton (`SismaFramework/vendor/`) sia nel progetto installato (`projectRoot/vendor/`), la riga è ora inclusa direttamente nel file sorgente. L'ordine di caricamento è: autoload SismaFramework prima, autoload vendor dopo.

**File modificati**:
- **`Public/index.php`**: Aggiunto `require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';` dopo il require dell'autoload interno
- **`Console/Services/Installation/InstallationManager.php`**: Rimossa la logica di iniezione dinamica della riga `vendor/autoload.php` in `copyPublicFolder()`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: Il comportamento runtime di entrambi gli entry point rimane identico. `showErrorInDevelopmentEnvironment()` mantiene la stessa firma e semantica.

---

## [11.4.0] - 2026-03-09 - Auto-discovery dei Comandi Console tramite Factory Pattern

Questa minor introduce l'auto-discovery automatico dei comandi console tramite il pattern factory nel `CommandDispatcher`, allineando l'architettura della console a quella del `Dispatcher` HTTP. I comandi non devono più essere registrati manualmente nello script `sisma`: vengono scoperti automaticamente sia nel framework che in tutti i moduli configurati.

### ✨ Nuove Funzionalità

#### `CommandDispatcher` — Auto-discovery dei comandi via factory

Il `CommandDispatcher` registrava i comandi esclusivamente tramite chiamate esplicite ad `addCommandStrategy()` nello script di avvio. Questo approccio richiedeva la modifica manuale del file `sisma` ad ogni aggiunta di un nuovo comando, sia nel framework che nei moduli applicativi.

Ora il costruttore invoca internamente `discoverCommands()`, che scansiona via reflection le directory `Console/Commands/` del framework e di tutti i moduli presenti in `Config::$moduleFolders`, istanziando automaticamente ogni classe concreta che estende `BaseCommand` tramite la nuova classe `CommandFactory`.

**Modifica**:

- ❌ **11.3.x**: I comandi venivano registrati manualmente con `$commandDispatcher->addCommandStrategy(new FooCommand())`
- ✅ **11.4.0**: I comandi vengono scoperti e istanziati automaticamente alla costruzione del `CommandDispatcher`

**File modificati**:
- **`Console/HelperClasses/CommandDispatcher.php`**: Aggiunta dipendenza opzionale `Config`, aggiunti i metodi privati `discoverCommands()` e `discoverFromDirectory()`; il costruttore accetta ora un secondo parametro opzionale `?Config $config = null`
- **`Console/HelperClasses/Dispatcher/CommandFactory.php`**: Nuova classe factory che istanzia comandi tramite reflection, con risoluzione automatica delle dipendenze non primitive del costruttore

#### `Console/sisma` — Rimozione registrazione manuale dei comandi

Lo script di avvio della console registrava esplicitamente tutti i comandi del framework (`FixturesCommand`, `InstallationCommand`, `ScaffoldCommand`, `UpgradeCommand`) tramite `addCommandStrategy()`. Con l'auto-discovery queste chiamate sono ridondanti e sono state rimosse.

Sostituito inoltre il blocco `error_reporting` / `ini_set` con l'utilizzo di `ErrorHandler::showErrorInDevelopmentEnvironment()`, in linea con il resto del framework.

**File modificati**:
- **`Console/sisma`**: Rimossi i `use` e le chiamate `addCommandStrategy()` per i quattro comandi nativi; rimosso blocco `error_reporting`/`ini_set` sostituito da `$errorHandler->showErrorInDevelopmentEnvironment()`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: Il metodo `addCommandStrategy()` è ancora disponibile per la registrazione manuale di comandi aggiuntivi. Il parametro `$config` del costruttore è opzionale e retrocompatibile.

---

## [11.3.6] - 2026-03-08 - Transazione Atomica nell'Esecuzione delle Fixtures e Fix Rollback

Questa patch introduce l'esecuzione atomica delle fixtures tramite una transazione globale nel `FixturesManager`, e corregge il comportamento del `TransactionManager::rollback()` che non verificava lo stato attivo della transazione prima di eseguire il rollback sul database.

### 🐛 Bug Fixes

#### `TransactionManager::rollback()` — Guardia su transazione attiva

Il metodo `rollback()` eseguiva `$this->adapter->rollbackTransaction()` incondizionatamente, senza verificare se una transazione fosse effettivamente aperta. Questo poteva causare un errore del driver database in caso di chiamata su connessione senza transazione attiva.

**Modifica**:

- ❌ **11.3.5**: `$this->adapter->rollbackTransaction();` (incondizionato)
- ✅ **11.3.6**: esecuzione solo se `self::$isActiveTransaction === true`, con reset del flag dopo il rollback

**File modificati**:
- **`Orm/HelperClasses/DataMapper/TransactionManager.php`**: Aggiunta guardia `if (self::$isActiveTransaction)` e reset di `$isActiveTransaction = false` in `rollback()`

### ✨ Miglioramenti

#### `FixturesManager::run()` — Esecuzione atomica tramite transazione globale

L'esecuzione delle fixtures avveniva senza una transazione globale: ogni `save()` apriva e chiudeva la propria transazione autonomamente. In caso di errore a metà esecuzione, i record già inseriti dai fixture precedenti rimanevano nel database.

Ora `run()` apre una transazione prima di eseguire i fixture e la committa solo al termine di tutti. Se un `save()` fallisce internamente, esegue il rollback dell'intera transazione e rilancia l'eccezione, che propaga naturalmente al `sisma` script.

**File modificati**:
- **`Console/Services/Fixtures/FixturesManager.php`**: Aggiunte chiamate `startTransaction()` prima di `executeFixturesArray()` e `commitTransaction()` dopo

#### `Console/sisma` — Path con `DIRECTORY_SEPARATOR`

Il file di avvio della console usava `/` hardcoded per costruire i path di configurazione e autoload, causando potenziali problemi su sistemi Windows.

**File modificati**:
- **`Console/sisma`**: Sostituiti i separatori `/` hardcoded con `DIRECTORY_SEPARATOR` nei path di `configFramework.php`, `config.php` e `autoload.php`

### 🧪 Test

#### `ScaffoldingManagerTest::testDoubleExecution` — Path con `DIRECTORY_SEPARATOR`

Il messaggio di eccezione atteso nel test usava `\` hardcoded per il path, causando il fallimento del test su sistemi Linux/macOS dove il separatore è `/`.

**File modificati**:
- **`Tests/Console/Services/Scaffolding/ScaffoldingManagerTest.php`**: Sostituiti i separatori `\` hardcoded con `DIRECTORY_SEPARATOR` nei messaggi di eccezione attesi

### ✅ Backward Compatibility

- **Nessun Breaking Change**: Le firme dei metodi pubblici restano invariate.

---

## [11.3.5] - 2026-03-04 - Ripristino Compatibilità PHP in ModuleManager

Questa patch ripristina il codice precedente nel metodo `setApplicationModuleByClassName()` della classe `ModuleManager`, rimuovendo l'uso di `array_first()` introdotto involontariamente nella versione 11.3.4. La funzione `array_first()` è disponibile solo a partire da PHP 8.5, incompatibile con il requisito minimo del framework (PHP 8.3).

### 🐛 Bug Fixes

#### Ripristino accesso diretto all'array in `ModuleManager::setApplicationModuleByClassName()`

Il commit della versione 11.3.4 aveva sostituito `$classNameParts[0]` con `array_first($classNameParts)`, funzione introdotta in PHP 8.5 e non disponibile in PHP 8.3 e 8.4.

**Ripristino**:

- ❌ **11.3.4**: `self::setApplicationModule(array_first($classNameParts));`
- ✅ **11.3.5**: `$module = $classNameParts[0];` / `self::setApplicationModule($module);`

**File modificati**:
- **`Core/HelperClasses/ModuleManager.php`**: Ripristinato accesso tramite indice array

### ✅ Backward Compatibility

- **Nessun Breaking Change**: La firma del metodo e il comportamento restano invariati.

---

## [11.3.4] - 2026-03-03 - Impostazione Modulo nella Classe ErrorHandler

Questa patch release corregge un bug per cui la classe `ErrorHandler` non impostava il modulo applicativo prima di invocare i controller di errore, causando un fallimento nella risoluzione delle view di errore.

### 🐛 Bug Fixes

#### Impostazione del modulo nei metodi di gestione errori

I metodi pubblici di `ErrorHandler` chiamavano i controller di errore senza prima impostare il modulo tramite `ModuleManager`, a differenza di quanto avviene nel `Dispatcher`. Il sistema di rendering non riusciva quindi a individuare il percorso corretto delle view.

**Modifiche applicate**:

- **`registerNonThrowableErrorHandler()`**: Aggiunta chiamata `ModuleManager::setApplicationModuleByClassName(get_class($controller))` all'inizio della shutdown function, prima di invocare il controller di errore non-throwable.
- **`handleBaseException()`**: Aggiunta chiamata `ModuleManager::setApplicationModuleByClassName()` in entrambi i branch (`developmentEnvironment` e produzione), rispettivamente con `$structuralController` e `$defaultController` come sorgente del modulo.
- **`handleThrowableError()`**: Aggiunta chiamata `ModuleManager::setApplicationModuleByClassName(get_class($structuralController))` dopo `BufferManager::clear()`, prima del log e dell'invocazione del controller.

**File modificati**:
- **`Core/HelperClasses/ErrorHandler.php`**: Aggiunte 4 chiamate a `ModuleManager::setApplicationModuleByClassName()` nei metodi di gestione errori

### 🧪 Test

#### Correzione `BackupManagerTest` con estensione ZIP non disponibile

Il `tearDown()` accedeva alla proprietà tipizzata `$testDir` anche quando `setUp()` aveva chiamato `markTestSkipped()` prima di inizializzarla (assenza dell'estensione ZIP), causando un errore `Typed property must not be accessed before initialization`.

**Fix**: l'assegnazione di `$testDir` è stata spostata prima del controllo sull'estensione, garantendo che la proprietà sia sempre inizializzata prima che `tearDown()` venga eseguito.

**File modificati**:
- **`Tests/Console/Services/Upgrade/Utils/BackupManagerTest.php`**: Spostata l'inizializzazione di `$testDir` prima di `markTestSkipped()`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: Le firme dei metodi pubblici restano invariate; la modifica aggiunge solo la corretta inizializzazione del modulo prima delle chiamate esistenti.

---

## [11.3.3] - 2026-02-22 - Ripristino Proprietà project nella Classe Config

Questa patch release corregge un errore introdotto nella versione 11.3.2, dove la proprietà `$project` era stata erroneamente rimossa dalla classe `Config` nonostante venisse ancora utilizzata dal `FrameworkController`.

### 🐛 Bug Fixes

#### Ripristino di `Config::$project`

La proprietà `$project` era stata inclusa per errore nell'elenco delle proprietà "orfane" rimosse nella versione 11.3.2. In realtà viene letta a runtime in `FrameworkController::throwableError()` e `FrameworkController::nonThrowableError()` per popolare la variabile di template `$vars['project']` nella pagina di errore visibile.

**File modificati**:
- **`Core/HelperClasses/Config.php`**: Ripristinata la proprietà `protected readonly string $project`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: Ripristino di una proprietà rimossa per errore; nessuna modifica all'interfaccia pubblica.

---

## [11.3.2] - 2026-02-21 - Spostamento Fixtures nella Console

Questa patch release rifattorizza il sistema di esecuzione delle fixtures, spostandolo dal contesto HTTP (Dispatcher) al contesto CLI (Console). Il comportamento delle fixtures resta invariato: cambiano solo il punto di invocazione e la collocazione del codice. Include inoltre la documentazione del sistema di Upgrade introdotto nella versione 11.3.0.

### 🔧 Refactoring

#### Migrazione delle Fixtures dal Dispatcher alla Console

Le fixtures erano una funzionalità nata quando il framework non disponeva di una console CLI. Venivano eseguite tramite un endpoint HTTP (`/fixtures`), integrato nel Dispatcher e nel RouteResolver. Con l'introduzione della console, questa collocazione risultava architetturalmente inadeguata.

**Nuovo comando CLI**:
```bash
php SismaFramework/Console/sisma fixtures
```

**File creati**:
- **`Console/Commands/FixturesCommand.php`**: Nuovo comando che estende `BaseCommand`, registrato nel file `sisma`
- **`Console/Services/Fixtures/FixturesManager.php`**: Logica di gestione fixtures spostata dal Dispatcher alla Console

**File modificati**:
- **`Console/sisma`**: Registrato `FixturesCommand` tra le strategie del `CommandDispatcher`
- **`Core/HelperClasses/Dispatcher.php`**: Rimosso il branch `elseif` per le fixtures nel metodo `handle()`
- **`Core/HelperClasses/Dispatcher/RouteResolver.php`**:
  - Rimossa la dipendenza da `FixturesManager` nel costruttore
  - Rimossi i metodi `isFixturesRequest()` e `runFixtures()`
  - Rimosso il check `isFixtures()` in `parsePathWithMultipleCleanParts()`
- **`Core/HelperClasses/Config.php`**: Rimossa la proprietà `$fixtures` (nome della route HTTP, non più necessario)

**File eliminati**:
- **`Core/HelperClasses/Dispatcher/FixturesManager.php`**: Sostituito dalla versione in `Console/Services/Fixtures/`

**Modifiche al FixturesManager**:
- Il metodo `run()` ora restituisce `void` invece di `Response` (non essendo più in contesto HTTP)
- Rimosso il metodo `isFixtures()` (non più necessario senza routing HTTP)
- Il namespace cambia da `SismaFramework\Core\HelperClasses\Dispatcher` a `SismaFramework\Console\Services\Fixtures`

#### Pulizia proprietà orfane nella classe Config

Rimosse 10 proprietà dalla classe `Config` che non venivano mai lette a runtime tramite `$config->proprietà`. Queste proprietà esistevano come mapping delle corrispondenti costanti in `config.php`, ma nessun codice PHP le accedeva — le costanti servono esclusivamente come building block per la composizione di altre costanti e restano invariate.

**Proprietà rimosse**: `$adapters`, `$assets`, `$cache`, `$core`, `$defaultController`, `$logs`, `$project`, `$resources`, `$thisDirectory`, `$directoryUp`

### ✅ Test

- **`Tests/Console/Services/Fixtures/FixturesManagerTest.php`**: Test spostato dal contesto Core al contesto Console
- **`Tests/Core/HelperClasses/DispatcherTest.php`**: Rimosso `testRunFixture` e tutti i riferimenti a `FixturesManager`
- **`Tests/Core/HelperClasses/DebuggerTest.php`**: Rimosso l'attributo `#[RunTestsInSeparateProcesses]` per incompatibilità con PHPUnit 12
- **`Tests/Core/HelperClasses/ConfigTest.php`**: Aggiornati i test di reflection per riflettere la rimozione delle proprietà orfane

### 📖 Documentazione

- **`docs/upgrade.md`**: Aggiunta guida completa al sistema di Upgrade automatico introdotto nella versione 11.3.0
- **`docs/index.md`**: Aggiunto riferimento alla nuova pagina di documentazione
- **`docs/data-fixtures.md`**: Aggiornata la sezione "Eseguire le Fixtures" da URL browser a comando CLI
- **`docs/helper-classes.md`**: Rimossa la sezione FixturesManager e il relativo riferimento nella tabella panoramica
- **`docs/getting-started.md`**: Aggiornate le istruzioni di esecuzione fixtures da URL a comando CLI
- **`docs/testing.md`**: Aggiornato il namespace di FixturesManager e rimosso l'uso del metodo `isFixtures()` nell'esempio
- **`docs/configuration-reference.md`**: Rimosso il riferimento alle fixtures dalla descrizione di `DEVELOPMENT_ENVIRONMENT`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: Le classi fixture degli utenti (`BaseFixture`, `setEntity()`, `setDependencies()`) restano invariate
- **Nessuna modifica ai file fixture**: La posizione, il namespace e il contratto delle fixture applicative non cambiano
- **Solo il punto di invocazione cambia**: Da `GET /fixtures` (browser) a `php sisma fixtures` (terminale)

---

## [11.3.1] - 2026-02-11 - Correzione Percorsi Cross-Platform nell'Autoloader

Questa patch release corregge un bug nell'Autoloader che impediva il caricamento delle classi mappate tramite `AUTOLOAD_NAMESPACE_MAPPER` e `AUTOLOAD_CLASS_MAPPER` su sistemi Linux/macOS.

### 🐛 Bug Fixes

#### Correzione Conversione Separatori di Directory nei Mapper dell'Autoloader

Corretti i metodi `mapNamespace()` e `mapClass()` in `Autoloader.php` per convertire correttamente i backslash nei percorsi provenienti dalle costanti di configurazione:

*   **Core/HelperClasses/Autoloader.php (`mapNamespace()`)**:
    - ❌ **Prima**: `$this->config->rootPath . $value . str_replace('\\', DIRECTORY_SEPARATOR, $actualClassName) . '.php'`
    - ✅ **Dopo**: `$this->config->rootPath . str_replace('\\', DIRECTORY_SEPARATOR, $value . $actualClassName) . '.php'`
    - La conversione `str_replace('\\', DIRECTORY_SEPARATOR, ...)` veniva applicata solo a `$actualClassName`, ma non a `$value` (il percorso dalla configurazione)

*   **Core/HelperClasses/Autoloader.php (`mapClass()`)**:
    - ❌ **Prima**: `$this->config->rootPath . $this->config->autoloadClassMapper[$this->className] . '.php'`
    - ✅ **Dopo**: `$this->config->rootPath . str_replace('\\', DIRECTORY_SEPARATOR, $this->config->autoloadClassMapper[$this->className]) . '.php'`
    - Il percorso dalla configurazione non veniva convertito affatto

**Scenario del bug**:
1. La configurazione `AUTOLOAD_NAMESPACE_MAPPER` contiene percorsi con backslash (es. `"plugins\PHPMailer\src"`)
2. Su Windows, i backslash funzionano come separatori di directory, mascherando il problema
3. Su Linux/macOS (es. dentro un container Docker), `DIRECTORY_SEPARATOR` è `/`
4. Il percorso risultante conteneva backslash letterali: `/var/www/html/plugins\PHPMailer\src/PHPMailer.php`
5. `file_exists()` falliva perché il percorso non era valido su Linux

**Dopo la correzione**:
- I backslash nei valori di `AUTOLOAD_NAMESPACE_MAPPER` e `AUTOLOAD_CLASS_MAPPER` vengono convertiti in `DIRECTORY_SEPARATOR`
- Le classi vengono caricate correttamente su tutti i sistemi operativi
- Il percorso risultante è corretto: `/var/www/html/plugins/PHPMailer/src/PHPMailer.php`

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: La correzione estende il supporto cross-platform senza modificare il comportamento su Windows
*   **Configurazioni Esistenti**: Funzionano correttamente senza modifiche

### 📊 Impatto

*   **Cross-Platform**: L'autoloader funziona correttamente su Windows, Linux e macOS
*   **Docker**: Risolto il problema del caricamento di classi di terze parti (es. PHPMailer) in ambienti containerizzati

---

## [11.3.0] - 2026-02-08 - Sistema di Upgrade Automatico e Miglioramenti ORM Fulltext

Questa release introduce un sistema completo di upgrade automatico che consente di migrare moduli tra versioni major del framework applicando automaticamente le trasformazioni necessarie per i breaking changes. Inoltre, viene aggiunto il parametro `TextSearchMode` ai metodi di ricerca fulltext dell'ORM, consentendo un controllo esplicito sulla modalità di ricerca testuale.

### ✨ Nuove Funzionalità

* **Sistema di Upgrade Automatico**: Nuovo comando CLI `upgrade` per automatizzare la migrazione dei moduli tra versioni major

  - **UpgradeCommand** (`Console/Commands/UpgradeCommand.php`): Entry point CLI con supporto completo per opzioni
    - `--to=VERSION`: Versione target (obbligatorio)
    - `--from=VERSION`: Versione sorgente (auto-rilevata da module.json se omesso)
    - `--dry-run`: Preview delle modifiche senza applicarle (raccomandato)
    - `--skip-critical`: Salta file critici (Public/index.php, Config)
    - `--skip-backup`: Salta backup automatico (non raccomandato)
    - `--quiet`: Output minimale

  - **UpgradeManager** (`Console/Services/Upgrade/UpgradeManager.php`): Orchestrator principale
    - Fluent Interface per configurazione
    - Gestione completa del ciclo di upgrade: validazione → backup → trasformazione → report
    - Rollback automatico su errore
    - Selezione automatica della strategia di upgrade in base alle versioni

  - **Sistema a Plugin con Strategy Pattern**:
    - `UpgradeStrategyInterface`: Interfaccia per strategie di upgrade
    - `Upgrade10to11Strategy`: Implementazione per migrazione 10.x → 11.0.0
    - Estensibile per future versioni (11.x → 12.0, etc.)

  - **Transformers Chain of Responsibility**:
    - `TransformerInterface`: Interfaccia base per trasformatori di codice
    - `StaticToInstanceTransformer`: Converte chiamate statiche a istanze (ErrorHandler, Debugger)
    - `ReturnTypeTransformer`: Aggiorna signature customFilter() da void a bool + return statements
    - `ResponseConstructorTransformer`: Converte setResponseType() a constructor injection
    - `MethodRenameTransformer`: Rinomina metodi deprecati

  - **Utilities**:
    - `VersionDetector`: Rilevamento e aggiornamento versione framework in module.json
    - `FileScanner`: Scansione intelligente dei file del modulo con categorizzazione
    - `BackupManager`: Creazione backup ZIP + git commit (se disponibile)
    - `ReportGenerator`: Report dettagliati con confidence score e warning

  - **DTO (Data Transfer Objects)**:
    - `TransformationResult`: Risultato di una trasformazione con confidence, warning, modifiche
    - `UpgradeReport`: Report completo di upgrade con statistiche e azioni manuali richieste

* **Sistema di Versionamento Moduli**: Introdotto file `module.json` per tracciare la versione framework di ogni modulo

  ```json
  {
    "name": "ModuleName",
    "version": "1.0.0",
    "framework_version": "11.0.0",
    "description": "Module description",
    "authors": ["Author Name"],
    "requires": {
      "sismaframework": ">=11.0.0"
    }
  }
  ```

* **Approccio Regex-Based Zero-Dependency**: Sistema di trasformazione basato su pattern Regex avanzati senza dipendenze esterne

  | Trasformazione | Confidence | Note |
  |----------------|------------|------|
  | Static→Instance | 70-75% | Alta per index.php, warning per altri file |
  | ReturnType void→bool | 80-85% | Rilevamento automatico indentazione |
  | Response constructor | 65-70% | Warning per pattern complessi |
  | Method renaming | 90% | Alta affidabilità |

### 🛡️ Sicurezza e Affidabilità

* **Backup Automatico**: Creazione automatica di backup ZIP prima di ogni upgrade
* **Git Integration**: Commit automatico pre-upgrade se il progetto usa Git
* **Dry-run Obbligatorio**: Preview sicura prima di applicare modifiche
* **Rollback Automatico**: Ripristino da backup in caso di errore
* **Confidence Scoring**: Ogni trasformazione ha un punteggio di affidabilità
* **Warning System**: Segnalazione esplicita di pattern non riconosciuti

### 📊 Report e Trasparenza

* **Report Dettagliato**: 
  - File modificati con conteggio modifiche
  - Confidence score per file
  - Warning dettagliati
  - Lista azioni manuali richieste
  
* **Report Minimo** (--quiet):
  - Status (✓/◯/✗)
  - File modificati e warning count

### 🔧 Exceptions

* `UpgradeException`: Eccezione generica per errori di upgrade
* `VersionMismatchException`: Versione non valida o strategia non trovata
* `BackupFailedException`: Errore durante backup o rollback

### 📋 Esempi di Utilizzo

```bash
# Preview upgrade (raccomandato come primo step)
php Console/sisma upgrade Blog --to=11.0.0 --dry-run

# Applicazione upgrade dopo review
php Console/sisma upgrade Blog --to=11.0.0

# Upgrade da versione specifica
php Console/sisma upgrade Blog --from=10.1.7 --to=11.0.0

# Salta file critici per review manuale
php Console/sisma upgrade Blog --to=11.0.0 --skip-critical

# Output minimale
php Console/sisma upgrade Blog --to=11.0.0 --quiet
```

### 🔄 Estensibilità

Il sistema è progettato per essere facilmente estensibile:

1. **Nuova Major Version**: Creare `Upgrade11to12Strategy.php` implementando `UpgradeStrategyInterface`
2. **Nuove Trasformazioni**: Creare transformer implementando `TransformerInterface`
3. **Custom Strategies**: Sistema a plugin completamente estensibile

### 🔧 Miglioramenti ORM

#### Aggiunta parametro `TextSearchMode` alla ricerca fulltext

Aggiunto il parametro `TextSearchMode` ai metodi di ricerca fulltext per consentire un controllo esplicito sulla modalità di ricerca testuale:

*   **Orm/HelperClasses/Query.php** (`setFulltextIndexColumn()`):
    - Aggiunto parametro `TextSearchMode $textSearchMode = TextSearchMode::inNaturaLanguageMode`
    - Il parametro consente di specificare la modalità di ricerca fulltext direttamente dalla query

*   **Orm/BaseClasses/BaseAdapter.php**:
    - `opFulltextIndex()`: aggiunto parametro obbligatorio `TextSearchMode $textSearchMode`, rimossi valori di default dai parametri `$value` e `$columnAlias`
    - `fulltextConditionSintax()`: rimosso valore di default dal parametro `TextSearchMode $textSearchMode`, rendendolo obbligatorio

*   **Orm/Adapters/AdapterMysql.php**:
    - Aggiornate le implementazioni di `opFulltextIndex()` e `fulltextConditionSintax()` per propagare il parametro `TextSearchMode`
    - Aggiunta annotazione `@internal` alla classe

**Motivazione**:
- Consente di specificare la modalità di ricerca fulltext (es. Natural Language Mode, Boolean Mode) a livello di query
- Rende esplicita la dipendenza dalla modalità di ricerca, migliorando la leggibilità del codice
- L'adapter non assume più un valore di default per `TextSearchMode`, delegando la scelta al livello superiore (`Query`)

### ⚠️ Limitazioni

* **Confidence 65-85% vs 90%+ con AST**: Approccio Regex ha accuracy inferiore rispetto a parsing AST
* **Pattern Complessi**: Può non riconoscere casi edge (multilinea, commenti, stringhe)
* **Review Manuale**: Sempre necessaria dopo upgrade automatico

### 🛠️ Mitigazioni

* **Dry-run Preview**: Visualizza modifiche prima di applicarle
* **Backup Automatico**: Rollback sempre disponibile
* **Confidence Transparency**: Report chiaro su cosa è stato modificato
* **Warning Espliciti**: Segnala pattern non riconosciuti
* **Manual Actions List**: Lista chiara di cosa richiede intervento manuale

---

## [11.2.0] - 2026-01-30 - Aggiornamento Requisiti PHP e PHPUnit

Questa minor release aggiorna i requisiti minimi del framework a PHP 8.3 e PHPUnit 12, allineandosi con le versioni attivamente supportate e sfruttando le feature moderne del linguaggio già presenti nel codebase. Inoltre, il processo di installazione ora crea automaticamente la struttura del modulo applicativo.

### ✨ Nuove Funzionalità

#### Creazione Automatica Struttura Modulo durante Installazione

Il comando `install` ora crea automaticamente la struttura completa del modulo applicativo:

*   **Console/Services/Installation/InstallationManager.php**:
    - Aggiunta chiamata a `initializeModule($projectName)` nel metodo `install()`
    - La struttura del modulo viene creata automaticamente durante l'installazione

*   **Console/Commands/InstallationCommand.php**:
    - Aggiornato output per mostrare la nuova directory creata: `{$projectName}/Application/`

**Struttura creata automaticamente**:
```
MyProject/
├── Application/
│   ├── Controllers/
│   ├── Entities/
│   ├── Enumerations/
│   ├── Forms/
│   ├── Models/
│   └── Views/
├── Config/
│   └── configFramework.php
├── Public/
│   └── index.php
├── Cache/
├── Logs/
├── filesystemMedia/
├── .htaccess
└── composer.json
```

**Vantaggi**:
- Non è più necessario eseguire un secondo comando per creare il modulo applicativo
- Il progetto è immediatamente pronto per lo sviluppo dopo l'installazione
- Struttura MVC completa creata in un singolo passaggio

### 🔧 Aggiornamenti Requisiti

#### PHP 8.3 come Requisito Minimo

*   **composer.json**:
    - ❌ **Prima**: `"php": ">=8.1.0"`
    - ✅ **Dopo**: `"php": ">=8.3.0"`

**Motivazione**:
- PHP 8.1 ha raggiunto End of Life il 31/12/2025
- PHP 8.2 è in fase di solo supporto sicurezza (fino al 31/12/2026)
- Il codebase utilizza già l'attributo `#[\Override]` (introdotto in PHP 8.3) in 97 file
- Allineamento con le versioni attivamente supportate dalla community PHP

#### PHPUnit 12 come Requisito per i Test

*   **composer.json**:
    - ❌ **Prima**: `"phpunit/phpunit": "^10.0"`
    - ✅ **Dopo**: `"phpunit/phpunit": "^12.0"`

**Motivazione**:
- PHPUnit 10 non è più supportato (supporto terminato a febbraio 2025)
- PHPUnit 12 richiede PHP 8.3+, allineato con il nuovo requisito del framework
- Supporto garantito fino a febbraio 2027

### 🔍 Miglioramenti Qualità Codice

#### Completamento Attributi `#[\Override]`

Aggiunti gli attributi `#[\Override]` mancanti ai metodi che sovrascrivono metodi di classi parent o implementano metodi di interfacce:

*   **Core/CustomTypes/FormFilterErrorCollection.php**: `offsetGet()`
*   **Orm/CustomTypes/SismaDate.php**: `equals()`
*   **Orm/CustomTypes/SismaDateTime.php**: `equals()`
*   **Orm/CustomTypes/SismaTime.php**: `equals()`
*   **Orm/ExtendedClasses/SelfReferencedModel.php**: `__call()`
*   **Orm/BaseClasses/BaseResultSet.php**: `current()`, `next()`, `key()`, `rewind()`, `valid()` (interfaccia `\Iterator`)
*   **Core/HelperClasses/SismaLogger.php**: tutti i metodi PSR-3 (`emergency()`, `alert()`, `critical()`, `error()`, `warning()`, `notice()`, `info()`, `debug()`, `log()`)
*   **Core/HelperClasses/SismaLogReader.php**: `getLog()`, `getLogRowByRow()`, `getLogRowNumber()`, `clearLog()` (interfaccia `LogReaderInterface`)
*   **TestsApplication/Controllers/SampleController.php**: `error()`, `notify()` (interfaccia `DefaultControllerInterface`)

**Vantaggi**:
- PHP 8.3 segnala errori a runtime se un metodo marcato `#[\Override]` non sovrascrive effettivamente un metodo parent
- Migliore documentazione dell'intenzione del codice
- Prevenzione di bug dovuti a refactoring (es. rinomina di metodi in classi parent/interfacce)

### 🧪 Miglioramenti Test Suite

#### Conformità PHPUnit 12

Aggiornati i test per conformarsi alle best practice di PHPUnit 12:

*   **Sostituzione `createMock()` con `createStub()`**: Nei test dove non vengono configurate expectations sui mock objects, è stato utilizzato `createStub()` invece di `createMock()` per evitare PHPUnit notices:
    - `BaseControllerTest.php`
    - `ErrorHandlerTest.php`
    - `RenderServiceTest.php`
    - `RouterServiceTest.php`

#### Riorganizzazione Configurazione PHPUnit

*   **Rinominato e spostato file di configurazione**:
    - ❌ **Prima**: `Tests/configuration.xml`
    - ✅ **Dopo**: `phpunit.xml` (nella root del framework)

*   **Aggiornamenti in `phpunit.xml`**:
    - Schema aggiornato a PHPUnit 12.5
    - Percorso bootstrap corretto: `Tests/bootstrap.php`
    - Tutti i percorsi relativi aggiornati per riflettere la nuova posizione

**Vantaggi**:
- PHPUnit trova automaticamente `phpunit.xml` nella root senza necessità di specificare `-c`
- Convenzione standard seguita dalla maggior parte dei progetti PHP
- Esecuzione test semplificata: `./vendor/bin/phpunit` (senza parametri aggiuntivi)

### 📖 Utilizzo

```bash
# Esecuzione test (PHPUnit trova automaticamente phpunit.xml)
./vendor/bin/phpunit

# Esecuzione test senza code coverage
./vendor/bin/phpunit --no-coverage

# Esecuzione test con coverage (richiede Xdebug)
XDEBUG_MODE=coverage ./vendor/bin/phpunit
```

### ✅ Backward Compatibility

*   **Breaking Change Requisiti Runtime**: Progetti che utilizzano PHP 8.1 o 8.2 devono aggiornare a PHP 8.3+
*   **Nessun Breaking Change API**: Tutte le API pubbliche del framework rimangono invariate
*   **Test Suite**: I test esistenti continuano a funzionare senza modifiche (a meno che non utilizzassero feature deprecate di PHPUnit 10)

### 📚 Aggiornamento Documentazione e Materiali Promozionali

Tutti i riferimenti alla versione PHP sono stati aggiornati da 8.1 a 8.3 nei seguenti file:

*   **README.md**: Badge versione PHP, descrizione e requisiti
*   **docs/*.md**: Documentazione tecnica (installation, overview, best-practices, api-reference, enumerations, traits)
*   **.github/workflows/release.yml**: Versione PHP per CI/CD
*   **Sample/Assets/linkedin-post-text.md**: Testi promozionali per LinkedIn
*   **Sample/SITE_INFO.md**: Documentazione del sito di esempio
*   **Sample/database_setup.sql**: Commenti nei dati di esempio
*   **Sample/Assets/images/*.svg**: Immagini Open Graph e social cards
*   **Sample/Locales/*.json**: File di localizzazione (en_US, it_IT)
*   **Sample/Views/home/index.php**: Homepage del sito di esempio
*   **Sample/Views/commonParts/siteLayout.php**: Meta tag SEO e structured data
*   **Tests/Core/ValidateNewTestsTest.php**: Test di compatibilità versione PHP

### 📊 File Modificati

| File | Tipo | Descrizione |
|------|------|-------------|
| `composer.json` | Modificato | Requisiti PHP ≥8.3, PHPUnit ^12.0 |
| `.gitignore` | Modificato | Aggiunto `composer.lock` |
| `Console/Services/Installation/InstallationManager.php` | Modificato | Aggiunta chiamata a `initializeModule()` |
| `Console/Commands/InstallationCommand.php` | Modificato | Aggiornato output installazione |
| `Core/CustomTypes/FormFilterErrorCollection.php` | Modificato | Aggiunto `#[\Override]` |
| `Core/HelperClasses/SismaLogger.php` | Modificato | Aggiunto `#[\Override]` ai metodi PSR-3 |
| `Core/HelperClasses/SismaLogReader.php` | Modificato | Aggiunto `#[\Override]` |
| `Orm/CustomTypes/SismaDate.php` | Modificato | Aggiunto `#[\Override]` |
| `Orm/CustomTypes/SismaDateTime.php` | Modificato | Aggiunto `#[\Override]` |
| `Orm/CustomTypes/SismaTime.php` | Modificato | Aggiunto `#[\Override]` |
| `Orm/BaseClasses/BaseResultSet.php` | Modificato | Aggiunto `#[\Override]` ai metodi Iterator |
| `Orm/ExtendedClasses/SelfReferencedModel.php` | Modificato | Aggiunto `#[\Override]` |
| `phpunit.xml` | Nuovo (rinominato) | Configurazione PHPUnit spostata nella root |
| `Tests/configuration.xml` | Rimosso | Sostituito da `phpunit.xml` |
| `Tests/Console/Services/Installation/InstallationManagerTest.php` | Modificato | Aggiunto test per verifica creazione modulo |
| `Tests/Core/BaseClasses/BaseControllerTest.php` | Modificato | `createMock` → `createStub` |
| `Tests/Core/HelperClasses/ErrorHandlerTest.php` | Modificato | `createMock` → `createStub` |
| `Tests/Core/Services/RenderServiceTest.php` | Modificato | `createMock` → `createStub` |
| `Tests/Core/Services/RouterServiceTest.php` | Modificato | `createMock` → `createStub` |
| `TestsApplication/Controllers/SampleController.php` | Modificato | Aggiunto `#[\Override]` |

---

## [11.1.0] - 2026-01-21 - Input Interattivo per Configurazione Database

Questa minor release aggiunge la possibilità di configurare i parametri del database in modo interattivo durante l'installazione del framework, migliorando l'esperienza utente senza compromettere la retrocompatibilità.

### ✨ Nuove Funzionalità

#### Input Interattivo da Console

Aggiunto nuovo trait `InteractiveInputTrait` per gestire l'input utente dalla console:

*   **Console/Traits/InteractiveInputTrait.php** (nuovo file):
    - `ask(string $question, ?string $default = null): string` - Richiede input testuale con valore predefinito opzionale
    - `askConfirmation(string $question, bool $default = true): bool` - Richiede conferma Y/N
    - `askSecret(string $question): string` - Richiede input senza echo (password)
    - Supporto cross-platform (Windows/Linux/macOS)

#### Configurazione Database Interattiva

Migliorato `InstallationCommand` con richiesta interattiva dei parametri database:

*   **Console/Commands/InstallationCommand.php**:
    - Aggiunta opzione `--skip-db` per saltare completamente la configurazione database
    - Se non vengono passati parametri da command line, viene avviata la configurazione interattiva
    - L'utente può scegliere se configurare il database (default: No)
    - Parametri richiesti interattivamente: Host, Port, Name, Username, Password
    - I parametri da command line (`--db-host`, `--db-name`, ecc.) hanno priorità sull'input interattivo

### 📖 Utilizzo

```bash
# Installazione con richiesta interattiva database
php SismaFramework/Console/sisma install MyProject

# Installazione senza configurazione database
php SismaFramework/Console/sisma install MyProject --skip-db

# Installazione con parametri da command line (comportamento precedente)
php SismaFramework/Console/sisma install MyProject --db-host=localhost --db-name=mydb --db-user=root
```

**Esempio di output interattivo**:
```
Installing SismaFramework project: MyProject

Database Configuration (optional)
Press Enter to skip each field or use defaults.

Do you want to configure database settings? [y/N]: y
Database Host [127.0.0.1]: localhost
Database Port [3306]: 3306
Database Name []: myproject_db
Database Username []: root
Database Password: ********

Creating project structure...
```

### ✅ Backward Compatibility

*   **100% Retrocompatibile**: Tutti i parametri da command line funzionano esattamente come prima
*   **Comportamento Predefinito**: Se vengono passati parametri `--db-*`, l'input interattivo viene saltato
*   **Nessuna Breaking Change**: Il trait è opzionale e non modifica le API esistenti

### 🔧 Dettagli Tecnici

*   Il trait `InteractiveInputTrait` può essere riutilizzato da altri comandi o moduli
*   Su Windows, `askSecret()` non nasconde l'input (limitazione del sistema)
*   Su Linux/macOS, `askSecret()` utilizza `stty -echo` per nascondere l'input

### 📊 File Modificati

| File | Tipo | Descrizione |
|------|------|-------------|
| `Console/Traits/InteractiveInputTrait.php` | Nuovo | Trait per input interattivo |
| `Console/Commands/InstallationCommand.php` | Modificato | Aggiunta configurazione interattiva DB |

---

## [11.0.5] - 2026-01-21 - Correzione Sostituzione Costanti File Configurazione

Questa patch release corregge un bug nel processo di installazione che impediva la corretta sostituzione delle costanti nel file di configurazione quando queste utilizzavano apici doppi invece di apici singoli.

### 🐛 Bug Fixes

#### Correzione Regex Sostituzione Costanti

Corrette le espressioni regolari in `InstallationManager.php` per supportare sia apici singoli (`'`) che apici doppi (`"`) nella sostituzione delle costanti:

*   **InstallationManager.php (copyConfigFolder)**:
    - ❌ **Prima**: Le regex cercavano solo apici singoli: `/(const\s+PROJECT\s*=\s*')[^']*(')/`
    - ✅ **Dopo**: Le regex supportano entrambi i tipi di apici: `/(const\s+PROJECT\s*=\s*)(['\"])[^'\"]*\\2/`
    - Costanti interessate: `PROJECT`, `APPLICATION`

*   **InstallationManager.php (updateConfigFile)**:
    - ❌ **Prima**: Pattern con apici singoli: `/(const\s+{$key}\s*=\s*')[^']*(')/`
    - ✅ **Dopo**: Pattern con entrambi gli apici: `/(const\s+{$key}\s*=\s*)(['\"])[^'\"]*\\2/`
    - Costanti interessate: `DATABASE_HOST`, `DATABASE_NAME`, `DATABASE_USERNAME`, `DATABASE_PASSWORD`, `DATABASE_PORT` e tutte le altre costanti passate nel parametro `$config`

**Scenario del bug**:
1. Il file `Config/config.php` del framework utilizza apici doppi per le stringhe (es. `const PROJECT = "SismaFramework"`)
2. Le regex in `InstallationManager` cercavano solo apici singoli
3. Durante l'installazione (`php SismaFramework/Console/sisma install MyProject`), le costanti non venivano sostituite
4. Il file `configFramework.php` risultante manteneva i valori originali invece di quelli specificati dall'utente

**Dopo la correzione**:
- Le costanti vengono sostituite correttamente indipendentemente dal tipo di apice usato
- Il processo di installazione funziona sia con file di configurazione che usano apici singoli che doppi
- Maggiore robustezza e compatibilità del processo di installazione

### 🧪 Testing

#### Aggiornamento Test InstallationManager

Aggiornati i test per essere agnostici rispetto al tipo di apice utilizzato:

*   **InstallationManagerTest.php**:
    - **testInstallCopiesConfigFile()**: Modificato per usare `assertMatchesRegularExpression()` invece di `assertStringContainsString()`
    - **testInstallWithDatabaseConfig()**: Modificato per verificare la presenza delle costanti con entrambi i tipi di apice
    - **testInstallWithForceOverwritesExistingConfig()**: Modificato per usare regex nella verifica

**Esempio di verifica aggiornata**:
```php
// ❌ Prima (verificava solo apici singoli):
$this->assertStringContainsString("const PROJECT = 'MyTestProject'", $content);

// ✅ Dopo (verifica entrambi i tipi di apici):
$this->assertMatchesRegularExpression("/const PROJECT = ['\"]MyTestProject['\"]/", $content);
```

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: La correzione estende il supporto senza rimuovere funzionalità esistenti
*   **Installazioni Esistenti**: Progetti installati con versioni precedenti che presentano costanti non sostituite devono essere aggiornati manualmente

### 📊 Impatto

*   **Correttezza**: Le costanti vengono ora sostituite correttamente durante l'installazione
*   **Robustezza**: Il processo di installazione è più resiliente rispetto alle variazioni nel formato del file di configurazione
*   **Compatibilità**: Supporto per entrambe le convenzioni di quotazione delle stringhe in PHP

---

## [11.0.4] - 2026-01-17 - Correzione Percorso File di Log

Questa patch release corregge un bug nel file di configurazione del framework dove la costante `LOG_PATH` puntava a un percorso errato.

### 🐛 Bug Fixes

#### Correzione Costante LOG_PATH

Corretto il percorso del file di log nella configurazione predefinita del framework:

*   **Config/config.php**:
    - ❌ **Prima**: `const LOG_PATH = DIRECTORY_SEPARATOR . 'log.txt';`
    - ✅ **Dopo**: `const LOG_PATH = LOG_DIRECTORY_PATH . "log.txt";`

**Scenario del bug**:
1. La costante `LOG_PATH` era definita come `DIRECTORY_SEPARATOR . 'log.txt'`
2. Questo puntava erroneamente alla root del filesystem (`/log.txt` su Linux, `\log.txt` su Windows)
3. Nella configurazione standard, questa costante non viene modificata durante l'installazione
4. Il file di log non veniva scritto nella posizione corretta (`Sample/Logs/log.txt`)

**Dopo la correzione**:
- `LOG_PATH` utilizza correttamente `LOG_DIRECTORY_PATH` come base del percorso
- Il file di log viene creato nella directory corretta: `{ROOT}/Sample/Logs/log.txt`
- Il sistema di logging funziona correttamente senza necessità di configurazione manuale

### ✅ Backward Compatibility

*   **Installazioni Esistenti**: Progetti che hanno già modificato manualmente `LOG_PATH` nel proprio file di configurazione non sono interessati
*   **Nuove Installazioni**: Funzionano correttamente senza modifiche

### 📊 Impatto

*   **Correttezza**: Il file di log viene ora scritto nella posizione corretta
*   **Funzionalità**: Il sistema di logging funziona out-of-the-box senza configurazione aggiuntiva

---

## [11.0.3] - 2026-01-08 - Correzione Installazione File .htaccess

Questa patch release corregge un bug nel processo di installazione che non copiava il file .htaccess necessario per il reindirizzamento verso la directory Public.

### 🐛 Bug Fixes

#### Copia File .htaccess Durante Installazione

Aggiunta la copia del file `.htaccess` durante il processo di installazione automatica:

*   **InstallationManager.php**:
    - Aggiunto nuovo metodo `copyHtaccessFile()` che copia il file `.htaccess` dalla directory del framework alla root del progetto
    - Il metodo rispetta il flag `--force`: se il file esiste e non viene specificato `--force`, il file non viene sovrascritto
    - Integrato nella sequenza di installazione in `install()` dopo `copyPublicFolder()`

*   **InstallationCommand.php**:
    - Aggiornato l'output del comando per mostrare `.htaccess` tra i file creati

**Scenario del bug**:
1. Utente esegue: `php SismaFramework/Console/sisma install MyProject`
2. Il file `.htaccess` non veniva copiato nella root del progetto
3. Il web server non riusciva a reindirizzare correttamente le richieste verso `Public/index.php`
4. L'applicazione non funzionava correttamente senza configurazione manuale del virtual host

**Dopo la correzione**:
- Il file `.htaccess` viene copiato automaticamente nella root del progetto
- Il file contiene le regole di reindirizzamento verso `Public/` già configurate
- L'applicazione funziona immediatamente senza configurazione aggiuntiva del web server

**Contenuto del file .htaccess**:
```apache
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{QUERY_STRING} fbclid= [NC]
RewriteRule ^(.*)$ /$1? [R=301,L]
RewriteCond %{THE_REQUEST} \ /(.+/)?index\.php\/(.*)$ [NC]
RewriteRule ^(.+/)?index\.php\/(.*)$ /$1$2 [R=301,L]
RewriteCond %{THE_REQUEST} \ /(.+/)?index\.php(.*)$ [NC]
RewriteRule ^(.+/)?index\.php(.*)$ /$1$2 [R=301,L]
RewriteCond %{REQUEST_URI} !^/Public/
RewriteRule ^(.*)$ Public/ [L]
</IfModule>
```

### ✅ Backward Compatibility

*   **Installazioni Esistenti**: Progetti installati con versioni precedenti (11.0.0 - 11.0.2) devono copiare manualmente il file `.htaccess` dal framework o configurare il virtual host per puntare alla directory Public
*   **Nuove Installazioni**: Il file `.htaccess` viene copiato automaticamente

### 📊 Impatto

*   **Facilità d'uso**: Eliminata la necessità di configurazione manuale del web server
*   **Completezza**: Il processo di installazione è ora completo e funzionante out-of-the-box
*   **Sicurezza**: Le regole di reindirizzamento proteggono correttamente i file della root

---

## [11.0.1] - 2026-01-06 - Correzioni Processo di Installazione

Questa patch release corregge tre bug critici nel processo di installazione automatica del framework che causavano errori nella generazione del file composer.json e nel riferimento al file di configurazione.

### 🐛 Bug Fixes

#### Correzione Formato Nome Composer.json

Corretto il formato del nome del progetto nel file composer.json generato durante l'installazione:

*   **InstallationManager.php (createOrUpdateComposerJson)**:
    - ❌ **Prima**: `'name' => strtolower(str_replace(' ', '-', $projectName))` generava solo `"nome-progetto"`
    - ✅ **Dopo**: `'name' => "vendor/{$normalizedName}"` genera correttamente `"vendor/nome-progetto"`
    - Il formato generato è ora conforme allo standard Composer che richiede il formato `vendor/package-name`

**Scenario del bug**:
1. Utente esegue: `php SismaFramework/Console/sisma install MyProject`
2. Il file `composer.json` veniva creato con `"name": "myproject"` invece di `"name": "vendor/myproject"`
3. Questo causava errori durante `composer install` o `composer update` perché il formato non era valido

**Dopo la correzione**:
- Il file `composer.json` ha il formato nome corretto: `"vendor/myproject"`
- Il comando `composer install` funziona senza errori

#### Correzione Percorso configFramework.php in index.php

Corretto il percorso del file di configurazione nel file `Public/index.php` generato durante l'installazione:

*   **InstallationManager.php (copyPublicFolder)**:
    - ❌ **Prima**: La sostituzione cambiava il percorso Config in `'SismaFramework' . DIRECTORY_SEPARATOR . 'Config'`
    - ✅ **Dopo**: Il percorso Config rimane in `'Config'` (root del progetto), solo Autoload viene modificato
    - Il file configFramework.php si trova correttamente in `root/Config/configFramework.php` e non in `root/SismaFramework/Config/configFramework.php`

**Scenario del bug**:
1. Durante l'installazione, il file `Config/configFramework.php` viene creato nella root del progetto
2. Il file `Public/index.php` veniva modificato per cercare il config in `SismaFramework/Config/configFramework.php`
3. L'applicazione non trovava il file di configurazione causando errori fatali

**Dopo la correzione**:
- Il file `Public/index.php` include correttamente `dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'configFramework.php'`
- Il percorso Autoload viene correttamente modificato in `SismaFramework/Autoload`
- L'applicazione trova il file di configurazione e si avvia correttamente

#### Correzione ROOT_PATH in configFramework.php

Corretto il numero di livelli di risalita della costante ROOT_PATH nel file di configurazione installato:

*   **InstallationManager.php (copyConfigFolder)**:
    - ❌ **Prima**: La costante ROOT_PATH manteneva la risalita di due livelli del file originale del framework
    - ✅ **Dopo**: ROOT_PATH viene modificata per risalire di un solo livello
    - Aggiunta sostituzione: `__DIR__ . DIRECTORY_SEPARATOR . DIRECTORY_UP . DIRECTORY_SEPARATOR . DIRECTORY_UP` → `__DIR__ . DIRECTORY_SEPARATOR . DIRECTORY_UP`

**Scenario del bug**:
1. Il file originale `SismaFramework/Config/config.php` si trova in `root/SismaFramework/Config/config.php`
2. La ROOT_PATH sale di due livelli: `SismaFramework/Config` → `SismaFramework` → `root` (corretto per il framework)
3. Il file installato `Config/configFramework.php` si trova in `root/Config/configFramework.php`
4. Con due livelli di risalita: `Config` → `root` → `parent` (errato)
5. Con un livello di risalita: `Config` → `root` (corretto)

**Dopo la correzione**:
- La costante ROOT_PATH punta correttamente alla root del progetto
- Tutti i percorsi derivati (cache, log, etc.) funzionano correttamente

### 🧪 Testing

#### Aggiornamento Test Suite

Aggiornati i test per riflettere le correzioni apportate:

*   **InstallationManagerTest.php**:
    - **testInstallCopiesPublicFolder()**: 
        - ❌ **Prima**: Verificava presenza di `'SismaFramework' . DIRECTORY_SEPARATOR . 'Config'`
        - ✅ **Dopo**: Verifica presenza di `'Config' . DIRECTORY_SEPARATOR . 'configFramework.php'`
    
    - **testInstallCreatesComposerJson()**:
        - ❌ **Prima**: Verificava nome come `'mytestproject'`
        - ✅ **Dopo**: Verifica nome come `'vendor/mytestproject'`

*   ✅ **Tutti i test passano correttamente**

### ✅ Backward Compatibility

*   **Installazioni Esistenti**: Progetti installati con versioni precedenti (11.0.0) devono:
    1. Aggiornare manualmente `composer.json` per aggiungere il prefisso `vendor/`
    2. Verificare che `Public/index.php` punti a `Config/configFramework.php` e non a `SismaFramework/Config/configFramework.php`
    3. Verificare che ROOT_PATH in `Config/configFramework.php` salga di un solo livello

*   **Nuove Installazioni**: Funzionano correttamente senza necessità di modifiche manuali

### 📊 Impatto

*   **Correttezza**: Eliminati tre bug critici nel processo di installazione
*   **Conformità**: File composer.json conforme allo standard Composer
*   **Stabilità**: Applicazioni installate funzionano immediatamente senza errori
*   **Manutenibilità**: Ridotta necessità di interventi manuali post-installazione

---

## [11.0.0] - 2026-01-02 - Rifattorizzazione Architetturale e Semplificazione API

Questa major release introduce miglioramenti architetturali significativi: rifattorizzazione completa di BaseForm con principi SOLID, semplificazione API Response attraverso rimozione del metodo pubblico setResponseType(), e implementazione completa dello standard PSR-3 per il logging con supporto per logger di terze parti.

La release introduce breaking changes: il metodo astratto customFilter() di BaseForm ora ritorna bool invece di void, il metodo pubblico setResponseType() di Response è stato rimosso in favore dell'immutabilità tramite constructor injection, e le classi ErrorHandler e Debugger sono state trasformate da statiche a di istanza per migliorare testabilità e dependency injection.

### 🏗️ Architettura

* **Rifattorizzazione Completa BaseForm con Principi SOLID**: La classe `BaseForm` è stata completamente rifattorizzata applicando il Single Responsibility Principle, con estrazione delle responsabilità in classi dedicate:

  - **`FilterManager`** (`Core/BaseClasses/BaseForm/FilterManager.php`): Gestisce la configurazione e l'applicazione dei filtri di validazione
    - Metodo `addFilterFieldMode()`: Registra la configurazione del filtro per una proprietà
    - Metodo `hasFilter()`: Verifica se una proprietà ha un filtro configurato
    - Metodo `getFilterConfig()`: Recupera la configurazione completa di un filtro
    - Metodo `applyFilter()`: Applica il filtro a un valore specifico
    - Metodo `isNullable()`: Verifica se una proprietà accetta valori null
    - Metodo `getAllFilteredPropertyNames()`: Ritorna l'elenco di tutte le proprietà con filtri configurati

  - **`FormValidator`** (`Core/BaseClasses/BaseForm/FormValidator.php`): Responsabile della validazione completa del form
    - Gestisce la validazione di proprietà standard, entità referenziate e collezioni
    - Applica i filtri configurati e popola gli errori di validazione
    - Gestisce la parsing di proprietà complesse (foreign keys, self-referenced entities, collections)
    - Ritorna un array con `entityData` (StandardEntity validato) e `filterResult` (bool)
    - Supporta dependency injection di `DataMapper`, `FilterManager` e `Config`

  - **`EntityResolver`** (`Core/BaseClasses/BaseForm/EntityResolver.php`): Gestisce la risoluzione e il popolamento delle entità a partire dai dati validati
    - Metodo `resolveEntity()`: Popola l'entità con i dati validati dal form
    - Gestisce la risoluzione di entità nidificate tramite form
    - Gestisce la risoluzione di SismaCollection con entità multiple
    - Distingue tra proprietà semplici, entità referenziate e collezioni

  **Vantaggi della rifattorizzazione**:
  - Ogni classe ha una singola, chiara responsabilità (SRP)
  - Codice più testabile con dipendenze iniettabili
  - Migliore leggibilità e manutenibilità
  - Facilita l'estensione con validatori o filtri custom
  - Riduce la complessità della classe `BaseForm` da oltre 400 linee a circa 200

* **Dependency Injection in BaseForm**: Il costruttore di `BaseForm` ora accetta le nuove classi helper come parametri opzionali:
  ```php
  public function __construct(
      ?BaseEntity $baseEntity = null,
      DataMapper $dataMapper = new DataMapper(),
      FilterManager $filterManager = new FilterManager(),
      ?FormValidator $formValidator = null,
      EntityResolver $entityResolver = new EntityResolver()
  )
  ```
  Questo permette di iniettare implementazioni custom per testing o estensioni.

* **Implementazione Standard PSR-3 per Logging**: Il sistema di logging del framework è stato completamente rifattorizzato per aderire allo standard PSR-3 (PHP Standards Recommendation 3), permettendo l'integrazione di logger di terze parti:

  - **`SismaLogger`** (`Core/HelperClasses/SismaLogger.php`): Nuova classe che implementa `Psr\Log\LoggerInterface`
    - Implementa tutti i metodi PSR-3: `emergency()`, `alert()`, `critical()`, `error()`, `warning()`, `notice()`, `info()`, `debug()`
    - Metodo `log()` con supporto completo per interpolazione dei placeholder (`{key}`) secondo PSR-3
    - Supporto per context array con chiavi riservate: `code`, `file`, `line`, `trace`
    - Gestione automatica di trace per debug approfondito
    - Dependency injection di `Locker` e `Config` per massima testabilità
  
  - **`SismaLogReader`** (`Core/HelperClasses/SismaLogReader.php`): Nuova classe per la lettura strutturata dei log
    - Implementa `LogReaderInterface` per permettere implementazioni custom
    - Metodo `getLogRowByRow()` per lettura riga per riga dei file di log
    - Integrato con `Debugger` per visualizzazione nella debug bar
  
  - **`LogReaderInterface`** (`Core/Interfaces/Logging/LogReaderInterface.php`): Nuova interfaccia per astrazione lettori di log
  
  - **`ShouldBeLoggedException`** (`Security/Interfaces/Exceptions/ShouldBeLoggedException.php`): Nuova marker interface
    - Permette alle eccezioni di dichiarare esplicitamente se devono essere loggate
    - `ErrorHandler` verifica automaticamente se un'eccezione implementa questa interfaccia
    - Separazione delle responsabilità: le eccezioni decidono autonomamente il loro comportamento di logging

  **Vantaggi dell'implementazione PSR-3**:
  - **Interoperabilità**: Possibilità di sostituire `SismaLogger` con qualsiasi logger PSR-3 compatibile (Monolog, Log4php, etc.)
  - **Standard de facto**: Conformità allo standard più diffuso nell'ecosistema PHP
  - **Dependency Injection**: Logger iniettabile via costruttore in `ErrorHandler`, `BaseAdapter`, e altre classi
  - **Context-aware**: Supporto per metadati contestuali tramite array `$context`
  - **Testing facilitato**: Possibilità di iniettare logger mock nei test
  - **Compatibilità framework**: Integrazione semplificata con framework di terze parti

  **Esempio di utilizzo con logger custom**:
  ```php
  use Monolog\Logger;
  use Monolog\Handler\StreamHandler;
  
  // Logger di terze parti (Monolog)
  $monolog = new Logger('app');
  $monolog->pushHandler(new StreamHandler('path/to/your.log', Logger::WARNING));
  
  // Injection in ErrorHandler
  $errorHandler = new ErrorHandler(logger: $monolog);
  $errorHandler->registerNonThrowableErrorHandler();
  ```

* **Trasformazione ErrorHandler e Debugger da Statiche a di Istanza**: Le classi `ErrorHandler` e `Debugger` sono state completamente rifattorizzate da classi con metodi statici a classi di istanza con dependency injection:

  - **`ErrorHandler`** (`Core/HelperClasses/ErrorHandler.php`):
    - ❌ **Prima (10.x)**: Tutti i metodi erano statici: `ErrorHandler::disableErrorDisplay()`, `ErrorHandler::handleBaseException()`
    - ✅ **Dopo (11.0.0)**: Classe di istanza con costruttore che accetta `LoggerInterface` e `Config`
    - Metodi rinominati per chiarezza: `handleNonThrowableError()` → `registerNonThrowableErrorHandler()`
    - Nuovo metodo `handleBaseException()` che verifica `ShouldBeLoggedException` prima di loggare
    - Nuovo metodo `handleThrowableError()` per gestione generica di `Throwable`
  
  - **`Debugger`** (`Core/HelperClasses/Debugger.php`):
    - ❌ **Prima (10.x)**: Metodi statici con stato globale condiviso
    - ✅ **Dopo (11.0.0)**: Classe di istanza con costruttore che accetta `LogReaderInterface`
    - Dependency injection di `SismaLogReader` (o implementazioni custom)
    - Stato isolato per istanza, permettendo multiple istanze di debugger
  
  - **Aggiornamento `Public/index.php`**: Modificato il bootstrap dell'applicazione per utilizzare le nuove classi di istanza:
    ```php
    // Prima (10.x):
    ErrorHandler::disableErrorDisplay();
    ErrorHandler::handleNonThrowableError();
    Debugger::startExecutionTimeCalculation();
    
    // Dopo (11.0.0):
    $errorHandler = new ErrorHandler();
    $errorHandler->disableErrorDisplay();
    $errorHandler->registerNonThrowableErrorHandler();
    $debugger = new Debugger();
    $debugger->startExecutionTimeCalculation();
    $dispatcher = new Dispatcher(debugger: $debugger);
    ```
  
  **Motivazione della trasformazione**:
  - **Testabilità**: Possibilità di iniettare mock di logger e config nei test
  - **Dependency Injection**: Pattern moderno che favorisce loose coupling
  - **Stato Isolato**: Eliminazione dello stato globale condiviso
  - **SOLID Principles**: Conformità al Dependency Inversion Principle
  - **Flessibilità**: Possibilità di avere multiple istanze con configurazioni diverse

* **Dependency Injection in BaseAdapter**: La classe `BaseAdapter` e le sue sottoclassi (`AdapterMysql`) ora accettano `LoggerInterface` via costruttore per logging delle query SQL e degli errori di connessione database.

* **Implementazione Pattern Facade per Render e Router**: Le classi `Render` e `Router` sono state rifattorizzate implementando il pattern Facade combinato con Singleton, separando la logica di business in Service classes dedicate:

  - **`RenderService`** (`Core/Services/RenderService.php`): Nuova classe singleton che contiene tutta la logica di rendering delle view
    - Pattern Singleton con metodi `getInstance()`, `setInstance()`, `resetInstance()`
    - Metodi per rendering: `generateView()`, `generateData()`, `generateJson()`
    - Gestione completa del ciclo di vita del rendering (assembly componenti, device detection, debug bar)
    - Supporto per view strutturali e modulari
    - Dependency injection di `Localizator`, `Debugger`, `Config` per massima testabilità
  
  - **`RouterService`** (`Core/Services/RouterService.php`): Nuova classe singleton che gestisce tutte le operazioni di routing
    - Pattern Singleton con metodi `getInstance()`, `setInstance()`, `resetInstance()`
    - Gestione URL: `redirect()`, `concatenateMetaUrl()`, `setMetaUrl()`, `getMetaUrl()`
    - Gestione route: `setActualCleanUrl()`, `getControllerUrl()`, `getActionUrl()`, `getActualCleanUrl()`
    - Metodi di utilità: `getRootUrl()`, `getActualUrl()`, `resetMetaUrl()`, `reloadWithParsedQueryString()`
    - Stato incapsulato in istanza singleton invece di proprietà statiche
  
  - **`Render` come Facade** (`Core/HelperClasses/Render.php`): La classe `Render` è ora una facade pura che delega a `RenderService`
    - Implementa `__callStatic()` per chiamate statiche: `Render::generateView()` → `RenderService::getInstance()->generateView()`
    - Implementa `__call()` per chiamate di istanza: `$render->generateView()` → `RenderService::getInstance()->generateView()`
    - Retrocompatibilità totale: tutte le chiamate esistenti continuano a funzionare
    - Zero logica di business: solo delegazione al service sottostante
  
  - **`Router` come Facade** (`Core/HelperClasses/Router.php`): La classe `Router` è ora una facade pura che delega a `RouterService`
    - Implementa `__callStatic()` per chiamate statiche: `Router::redirect()` → `RouterService::getInstance()->redirect()`
    - Implementa `__call()` per chiamate di istanza: `$router->redirect()` → `RouterService::getInstance()->redirect()`
    - Retrocompatibilità totale: tutte le chiamate esistenti continuano a funzionare
    - Zero logica di business: solo delegazione al service sottostante

  **Vantaggi del Pattern Facade + Singleton**:
  - **Flessibilità di utilizzo**: Possibilità di usare sia sintassi statica (`Render::generateView()`) che di istanza (`$this->render->generateView()`)
  - **Dependency Injection nei Controller**: `BaseController` ora ha proprietà `$this->render` e `$this->router` utilizzabili come istanze
  - **Testabilità**: Metodi `setInstance()` permettono di iniettare mock nei test
  - **Isolamento dello stato**: Lo stato è incapsulato nel singleton invece di proprietà statiche sparse
  - **Retrocompatibilità al 100%**: Nessun breaking change, tutto il codice esistente continua a funzionare
  - **Separazione delle responsabilità**: Facade (interfaccia pubblica) separato da Service (logica di business)
  - **Facilità di testing**: Metodo `resetInstance()` permette di resettare lo stato nei test

  **Utilizzo nei Controller**:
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
      
      public function create(): Response
      {
          // Sintassi di istanza per router:
          return $this->router->redirect('product/list');
          
          // Sintassi statica (legacy):
          return Router::redirect('product/list');
      }
  }
  ```

* **Proprietà Render e Router in BaseController**: La classe `BaseController` ora inizializza le proprietà `$this->render` e `$this->router` nel costruttore:
  ```php
  protected RenderService $router;
  protected RenderService $render;
  
  public function __construct(DataMapper $dataMapper = new DataMapper(), Debugger $debugger = new Debugger())
  {
      $this->dataMapper = $dataMapper;
      $this->debugger = $debugger;
      $this->router = RouterService::getInstance();
      $this->render = RenderService::getInstance();
      // ...
  }
  ```
  Questo permette di utilizzare `$this->render` e `$this->router` come istanze in tutti i controller che estendono `BaseController`.

### 💥 Breaking Changes

* **Rimozione Metodo Response::setResponseType()**: Il metodo pubblico setResponseType() è stato rimosso dalla classe Response

  **Prima (10.x)**:
  ```php
  $response = new Response();
  $response->setResponseType(ResponseType::httpNotFound);
  ```

  **Dopo (11.0.0)**:
  ```php
  $response = new Response(ResponseType::httpNotFound);
  ```

  **Motivazione**:
  - Promuove immutabilità: un oggetto Response dovrebbe nascere con un tipo e mantenerlo
  - Proprietà `$responseType` ora `readonly` (PHP 8.1+) per garantire immutabilità a livello di linguaggio
  - Semplifica API: constructor injection è più pulito e type-safe
  - Elimina metodi non utilizzati: nessun codice nel framework usava setResponseType() dopo creazione oggetto
  - Migliora testabilità: stato dell'oggetto più prevedibile

  **Impatto**: Il metodo setResponseType() non è più disponibile. Utilizzare il costruttore per impostare il response type.

  **Azione richiesta**:
  - Sostituire chiamate a setResponseType() passando il ResponseType al costruttore
  - Se necessario modificare il response type, creare una nuova istanza di Response

* **Modifica Firma Metodo `customFilter()`**: Il metodo astratto `customFilter()` ora ritorna `bool` invece di `void`

  **Prima (10.x)**:
  ```php
  abstract protected function customFilter(): void;
  ```

  **Dopo (11.0.0)**:
  ```php
  abstract protected function customFilter(): bool;
  ```

  **Motivazione**: Il nuovo tipo di ritorno `bool` permette al metodo `customFilter()` di contribuire al risultato finale di validazione del form. Ritornando `true` se la validazione custom ha successo o `false` in caso di errori, si ottiene un'API più coerente e un flusso di validazione più chiaro.

  **Impatto**: Tutte le classi che estendono `BaseForm` devono essere aggiornate per ritornare un valore booleano dal metodo `customFilter()`.

  **Azione richiesta**:
  - Aggiungere `return true;` alla fine del metodo `customFilter()` se non ci sono errori di validazione custom
  - Ritornare `false` quando la validazione custom fallisce
  - Esempio:
    ```php
    // Prima (10.x):
    protected function customFilter(): void
    {
        if ($this->entity->startDate > $this->entity->endDate) {
            $this->formFilterError->startDateError = true;
        }
    }

    // Dopo (11.0.0):
    protected function customFilter(): bool
    {
        if ($this->entity->startDate > $this->entity->endDate) {
            $this->formFilterError->startDateError = true;
            return false;
        }
        return true;
    }
    ```

* **Trasformazione da Metodi Statici a Istanze**: Le classi `ErrorHandler` e `Debugger` non sono più utilizzabili con chiamate statiche. È necessario creare istanze di queste classi.

  **Prima (10.x)**:
  ```php
  ErrorHandler::disableErrorDisplay();
  ErrorHandler::handleNonThrowableError();
  Debugger::startExecutionTimeCalculation();
  ```

  **Dopo (11.0.0)**:
  ```php
  $errorHandler = new ErrorHandler();
  $errorHandler->disableErrorDisplay();
  $errorHandler->registerNonThrowableErrorHandler();
  $debugger = new Debugger();
  $debugger->startExecutionTimeCalculation();
  ```

  **Motivazione**: 
  - Eliminazione dello stato globale
  - Miglioramento della testabilità attraverso dependency injection
  - Conformità ai principi SOLID
  - Possibilità di iniettare logger custom conformi a PSR-3

  **Impatto**: Il file `Public/index.php` deve essere aggiornato per creare istanze delle classi invece di usare metodi statici. Tutte le chiamate statiche a `ErrorHandler` e `Debugger` devono essere convertite a chiamate di istanza.

  **Azione richiesta**:
  - Aggiornare il file `Public/index.php` per creare istanze di `ErrorHandler` e `Debugger`
  - Se si desidera utilizzare un logger custom (es. Monolog), iniettarlo nel costruttore di `ErrorHandler`
  - Verificare che non esistano altre chiamate statiche a queste classi nel codebase

* **Correzione Typo nel Metodo `Encryptor::createInitializationVector()`**: Il metodo `createInizializationVector()` è stato rinominato in `createInitializationVector()` per correggere l'errore di spelling.

  **Prima (10.x)**:
  ```php
  $iv = Encryptor::createInizializationVector();
  ```

  **Dopo (11.0.0)**:
  ```php
  $iv = Encryptor::createInitializationVector();
  ```

  **Motivazione**: Correzione di un typo nel nome del metodo per migliorare la coerenza del codebase e facilitare l'uso dell'API.

  **Impatto**: Questo è un potenziale breaking change se il metodo veniva chiamato direttamente nel codice utente. Il metodo è principalmente utilizzato internamente dal framework (in `DataMapper` per proprietà crittografate), ma potrebbe essere stato usato in codice custom per crittografia manuale.

  **Azione richiesta**:
  - Cercare tutte le occorrenze di `createInizializationVector` nel proprio codebase
  - Sostituire con `createInitializationVector` (con la "t" invece della "z")
  - Verificare il corretto funzionamento delle operazioni di crittografia

### ✨ Miglioramenti

* **Messaggi di Eccezione Descrittivi in BaseForm**: Tutte le eccezioni lanciate dalla classe `BaseForm` ora includono messaggi descrittivi che spiegano chiaramente il problema:
  - `FormException`: "Entity name returned by getEntityName() must be a subclass of BaseEntity"
  - `InvalidArgumentException`: "BaseEntity parameter must be an instance of {EntityClassName} or null"

  Questo facilita il debugging e rende più chiaro agli sviluppatori il motivo degli errori di configurazione.

### 🧪 Testing

* **Test Aggiornati per BaseForm**: Aggiornati tutti i test esistenti per riflettere la nuova firma del metodo `customFilter()`:
  - `BaseFormTest.php`: Aggiornato per testare il valore di ritorno booleano
  - Creato nuovo test `FormWithCustomFilterFalse.php` per verificare il comportamento quando `customFilter()` ritorna `false`
  - Tutti i form di test nell'applicazione di test aggiornati con la nuova firma

* **Copertura Completa Nuove Classi**: Le tre nuove classi helper (`EntityResolver`, `FilterManager`, `FormValidator`) sono completamente testate attraverso i test esistenti di `BaseForm`, garantendo che la rifattorizzazione non abbia introdotto regressioni.

* **Test Aggiornati per Response**: Rimossi tutti i test che utilizzavano setResponseType(), sostituiti con test per constructor injection:
  - ResponseTest.php: Ridotto da 13 a 6 test, focalizzati sul costruttore
  - Aggiunto testConstructorWithVariousResponseTypes() che testa tutti i ResponseType principali inclusi 206 e 416

* **Test Completi per Sistema di Logging PSR-3**: Aggiunti test completi per verificare la corretta implementazione dello standard PSR-3 e la gestione delle eccezioni loggabili:
  
  - **`LoggerTest.php`**: Test completi per la classe `SismaLogger`
    - Verifica implementazione di tutti i metodi PSR-3: `emergency()`, `alert()`, `critical()`, `error()`, `warning()`, `notice()`, `info()`, `debug()`
    - Test interpolazione placeholder secondo standard PSR-3 (`{key}`)
    - Verifica supporto context array con chiavi riservate (`code`, `file`, `line`, `trace`)
    - Test gestione trace per debug approfondito
    - Verifica creazione automatica directory e file di log
    - Test truncate automatico dei log secondo configurazione
  
  - **`ErrorHandlerTest.php`**: Test completi per la nuova classe `ErrorHandler` di istanza
    - Test gestione eccezioni che implementano `ShouldBeLoggedException`
    - Verifica che eccezioni loggabili vengano effettivamente scritte nel log
    - Test che eccezioni non loggabili (es. `NoLogException`) non vengano scritte nel log
    - Verifica dependency injection di `LoggerInterface` custom
    - Test registrazione handler per errori non throwable
    - Verifica gestione corretta di `BaseException` e `Throwable` generici
  
  - **`TestLoggableException.php`**: Fixture di test per eccezione che implementa `ShouldBeLoggedException`
  
  - **`TestNonLoggableException.php`**: Fixture di test per eccezione che non implementa l'interfaccia

* **Test Aggiornati per Debugger**: Aggiornati tutti i test per utilizzare la nuova classe di istanza invece dei metodi statici:
  - `DebuggerTest.php`: Modificato per creare istanze di `Debugger` con dependency injection di `LogReaderInterface`
  - Verifica isolamento dello stato tra multiple istanze di debugger

* **Test Completi per Pattern Facade Render e Router**: Aggiunti test completi per verificare il corretto funzionamento del pattern Facade e dei Service sottostanti:
  
  - **`RenderServiceTest.php`** (259 linee): Test completi per la classe `RenderService`
    - Test pattern Singleton: verifica che `getInstance()` ritorni sempre la stessa istanza
    - Test `setInstance()` e `resetInstance()` per dependency injection nei test
    - Test rendering view con diverse configurazioni (view standard, view strutturali)
    - Test `generateView()`, `generateData()`, `generateJson()` con vari parametri
    - Verifica generazione debug bar in development environment
    - Test device detection (mobile/desktop)
    - Test integrazione con `Localizator`, `Debugger`, `Config`
    - Test gestione path view modulari e strutturali
  
  - **`RouterServiceTest.php`** (195 linee): Test completi per la classe `RouterService`
    - Test pattern Singleton con `getInstance()`, `setInstance()`, `resetInstance()`
    - Test `redirect()` con vari scenari di URL
    - Test `concatenateMetaUrl()`, `setMetaUrl()`, `getMetaUrl()`
    - Test `setActualCleanUrl()`, `getControllerUrl()`, `getActionUrl()`, `getActualCleanUrl()`
    - Test `getRootUrl()`, `getActualUrl()` con diverse configurazioni di server
    - Test `resetMetaUrl()` per reset dello stato
    - Test `reloadWithParsedQueryString()` per parsing query string in URL
    - Verifica isolamento dello stato tra reset delle istanze
  
  - **`BaseControllerTest.php`**: Esteso con nuovi test per le proprietà `$render` e `$router`
    - Test che `$this->render` sia istanza di `RenderService`
    - Test che `$this->router` sia istanza di `RouterService`
    - Verifica inizializzazione corretta nel costruttore di `BaseController`
    - Test che le variabili di routing (`controllerUrl`, `actionUrl`, `metaUrl`, etc.) siano popolate correttamente

**Copertura totale**: +603 linee di test per garantire affidabilità del nuovo pattern architetturale.

### 📝 Documentazione

* **Classi Marcate @internal**: Le tre nuove classi helper sono marcate con l'annotazione `@internal` per indicare che fanno parte dell'implementazione interna di `BaseForm` e non dovrebbero essere utilizzate direttamente dagli sviluppatori.

### 🔄 Compatibilità

**Questa è una major release (11.0.0)** che introduce breaking changes. L'aggiornamento richiede modifiche al codice esistente:

- ⚠️ **Richiesta modifica**: Tutte le classi che estendono `BaseForm` devono aggiornare il metodo `customFilter()` per ritornare `bool`
- ⚠️ **Richiesta modifica**: Il file `Public/index.php` deve essere aggiornato per creare istanze di `ErrorHandler` e `Debugger` invece di usare metodi statici
- ✅ **Retrocompatibilità API BaseForm**: Tutti gli altri metodi pubblici e protetti di `BaseForm` mantengono la stessa interfaccia
- ✅ **Retrocompatibilità API Response**: Constructor injection mantiene compatibilità con chiamate esistenti a `new Response()`
- ✅ **Retrocompatibilità totale Render/Router**: Il pattern Facade garantisce che tutte le chiamate esistenti (statiche o di istanza) continuino a funzionare senza modifiche
- ✅ **Nessun impatto su DataMapper/ORM**: Le modifiche sono isolate ai sistemi di form, logging, rendering e routing
- 💡 **Nuova sintassi preferita**: Nei controller, preferire `$this->render->generateView()` e `$this->router->redirect()` invece della sintassi statica legacy

### 📋 Checklist di Migrazione da 10.x a 11.0.0

- [ ] **Form con customFilter()**
  - [ ] Aggiungere tipo di ritorno `: bool` alla firma del metodo `customFilter()`
  - [ ] Ritornare `true` quando la validazione custom ha successo
  - [ ] Ritornare `false` quando la validazione custom fallisce
  - [ ] Verificare che la logica di validazione custom sia corretta

- [ ] **Utilizzo di Response**
  - [ ] Cercare tutte le occorrenze di ->setResponseType(
  - [ ] Sostituire con constructor injection: new Response(ResponseType::...)
  - [ ] Se necessario modificare response type, creare nuova istanza invece di chiamare metodo

- [ ] **ErrorHandler e Debugger - Trasformazione a Istanze**
  - [ ] Aggiornare `Public/index.php` per creare istanze invece di chiamare metodi statici
  - [ ] Sostituire `ErrorHandler::disableErrorDisplay()` con `$errorHandler = new ErrorHandler(); $errorHandler->disableErrorDisplay();`
  - [ ] Sostituire `ErrorHandler::handleNonThrowableError()` con `$errorHandler->registerNonThrowableErrorHandler();`
  - [ ] Sostituire `Debugger::startExecutionTimeCalculation()` con `$debugger = new Debugger(); $debugger->startExecutionTimeCalculation();`
  - [ ] Iniettare `$debugger` nel costruttore di `Dispatcher`: `new Dispatcher(debugger: $debugger)`
  - [ ] Sostituire tutte le chiamate statiche a `ErrorHandler::handleBaseException()` con `$errorHandler->handleBaseException()`
  - [ ] Sostituire `ErrorHandler::handleThrowableError()` con `$errorHandler->handleThrowableError()`
  - [ ] (Opzionale) Se si desidera usare un logger custom PSR-3, iniettarlo nel costruttore di ErrorHandler

- [ ] **Testing**
  - [ ] Eseguire tutti i test unitari
  - [ ] Verificare che i form funzionino correttamente in tutti i flussi
  - [ ] Testare sia casi di validazione con successo che con fallimento
  - [ ] Verificare che tutti i response codes siano impostati correttamente
  - [ ] Verificare che il logging funzioni correttamente con il nuovo sistema PSR-3
  - [ ] Se si usa un logger custom, testare l'integrazione

---


## [10.1.7] - 2025-12-21 - Correzione Bug buildPropertiesConditions e Test Suite

Questa patch release corregge un bug critico introdotto nella versione 10.1.0 nel metodo `buildPropertiesConditions` di `DependentModel` e `SelfReferencedModel`, che impediva il corretto override del metodo di `BaseModel`. Inoltre corregge errori sistematici nella test suite che utilizzavano nomi di proprietà in formato snake_case invece di camelCase.

### 🐛 Bug Fixes

#### Correzione Typo Nome Metodo buildPropertiesConditions

Corretto un errore di battitura nel nome del metodo introdotto nella versione 10.1.0 che impediva l'override corretto del metodo di `BaseModel`:

*   **DependentModel.php** e **SelfReferencedModel.php**:
    - ❌ **Prima (10.1.0-10.1.6)**: `protected function buildPropertyConditions(...)` (singolare - typo)
    - ✅ **Dopo (10.1.7)**: `protected function buildPropertiesConditions(...)` (plurale - corretto)
    - Il metodo ora fa correttamente override del metodo definito in `BaseModel`

**Scenario del bug**:
1. Nella versione 10.1.0 è stata introdotta la feature "Estensione Query Dinamiche ORM a Tutte le Proprietà"
2. Il metodo in `BaseModel` si chiamava correttamente `buildPropertiesConditions` (plurale)
3. Il metodo in `DependentModel` e `SelfReferencedModel` era stato erroneamente chiamato `buildPropertyConditions` (singolare)
4. A causa del nome diverso, **non avveniva l'override** del metodo
5. Questo causava due problemi critici:
   - Il quarto parametro di `appendCondition()` non veniva passato correttamente per distinguere proprietà entity da builtin
   - I bind types venivano hardcodati a `DataType::typeEntity` invece di essere determinati dinamicamente

**Conseguenze del bug**:
- Per le proprietà `ReferencedEntity`, il quarto parametro (`$isForeignKey`) non veniva impostato a `true`
- Questo impediva l'aggiunta automatica del suffisso `_id` ai nomi delle colonne foreign key
- Per le proprietà builtin (string, int, bool, etc.), il bind type era erroneamente `typeEntity` invece del tipo corretto
- Query SQL potenzialmente malformate e errori di binding dei parametri

**Impatto della correzione**:
- Il metodo ora fa correttamente override, utilizzando l'implementazione specializzata per `DependentModel`/`SelfReferencedModel`
- Il quarto parametro di `appendCondition()` viene passato correttamente: `$propertyValue instanceof ReferencedEntity`
- I bind types vengono determinati dinamicamente tramite `DataType::fromReflection()` invece di essere hardcodati
- Le query SQL vengono costruite correttamente con i suffissi `_id` per le foreign key

*   **Aggiunto import mancante**:
    - `use SismaFramework\Orm\ExtendedClasses\ReferencedEntity;` in `DependentModel.php`
    - Necessario per il check `$propertyValue instanceof ReferencedEntity`

#### Correzione Test Suite: Convenzione Naming Proprietà

Corretti errori sistematici nella test suite che utilizzavano nomi di proprietà in formato snake_case (convenzione database) invece di camelCase (convenzione PHP):

*   **DependentModelTest.php** (12 occorrenze corrette):
    - ❌ **Prima**: `'referenced_entity_with_initialization'`, `'string_with_inizialization'`, `'nullable_string_with_inizialization'`
    - ✅ **Dopo**: `'referencedEntityWithInitialization'`, `'stringWithInizialization'`, `'nullableStringWithInizialization'`

*   **SelfReferencedModelTest.php** (6 occorrenze corrette):
    - ❌ **Prima**: `'parent_self_referenced_sample'`, `'base_sample'`
    - ✅ **Dopo**: `'parentSelfReferencedSample'`, `'baseSample'`

**Motivo del problema**:
- I metodi `getEntityCollectionByEntity()`, `countEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()` accettano array con chiavi = **nomi proprietà PHP** (camelCase)
- I test utilizzavano erroneamente nomi di colonne database (snake_case)
- Questo causava `ReflectionException` perché `new \ReflectionProperty($entityName, 'referenced_entity_with_initialization')` cercava una proprietà inesistente
- La proprietà corretta è `$referencedEntityWithInitialization` (camelCase)

**Esempio di correzione**:
```php
// ❌ PRIMA (errato - nome colonna database):
$posts = $postModel->getEntityCollectionByEntity(['author_id' => $user]);

// ✅ DOPO (corretto - nome proprietà PHP):
$posts = $postModel->getEntityCollectionByEntity(['author' => $user]);
```

**Convenzione del framework**:
- Magic methods: `getByAuthor($user)` → genera internamente `['author' => $user]` (camelCase)
- Metodi espliciti: devono ricevere `['author' => $user]` (camelCase), non `['author_id' => $user]`
- La conversione snake_case → camelCase avviene automaticamente solo nella costruzione delle query SQL

### 🧪 Testing

#### Nuovi Test per Prevenire Regressioni

Aggiunti 2 nuovi test in `DependentModelTest.php` che avrebbero catturato il bug della versione 10.1.0:

*   **`testBuildPropertiesConditionsPassesCorrectFourthParameterToAppendCondition()`**:
    - Verifica che il quarto parametro di `appendCondition()` sia `true` per proprietà `ReferencedEntity`
    - Verifica che il quarto parametro sia `false` per proprietà builtin (string, bool, int)
    - **Questo test avrebbe fallito** con il bug 10.1.0-10.1.6 perché il metodo non veniva sovrascritto

*   **`testBuildPropertiesConditionsGeneratesCorrectBindTypesForMixedProperties()`**:
    - Verifica che i bind types siano corretti per proprietà miste (entity + builtin)
    - Usa spy pattern per catturare i valori effettivi di `$bindTypes` passati a `DataMapper::getCount()`
    - Verifica: `DataType::typeEntity` per `ReferencedEntity`, `DataType::typeBoolean` per `bool`, `DataType::typeString` per `string`
    - **Questo test avrebbe fallito** con il bug 10.1.0-10.1.6 che hardcodava `DataType::typeEntity` per tutte le proprietà

**Copertura test totale**:
- 2 nuovi test aggiunti
- 18 test esistenti corretti (convenzione naming)
- Tutti i test ora passano correttamente

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: La correzione ripristina il comportamento previsto dalla versione 10.1.0
*   **API Pubblica Invariata**: Tutti i metodi pubblici mantengono la stessa firma
*   **Convenzione Esistente**: I progetti che utilizzavano correttamente nomi di proprietà in camelCase non sono affetti

### 📊 Impatto

*   **Correttezza**: Query SQL ora costruite correttamente con suffissi `_id` per foreign key
*   **Type Safety**: Bind types corretti per tutte le tipologie di proprietà
*   **Stabilità**: Eliminati errori di binding e query malformate
*   **Test Coverage**: Aggiunti test specifici per prevenire regressioni future
*   **Qualità**: Test suite conforme alle convenzioni del framework

### 🎓 Note per gli Sviluppatori

Quando si utilizzano i metodi `getEntityCollectionByEntity()`, `countEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()`, ricordare che le chiavi dell'array devono essere **nomi di proprietà PHP in camelCase**, non nomi di colonne database in snake_case:

```php
// ✅ CORRETTO:
$posts = $postModel->getEntityCollectionByEntity([
    'author' => $user,           // nome proprietà PHP
    'category' => $category,     // nome proprietà PHP
    'isPublished' => true        // nome proprietà PHP
]);

// ❌ ERRATO:
$posts = $postModel->getEntityCollectionByEntity([
    'author_id' => $user,        // nome colonna database - causerà ReflectionException
    'category_id' => $category,  // nome colonna database - causerà ReflectionException
    'is_published' => true       // nome colonna database - causerà ReflectionException
]);
```

La conversione da camelCase (proprietà PHP) a snake_case (colonne database) avviene automaticamente all'interno del framework tramite `NotationManager`.


## [10.1.6] - 2025-12-20 - Hotfix Costante LOG_DIRECTORY_PATH

Questa patch release corregge un bug critico introdotto nella versione 10.1.5 relativo alla definizione ricorsiva della costante `LOG_DIRECTORY_PATH` nel file di configurazione.

### 🐛 Bug Fixes

#### Correzione Definizione Ricorsiva LOG_DIRECTORY_PATH

Corretto un bug introdotto nella versione 10.1.5 che causava una definizione ricorsiva della costante `LOG_DIRECTORY_PATH`:

*   **Config/config.php**:
    - ❌ **Prima (10.1.5)**: `const LOG_DIRECTORY_PATH = SYSTEM_PATH . APPLICATION_PATH . LOGS . LOG_DIRECTORY_PATH;`
    - ✅ **Dopo (10.1.6)**: `const LOG_DIRECTORY_PATH = SYSTEM_PATH . APPLICATION_PATH . LOGS . DIRECTORY_SEPARATOR;`
    - La costante ora usa correttamente `DIRECTORY_SEPARATOR` invece di fare riferimento a se stessa

*   **Console/Services/Installation/InstallationManager.php**:
    - Aggiornato il pattern di sostituzione nel metodo `copyConfigFolder()` per riflettere la definizione corretta:
    ```php
    // Pattern di sostituzione corretto (linee 115-116):
    "const LOG_DIRECTORY_PATH = SYSTEM_PATH . APPLICATION_PATH . LOGS . DIRECTORY_SEPARATOR;",
    "const LOG_DIRECTORY_PATH = ROOT_PATH . LOGS . DIRECTORY_SEPARATOR;",
    ```

*   **Tests/Console/Services/Installation/InstallationManagerTest.php**:
    - Aggiornato il test `testInstallCopiesConfigFile()` per verificare la costante corretta:
    ```php
    $this->assertStringContainsString(
        "const LOG_DIRECTORY_PATH = ROOT_PATH . LOGS . DIRECTORY_SEPARATOR;", 
        $content
    );
    ```

**Scenario del bug**:
1. Nella versione 10.1.5, la costante `LOG_DIRECTORY_PATH` era definita usando se stessa: `... . LOG_DIRECTORY_PATH`
2. Questo causava una definizione ricorsiva non valida che avrebbe potuto generare errori a runtime
3. Il bug era presente sia nel file di configurazione del framework che nel processo di installazione

**Impatto della correzione**:
- Il percorso dei log viene ora costruito correttamente utilizzando `DIRECTORY_SEPARATOR`
- Sia il file `Config/config.php` del framework che il processo di installazione automatica utilizzano la definizione corretta
- I test verificano che la sostituzione durante l'installazione funzioni correttamente

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: La correzione risolve un bug senza modificare l'API pubblica
*   **Installazioni Esistenti**: Progetti installati con versione 10.1.5 devono aggiornare manualmente il file `Config/configFramework.php` sostituendo la riga errata

### 📊 Impatto

*   **Correttezza**: Eliminata definizione ricorsiva della costante `LOG_DIRECTORY_PATH`
*   **Stabilità**: Prevenuti potenziali errori a runtime causati dalla definizione errata
*   **Qualità**: Test aggiornati per garantire che il processo di installazione generi la costante corretta


## [10.1.5] - 2025-12-20 - Correzione Configurazione Framework Post-Installazione

Questa patch release corregge un problema nel processo di installazione automatica che non modificava correttamente alcune costanti del file di configurazione framework nella root del progetto.

### 🐛 Bug Fixes

#### Aggiornamento Automatico Costanti in configFramework.php

Corretto il processo di installazione per aggiornare automaticamente le costanti del file `configFramework.php` creato nella root del progetto durante l'installazione:

*   **InstallationManager.php (copyConfigFolder)**:
    - Il metodo `copyConfigFolder()` ora modifica correttamente le seguenti costanti quando crea il file di configurazione nella root del progetto:
    
    **1. APPLICATION**:
    - ❌ **Prima**: Rimaneva `'Sample'` (valore originale del framework)
    - ✅ **Dopo**: Viene impostato a `'Application'`
    
    **2. REFERENCE_CACHE_DIRECTORY**:
    - ❌ **Prima**: `SYSTEM_PATH . APPLICATION_PATH . CACHE . DIRECTORY_SEPARATOR`
    - ✅ **Dopo**: `ROOT_PATH . CACHE . DIRECTORY_SEPARATOR`
    
    **3. LOG_DIRECTORY_PATH**:
    - ❌ **Prima**: `SYSTEM_PATH . APPLICATION_PATH . LOGS . LOG_DIRECTORY_PATH`
    - ✅ **Dopo**: `ROOT_PATH . LOGS . LOG_DIRECTORY_PATH`
    
    **4. MODULE_FOLDERS**:
    - ❌ **Prima**: Array contenente `'SismaFramework'`
    - ✅ **Dopo**: Array vuoto `[]`

**Scenario del problema**:
1. Utente esegue: `php SismaFramework/Console/sisma install MyProject`
2. Il file `Config/configFramework.php` veniva creato nella root del progetto
3. La costante `PROJECT` veniva aggiornata correttamente, ma `APPLICATION`, `REFERENCE_CACHE_DIRECTORY`, `LOG_DIRECTORY_PATH` e `MODULE_FOLDERS` mantenevano i valori del framework originale
4. Questo causava percorsi errati per cache e log, e riferimenti all'applicazione 'Sample' invece di 'Application'

**Dopo la correzione**:
- Il file `configFramework.php` ha i valori corretti per un nuovo progetto
- I percorsi di cache e log puntano alla root del progetto invece che al framework
- L'applicazione è correttamente identificata come 'Application'
- L'array MODULE_FOLDERS è vuoto, pronto per essere popolato dall'utente

### 🧪 Testing

#### Aggiornamento Test InstallationManager

Aggiornati i test per verificare le nuove modifiche al processo di installazione:

*   **InstallationManagerTest.php**:
    - **testInstallCopiesConfigFile()**: Esteso per verificare che tutte le costanti vengano modificate correttamente:
      - Verifica `const APPLICATION = 'Application'`
      - Verifica `const REFERENCE_CACHE_DIRECTORY = ROOT_PATH . CACHE . DIRECTORY_SEPARATOR;`
      - Verifica `const LOG_DIRECTORY_PATH = ROOT_PATH . LOGS . LOG_DIRECTORY_PATH;`
      - Verifica `const MODULE_FOLDERS = [];`
    
    - **createFrameworkStructure()**: Aggiornato per creare un file `config.php` di test più completo con tutte le costanti necessarie:
      - Aggiunge costanti `APPLICATION = 'Sample'`
      - Aggiunge costanti `CACHE`, `LOGS`, `SYSTEM_PATH`, `APPLICATION_PATH`, `ROOT_PATH`
      - Aggiunge `REFERENCE_CACHE_DIRECTORY` e `LOG_DIRECTORY_PATH` con valori originali del framework
      - Aggiunge `MODULE_FOLDERS` con `'SismaFramework'` nel array
      - Questo permette ai test di verificare che la trasformazione avvenga correttamente

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: Tutte le modifiche riguardano solo il processo di installazione
*   **File Framework Invariato**: Il file `SismaFramework/Config/config.php` originale rimane inalterato
*   **Installazioni Esistenti**: Progetti già installati non sono influenzati, solo nuove installazioni beneficiano della correzione

### 📊 Impatto

*   **Correttezza**: I nuovi progetti hanno la configurazione corretta fin dall'inizio
*   **Manutenibilità**: Riduce la necessità di modifiche manuali post-installazione
*   **Qualità**: I test garantiscono che tutte le costanti vengano aggiornate correttamente


## [10.1.4] - 2025-12-14 - Correzioni Installazione e Aggiornamento Test Suite PHPUnit

Questa patch release corregge un bug nel processo di installazione automatica e aggiorna la test suite per conformità alle best practice di PHPUnit 11+ eliminando deprecation notices relative all'uso di mock al posto di stub.

### 🐛 Bug Fixes

#### Correzione Riferimento File Configurazione in Installazione

Corretto il processo di installazione automatica per rinominare correttamente il riferimento al file di configurazione in `Public/index.php`:

*   **InstallationManager.php**:
    - ❌ **Prima**: Il file `Public/index.php` copiato manteneva il riferimento hardcoded a `'Config' . DIRECTORY_SEPARATOR . 'config.php'`
    - ✅ **Dopo**: Aggiunto pattern di sostituzione per rinominare il riferimento a `'Config' . DIRECTORY_SEPARATOR . 'configFramework.php'`
    - Pattern aggiunto all'array di replacements (linea 117):
    ```php
    $patterns = [
        "dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config'",
        "dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Autoload'",
        "'Config' . DIRECTORY_SEPARATOR . 'config.php'",  // ← NUOVO
    ];
    $replacements = [
        "dirname(__DIR__) . DIRECTORY_SEPARATOR . 'SismaFramework' . DIRECTORY_SEPARATOR . 'Config'",
        "dirname(__DIR__) . DIRECTORY_SEPARATOR . 'SismaFramework' . DIRECTORY_SEPARATOR . 'Autoload'",
        "'Config' . DIRECTORY_SEPARATOR . 'configFramework.php'",  // ← NUOVO
    ];
    ```

**Scenario del bug**:
1. Utente esegue: `php Console/sisma install MyProject`
2. Il file `Public/index.php` veniva copiato e aggiornato per i path di Autoload e Config
3. Tuttavia, il riferimento al file di configurazione rimaneva `config.php` invece di `configFramework.php`
4. L'applicazione non riusciva a trovare il file di configurazione causando errori fatali

**Dopo la correzione**:
- Il file `Public/index.php` include correttamente `Config/configFramework.php`
- L'installazione automatica produce un progetto immediatamente funzionante

### 🧪 Testing

#### Aggiornamento Test Suite per PHPUnit 11+

Aggiornati tutti i file di test per utilizzare `createStub()` al posto di `createMock()` quando non vengono configurate aspettative (expectations), eliminando deprecation notices introdotte in PHPUnit 11:

*   **Motivazione del Cambiamento**:
    - PHPUnit 11+ depreca l'uso di `expects()` su oggetti creati con `createStub()`
    - PHPUnit 12 (futuro) non permetterà più questa configurazione
    - Best practice: `createStub()` per test stub (solo valori di ritorno), `createMock()` per mock object (verifica interazioni)

*   **File Aggiornati** (49 test totali):
    - **Console Tests** (3 file):
        * `InstallationCommandTest.php`: `$mockInstallationManager` → `$installationManagerStub`
        * `ScaffoldCommandTest.php`: `$mockScaffoldingManager` → `$scaffoldingManagerStub`
        * `ScaffoldingManagerTest.php`: `$configMock` → `$configStub` (2 occorrenze)
        * `InstallationManagerTest.php`: Rimossi `setAccessible(true)` deprecati (PHP 8.1+)
    
    - **Core Tests** (13 file):
        * `BaseFixtureTest.php`: `$configMock` → `$configStub`, `$dataMapperMock` → stub
        * `BaseFormTest.php`: `$configMock` → `$configStub`, `$dataMapperMock` → stub, `$requestMock` → stub
        * `FilterTypeTest.php`, `AutoloaderTest.php`, `ConfigTest.php`, `DebuggerTest.php`, `DispatcherTest.php`
        * `EncryptorTest.php`, `FilterTest.php`, `FixturesManagerTest.php`, `LoggerTest.php`
        * `ModuleManagerTest.php`, `NotationManagerTest.php`
    
    - **ORM Tests** (10 file):
        * `AdapterMysqlTest.php`, `BaseEntityTest.php`, `BaseModelTest.php`, `SismaCollectionTest.php`
        * `DependentModelTest.php`, `ReferencedEntityTest.php`, `SelfReferencedEntityTest.php`, `SelfReferencedModelTest.php`
        * `CacheTest.php`, `DataMapperTest.php`, `ErrorHandlerTest.php`, `ProcessedEntitiesCollectionTest.php`, `QueryTest.php`
        * `JoinEagerLoadingTest.php`, `ResultSetMysqlTest.php`
    
    - **Security Tests** (3 file):
        * `BasePermissionTest.php`, `BaseVoterTest.php`, `AuthenticationTest.php`

*   **Pattern di Aggiornamento Applicato**:
    ```php
    // ❌ Prima (PHPUnit 11 deprecation warning):
    $configMock = $this->createMock(Config::class);
    $configMock->expects($this->any())  // ← expects() su stub non necessario
            ->method('__get')
            ->willReturnMap([...]);
    
    // ✅ Dopo (conforme PHPUnit 11+):
    $configStub = $this->createStub(Config::class);
    $configStub->method('__get')  // ← solo configurazione valori di ritorno
            ->willReturnMap([...]);
    ```

*   **Deprecation PHP 8.1+**:
    - Rimossi tutti i `setAccessible(true)` in `InstallationManagerTest.php` (non più necessari per proprietà private da PHP 8.1)

### 🔧 Refactoring

#### Pulizia Codice InstallationManager

Refactorizzata formattazione del codice in `InstallationManager.php` per migliorare leggibilità:

*   Rimossi commenti ridondanti che duplicavano informazioni evidenti dal codice
*   Normalizzata formattazione spaziatura e indentazione
*   Rimossi spazi vuoti superflui tra metodi
*   Codice più conciso mantenendo identica funzionalità

**Impatto**: Nessun cambiamento funzionale, solo miglioramento della manutenibilità.

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: Tutte le modifiche sono retrocompatibili
*   **Test Suite**: Tutti i test continuano a passare con identica copertura
*   **Installazione**: Il processo di installazione ora funziona correttamente end-to-end

### 📊 Metriche

*   **Test Aggiornati**: 49 file di test modificati
*   **Deprecation Warnings**: Eliminati tutti i warning PHPUnit 11+
*   **Conformità**: Test suite conforme alle best practice PHPUnit 11/12
*   **Compatibilità PHP**: Rimossi pattern deprecati da PHP 8.1+


## [10.1.3] - 2025-12-10 - Correzione Parsing Argomenti CLI

Questa patch release corregge un bug critico nel sistema di parsing degli argomenti posizionali dei comandi CLI che impediva il corretto funzionamento del comando `install`.

### 🐛 Bug Fixes

#### Parsing Dinamico Argomenti Posizionali CLI

Corretto bug nel `CommandDispatcher` che utilizzava nomi hardcodati per gli argomenti posizionali, causando incompatibilità tra comandi diversi:

*   **CommandDispatcher.php**:
    - ❌ **Prima**: Gli argomenti posizionali erano assegnati con nomi fissi (`entity`, `module`)
    - ✅ **Dopo**: Utilizzo di indici numerici (`0`, `1`, `2`, ...) per massima flessibilità
    - Ogni comando può ora definire autonomamente i propri nomi di argomenti
    - Eliminata dipendenza dal tipo di comando nel dispatcher

*   **InstallationCommand.php**:
    - Aggiornato per leggere `getArgument('0')` invece di `getArgument('projectName')`
    - Il comando ora riceve correttamente il nome del progetto dal primo argomento posizionale

*   **ScaffoldCommand.php**:
    - Aggiornato per leggere `getArgument('0')` e `getArgument('1')` invece di `entity` e `module`
    - Mantiene piena compatibilità con la sintassi esistente

**Scenario del bug**:
1. Utente esegue: `php Console/sisma install MyProject`
2. `CommandDispatcher` assegnava l'argomento come `['entity' => 'MyProject']`
3. `InstallationCommand` cercava `getArgument('projectName')` → `null`
4. Il comando falliva con errore "Project name is required"

**Dopo la correzione**:
1. `CommandDispatcher` assegna: `['0' => 'MyProject']`
2. `InstallationCommand` legge `getArgument('0')` → `'MyProject'`
3. Il comando funziona correttamente

### 🧪 Testing

*   **InstallationCommandTest.php**: Aggiornati tutti i test per utilizzare indici numerici negli argomenti
    - `testSuccessfulInstallation()`: `['0' => 'MyProject']` invece di `['projectName' => 'MyProject']`
    - `testInstallationWithDatabaseOptions()`: Stessa modifica
    - `testInstallationFailure()`: Stessa modifica

*   **ScaffoldCommandTest.php**: Aggiornati tutti i test per utilizzare indici numerici
    - `testExecuteWithMissingModule()`: `['0' => 'User']` invece di `['entity' => 'User']`
    - `testSuccessfulExecution()`: `['0' => 'MockEntity', '1' => 'TestModule']`

*   ✅ **Tutti i 13 test passano correttamente**

### ✅ Backward Compatibility

*   **Nessun Breaking Change per gli utenti**: La sintassi CLI rimane identica
    - `php Console/sisma install MyProject` continua a funzionare
    - `php Console/sisma scaffold User Blog` continua a funzionare
*   **Refactoring interno**: Il cambio riguarda solo l'implementazione interna del dispatcher

### 📊 Impatto

*   **Correttezza**: Il comando `install` ora funziona come previsto
*   **Flessibilità**: Il sistema di comandi può ora supportare comandi con argomenti posizionali arbitrari
*   **Estensibilità**: Nuovi comandi possono definire i propri schemi di argomenti senza vincoli


## [10.1.2] - 2025-12-10 - Normalizzazione Gestione Slash nei Path

Questa patch release migliora la robustezza della gestione dei path nel router attraverso la normalizzazione automatica degli slash, eliminando potenziali bug da doppi slash o slash mancanti.

### 🔧 Refactoring

#### Correzioni PHPStan per Qualità del Codice

Risolti warning di analisi statica segnalati da PHPStan per migliorare la qualità e la correttezza del codice:

*   **Console/Exceptions/** (3 file): Rimosso `return` non necessario dai costruttori delle eccezioni
    - `ApplicationPathException.php:41`, `EntityPathException.php:47`, `ModulePathException.php:41`
    - I costruttori non devono avere statement `return`
    - Prima: `return parent::__construct($message, $code, $previous);`
    - Dopo: `parent::__construct($message, $code, $previous);`

*   **ScaffoldingManager.php:168**: Rimosso parametro inutilizzato da chiamata a metodo
    - Prima: `$this->checkDependencies($this->entityReflection)`
    - Dopo: `$this->checkDependencies()`

*   **QueryExecutor.php**: Rimosso metodo morto `findWithJoins()` (codice non utilizzato da refactoring precedente)

*   **SampleController.php:18**: Corretto namespace import per classe `Authentication`
    - Prima: `use SismaFramework\Security\Authentication;`
    - Dopo: `use SismaFramework\Security\HttpClasses\Authentication;`
    - Rimosso import inutilizzato `SampleReferencedEntity`

#### Normalizzazione Automatica Slash in Router

Migliorata la gestione dei path nel Router per rendere più robusta e consistente la concatenazione degli URL:

*   **Router.php**:
    - **`concatenateMetaUrl()`**: Il metodo ora gestisce automaticamente l'aggiunta del `/` iniziale e rimuove eventuali trailing slash tramite `rtrim()`
      - ❌ **Prima**: La responsabilità di aggiungere `/` era del chiamante (`concatenateMetaUrl('/path')`)
      - ✅ **Dopo**: Il metodo normalizza automaticamente il path (`concatenateMetaUrl('path')` → `/path`)
    - **`redirect()`**: Aggiunto `rtrim($relativeUrl, '/')` per normalizzare l'URL di destinazione prima del redirect
    - **Vantaggi**:
      - Idempotenza: `rtrim()` rende l'operazione sempre sicura
      - Prevenzione doppi slash: eliminati potenziali path malformati come `/meta//url`
      - API più intuitiva: non serve più passare `/` manualmente

*   **RouteResolver.php**:
    - **`slicePathElement()`**: Aggiornata la chiamata a `concatenateMetaUrl()` per passare il path senza `/` iniziale
      - Prima: `Router::concatenateMetaUrl('/' . $this->pathController)`
      - Dopo: `Router::concatenateMetaUrl($this->pathController)`
    - Il comportamento funzionale rimane identico grazie alla normalizzazione automatica

### 🧪 Testing

*   **RouterTest.php**: Aggiornati i test per riflettere la nuova interfaccia del metodo `concatenateMetaUrl()`
    - `testGetActualUrl()`: Ora utilizza chiamate separate (`concatenateMetaUrl('meta')` + `concatenateMetaUrl('url')`) invece di una singola chiamata con path completo
    - `testSetMetaUrlOverwritesPreviousValue()`: Stessa modifica per testare la sovrascrittura
    - I test verificano che il comportamento esterno rimanga identico nonostante il refactoring interno

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: Il comportamento funzionale dell'API pubblica rimane completamente invariato
*   **Compatibilità Chiamate Esistenti**: Grazie a `rtrim()`, sia `concatenateMetaUrl('/path')` che `concatenateMetaUrl('path')` producono lo stesso risultato
*   **Fix Implicito**: Risolve edge case con slash duplicati o mancanti che potrebbero causare URL malformati

### 📊 Impatto

*   **Robustezza**: Gestione slash più affidabile e meno soggetta a errori
*   **Manutenibilità**: Logica di normalizzazione centralizzata in un unico punto
*   **Pulizia API**: Interfaccia più semplice e intuitiva per i chiamanti


## [10.1.1] - 2025-12-06 - Supporto HTTP Range Requests e Miglioramenti API Response

Questa patch release corregge un bug critico di conformità agli standard HTTP che impediva la riproduzione di video in Safari. Implementato il supporto completo per HTTP Range Requests (RFC 7233) con gestione di 206 Partial Content e 416 Range Not Satisfiable. Migliorata l'API della classe Response con constructor injection.

### 🐛 Bug Fixes

#### Supporto HTTP Range Requests per Streaming Media

Corretto bug critico nel serving di file statici che causava la mancata riproduzione di video in Safari:

*   **ResourceMaker.php**:
    - ❌ **Prima**: Il server ignorava l'header `Range` e restituiva sempre 200 OK con l'intero file
    - ✅ **Dopo**: Gestione completa delle range requests secondo RFC 7233
    - `viewResource()` e `downloadResource()`: Rilevamento header `Range` e delega a `servePartialContent()`
    - `servePartialContent()`: Gestisce risposta 206 Partial Content
    - `parseRangeHeader()`: Validazione formato con regex e controlli
    - `getResourceDataRange()`: Lettura efficiente chunk-based (8KB)

*   **RangeNotSatisfiableException.php** (nuova classe):
    - Eccezione dedicata per gestire range invalidi
    - Risposta 416 Range Not Satisfiable conforme a RFC 7233
    - Header `Content-Range: bytes */filesize` settato automaticamente
    - Validazione: formato header, start ≤ end, range entro limiti file

**Scenario del bug**:
1. Safari richiede un video con header `Range: bytes=0-1023`
2. Il server ignorava l'header e restituiva 200 OK con l'intero file
3. Safari rifiutava di riprodurre il video
4. Impossibilità di fare seek/skip nei file multimediali

**Casi d'uso risolti**:
- Video/audio streaming con seek (Safari, Chrome, Firefox, Edge)
- Download resumable con download manager
- Caricamento progressivo PDF di grandi dimensioni

### 🎨 Refactoring

#### Response Constructor Injection

Migliorata l'API della classe `Response`:

*   **Response.php**:
    - Aggiunto parametro opzionale `?ResponseType $responseType = null`
    - Pattern conciso: `new Response(ResponseType::httpPartialContent)`
    - Backward compatible al 100%

*   **Applicato in**:
    - `ResourceMaker::servePartialContent()`: -2 linee
    - `Render::getResponse()`: Metodo rimosso (-7 linee)
    - `Render`: Return diretto in `generateView()`, `generateData()`, `generateJson()`

### 🧪 Testing

*   **ResourceMakerTest.php**: 6 nuovi test
*   **ResponseTest.php**: 3 nuovi test
*   **large-sample.css**: File test 384 bytes

### 🔧 Dettagli Tecnici

*   **Standard**: RFC 7233, RFC 7231
*   **Response Codes**: 206, 416
*   **Headers**: `Range`, `Content-Range`, `Accept-Ranges`, `Content-Length`

## [10.1.0] - 2025-12-02 - Strumenti CLI per Scaffolding, Installazione e Rifatorizzazione Dispatcher

Benvenuti alla release 10.1.0, una delle più ricche di novità nella storia del framework! Utility CLI rivoluzionano il flusso di sviluppo quotidiano, con scaffolding automatico e installazione guidata che accelerano drasticamente la creazione di nuovi progetti. Ottimizzato profondamente il Dispatcher attraverso una rifatorizzazione completa seguendo i principi SOLID, separando le responsabilità in sette classi specializzate che rendono il codice più manutenibile e testabile.

Nascono nuove funzionalità per l'ORM: le funzioni di aggregazione SQL (AVG, MAX, MIN, SUM) permettono ora query analitiche avanzate con supporto per DISTINCT, alias, subquery e aggregazioni multiple, mentre l'estensione del sistema di query dinamiche con metaprogrammazione a tutte le proprietà (non più solo entità referenziate) riduce drasticamente la necessità di scrivere metodi repository ripetitivi generando automaticamente query type-safe, e il supporto completo per JOIN SQL con eager loading gerarchico multi-entità risolve definitivamente il problema N+1 delle query supportando relazioni nested a più livelli con dot notation e sintassi array.

Comandi CLI di scaffolding generano automaticamente l'intero stack CRUD (Controller, Model, Form, Views) a partire da un'Entity esistente, mentre il sistema di installazione configura progetti completi in pochi secondi. Oltre 400 linee di nuovi test garantiscono una copertura completa di tutte le nuove funzionalità, assicurando robustezza e affidabilità.

Molto è stato fatto anche sul fronte architetturale: la rifatorizzazione del Dispatcher riduce la complessità ciclomatica da oltre 400 linee a meno di 200, creando sette nuovi file di helper classes che gestiscono routing, factory dei controller, parsing degli argomenti e gestione delle risorse statiche. Pattern consolidati come Command/Manager vengono applicati sistematicamente ai comandi CLI, con dependency injection e gestione centralizzata delle eccezioni.

Livello enterprise raggiunto con le funzioni di aggregazione ORM: AVG, MAX, MIN e SUM supportano ora DISTINCT, alias personalizzati, subquery e aggregazioni multiple sulla stessa query, portando l'ORM a competere con i framework più evoluti. Estesa significativamente anche la documentazione, con due nuove guide complete per scaffolding e installazione automatica.

Architettura completamente rinnovata: il Dispatcher è stato suddiviso in sette classi specializzate (RouteResolver, ControllerFactory, ActionArgumentsParser, ResourceHandler, RouteInfo, FixturesManager, ResourceMaker) che seguono i principi SOLID e facilitano manutenibilità ed estensibilità future.

Notevole il numero di miglioramenti introdotti in questa release, che rappresenta un punto di svolta nella maturità del framework. Dedichiamo questa versione a tutti gli sviluppatori che quotidianamente utilizzano SismaFramework per creare applicazioni robuste e scalabili.

Nuove possibilità si aprono con questi strumenti professionali: template personalizzabili per lo scaffolding, configurazione database da CLI, protezione contro sovrascritture accidentali e auto-detection intelligente del tipo di Model più appropriato.

Ottima base per futuri sviluppi: questa release pone le fondamenta per ulteriori miglioramenti al sistema di scaffolding e all'ORM, con possibilità di estensione illimitate che verranno esplorate nelle prossime versioni.

Finalmente, dopo mesi di lavoro intenso, possiamo dire che il framework ha raggiunto un livello di maturità che lo rende adatto anche a progetti complessi e mission-critical.

Ricordiamo che questa release è completamente retrocompatibile e l'aggiornamento è fortemente consigliato a tutti gli utenti della versione 10.0.x per beneficiare di questi importanti miglioramenti.

Articolata in tre aree principali (CLI Tools, Architettura, ORM), questa release rappresenta un passo significativo nell'evoluzione del framework, portando strumenti professionali di livello enterprise alla portata di tutti gli sviluppatori PHP.

### ✨ Nuove Funzionalità

* **Sistema di Scaffolding Automatico**: Introdotto il comando CLI `scaffold` che genera automaticamente Controller, Model, Form e Views a partire da un'Entity esistente.
  - **Generazione CRUD Completa**: Il comando crea controller con implementazione base del pattern CRUD (metodi `index`, `create`, `update`, `delete`)
  - **Auto-Detection del Tipo Model**: Il sistema analizza automaticamente l'Entity e determina il tipo di Model più appropriato (`BaseModel`, `DependentModel`, o `SelfReferencedModel`)
  - **Form con Filtri Pre-configurati**: Genera Form con filtri standard per tutte le proprietà dell'Entity
  - **Template Personalizzabili**: Supporto per template custom tramite l'opzione `--template=PATH`
  - **Gestione Collisioni**: Protezione contro la sovrascrittura accidentale di file esistenti con l'opzione `--force`

  **Esempio di utilizzo**:
  ```bash
  php SismaFramework/Console/sisma scaffold Product Catalog
  php SismaFramework/Console/sisma scaffold User Blog --type=DependentModel --force
  ```

* **Sistema di Installazione Automatica Progetti**: Introdotto il comando CLI `install` per configurare rapidamente nuovi progetti.
  - **Setup Struttura Automatico**: Crea automaticamente le cartelle essenziali (`Config/`, `Public/`, `Cache/`, `Logs/`, `filesystemMedia/`)
  - **Configurazione Framework**: Copia e configura `configFramework.php` con il nome del progetto
  - **Setup Database da CLI**: Permette di configurare i parametri database direttamente da riga di comando tramite opzioni dedicate
  - **Path Autoloader Aggiornati**: Aggiorna automaticamente i percorsi in `Public/index.php` per puntare alla sottocartella `SismaFramework/`
  - **Permessi Corretti**: Imposta automaticamente i permessi corretti (777) per le cartelle Cache, Logs e filesystemMedia

  **Esempio di utilizzo**:
  ```bash
  php SismaFramework/Console/sisma install MyProject
  php SismaFramework/Console/sisma install BlogPersonale --db-host=localhost --db-name=blog_db --db-user=root --db-pass=secret
  ```

* **Estensione Query Dinamiche ORM a Tutte le Proprietà**: Esteso il sistema esistente di metaprogrammazione per query dinamiche, precedentemente limitato alle sole entità referenziate, ora funzionante con **tutte le proprietà** delle entità.
  - **Ambito Ampliato**: Precedentemente solo `getByReferencedEntity()`, ora supporta qualsiasi proprietà: `getByName()`, `countByStatus()`, `deleteByEmail()`
  - **Tipi Supportati**: Tipi builtin (`int`, `string`, `float`, `bool`), oggetti custom (`SismaDate`, `SismaDateTime`, `SismaTime`), enum PHP 8.1+, proprietà nullable
  - **Type Safety con Reflection**: Validazione automatica del tipo di ogni argomento con `ReflectionType::allowsNull()` per gestione corretta dei valori null
  - **Pattern Multiple Properties**: Supporto per condizioni AND su più proprietà: `getByNameAndCategory()`, `countByStatusAndType()`
  - **Backward Compatibility**: I metodi legacy come `getEntityCollectionByEntity()` rimangono funzionanti ma vengono marcati `@deprecated` (rimozione prevista in v11.0.0)
  - **Refactoring Interno**: Unificata la logica con `buildPropertyConditions()` che supporta sia entità che proprietà builtin

  **Esempi di utilizzo**:
  ```php
  // PRIMA (solo entità referenziate):
  $model->getEntityCollectionByEntity(['referenced_entity' => $entity]);

  // ADESSO (qualsiasi proprietà):
  $users = $userModel->getByStatus(UserStatus::ACTIVE);
  $count = $productModel->countByPrice(99.99);
  $model->deleteByEmail('test@example.com');

  // Proprietà multiple con AND logico:
  $products = $productModel->getByNameAndCategory('iPhone', $electronics);

  // Con searchKey e paginazione:
  $articles = $articleModel->getByAuthor($author, 'keyword', ['date' => 'DESC'], 0, 20);

  // Query gerarchiche (SelfReferencedModel):
  $subCategories = $categoryModel->getByParentAndActive($parent, true);

  // Valori null su proprietà nullable:
  $orphans = $entityModel->getByNullableParent(null); // WHERE nullable_parent IS NULL
  ```

### 🏗️ Architettura

* **Rifatorizzazione Completa del Dispatcher**: Il `Dispatcher` è stato completamente rifatorizzato seguendo i principi SOLID, con separazione delle responsabilità in classi dedicate:
  - **`RouteResolver`**: Gestisce il parsing e la risoluzione delle route dall'URL, determinando modulo, controller e action
  - **`ControllerFactory`**: Responsabile della creazione e istanziazione dei controller con dependency injection automatica
  - **`ActionArgumentsParser`**: Analizza e prepara gli argomenti per i metodi action, gestendo type-hinting e auto-wiring delle entità
  - **`ResourceHandler`**: Gestisce il serving dei file statici (CSS, JS, immagini) separando questa logica dal flusso principale
  - **`RouteInfo`**: Value object immutabile che contiene tutte le informazioni sulla route corrente
  - **`FixturesManager`**: Estratta la logica di gestione delle fixtures in una classe dedicata
  - **`ResourceMaker`**: Gestisce la creazione e lo streaming ottimizzato delle risorse statiche

  **Vantaggi della rifatorizzazione**:
  - Codice più testabile con responsabilità chiaramente separate
  - Migliore manutenibilità e leggibilità
  - Facilita l'estensione futura con nuove funzionalità di routing
  - Riduce la complessità ciclomatica del Dispatcher principale da oltre 400 linee a meno di 200

* **Pattern Command/Manager**: Entrambi i comandi CLI seguono il pattern consolidato di separazione tra Command (interfaccia CLI) e Manager (logica di business):
  - `ScaffoldCommand` + `ScaffoldingManager`
  - `InstallationCommand` + `InstallationManager`
* **Dependency Injection**: I Command accettano i Manager via costruttore, facilitando il testing con mock
* **Gestione Eccezioni Centralizzata**: Le eccezioni vengono propagate e gestite centralmente dal dispatcher CLI nel file `sisma`
* **Deprecazione Metodi Legacy ORM**: Metodi per query con entità marcati `@deprecated dalla versione 11.0.0` in favore del sistema di query dinamiche:
  - `DependentModel`: `countEntityCollectionByEntity()`, `getEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()`
  - `SelfReferencedModel`: `countEntityCollectionByParentAndEntity()`, `getEntityCollectionByParentAndEntity()`, `deleteEntityCollectionByParentAndEntity()`
  - **Backward Compatibility Garantita**: I metodi rimangono pienamente funzionanti fino alla rimozione prevista nella v11.0.0

### 🧪 Testing

* **Copertura Test Completa**: Aggiunti test completi per tutti i nuovi componenti:
  - **ScaffoldCommandTest**: 4 test con mock del ScaffoldingManager
  - **ScaffoldingManagerTest**: 10 test che verificano generazione per BaseEntity, SelfReferencedEntity, DependentEntity, custom types, custom templates, e gestione errori
  - **InstallationCommandTest**: 8 test con mock dell'InstallationManager, inclusi test per opzioni database e gestione eccezioni
  - **InstallationManagerTest**: 8 test con filesystem temporaneo per verificare creazione struttura, copia file, aggiornamento config, e gestione flag `--force`
  - **BaseModelTest**: +5 test per query dinamiche (searchKey, paginazione, null su nullable, eccezione su non-nullable)
  - **DependentModelTest**: +3 test per query dinamiche con entità e searchKey/paginazione
  - **SelfReferencedModelTest**: +5 test per query gerarchiche dinamiche con searchKey, null e eccezioni
* **Output Buffer Corretto**: Tutti i test catturano correttamente l'output dei comandi senza "sporcare" la console di PHPUnit
* **Entità di Test Estese**: Aggiunte proprietà nullable (`NotDependentEntity::$nullableString`, `SelfReferencedSample::$nullableText`) per testare correttamente la gestione dei valori null

### 📝 Documentazione

* **Nuova Documentazione Scaffolding** (`docs/scaffolding.md`):
  - Spiegazione dettagliata del funzionamento del meccanismo
  - Descrizione completa di tutti gli argomenti e opzioni
  - Esempi pratici per ogni caso d'uso
  - Prerequisiti e struttura cartelle richiesta

* **Documentazione Installazione Aggiornata** (`docs/installation.md`):
  - Suddivisa in due metodi: **Automatico (CLI)** e **Manuale**
  - Il metodo CLI è ora consigliato come approccio principale
  - Esempi completi con tutte le opzioni disponibili
  - Guida passo-passo per entrambi i metodi
  - Istruzioni chiare sui "Prossimi Passi" post-installazione

### 🚀 ORM

* **Funzioni di Aggregazione per Colonne**: Aggiunto supporto completo per le funzioni di aggregazione SQL nelle query dell'ORM:
  - **Nuovi Metodi nella Classe `Query`**: Introdotti i metodi `setAVG()`, `setMax()`, `setMin()`, e `setSum()` per applicare funzioni di aggregazione alle colonne
  - **Supporto per DISTINCT**: Tutti i metodi di aggregazione supportano il parametro `$distinct` per applicare l'aggregazione solo su valori distinti
  - **Modalità Append**: Il parametro `$append` permette di aggiungere funzioni di aggregazione a colonne già selezionate, consentendo query con multiple aggregazioni
  - **Alias per Colonne**: Supporto per alias personalizzati tramite il parametro `$columnAlias`
  - **Subquery**: Ogni funzione di aggregazione può accettare sia una stringa (nome colonna) che un'istanza `Query` (subquery)
  - **Nuove Funzioni Aggregate**: Estesa l'enumerazione `AggregationFunction` con i casi `max` e `min` (in aggiunta a `avg`, `count`, `sum`)
  - **Metodo Adapter**: Aggiunto il metodo `opAggregationFunction()` in `BaseAdapter` per gestire la generazione SQL delle funzioni aggregate

  **Esempio di utilizzo**:
  ```php
  // Media dei prezzi
  $query->setAVG('price', 'average_price');

  // Somma con DISTINCT
  $query->setSum('amount', 'total', distinct: true);

  // Multiple aggregazioni
  $query->setMin('price', 'min_price')
        ->setMax('price', 'max_price', append: true)
        ->setAVG('price', 'avg_price', append: true);
  ```

* **Supporto JOIN SQL con Eager Loading Gerarchico Multi-Entità**: Implementato supporto completo per operazioni JOIN SQL con caricamento eager e idratazione gerarchica automatica, risolvendo il problema N+1 delle query.
  - **Nuovo Enum `JoinType`**: Introdotta enumerazione per gestire in modo type-safe i diversi tipi di JOIN (INNER, LEFT, RIGHT, CROSS)
  - **Estensione Query Builder**: Aggiunta proprietà `$joins` e metodi `appendJoin()`, `appendJoinOnForeignKey()`, `hasJoins()`, `getJoins()`, `getColumns()` nella classe `Query`
  - **Metodi Eager Loading in BaseModel**:
    * `getEntityCollectionWithRelations()`: Carica collection con relazioni via JOIN e batch loading
    * `getEntityByIdWithRelations()`: Carica singola entità con le sue relazioni
    * `flattenRelations()`: Normalizza sintassi dot notation e array nested per relazioni multi-livello
    * `appendNestedRelationJoin()`: Costruisce ricorsivamente JOIN per relazioni nested
  - **Supporto Relazioni Nested Multi-Livello**: Permette eager loading di relazioni a più livelli con due sintassi:
    * Dot notation: `['author.country.continent']`
    * Array nested: `['author' => ['country' => ['continent']]]`
    * Sintassi mista supportata
  - **Idratazione Gerarchica Automatica in BaseResultSet**:
    * Aggiunta proprietà `$joinMetadata` per tracciare metadati delle tabelle joined
    * `convertToHierarchicalEntity()`: Separa dati entità principali da nested entities
    * `hydrateNestedEntities()`: Idratazione ricorsiva di relazioni multi-livello
    * `getEntityClassForAlias()`: Risoluzione entity class da alias JOIN
  - **Supporto ReferencedEntity Collections**: Eager loading di relazioni one-to-many inverse tramite batch loading ottimizzato (singola query IN per tutte le entities)
  - **Supporto SelfReferencedEntity**: Gestione nativa di relazioni ricorsive (tree structures) tramite self-join
  - **Integrazione con Cache**: Piena compatibilità con Identity Map pattern esistente per evitare duplicazione di entità in memoria
  - **Estensione BaseAdapter**:
    * `buildJoinedColumns()`: Genera automaticamente colonne con alias (separatore `__`)
    * `buildJoinMetadata()`: Costruisce metadati JOIN includendo `relatedEntityClass`
    * Modifica di `buildJoinOnForeignKey()` per includere `relatedEntityClass` nei metadati
  - **Zero Breaking Changes**: Implementazione completamente trasparente che rileva automaticamente presenza di JOIN nei metadati

  **Esempi di utilizzo**:
  ```php
  // Many-to-one: eager loading con JOIN
  $articles = $articleModel->getEntityCollectionWithRelations(['author', 'category']);
  foreach ($articles as $article) {
      echo $article->author->name; // Già caricato, nessuna query N+1
  }

  // One-to-many: eager loading con batch loading
  $authors = $authorModel->getEntityCollectionWithRelations(['articleCollection']);

  // Relazioni nested multi-livello (dot notation)
  $articles = $articleModel->getEntityCollectionWithRelations(['author.country.continent']);

  // Relazioni nested (sintassi array)
  $articles = $articleModel->getEntityCollectionWithRelations([
      'author' => ['country', 'publisher' => ['city']]
  ]);

  // SelfReferencedEntity (tree structures)
  $categories = $categoryModel->getEntityCollectionWithRelations([
      'parentCategory',     // Padre
      'sonCollection'       // Figli
  ]);

  // Con parametri aggiuntivi
  $products = $productModel->getEntityCollectionWithRelations(
      relations: ['category', 'brand'],
      searchKey: 'laptop',
      order: ['price' => 'ASC'],
      limit: 20,
      joinType: JoinType::inner
  );
  ```

### 🧪 Testing

* **Copertura Test Completa per Funzioni di Aggregazione**: Aggiunti test completi per le nuove funzionalità:
  - **AggregationFunctionTest**: 159 linee di test che verificano tutti i casi dell'enumerazione e la corretta generazione SQL per MySQL
  - **QueryTest**: 149 linee di test per i nuovi metodi `setAVG()`, `setMax()`, `setMin()`, `setSum()` con varie combinazioni di parametri (distinct, append, alias, subquery)
  - **AdapterMysqlTest**: 57 linee di test per verificare il metodo `opAggregationFunction()` con tutte le funzioni aggregate disponibili
* **Copertura Test per JOIN ed Eager Loading**: Aggiunti test completi per verificare supporto JOIN e relazioni nested:
  - **JoinEagerLoadingTest**: 19 test totali che coprono tutti gli aspetti delle funzionalità JOIN
  - Test normalizzazione sintassi relazioni: `testFlattenRelationsDotNotation()`, `testFlattenRelationsNestedArray()`, `testFlattenRelationsMixedSyntax()`
  - Test query custom con JOIN: `testCustomQueryWithJoinAndConditionOnJoinedTable()`, `testCustomQueryWithMultipleJoins()`, `testCustomQueryWithManualJoinAndCustomCondition()`
  - Test tipi di JOIN: `testCustomQuerySupportsCrossJoin()`, `testJoinTypeEnumHasAllCases()`
  - Test metodi helper: `testQueryAppendColumnForJoinedTables()`, `testBaseAdapterHasBuildJoinedColumnsMethod()`
  - Test qualificazione colonne: `testAllColumnsReturnsQualifiedNameWithTable()`, `testAllColumnsReturnsAsteriskWithoutTable()`
  - Test presenza metodi in classi base: `testBaseModelHasNestedRelationMethods()`, `testBaseResultSetHasNestedHydrationMethods()`

### 🔧 Miglioramenti Interni

* **BaseAdapter: Qualificazione Automatica delle Colonne con Nome Tabella**: Modificato `allColumns()` per accettare un parametro opzionale `$table` e restituire `table.*` quando fornito, invece di `*`. Questo centralizza la logica di qualificazione delle colonne nell'adapter (dove appartiene concettualmente, essendo formattazione SQL) invece che nella Query. Previene conflitti di nomi colonna sia con JOIN che senza, rendendo le query più robuste. La modifica è backward compatible grazie al parametro opzionale.
* **Router: Aggiunto metodo setMetaUrl()**: Introdotto il metodo `Router::setMetaUrl()` per permettere la sovrascrittura completa del metaUrl, completando l'API esistente che già forniva `getMetaUrl()`, `concatenateMetaUrl()` e `resetMetaUrl()`. Il nuovo metodo offre maggiore flessibilità nella gestione del routing e migliora la testabilità del componente.
* **RouterTest**: Aggiunti due nuovi test per il metodo `setMetaUrl()`: `testSetMetaUrl()` verifica l'impostazione corretta del valore, `testSetMetaUrlOverwritesPreviousValue()` verifica la sovrascrittura completa anche di valori precedentemente concatenati
* **Convenzione Naming Config**: Il file di configurazione del framework viene ora copiato come `configFramework.php` invece di `config.php`, permettendo ad ogni modulo di avere il proprio `config.php` senza conflitti
* **Correzioni Documentazione**: Corretti vari typo nella documentazione esistente dello scaffolding (es. "pattend" → "pattern", "tramikte" → "tramite", "prosuppone" → "presuppone")
* **Pulizia Formattazione**: Rimosso spazio superfluo nella generazione delle query SELECT in `BaseAdapter`
* **Ottimizzazione Type Check in BaseModel**: Correzione gestione enum in `isVariableOfType()` rimuovendo `enum_exists()` dalla condizione OR per evitare TypeError (BaseModel.php:236)
* **Ottimizzazione Nullable Check**: Invertite condizioni in `buildPropertiesArray()` per verificare prima `allowsNull()` (O(1)) poi `isVariableOfType()` (più costoso) migliorando le performance (BaseModel.php:217)
* **Refactoring DependentModel**: Rinominato `buildReferencedEntitiesConditions()` in `buildPropertyConditions()` per unificare logica tra entità referenziate e proprietà builtin

## [10.0.7] - 2025-11-17 - Correzione Bug SismaCollection

Questa patch release corregge un bug critico nella gestione delle entità persistenti all'interno delle SismaCollection.

### 🐛 Bug Fixes

#### Correzione Inserimento Entità Persistenti in SismaCollection

Corretto un bug nel metodo `addOrUpdateIntoEntityCollection()` della classe `ReferencedEntity` che causava errori durante l'inserimento in una SismaCollection di entità già persistenti dopo entità non ancora salvate:

*   **ReferencedEntity.php**:
    - ❌ **Prima**: Il confronto `$includedEntity->id === $entity->id` falliva quando `$includedEntity->id` era `null` (entità non ancora persistita)
    - ✅ **Dopo**: Aggiunto controllo `isset($includedEntity->id)` prima del confronto per evitare confronti con valori `null`
    - Codice corretto (linea 209):
    ```php
    // Prima (bug):
    if (isset($entity->id) && ($includedEntity->id === $entity->id)) {
        $includedEntity = $entity;
        $found = true;
    }
    
    // Dopo (corretto):
    if (isset($entity->id) && isset($includedEntity->id) && ($includedEntity->id === $entity->id)) {
        $includedEntity = $entity;
        $found = true;
    }
    ```

**Scenario del bug**:
1. Una SismaCollection contiene un'entità non ancora salvata (con `id = null`)
2. Si tenta di aggiungere un'entità già persistente (con `id` valorizzato)
3. Il confronto `null === 123` falliva, ma il controllo `isset()` mancava per `$includedEntity->id`
4. Questo poteva causare comportamenti imprevisti nell'aggiornamento della collection

**Impatto**: Risolve problemi di inconsistenza nelle SismaCollection quando si mescolano entità persistite e non persistite.

### 🧪 Testing

*   **ReferencedEntityTest.php**: Aggiunto test specifico per verificare il corretto inserimento di entità persistenti dopo entità non persistite

## [10.0.6] - 2025-11-07 - Refactoring Filter e Documentazione Migrazione

Questa patch release migliora la qualità del codice della classe Filter attraverso l'eliminazione di duplicazioni e il riordino dei metodi secondo i principi del Clean Code. Include inoltre la documentazione per la migrazione dalla versione 9.x alla 10.x.

### 🔧 Refactoring

#### Eliminazione Duplicazione Codice in Filter.php

Refactorizzata la classe `Filter` per eliminare codice duplicato nei metodi di validazione con limiti di lunghezza:

*   **Prima (10.0.5)**:
    - ❌ Codice duplicato in 12 metodi pubblici per validazione lunghezze (min, max, range)
    - ❌ Pattern ripetitivo con variabile `$result` e assegnazioni condizionali multiple
    - ❌ Esempio del pattern duplicato:
    ```php
    public function isMinLimitString($value, int $minLimit): bool
    {
        $result = true;
        $result = ($this->isString($value)) ? $result : false;
        $result = (strlen($value) >= $minLimit) ? $result : false;
        return $result;
    }
    ```

*   **Dopo (10.0.6)**:
    - ✅ Introdotti 3 metodi helper privati riutilizzabili
    - ✅ Pattern funzionale con callable e operatori booleani
    - ✅ Codice più conciso e dichiarativo:
    ```php
    public function isMinLimitString($value, int $minLimit): bool
    {
        return $this->isMinLengthForValidator($value, $minLimit, fn($v) => $this->isString($v));
    }

    private function isMinLengthForValidator(mixed $value, int $minLimit, callable $validator): bool
    {
        return $validator($value) && strlen($value) >= $minLimit;
    }
    ```

*   **Metodi Helper Introdotti**:
    - `isMinLengthForValidator()`: Valida lunghezza minima con validatore custom
    - `isMaxLengthForValidator()`: Valida lunghezza massima con validatore custom
    - `isLengthRangeForValidator()`: Valida range di lunghezza con validatore custom

*   **Metodi Refactorizzati** (12 totali):
    - String: `isMinLimitString()`, `isMaxLimitString()`, `isLimitString()`
    - AlphabeticString: `isMinLimitAlphabeticString()`, `isMaxLimitAlphabeticString()`, `isLimitAlphabeticString()`
    - AlphanumericString: `isMinLimitAlphanumericString()`, `isMaxLimitAlphanumericString()`, `isLimitAlphanumericString()`
    - StrictAlphanumericString: `isMinLimitStrictAlphanumericString()`, `isMaxLimitStrictAlphanumericString()`, `isLimitStrictAlphanumericString()`

*   **Riordino Metodi (Clean Code Stepdown Rule)**:
    - Metodi organizzati logicamente per categoria funzionale
    - Pattern coerente: validatore base → min → max → range
    - Metodi helper privati alla fine della classe

### 📚 Documentazione

#### Aggiunta Guida Migrazione 9.x → 10.x

Introdotto il file `UPGRADING.md` con documentazione completa per la migrazione:

*   **Breaking Changes Documentati**:
    - `CallableController::checkCompatibility()` ora metodo statico
    - Rimozione interfaccia `CrudInterface`
    - `Language::getFriendlyLabel()` richiede file di localizzazione

*   **Checklist di Migrazione**: Guida passo-passo per aggiornamento sicuro
*   **Esempi di Codice**: Prima/dopo per ogni breaking change
*   **Miglioramenti Non-Breaking**: Lazy loading database, refactoring DataMapper

### 📊 Metriche

*   **Filter.php**: -20 righe (-26% di duplicazione eliminata)
*   **Metodi pubblici invariati**: API backward compatible al 100%
*   **Metodi helper**: 3 nuovi metodi privati riutilizzabili
*   **Complessità ciclomatica**: Ridotta grazie a pattern funzionale

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: API pubblica completamente invariata
*   **Refactoring Interno**: Solo implementazione modificata, signature identiche
*   **Test Compatibili**: Tutti i test esistenti continuano a funzionare

## [10.0.5] - 2025-11-01 - Refactoring Architetturale DataMapper

Questa patch release rifattorizza il DataMapper monolitico introducendo una separazione delle responsabilità in classi dedicate, seguendo i principi SOLID e Clean Code.

### 🏗️ Architettura

#### Refactoring DataMapper: Da Monolite a Separazione delle Responsabilità

Suddiviso il DataMapper monolitico (420 righe) in componenti specializzati per migliorare manutenibilità e testabilità:

*   **Struttura Prima del Refactoring (10.0.4)**:
    - ❌ **DataMapper.php monolitico**: 420 righe contenenti tutta la logica (persistenza, transazioni, query di lettura, cache)
    - ❌ **Responsabilità miste**: Gestione transazioni, query di lettura, persistenza, cache, tutto in un unico file
    - ❌ **Metodo `getType()` privato**: Duplicazione logica per determinare tipi di binding nelle query
    - ❌ **Gestione transazioni inline**: Logica sparsa tra vari metodi (`startTransaction()`, `commitTransaction()`, flag statico `$isActiveTransaction`)
    - ❌ **Query di lettura inline**: Metodi `find()`, `findFirst()`, `getCount()` direttamente nel DataMapper con logica cache integrata

*   **Struttura Dopo il Refactoring (10.0.5)**:
    - ✅ **DataMapper.php**: 331 righe, responsabile solo di coordinamento persistenza e operazioni CRUD
    - ✅ **TransactionManager** (89 righe, classe `@internal`): Gestione isolata delle transazioni database
      - Metodi: `start()`, `commit()`, `rollback()`
      - Flag di stato transazione centralizzato
      - Testabile indipendentemente
    - ✅ **QueryExecutor** (151 righe, classe `@internal`): Esecuzione query di lettura con integrazione cache
      - Metodi: `find()`, `findFirst()`, `getCount()`, `setVariable()`
      - Logica cache isolata e riutilizzabile
      - Parametro esplicito `bool $ormCacheEnabled` passato ai metodi invece di dereferenziare proprietà
    - ✅ **DataType::fromReflection()**: Metodo statico pubblico per determinare tipi di binding automaticamente
      - Elimina duplicazione del metodo privato `getType()`
      - Riutilizzabile in altri contesti del framework

*   **PHP 8.1 Constructor Property Promotion**:
    - Adottato Constructor Property Promotion con `new` in initializers:
    ```php
    public function __construct(
        ?BaseAdapter $adapter = null,
        ?ProcessedEntitiesCollection $processedEntityCollection = null,
        ?Config $config = null,
        private TransactionManager $transactionManager = new TransactionManager(),
        private QueryExecutor $queryExecutor = new QueryExecutor()
    )
    ```
    - Ridotto boilerplate eliminando dichiarazioni di proprietà ridondanti
    - Dependency injection con valori di default per backward compatibility

*   **Delegazione Metodi Pubblici**:
    - `find()`, `findFirst()`, `getCount()`, `setVariable()` → delegati a `QueryExecutor`
    - `save()` → utilizza `TransactionManager::start()`, `commit()`, `rollback()`
    - Metodi di persistenza (`insert()`, `update()`, `delete()`, `parseValues()`) rimangono privati in DataMapper

*   **Stepdown Rule (Clean Code)**:
    - Metodi riorganizzati in ordine di chiamata top-down
    - Flusso naturale e leggibile: `save()` → `insert()`/`update()` → `parseValues()` → helper privati

### 🔧 Miglioramenti Interni

*   **Ridotta Complessità**: DataMapper passa da 420 a 331 righe (-21%)
*   **Single Responsibility Principle**: Ogni classe ha una responsabilità ben definita
*   **Testabilità**: TransactionManager e QueryExecutor testabili indipendentemente
*   **Eliminata Duplicazione**: `DataType::fromReflection()` sostituisce metodo privato `getType()`
*   **Stack Trace Più Chiari**: Nomi di classe/metodi espliciti invece di logica inline
*   **Dependency Injection**: Componenti iniettabili per facilitare testing e estensibilità

### ✅ Backward Compatibility

*   **API Pubblica Invariata**: Tutti i metodi pubblici mantengono firma identica
*   **Costruttore Backward Compatible**: Nuovi parametri opzionali alla fine con valori di default
*   **Nessun Breaking Change**: Codice esistente continua a funzionare senza modifiche
*   **Classi `@internal`**: TransactionManager e QueryExecutor sono marcate come interne, non parte dell'API pubblica stabile

### 📊 Metriche

*   **Prima (10.0.4)**: 1 file, 420 righe (DataMapper.php monolitico)
*   **Dopo (10.0.5)**: 3 file, 571 righe totali
    - DataMapper.php: 331 righe (-89 righe, -21%)
    - TransactionManager: 89 righe (nuovo)
    - QueryExecutor: 151 righe (nuovo)
*   **Responsabilità Separate**: 3 classi con ruoli distinti
*   **Complessità Ridotta**: Ogni classe più semplice da comprendere e manutenere

## [10.0.4] - 2025-10-22 - Miglioramenti Qualità Codice e Correzione Dispatcher

Questa patch release corregge un bug importante nella gestione del routing.

### 🐛 Bug Fixes

#### Correzione Impostazione URL nel Router

Corretto il momento in cui viene impostato l'URL attuale nel Router all'interno del Dispatcher:

*   **Dispatcher.php**:
    - ❌ **Prima**: `Router::setActualCleanUrl()` veniva chiamato prima del controllo dell'esistenza dell'action, impostando l'URL anche per azioni inesistenti
    - ✅ **Dopo**: `Router::setActualCleanUrl()` viene chiamato solo dopo aver verificato che l'action esista ed è valida (dentro il blocco `if`)
    - Corretto il secondo parametro da `$this->parsedAction` a `$this->pathAction` per maggiore coerenza con la nomenclatura

**Impatto**: Previene l'impostazione di URL per azioni non valide, migliorando la precisione del routing e la gestione degli errori 404.

## [10.0.3] - 2025-10-08 - Hotfix Test Suite

Questa hotfix release corregge i test rotti nella versione 10.0.2.

### 🐛 Bug Fixes

#### Ripristino Mock BaseAdapter nei Test con DataMapper Reale

Ripristinati i mock di `BaseAdapter` nei test che istanziano `DataMapper` con costruttore reale:

*   **Test Core**:
    - `DispatcherTest.php`, `ParserTest.php`, `NotationManagerTest.php`, `FixturesManagerTest.php`, `FilterTest.php`
    - `BaseFormTest.php`, `BaseFixtureTest.php`

**Causa del problema**: Questi test creano istanze di `DataMapper` con costruttore (non completamente mockato), che a sua volta istanzia `Query`, il cui costruttore chiama `BaseAdapter::getDefault()`. Senza il mock, `getDefault()` ritorna `null` causando errori `Call to a member function getAdapterClass() on null`.

**Soluzione**: Ripristinato `BaseAdapter::setDefault($baseAdapterMock)` in questi test specifici.

### ✅ Test Suite Finale

**Mock rimossi con successo (14 test)**:
- Test ORM: `ProcessedEntitiesCollectionTest.php`, `CacheTest.php`, `ResultSetMysqlTest.php`, `SelfReferencedEntityTest.php`, `ReferencedEntityTest.php`, `SelfReferencedModelTest.php`, `DependentModelTest.php`, `BaseEntityTest.php`, `BaseModelTest.php`, `SismaCollectionTest.php`
- Test Security: `AuthenticationTest.php`, `BaseVoterTest.php`, `BasePermissionTest.php`
- Test Core: `RenderTest.php`

**Mock mantenuti (7 test + 3 specifici ORM)**:
- Test Core con DataMapper reale: `DispatcherTest.php`, `ParserTest.php`, `NotationManagerTest.php`, `FixturesManagerTest.php`, `FilterTest.php`, `BaseFormTest.php`, `BaseFixtureTest.php`
- Test ORM specifici: `DataMapperTest.php`, `QueryTest.php`, `AdapterMysqlTest.php`

## [10.0.2] - 2025-10-08 - Ottimizzazione Connessione Database [RITIRATA]

**⚠️ NOTA**: Questa versione è stata ritirata a causa di test rotti. Utilizzare la versione 10.0.3 invece.

Questa patch release ottimizza significativamente le performance eliminando connessioni al database non necessarie attraverso l'implementazione del lazy loading in BaseAdapter.

### 🚀 Performance

#### Lazy Loading della Connessione Database

Implementato lazy loading della connessione al database in `BaseAdapter` per evitare connessioni inutili:

*   **BaseAdapter.php**:
    - ❌ **Prima**: La connessione veniva aperta nel costruttore, sempre e per qualsiasi richiesta
    - ✅ **Dopo**: La connessione viene aperta solo al primo utilizzo effettivo (primo `select()`, `execute()`, `beginTransaction()`, etc.)
    - Aggiunta proprietà `$isConnected` (bool) e `$connectionOptions` (array)
    - Aggiunto metodo `ensureConnected()` per apertura on-demand
    - Metodi wrappati con lazy loading: `select()`, `execute()`, `beginTransaction()`, `commitTransaction()`, `rollbackTransaction()`, `lastInsertId()`
    - Pattern di delegazione esteso con nuovi metodi: `beginTransactionToDelegateAdapter()`, `commitTransactionToDelegateAdapter()`, `rollbackTransactionToDelegateAdapter()`, `lastInsertIdToDelegateAdapter()`

*   **AdapterMysql.php**:
    - Aggiornate signature dei metodi per il pattern di delegazione
    - Rinominati: `beginTransaction()` → `beginTransactionToDelegateAdapter()`, `commitTransaction()` → `commitTransactionToDelegateAdapter()`, `rollbackTransaction()` → `rollbackTransactionToDelegateAdapter()`, `lastInsertId()` → `lastInsertIdToDelegateAdapter()`

**Impatto sulle performance**:
- **0 connessioni DB** per file statici (CSS, JS, immagini, fonts)
- **0 connessioni DB** per crawl components (robots.txt, sitemap.xml)
- **0 connessioni DB** per richieste 404 immediate
- **1 connessione DB** solo quando effettivamente necessaria per query/transazioni
- Riduzione significativa del carico sul database server
- Miglioramento dei tempi di risposta per richieste non-database

### 🧪 Testing

#### Semplificazione Test Suite

Rimossi 21 mock di `BaseAdapter` non più necessari grazie al lazy loading:

*   **Test Core**:
    - `DispatcherTest.php`, `ParserTest.php`, `NotationManagerTest.php`, `FixturesManagerTest.php`, `FilterTest.php`, `RenderTest.php`
    - `BaseFormTest.php`, `BaseFixtureTest.php`

*   **Test ORM**:
    - `ProcessedEntitiesCollectionTest.php`, `CacheTest.php`, `ResultSetMysqlTest.php`
    - `SelfReferencedEntityTest.php`, `ReferencedEntityTest.php`, `SelfReferencedModelTest.php`, `DependentModelTest.php`
    - `BaseEntityTest.php`, `BaseModelTest.php`, `SismaCollectionTest.php`

*   **Test Security**:
    - `AuthenticationTest.php`, `BaseVoterTest.php`, `BasePermissionTest.php`

**Impatto**: Test più puliti e leggibili, eliminando boilerplate di setup per il mock del database.

### ✅ Backward Compatibility

*   **Nessun Breaking Change**: L'API pubblica rimane identica
*   **Comportamento Trasparente**: Il lazy loading è completamente trasparente per il codice esistente
*   **Compatibilità Test**: I test esistenti continuano a funzionare senza modifiche

## [10.0.1] - 2025-09-25 - Correzione Bug Router

Questa patch release corregge un bug nella generazione degli URL con il Router.

### 🐛 Bug Fixes

#### Correzione Generazione URL con Parametri Query String

Corretto il metodo `Router::makeCleanUrl()` per gestire correttamente i parametri query string:

*   **Router.php**:
    - ❌ **Prima**: I parametri query string venivano sempre aggiunti come `?param=value` anche quando l'URL aveva già una query string
    - ✅ **Dopo**: Utilizzato `http_build_query()` per costruire correttamente la query string e concatenarla con `?` o `&` in base alla presenza di query string esistente nell'URL

**Esempio**:
```php
// Prima (bug):
Router::makeCleanUrl('/search', ['q' => 'test', 'page' => 2])
// Output errato: /search?q=test?page=2

// Dopo (corretto):
Router::makeCleanUrl('/search', ['q' => 'test', 'page' => 2])
// Output corretto: /search?q=test&page=2
```

**Impatto**: Risolve problemi di URL malformati quando si passano parametri query string al Router.

## [10.0.0] - 2025-09-15 - Release Maggiore con Breaking Changes

Questa major release introduce breaking changes significativi per migliorare la qualità del codice e l'architettura del framework.

### 💥 Breaking Changes

#### 1. CallableController::checkCompatibility() è ora statico

**Motivazione**: Il metodo `checkCompatibility()` non dovrebbe dipendere dallo stato dell'istanza del controller.

*   **Prima (9.x)**:
```php
class MyController extends BaseController implements CallableController
{
    public function checkCompatibility(array $arguments): bool
    {
        return count($arguments) === 2;
    }
}
```

*   **Dopo (10.x)**:
```php
class MyController extends BaseController implements CallableController
{
    public static function checkCompatibility(array $arguments): bool
    {
        return count($arguments) === 2;
    }
}
```

**Azione richiesta**: Aggiungere la keyword `static` alla firma del metodo `checkCompatibility()` in tutti i controller che implementano `CallableController`.

---

#### 2. Rimozione dell'interfaccia CrudInterface

**Motivazione**: L'interfaccia `CrudInterface` non forniva valore aggiunto rispetto a `BaseController` e creava confusione.

*   **Prima (9.x)**:
```php
class PostController extends BaseController implements CrudInterface
{
    // Implementazione
}
```

*   **Dopo (10.x)**:
```php
class PostController extends BaseController
{
    // Implementazione (nessuna modifica ai metodi)
}
```

**Azione richiesta**: Rimuovere `implements CrudInterface` dalla dichiarazione delle classi controller. Nessuna modifica ai metodi è necessaria.

---

#### 3. Language::getFriendlyLabel() richiede file di localizzazione

**Motivazione**: Eliminare valori hardcoded e centralizzare le traduzioni in file di configurazione.

*   **Prima (9.x)**:
```php
// Funzionava anche senza file di localizzazione
$label = Language::getFriendlyLabel('it');
// Output: "Italiano" (hardcoded)
```

*   **Dopo (10.x)**:
```php
// Richiede il file config/locales/it.json con:
// {
//   "language": {
//     "friendly_label": "Italiano"
//   }
// }
$label = Language::getFriendlyLabel('it');
// Output: "Italiano" (da file di configurazione)
```

**Azione richiesta**:
1. Creare la directory `config/locales/` se non esiste
2. Per ogni lingua supportata, creare un file JSON (es. `it.json`, `en.json`)
3. Aggiungere la struttura richiesta con il nome della lingua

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

### 🚀 Miglioramenti

*   **Qualità del Codice**: Eliminato codice legacy e migliorata la consistenza dell'architettura
*   **Manutenibilità**: Localizzazione centralizzata e interfacce più pulite
*   **Type Safety**: Maggiore utilizzo della tipizzazione forte di PHP 8.1+

### 📚 Migrazione

Per una guida completa alla migrazione dalla versione 9.x alla 10.x, consultare il file [UPGRADING.md](UPGRADING.md).
