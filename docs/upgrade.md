# Upgrade dei Moduli

Quando il framework rilascia una nuova versione major, i moduli esistenti possono richiedere modifiche al codice per adeguarsi alle breaking changes introdotte. SismaFramework fornisce un comando di upgrade automatico che analizza i file di un modulo, applica le trasformazioni necessarie e genera un report dettagliato delle modifiche effettuate.

## Come Funziona

Il sistema di upgrade si basa su una pipeline di **strategy** e **transformer**:

1. **Rilevamento della versione**: la versione corrente del modulo viene letta automaticamente dal file `module.json` presente nella root del modulo, oppure indicata con l'opzione `--from`.
2. **Selezione della strategia**: in base alla versione di partenza e a quella di destinazione, viene selezionata la strategia di upgrade appropriata (ad esempio, da 10.x a 11.0.0).
3. **Scansione dei file**: vengono individuati tutti i file PHP del modulo, in qualunque cartella (escluse `vendor/`, `node_modules/` e `.git/`), oltre a `Public/index.php` del progetto.
4. **Applicazione dei transformer**: ogni file viene processato da una serie di transformer, ciascuno responsabile di una specifica trasformazione del codice.
5. **Backup e rollback**: prima dell'applicazione delle modifiche viene creato un backup automatico in formato ZIP. In caso di errore, il sistema esegue il rollback ripristinando lo stato precedente.
6. **Aggiornamento della versione**: al termine dell'upgrade, il campo `framework_version` nel file `module.json` viene aggiornato alla versione di destinazione, e il requisito `requires.sismaframework`, se presente, diventa `>=` seguito dalla stessa versione. Il resto del file, compresi rientro e fine riga, non viene modificato. Se il modulo non ha un `module.json`, il report chiede di crearlo.

## Prerequisiti

Per il corretto funzionamento del comando di upgrade, è necessario che:

1. Il modulo da aggiornare contenga un file `module.json` nella propria root con un campo `framework_version` (o `version`) che indichi la versione corrente del framework a cui è allineato. In alternativa la versione di partenza si indica con `--from`; se il `module.json` esiste, viene controllato prima di modificare qualunque file.
2. L'estensione PHP `zip` sia disponibile per la creazione automatica del backup.

### Esempio di module.json

```json
{
    "name": "Blog",
    "framework_version": "10.1.7"
}
```

## Sintassi del Comando

Il comando viene eseguito dalla riga di comando, dalla root del progetto:

```bash
php SismaFramework/Console/sisma upgrade <module> [options]
```

### Argomenti

- `<module>`: il nome del modulo da aggiornare (es. `Blog`, `Catalog`).

### Opzioni

| Opzione | Descrizione |
|---------|-------------|
| `--to=VERSION` | Versione di destinazione del framework (es. `11.0.0`). **Obbligatoria**. |
| `--from=VERSION` | Versione di partenza. Se omessa, viene rilevata automaticamente dal file `module.json`. |
| `--dry-run` | Esegue una simulazione senza modificare alcun file. Fortemente consigliato come primo passaggio. |
| `--skip-critical` | Esclude dall'elaborazione i file critici (`Public/index.php`, file nella cartella `Config/`). |
| `--skip-backup` | Salta la creazione del backup automatico (sconsigliato). |
| `--quiet` | Modalità con output minimale. |

## Flusso di Lavoro Consigliato

### 1. Anteprima con dry-run

Eseguire sempre prima una simulazione per verificare le modifiche che verranno applicate:

```bash
php SismaFramework/Console/sisma upgrade Blog --to=11.0.0 --dry-run
```

Il sistema analizzerà tutti i file del modulo e mostrerà un report dettagliato delle trasformazioni previste, senza toccare alcun file.

### 2. Applicazione dell'upgrade

Dopo aver verificato il report, eseguire il comando senza `--dry-run`:

```bash
php SismaFramework/Console/sisma upgrade Blog --to=11.0.0
```

Verrà creato un backup automatico del modulo (es. `Blog_backup_20250115143022.zip`) e le modifiche verranno applicate. Il comando non esegue commit: se il modulo è in un repository Git, le modifiche restano nel working tree da rivedere.

### 3. Revisione manuale

Il report di upgrade può segnalare azioni manuali necessarie. Queste vanno eseguite manualmente dopo l'upgrade automatico.

Le breaking change che si riconoscono dai file compaiono tra le azioni manuali solo se, dopo le trasformazioni automatiche, vengono trovate:
- nel codice PHP del modulo o della configurazione del progetto (`Config/`);
- nei file di localizzazione del modulo (i file JSON delle cartelle `Locales`);
- nei nomi dei file del modulo, per esempio i file `.jsm`;
- tra i file richiesti del progetto, quando mancano, per esempio `Config/bootstrap.php`.

Quelle che non si possono riconoscere dai file sono elencate a parte, tra le verifiche del progetto.

### 4. Esecuzione dei test

Al termine dell'upgrade, è fondamentale eseguire la suite di test del modulo per verificare che tutto funzioni correttamente.

## Esempi di Utilizzo

```bash
# Anteprima dell'upgrade (sicuro, consigliato come primo passaggio)
php SismaFramework/Console/sisma upgrade Blog --to=11.0.0 --dry-run

# Applicazione dell'upgrade dopo aver verificato il dry-run
php SismaFramework/Console/sisma upgrade Blog --to=11.0.0

# Upgrade specificando la versione di partenza
php SismaFramework/Console/sisma upgrade Blog --from=10.1.7 --to=11.0.0

# Esclusione dei file critici (revisione manuale successiva)
php SismaFramework/Console/sisma upgrade Blog --to=11.0.0 --skip-critical

# Output minimale
php SismaFramework/Console/sisma upgrade Blog --to=11.0.0 --quiet
```

## Strategia di Upgrade 10.x -> 11.0.0

La strategia attualmente disponibile gestisce l'aggiornamento dalla versione major 10 alla versione major 11. Vengono applicati i seguenti transformer:

### Conversione da Metodi Statici a Metodi di Istanza

Le classi `ErrorHandler` e `Debugger` sono state convertite da classi con metodi statici a classi con metodi di istanza. Il transformer individua le chiamate statiche (es. `ErrorHandler::metodo()`) e le converte in chiamate di istanza (es. `$errorHandler->metodo()`).

Nel file `Public/index.php` il transformer inserisce automaticamente l'istanziamento degli oggetti dopo il require dell'autoload e aggiorna la creazione del `Dispatcher` per iniettare il `Debugger`.

**Prima:**
```php
ErrorHandler::handleNonThrowableError();
Debugger::init();
$dispatcher = new Dispatcher();
```

**Dopo:**
```php
$errorHandler = new ErrorHandler();
$debugger = new Debugger();

$errorHandler->registerNonThrowableErrorHandler();
$debugger->init();
$dispatcher = new Dispatcher(debugger: $debugger);
```

### Modifica del Return Type di customFilter

Il metodo `BaseForm::customFilter()` ha cambiato il tipo di ritorno da `void` a `bool`. Il transformer aggiorna automaticamente la firma del metodo nei file all'interno della cartella `Forms/` e aggiunge le istruzioni `return` appropriate:

- `return false;` dopo ogni assegnazione di errore (`$this->formFilterError->... = true;`)
- `return true;` alla fine del metodo

**Prima:**
```php
protected function customFilter(): void
{
    if ($this->entity->name === '') {
        $this->formFilterError->name = true;
    }
}
```

**Dopo:**
```php
protected function customFilter(): bool
{
    if ($this->entity->name === '') {
        $this->formFilterError->name = true;
        return false;
    }
    return true;
}
```

### Conversione del Costruttore di Response

Il metodo `Response::setResponseType()` e' stato rimosso in favore dell'iniezione tramite costruttore. Il transformer individua il pattern di creazione di un oggetto `Response` seguito dalla chiamata a `setResponseType()` e li unifica in un'unica istruzione.

**Prima:**
```php
$response = new Response();
$response->setResponseType(ResponseType::httpOk);
```

**Dopo:**
```php
$response = new Response(ResponseType::httpOk);
```

Se il pattern risulta troppo complesso per la trasformazione automatica, viene emesso un warning con la richiesta di revisione manuale.

### Rinomina dei Metodi

Il transformer di rinomina gestisce i metodi il cui nome e' cambiato tra le due versioni. Ad esempio:

| Metodo Precedente | Nuovo Metodo |
|---|---|
| `handleNonThrowableError()` | `registerNonThrowableErrorHandler()` |

### Breaking Changes della Versione 11.0.0

La strategia segnala le seguenti breaking changes che possono richiedere intervento manuale:

- `ErrorHandler` e `Debugger`: metodi statici convertiti in metodi di istanza
- `BaseForm::customFilter()`: tipo di ritorno cambiato da `void` a `bool`
- `Response::setResponseType()`: metodo rimosso in favore dell'iniezione tramite costruttore
- `ErrorHandler::handleNonThrowableError()`: rinominato in `registerNonThrowableErrorHandler()`
- `Public/index.php`: richiede aggiornamento per istanziare `ErrorHandler` e `Debugger`

## Strategia di Upgrade 11.x -> 12.0.0

La strategia `Upgrade11to12Strategy` applica quattro transformer: due correggono il codice automaticamente, due segnalano i casi da rivedere a mano.

### Rinomina di `SelfReferencedModel` in `SelfDependentModel`

Il transformer `ClassRenameTransformer` (confidence: 95%) rinomina automaticamente ogni occorrenza dell'identificatore — dichiarazioni `extends`, statement `use`, riferimenti a enum case e stringhe letterali — usando un confronto a word boundary. Nessun intervento manuale richiesto.

**Prima:**
```php
use SismaFramework\Orm\ExtendedClasses\SelfReferencedModel;

class CategoryModel extends SelfReferencedModel
```

**Dopo:**
```php
use SismaFramework\Orm\ExtendedClasses\SelfDependentModel;

class CategoryModel extends SelfDependentModel
```

Lo stesso transformer rinomina il case `ModelType::selfReferencedModel` in `ModelType::selfDependentModel`.

### Riordino dei Parametri di `setFulltextIndexColumn()`

Il transformer `FulltextIndexColumnTransformer` (confidence: 70%) riordina gli argomenti posizionali di `setFulltextIndexColumn()` per riflettere la nuova firma `(array $columns, $value, TextSearchMode $textSearchMode, ?string $columnAlias, bool $append)`:

- Chiamate con 5 argomenti posizionali → reorder automatico.
- Chiamate con ≤ 2 argomenti → nessuna modifica necessaria.
- Chiamate con 3 o 4 argomenti → nessuna modifica automatica; il file viene segnalato con `requiresManualReview` perché l'ordine non è deducibile con certezza.

### Classi Base delle Eccezioni

Il transformer `ExceptionBaseClassTransformer` (confidence: 80%) sostituisce `extends LogException` ed `extends NoLogException`, classi rimosse, con `extends BaseException`, aggiungendo `implements ShouldBeLoggedException` per le eccezioni che estendevano `LogException`, e aggiorna gli statement `use`. Segnala per la revisione manuale i riferimenti che non può convertire, come un uso di `LogException` fuori da un `extends`.

### Metodi Legacy Rimossi

Il transformer `DeprecatedMethodUsageTransformer` non modifica il codice: segnala le chiamate a `getEntityCollectionByEntity()`, `countEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()` e alle varianti `...ByParentAndEntity()`, indicando il metodo magico che le sostituisce. Il nome del metodo magico dipende dalla proprietà usata a runtime, quindi la sostituzione va fatta a mano.

### Breaking Changes della Versione 12.0.0

- `SelfReferencedModel` → `SelfDependentModel` (classe rinominata), e `ModelType::selfReferencedModel` → `ModelType::selfDependentModel`
- `Query::setFulltextIndexColumn()`: il parametro `TextSearchMode` precede ora `$columnAlias` e `$append`
- Rimozione dei metodi legacy già deprecati nella 10.1.0 (`getEntityCollectionByEntity()`, `countEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()` e le relative varianti `...ByParentAndEntity()` di `SelfDependentModel`) in favore delle query dinamiche `getBy{PropertyName}()`/`countBy{PropertyName}()`/`deleteBy{PropertyName}()`
- Rimozione di `LogException` e `NoLogException`: le eccezioni estendono direttamente `BaseException`, implementando `ShouldBeLoggedException` se vanno registrate nel log
- Rimozione da `Config/config.php` delle costanti non utilizzate dal framework (tra cui `DEFAULT_CONTROLLER`, `DEFAULT_META_URL`, `CONFIGURATION_PASSWORD`, `LOG_WARNING_ROW` e `LOG_DANGER_ROW`): il report le elenca tutte, e un modulo che le usa direttamente deve dichiararle nella propria configurazione

## Strategia di Upgrade 12.x -> 13.0.0

La strategia `Upgrade12to13Strategy` applica quattro transformer.

### Spostamento di `BaseForm`, `Filter` e `FilterType`

Il transformer `ClassRenameTransformer` (confidence: 95%) aggiorna i riferimenti a `BaseForm`, `Filter` e `FilterType`, spostate dal modulo `Core` al modulo `Orm`.

### `#[AsCommand]` al posto di `checkCompatibility()`

Il transformer `CommandAttributeTransformer` (confidence: 95%) elabora i comandi di `Console/Commands`: un `checkCompatibility()` che confronta il comando con un solo nome viene rimosso, e il nome passa all'attributo `#[AsCommand]` della classe, con lo statement `use` corrispondente. La descrizione mostrata nell'elenco dei comandi va aggiunta a mano, e il report lo segnala per ogni comando; un `checkCompatibility()` con altra logica viene lasciato com'è e segnalato per la revisione manuale.

Sulla 13 la console carica i comandi di tutti i moduli, e un comando non ancora convertito ne blocca l'avvio. `upgrade` fa eccezione: è dichiarato non sovrascrivibile (`#[AsCommand(..., overridable: false)]`), e la console lo esegue caricando solo i comandi del framework, per cui funziona anche con i comandi dei moduli non ancora convertiti:

```bash
php SismaFramework/Console/sisma upgrade MyModule --to=13.0.0
```

### `#[Encrypted]` al posto di `setEncryptedProperties()`

Il transformer `EncryptedPropertyAttributeTransformer` (confidence: 95%) rimuove `setEncryptedProperties()` dalle entità e aggiunge `#[Encrypted]` alle proprietà passate ad `addEncryptedProperty()`, con lo statement `use` corrispondente; un metodo vuoto viene semplicemente rimosso. Le proprietà dichiarate in un'entità padre vengono segnalate per l'aggiunta manuale dell'attributo, e un metodo che contiene altro codice viene lasciato com'è e segnalato per la revisione manuale.

### Default nella dichiarazione e `#[DefaultValue]` al posto di `setPropertyDefaultValue()`

Il transformer `PropertyDefaultValueAttributeTransformer` (confidence: 95%) converte le assegnazioni di `setPropertyDefaultValue()` delle entità:
- un valore costante (scalare, array, caso di enum o costante di classe) diventa il default della dichiarazione della proprietà;
- `new Tipo()` o `new Tipo($this->dataMapper)`, dove `Tipo` è il tipo dichiarato della proprietà, diventa `#[DefaultValue]` senza argomenti;
- un'istanza con argomenti costanti diventa `#[DefaultValue(new Tipo(...))]`.

Viene aggiunto lo statement `use` dell'attributo e il metodo viene rimosso. Le assegnazioni che non si possono convertire, come le factory statiche (`SismaDate::createFromFormat()`) e le proprietà dichiarate in un'entità padre, restano in un `setPropertyDefaultValue()` senza `#[\Override]` e vengono segnalate per la revisione manuale. Un metodo che contiene altro codice viene lasciato com'è.

## Il Report di Upgrade

Al termine dell'esecuzione, il comando genera un report che include:

- **Modulo**: nome del modulo aggiornato
- **Versione**: versione di partenza e di destinazione
- **Stato**: `SUCCESS`, `DRY-RUN` o errore
- **File modificati/saltati**: conteggio dei file elaborati
- **Dettaglio per file**: per ciascun file modificato vengono riportati il numero di modifiche, il livello di confidenza percentuale e le trasformazioni applicate
- **Warning**: eventuali avvertimenti su trasformazioni che richiedono revisione manuale
- **Azioni manuali**: elenco delle operazioni che devono essere eseguite manualmente dallo sviluppatore, limitato alle breaking change trovate nel modulo o nella configurazione del progetto
- **Verifiche del progetto**: breaking change che non si possono riconoscere dai file e vanno verificate nel progetto
- **Backup**: percorso del file di backup creato

### Livelli di Confidenza

Ogni transformer dichiara un livello di confidenza che indica l'affidabilita' della trasformazione automatica:

| Livello | Significato |
|---------|-------------|
| 80-100% | Trasformazione sicura, alta probabilita' di correttezza |
| 65-79% | Trasformazione generalmente corretta, consigliata una verifica |
| < 65% | Trasformazione incerta, revisione manuale necessaria |

## File Elaborati

Vengono elaborati tutti i file PHP del modulo, comprese viste, classi estese, comandi e test. Le cartelle `vendor/`, `node_modules/` e `.git/` sono escluse. Ogni transformer interviene solo sui file che contengono il codice da trasformare.

I file critici, `Public/index.php` del progetto e i file nelle cartelle `Config/`, vengono elaborati salvo l'opzione `--skip-critical`.

## Backup e Rollback

Se non viene specificata l'opzione `--skip-backup`, il sistema crea automaticamente un archivio ZIP del modulo prima di applicare le modifiche. Il file viene salvato nella cartella che contiene il modulo (la root del progetto), con il formato `<NomeModulo>_backup_<timestamp>.zip`.

In caso di errore durante l'applicazione delle trasformazioni, il sistema esegue automaticamente il rollback ripristinando il modulo, nella sua cartella, dallo stato del backup.

Il comando non crea commit Git: le modifiche restano nel working tree, da rivedere con gli strumenti di Git prima del commit.

* * *

[Indice](index.md) | Precedente: [Scaffolding](scaffolding.md) | Successivo: [Barra di Debug](debug-bar.md)
