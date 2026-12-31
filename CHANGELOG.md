# Changelog

All notable changes to this project will be documented in this file.

## [11.9.32] - 2026-12-31 - Annullamento della Transazione in `DataMapper::save()`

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
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc` la pagina di `DataMapper`, con `persist()`, e l'indice di ricerca; `TransactionManager` è `@internal` e non ha una pagina di classe. La rigenerazione ha aggiornato anche le pagine rimaste indietro rispetto alle release precedenti, soprattutto alle correzioni di `sisma upgrade` dalla 11.9.27 alla 11.9.31 e all'elenco dei comandi della 11.9.29 (`CommandDispatcher`, `UpgradeManager`, `UpgradeReport`, `BackupManager`, `FileScanner`, `ReportGenerator`, `VersionDetector`, `ReturnTypeTransformer` e le strategie di upgrade), e aggiunto la pagina di `BreakingChange`, con l'indice dei file

### ✅ Backward Compatibility

- **Nessun Breaking Change**: `save()` lancia le stesse eccezioni di prima; in più, quando le lancia, annulla la transazione.

## [11.9.31] - 2026-12-30 - Conversione di `customFilter()` e Formato dei File in `sisma upgrade`

Patch che riporta le correzioni di `sisma upgrade` della 12.22.11: la conversione di `customFilter()` nell'upgrade dalla 10 alla 11, che produceva metodi errati quando il metodo conteneva blocchi annidati e non veniva applicata su Windows, il formato di `module.json`, che non viene più riformattato e il cui requisito del framework viene aggiornato, e il fine riga delle righe aggiunte nei file con fine riga CRLF.

### 🐛 Bug Fix

#### `Console/Services/Upgrade/Transformers/ReturnTypeTransformer` — `customFilter()` convertito in modo errato

Il corpo di `customFilter()` veniva individuato fino alla prima parentesi graffa chiusa a inizio riga, cioè fino alla chiusura del primo blocco annidato: in un metodo con un `if`, come quello dell'esempio di `UPGRADING.md`, `return true;` finiva dentro l'`if`, dopo il `return false;` aggiunto con il rientro del metodo, e il metodo restava senza `return` quando la condizione era falsa, provocando un `TypeError` a ogni validazione riuscita. Inoltre un `return false;` veniva aggiunto anche dopo un'assegnazione in un `if` senza graffe, rendendolo incondizionato. Il corpo del metodo viene ora individuato bilanciando le parentesi graffe, `return false;` viene aggiunto con il rientro dell'assegnazione solo dopo le assegnazioni su una riga propria e `return true;` in fondo al metodo. Infine `canTransform()` cercava `/Forms/` nel percorso senza normalizzare i separatori, per cui su Windows, dove i percorsi dei file contengono `\`, la conversione non veniva mai applicata.

#### `Console/Services/Upgrade/Utils/VersionDetector` — `module.json` riformattato e requisito del framework non aggiornato

`updateVersion()` decodificava `module.json` e lo riscriveva con `json_encode()`, per cui il rientro passava a 4 spazi e spariva l'a capo finale, gonfiando il diff, mentre il requisito `requires.sismaframework` restava quello della versione di partenza (per esempio `>=10.1.0` dopo l'upgrade alla 11.0.0). Il file viene ora modificato solo nei valori interessati: `framework_version` diventa la versione di destinazione, aggiunto come primo campo se manca, e `requires.sismaframework`, se presente, diventa `>=` seguito dalla stessa versione; rientro, ordine dei campi e fine riga restano invariati.

#### `Console/Services/Upgrade/UpgradeManager` — fine riga misti nei file con fine riga CRLF

Le righe aggiunte dai transformer, come le istruzioni `return` di `ReturnTypeTransformer`, terminavano sempre con `\n`: nei file con fine riga CRLF, per esempio con `core.autocrlf=true`, i file modificati avevano fine riga misti. `UpgradeManager` riporta ora a CRLF le righe aggiunte nei file che usavano solo CRLF; i file con fine riga già misti non vengono normalizzati.

**File modificati**:
- **`Console/Services/Upgrade/Transformers/ReturnTypeTransformer.php`**: corpo del metodo individuato bilanciando le graffe (`findClosingBraceOffset()`), return aggiunti da `addReturnStatements()`, percorso normalizzato in `canTransform()`
- **`Console/Services/Upgrade/Utils/VersionDetector.php`**: `updateVersion()` sostituisce i valori nel testo del file tramite `replaceFrameworkVersion()`, `insertFrameworkVersion()` e `replaceFrameworkRequirement()`
- **`Console/Services/Upgrade/UpgradeManager.php`**: aggiunti `preserveLineEndings()` e `usesOnlyCrlfLineEndings()`, applicati al contenuto trasformato di ogni file
- **`Tests/Console/Services/Upgrade/Transformers/ReturnTypeTransformerTest.php`**: aggiunti `testCanTransformAcceptsWindowsPaths()`, `testTransformAddsReturnStatementsInsideAndAfterNestedBlocks()` e `testTransformAddsReturnTrueToAnEmptyMethod()`
- **`Tests/Console/Services/Upgrade/Utils/VersionDetectorTest.php`**: aggiunti `testUpdateVersionPreservesTheFormattingOfModuleJson()`, `testUpdateVersionAddsTheFrameworkVersionWhenMissing()` e `testUpdateVersionAddsTheFrameworkVersionToAnEmptyModuleJson()`
- **`Tests/Console/Services/Upgrade/UpgradeManagerTest.php`**: aggiunti `testUpgradePreservesCrlfLineEndings()`, che converte un form CRLF e verifica return e fine riga, e `testUpgradePreservesMixedLineEndings()`
- **`docs/upgrade.md`**: descritti l'aggiornamento del requisito e la conservazione del formato di `module.json`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: cambiano solo i file scritti da `sisma upgrade`.

---

## [11.9.30] - 2026-12-29 - Allineamento del Sito di Autopromozione

Patch del sito di autopromozione che riporta le correzioni della 12.18.2 per gli smartphone e quelle della 12.22.10, rimuove un'azione e alcuni script di debug, completa la sitemap, allinea la home alle funzionalità del framework e aggiorna la copertura dei test dichiarata.

### 🐛 Bug Fix

#### Pagine più larghe dello schermo su smartphone

Su smartphone, in particolare su iPhone, le pagine erano più larghe dello schermo e venivano tagliate sul bordo destro. Il titolo del hero si adatta ora alla larghezza dello schermo, fino a `3rem`, e i pulsanti del hero vanno a capo quando non c'è spazio; le tabelle della documentazione e del changelog sono racchiuse in un contenitore che scorre orizzontalmente, e i percorsi e i nomi lunghi vanno a capo.

#### `Sample/Controllers/DocsController::parseMarkdown()` — codice inline delimitato da più backtick

Il parser non riconosceva il codice inline delimitato da più backtick: da quel punto l'abbinamento dei backtick si sfasava, alcuni blocchi di codice non venivano ripristinati e testi come `<DEFAULT_PATH>` finivano nella pagina come tag HTML. Il parser riconosce ora le sequenze di backtick di qualsiasi lunghezza, su una sola riga, e il grassetto non si estende più su più righe.

#### `Sample/Controllers/DocsController::debugRegex()` — azione di debug pubblica

L'azione `/docs/debug-regex`, usata durante lo sviluppo del parser, era raggiungibile dal sito e stampava un'analisi di `docs/forms.md` come testo semplice. L'azione è stata rimossa, insieme agli script `Sample/debug_markdown.php`, `Sample/test_parser.php` e `Sample/test_regex.php` e alla bozza `Sample/Assets/linkedin-post-text.md`, che non fanno parte del sito.

#### `Sample/Assets/sitemap.xml` — pagine della documentazione assenti

Della documentazione, la sitemap elencava solo l'indice, la guida introduttiva e l'API reference. Comprende ora tutte le pagine della documentazione e il changelog.

#### `Sample/Assets/images` — immagini PNG mancanti

Il layout dichiarava come immagini Open Graph e Twitter Card `sisma-og-image.png` e `sisma-twitter-card.png`, e come favicon alternative `favicon-32x32.png`, `favicon-16x16.png` e `apple-touch-icon.png`, ma la cartella conteneva solo i sorgenti SVG. I PNG sono stati generati dai rispettivi SVG.

#### `Sample/Controllers/HomeController::features()` — pagina senza vista

L'azione `/home/features` generava la vista `home/features`, che non esiste, e terminava con un errore. L'azione, non collegata da nessuna pagina del sito, è stata rimossa.

#### `Sample/Views/home/index.php` e `Sample/Controllers/HomeController::index()` — home non allineata al framework

Nella struttura del progetto prima di `sisma install` la cartella dell'ORM compariva come `ORM/` invece di `Orm/`. Le caratteristiche principali non citavano la console né la barra di debug, e quelle dell'ORM e della sicurezza non riportavano JOIN, eager loading e OAuth: sono state aggiunte le card "Console CLI" e "Barra di Debug", aggiornate le descrizioni, e le card dell'ultima riga sono ora centrate.

#### Copertura dei test dichiarata non aggiornata

Il sito e il badge del README dichiaravano una copertura dei test superiore all'80%. Misurata con PCOV sull'intera suite (1078 test), la copertura delle righe è dell'89,21%: il valore dichiarato è ora >85%.

**File modificati**:
- **`Sample/Controllers/DocsController.php`**: rimossa `debugRegex()`; codice inline con più backtick, grassetto su una sola riga, tabelle in `.table-responsive`
- **`Sample/Controllers/HomeController.php`**: rimossa `features()`; aggiunte le card "Console CLI" e "Barra di Debug", aggiornate quelle dell'ORM e della sicurezza; copertura dei test >85%
- **`Sample/Views/commonParts/siteLayout.php`**: dimensione del titolo del hero adattiva, a capo delle parole lunghe in `.docs-content`
- **`Sample/Views/home/index.php`**: pulsanti del hero che vanno a capo, `Orm/` nella struttura del progetto, card centrate, sicurezza con OAuth, copertura dei test >85% nelle statistiche
- **`Sample/Assets/sitemap.xml`**: tutte le pagine della documentazione e il changelog
- **`Sample/Assets/images/`**: aggiunti `sisma-og-image.png`, `sisma-twitter-card.png`, `favicon-32x32.png`, `favicon-16x16.png` e `apple-touch-icon.png`
- **`Sample/Assets/images/README.md`**: elenco dei PNG e note sulla rigenerazione
- **`README.md`**: badge della copertura dei test >85%
- **`Sample/SITE_INFO.md`**: copertura dei test >85%; rimossa `/home/features`, aggiunte le pagine privacy e cookie, struttura della documentazione letta da `docs/index.md`
- **`Sample/module.json`**: versione 1.0.1
- Rimossi **`Sample/debug_markdown.php`**, **`Sample/test_parser.php`**, **`Sample/test_regex.php`** e **`Sample/Assets/linkedin-post-text.md`**

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le modifiche riguardano solo il sito di autopromozione.

---

## [11.9.29] - 2026-12-28 - Elenco dei comandi della console

Patch che fa mostrare a `sisma` senza argomenti l'elenco dei comandi senza segnalarlo come errore.

### 🐛 Bug Fix

#### `Console/HelperClasses/CommandDispatcher` — elenco dei comandi segnalato come errore

Lanciato senza argomenti, `sisma` mostrava l'elenco dei comandi preceduto da `Error:` e terminava con il codice di uscita 1, come se il comando fosse fallito. L'elenco viene ora stampato da `run()`, che termina con successo; `CommandDispatcher` non lancia più `RuntimeException` quando non riceve argomenti.

## [11.9.28] - 2026-12-27 - Correzioni di `sisma upgrade`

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
- **`Console/Services/Upgrade/Strategies/UpgradeStrategyInterface.php`**, **`Upgrade10to11Strategy.php`**: `getBreakingChanges()` restituisce oggetti `BreakingChange`
- **`Console/Services/Upgrade/UpgradeManager.php`**: controllo di `module.json` prima della modifica dei file, breaking change filtrate, percorsi relativi al modulo
- **`Console/Services/Upgrade/Utils/BackupManager.php`**: rollback nella cartella del modulo, rimosso il commit Git
- **`Console/Services/Upgrade/Utils/FileScanner.php`**: scansione di tutto il modulo, `scanProjectConfigurationFiles()`
- **`Console/Services/Upgrade/Utils/VersionDetector.php`**: `hasVersionFile()` e `checkVersionFile()`
- **`Console/Services/Upgrade/Utils/ReportGenerator.php`**: sezione delle verifiche del progetto
- **`Console/HelperClasses/CommandDispatcher.php`**: cartella del framework esclusa dalla scansione dei moduli
- **`docs/upgrade.md`**: file elaborati, `module.json` facoltativo con `--from`, backup senza commit, report
- **Test**: `BackupManagerTest`, `FileScannerTest`, `VersionDetectorTest`, `ReportGeneratorTest`, `UpgradeManagerTest`, `Upgrade10to11StrategyTest`, `CommandDispatcherTest`

### ✅ Backward Compatibility

- **Nessun Breaking Change per i moduli**: `UpgradeStrategyInterface::getBreakingChanges()` restituisce oggetti `BreakingChange` invece di stringhe, ma le strategie sono usate solo da `UpgradeManager`, che le istanzia direttamente.
- **Upgrade più esteso**: le trasformazioni vengono applicate anche ai file fuori dalle cartelle standard; conviene eseguire prima `--dry-run`.

---

## [11.9.27] - 2026-12-26 - Percorso del Modulo in `sisma upgrade`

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

## [11.9.26] - 2026-12-23 - Date Create con `SismaDate::createFromFormat()`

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

## [11.9.25] - 2026-12-23 - Cifratura delle Proprietà del Modulo Sample

Patch che corregge la cifratura delle proprietà riservate del modulo Sample, che venivano salvate in chiaro.

### 🐛 Bug Fix

#### `Sample/Entities` — proprietà cifrate salvate in chiaro

`SampleBaseEntity::$internalNotes` e `SampleReferencedEntity::$email` erano dichiarate cifrate, ma le entità non avevano la proprietà `initializationVector`, e lo schema di `Sample/database_setup.sql` dichiarava le colonne `internal_notes_iv` ed `email_iv`, di tipo testuale, al posto della colonna `initialization_vector`: `isEncryptedProperty()` restituiva `false` e i valori venivano salvati in chiaro, senza errori. Le entità dichiarano ora `initializationVector`, e le due tabelle hanno la colonna `initialization_vector`, binaria e nullable; i dati di esempio non hanno vettore e vengono mostrati così come sono.

**File modificati**:
- **`Sample/Entities/SampleBaseEntity.php`**, **`Sample/Entities/SampleReferencedEntity.php`**: proprietà `initializationVector`
- **`Sample/database_setup.sql`**, **`Sample/README.md`**: colonna `initialization_vector`

### ✅ Backward Compatibility

- **Nessun Breaking Change** per le applicazioni: la correzione riguarda solo il modulo Sample.
- **Database del Sample già creati**: vanno ricreati con `Sample/database_setup.sql`, oppure vanno sostituite in entrambe le tabelle le colonne `email_iv` e `internal_notes_iv` con la colonna `initialization_vector`, di tipo `VARBINARY(16) NULL`. I valori già salvati restano in chiaro e vengono cifrati al salvataggio successivo.

---

## [11.9.24] - 2026-12-21 - Dati Riservati negli Stack Trace ed Elenco dei Comandi

Patch che riporta dalla 12.22.4 la protezione dei dati riservati negli stack trace e l'elenco completo dei comandi mostrato da `sisma`.

### 🔒 Sicurezza

#### Parametri riservati marcati con `#[\SensitiveParameter]`

`SismaLogger` e la pagina di errore di sviluppo non mostrano gli argomenti delle funzioni, ma un logger PSR-3 personalizzato o un servizio di monitoraggio poteva registrarli, con `zend.exception_ignore_args` disattivato. I parametri che contengono password, testi da cifrare, codici di verifica e credenziali del database sono ora marcati con `#[\SensitiveParameter]`, e negli stack trace il loro valore è sostituito da `SensitiveParameterValue`.

#### `Orm/Adapters/AdapterMysql` — password del database tra le opzioni di `\PDO`

L'adapter passava al costruttore di `\PDO`, come opzioni del driver, l'intero array di connessione, password compresa: quel parametro non è protetto da PHP e la password compariva nello stack trace di una connessione fallita. Ora vengono passate solo le opzioni con chiave intera (`\PDO::ATTR_*`), le uniche che `\PDO` considera.

**File modificati**:
- **`Core/HelperClasses/Encryptor.php`**, **`Core/HelperClasses/Filter.php`**: marcati i parametri riservati
- **`Security/HttpClasses/Authentication.php`**, **`Security/Interfaces/Wrappers/MultiFactorWrapperInterface.php`**, **`Security/Interfaces/Wrappers/OAuthWrapperInterface.php`**: marcati i codici di verifica
- **`Orm/BaseClasses/BaseAdapter.php`**, **`Orm/Adapters/AdapterMysql.php`**: marcate le opzioni di connessione; nuovo metodo privato `AdapterMysql::extractDriverOptions()`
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
- **`docs-phpdoc/`**: rigenerata tramite `composer phpdoc`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: le firme restano compatibili con le implementazioni e le sottoclassi esistenti.
- **Da valutare nelle applicazioni**: l'attributo non si eredita, quindi va ripetuto nelle implementazioni di `MultiFactorWrapperInterface` e `OAuthWrapperInterface`.

---

## [11.9.23] - 2026-12-19 - Percorsi dei File Generati dallo Scaffolding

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

## [11.9.22] - 2026-12-19 - Integrità Referenziale nelle Cancellazioni dei Modelli

Patch che estende il controllo sull'integrità referenziale a tutti i metodi di cancellazione dei modelli, con un controllo sull'intero insieme delle entità eliminate.

### 🐛 Bug Fix

#### `Orm/BaseClasses/BaseModel`, `Orm/ExtendedClasses/DependentModel`, `Orm/ExtendedClasses/SelfReferencedModel` — cancellazione di entità ancora referenziate

La 11.9.21 aveva aggiunto il controllo solo a `deleteEntityById()`. Gli altri metodi di cancellazione dei modelli, `deleteEntityCollectionByProperties()`, i metodi magici `deleteBy...()`, `deleteEntityCollectionByEntity()` di `DependentModel` e `deleteEntityCollectionByParent()`, `deleteEntityCollectionByParentAndEntity()` e `deleteByParentAnd...()` di `SelfReferencedModel`, eliminavano con `DataMapper::deleteBatch()` anche le entità che estendono `ReferencedEntity` ancora referenziate da altre entità.

Ora tutti i metodi di cancellazione dei modelli passano dal nuovo metodo protetto `deleteEntityCollectionByQuery()`, che prima della `DELETE` verifica l'intero insieme delle entità eliminate: per ogni chiave esterna che punta all'entità, comprese quelle ereditate dalla classe padre, esegue un solo conteggio delle righe che referenziano una delle entità selezionate dalle stesse condizioni della cancellazione:

```sql
SELECT COUNT(*) FROM `base_sample`
WHERE `base_sample`.`referenced_sample_id` IN (SELECT `id` FROM `referenced_sample` WHERE <condizioni della cancellazione>)
```

Se trova un riferimento lancia `ReferencedEntityDeletionException` e non elimina nulla. Il numero di query non dipende dal numero di entità eliminate, e le entità non vengono caricate. Quando la chiave esterna è nella stessa tabella, come tra padre e figli in `SelfReferencedModel`, le righe eliminate nella stessa operazione vengono escluse dal conteggio (`AND id NOT IN (...)`), così i riferimenti interni all'insieme non bloccano la cancellazione. `deleteEntityById()` usa lo stesso controllo al posto di quello introdotto dalla 11.9.21, che caricava l'entità e contava i riferimenti di ogni collezione con una query distinta.

`DataMapper::deleteBatch()` resta un'operazione di basso livello: riceve una `Query` qualsiasi ed esegue la `DELETE` senza controlli. Nei metodi personalizzati dei modelli si usa `deleteEntityCollectionByQuery()`.

**File modificati**:
- **`Orm/HelperClasses/ReferencedEntitiesDeletionChecker.php`**: nuova classe `@internal` che esegue il controllo sull'insieme delle entità eliminate; le subquery vengono composte con `BaseAdapter::opSubquery()`, perché la 11 non accetta una `Query` come valore di `appendCondition()`, con lo stesso SQL della 12.22.2
- **`Orm/BaseClasses/BaseModel.php`**: nuovo metodo protetto `deleteEntityCollectionByQuery()`, usato da `deleteEntityById()` e `deleteEntityCollectionByProperties()`; rimosso il metodo privato `checkReferencedEntityDeletion()` della 11.9.21
- **`Orm/ExtendedClasses/DependentModel.php`**: `deleteEntityCollectionByEntity()` usa `deleteEntityCollectionByQuery()`
- **`Orm/ExtendedClasses/SelfReferencedModel.php`**: `deleteEntityCollectionByParent()`, `deleteEntityCollectionByParentAndEntity()` e `deleteEntityCollectionByParentAndProperties()` usano `deleteEntityCollectionByQuery()`
- **`Orm/Exceptions/ReferencedEntityDeletionException.php`**: il costruttore accetta `null` al posto dell'entità, per le cancellazioni che non caricano le entità
- **`Tests/Orm/HelperClasses/ReferencedEntitiesDeletionCheckerTest.php`**: nuovo, verifica sull'SQL generato dall'adapter MySQL il conteggio per ogni chiave esterna, le chiavi ereditate, l'esclusione delle righe eliminate nelle chiavi verso la stessa tabella, l'interruzione al primo riferimento e la query di cancellazione non modificata
- **`Tests/Orm/BaseClasses/BaseModelTest.php`**: i test di `deleteEntityById()` della 11.9.21 verificano il controllo sull'insieme, senza caricamento delle entità
- **`Tests/Orm/ExtendedClasses/SelfReferencedModelTest.php`**: i test delle cancellazioni accettano le query di conteggio del controllo
- **`docs/orm-additional-features.md`**, **`docs/orm.md`**, **`docs/advanced-orm.md`**, **`docs/performance.md`**, **`docs/api-reference.md`**: documentati il controllo sulle cancellazioni dei modelli e `deleteEntityCollectionByQuery()`; gli esempi di cancellazione in blocco usano `deleteEntityCollectionByQuery()`
- **`docs-phpdoc/`**: rigenerate le pagine di `BaseModel`, `DependentModel`, `SelfReferencedModel` e `ReferencedEntityDeletionException`, l'indice dei file (con `ReferencedEntitiesDeletionChecker`, `@internal`) e l'indice di ricerca

### ✅ Backward Compatibility

- **Nessun Breaking Change nell'API**: firme e valori restituiti dei metodi di cancellazione sono invariati; `deleteEntityCollectionByQuery()` è un metodo protetto nuovo.
- **Comportamento**: per le entità che estendono `ReferencedEntity`, i metodi di cancellazione dei modelli eseguono una query di conteggio per ogni chiave esterna che punta all'entità e lanciano `ReferencedEntityDeletionException` dove prima eliminavano entità ancora referenziate. Per le altre entità le query restano invariate.
- **`ReferencedEntityDeletionException`**: lanciata da una cancellazione dei modelli, non contiene l'entità.

---

## [11.9.21] - 2026-12-19 - Integrità Referenziale in `deleteEntityById()`

Patch che applica a `deleteEntityById()` il controllo sull'integrità referenziale già svolto da `DataMapper::delete()`.

### 🐛 Bug Fix

#### `Orm/BaseClasses/BaseModel::deleteEntityById()` — eliminazione di entità ancora referenziate

`deleteEntityById()` eliminava l'entità con `DataMapper::deleteBatch()`, che non esegue il controllo di `ReferencedEntityDeletionPermission`: un'entità che estende `ReferencedEntity` veniva eliminata anche se altre entità la referenziavano ancora, mentre `DataMapper::delete()` lo impediva. Ora, se l'entità del modello estende `ReferencedEntity`, il metodo la carica e verifica che nessuna entità la referenzi; altrimenti lancia `ReferencedEntityDeletionException` e non la elimina. Per le entità che non estendono `ReferencedEntity` il comportamento e le query restano invariati; se l'id non esiste il metodo esegue la cancellazione come prima.

**File modificati**:
- **`Orm/BaseClasses/BaseModel.php`**: `deleteEntityById()` chiama il nuovo metodo privato `checkReferencedEntityDeletion()`
- **`Tests/Orm/BaseClasses/BaseModelTest.php`**: aggiunti `testDeleteEntityByIdOfReferencedEntityStillReferencedThrowsException()`, `testDeleteEntityByIdOfUnreferencedReferencedEntity()` e `testDeleteEntityByIdOfMissingReferencedEntity()`
- **`docs/orm.md`**, **`docs/orm-additional-features.md`**: documentati il controllo su `deleteEntityById()` e l'assenza del controllo nelle eliminazioni massive
- **`docs-phpdoc/`**: rigenerate le pagine di `BaseModel`, `DependentModel` e `SelfReferencedModel` (numeri di riga) e l'indice di ricerca; la rigenerazione ha aggiornato anche le pagine rimaste indietro rispetto a release precedenti (`UpgradeManager`, `Session`, `RouterService`, `ReferencedSelectableEnumeration`, `BaseResultSet`, `ReferencedEntity`, `SelfReferencedEntity`, `DataMapper`, `Query`, `ResultSetMysql`)

### ✅ Backward Compatibility

- **Nessun Breaking Change nell'API**: firma e valore restituito di `deleteEntityById()` sono invariati.
- **Comportamento**: per le entità che estendono `ReferencedEntity`, `deleteEntityById()` esegue una query in più per caricare l'entità e le query di conteggio delle collezioni, e lancia `ReferencedEntityDeletionException` dove prima eliminava un'entità ancora referenziata.

---

## [11.9.20] - 2026-11-25 - Filtri dei Form e Altre Incongruenze nella Documentazione

Patch della documentazione che corregge gli esempi dei filtri dei form, scritti con case di `FilterType` inesistenti, e le altre incongruenze tra documentazione e codice emerse da una revisione completa della documentazione.

### 📖 Documentazione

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
- L'installazione manuale faceva caricare a `Public/index.php` il `config.php` del framework invece del `Config/configFramework.php` del progetto, come fa invece `sisma install`.

#### Modulo `SismaFramework` in `MODULE_FOLDERS`

`docs/getting-started.md`, `docs/conventions.md` e `docs/configuration-reference.md` indicavano di registrare `'SismaFramework'` in `MODULE_FOLDERS`, "sempre primo", per accedere agli esempi. In un progetto `APPLICATION` vale `Application`, quindi il modulo non espone l'applicazione di esempio (`Sample/`), che è il sito del framework; le classi del framework sono caricate comunque, e l'installazione genera `MODULE_FOLDERS` vuoto. Corretto anche il commento di `APPLICATION`, che è la cartella dell'applicazione dentro ogni modulo, non il nome di un modulo.

#### Asset statici senza prefisso `/assets/`

`docs/static-assets.md`, `docs/conventions.md` e `docs/troubleshooting.md` indicavano URL come `/assets/css/style.css` per il file `Application/Assets/css/style.css`: il percorso dell'URL è relativo alla cartella `Assets`, quindi l'URL corretto è `/css/style.css`. Descritto anche l'ordine di ricerca del file (root del progetto, asset strutturali, cartella `Assets` dei moduli) e l'esclusione dei file PHP e delle cartelle bloccate.

#### Percorsi di `Logs/` e `Cache/`

`docs/deployment.md`, `docs/troubleshooting.md` e `docs/orm-additional-features.md` indicavano `SismaFramework/Application/Logs` e `SismaFramework/Application/Cache`, mentre in un progetto le cartelle sono `Logs/` e `Cache/` nella root.

#### `docs/upgrade.md` — percorso del backup

Il backup ZIP viene salvato nella cartella che contiene il modulo, non al suo interno.

#### Altre correzioni

- **`docs/conventions.md`**: il controller di default non è `SampleController`, ma quello indicato da `DEFAULT_PATH`.
- **`docs/scaffolding.md`**: il flag dei campi nullable è il quarto argomento di `addFilterFieldMode()`, non il terzo, e le cartelle mancanti del modulo vengono create automaticamente, senza `--force`.
- **`docs/debug-bar.md`**: la sezione Database non mostra i tempi delle query, e il tempo di esecuzione è in millisecondi.
- **`docs/error-handling-and-logging.md`**: `LOG_VERBOSE_ACTIVE` aggiunge lo stack trace agli errori registrati, non i messaggi informativi, e `LOG_*_MAX_ROW` tronca il file alle righe più recenti invece di archiviarlo.
- **`docs/best-practices.md`** e **`docs/overview.md`**: i form non gestiscono la protezione CSRF, verificata da `Authentication::checkCsrfToken()`; i file di traduzione sono solo JSON.
- **`docs/orm-additional-features.md`**: l'Identity Map dipende da `ORM_CACHE` e riguarda `getEntityById()`, non un metodo `find(42)`.
- **`README.md`**: ripristinati i link alla documentazione e alla guida di installazione.
- **`CONTRIBUTING.md`**: `phpunit.xml` non definisce una suite `Core`; i test di un'area si eseguono indicandone la cartella.
- **`SECURITY.md`**: la tabella delle versioni supportate indicava ancora la 11.x come versione con supporto completo e la 10.x come supportata fino al 2026-07-01; è allineata a quella della 12.x.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la modifica riguarda solo la documentazione.

---

## [11.9.19] - 2026-11-25 - Documentazione Allineata all'API della 11.x

Patch della documentazione che riporta sulla 11.x le correzioni della documentazione delle versioni dalla 12.4.0 alla 12.18.0 che riguardano funzionalità presenti anche nella 11, comprese le guide dell'ORM riscritte sull'API reale. Non sono riportate le parti relative a funzionalità introdotte nella 12.x, come le colonne JSON, la cache dei metadati di reflection, le subquery in `IN`, `EXISTS` e JOIN e i valori di default della configurazione del progetto.

### 📖 Documentazione

#### `docs/internationalization.md` — struttura del file di localizzazione allineata al codice (12.4.0)

La guida descriveva un file di localizzazione piatto (chiavi direttamente alla radice), non corrispondente alla struttura letta da `Localizator` (sezioni `pages` e `templates`), dichiarava il supporto a file `.php` (`Localizator` legge solo file `.json`) e l'esempio di vista usava una variabile inesistente (`$edit_post`). Riscritte le sezioni "Come Funziona", "Creare un File di Lingua" e "Utilizzo nelle Viste"; aggiunte le sezioni "Utilizzo nei Template" e "Precedenza tra Label e Variabili". Rispetto alla 12.x, nella 11 le label dei template restano associate a una chiave piatta con il percorso completo del template (`"emails/welcome"`), senza label `common`.

#### `docs/views.md` e `docs/conventions.md` — estensioni e struttura dei file allineate al codice (12.4.0)

`docs/views.md` indicava per il template di esempio l'estensione `.html`, mentre `Templater` cerca file `.tpl`; aggiunto inoltre un rimando alla localizzazione dei template. `docs/conventions.md` dichiarava il supporto a file di lingua `.php`; aggiunta la descrizione della struttura delle sezioni `pages` e `templates`.

#### `docs/conventions.md` e `docs/helper-classes.md` — numeri nei nomi e proprietà scalari con suffisso `Id` (12.14.0, 12.16.1)

Documentate la regola di conversione per i nomi contenenti cifre (`Oauth2Client` ↔ `oauth2_client`) e la mappatura delle proprietà scalari che terminano in `Id`, entrambe introdotte nella 11.9.18.

#### `docs/configuration-reference.md` — esempi di configurazione errati (12.9.0, 12.15.0)

- I template "Configurazione Minimale" e "Configurazione Completa per Produzione" terminavano con `require_once 'config.defaults.php'`, un file che non esiste. La riga è rimossa, e una nota spiega che il file di configurazione del progetto deve dichiarare tutte le costanti del `config.php` del framework: nella 11 una costante mancante solleva `Undefined constant`.
- L'esempio di produzione e la sezione "Configurazione Sicura" suggerivano `ENCRYPTION_ALGORITHM = 'AES-256-GCM'`: `encryptString()` non passa il tag di autenticazione a `openssl_encrypt()`, che con GCM restituisce `false`, quindi la cifratura delle proprietà falliva. Il suggerimento è sostituito da una nota.
- La sezione "Tipi di Risorsa Personalizzati" dichiarava `CUSTOM_RENDERABLE_RESOURCE_TYPES` e `CUSTOM_DOWNLOADABLE_RESOURCE_TYPES` come liste di estensioni (`['xml', 'rss']`), mentre `ResourceMaker` le legge come array `estensione => MIME`: con la forma documentata le estensioni non venivano mai riconosciute. L'esempio usava inoltre estensioni già gestite da `Resource` (`xml`, `pdf`, `docx`), che hanno la precedenza.

#### `docs/security.md` — algoritmi deboli suggeriti per `SIMPLE_HASH_ALGORITHM` (12.9.0)

L'esempio di configurazione proponeva `md5` e `sha1` come alternative a `sha256`. Sono sostituiti da `sha384`, `sha512` e `sha3-256`, con una nota che sconsiglia gli algoritmi vulnerabili alle collisioni e ricorda di usare `getBlowfishHash()` per le password.

#### `docs/join-eager-loading.md` — riscrittura sull'API reale (12.17.2)

Gli esempi delle query personalizzate usavano API inesistenti (`Operator::eq`, `getEntityCollection(customQuery: …)`, `setHaving()` con una condizione, `Query::build()`, `new DataMapper(Article::class)`, `DataMapper::getAdapter()`, `DataMapper::getEntityCollection()`), condizioni senza `setWhere()` e senza `appendAnd()`, e valori letterali, che l'adapter inserisce nell'SQL senza apici. Il documento è stato riscritto:
- gli esempi delle query personalizzate sono metodi del model, con `initQuery()`, `setWhere()`, placeholder e valori legati in `DataMapper::find()`;
- nuove sezioni sulle regole generali delle query personalizzate, sulla convenzione snake_case degli alias e sulla qualificazione delle colonne, introdotte nella 11.9.18;
- le JOIN scritte a mano aggiungono anche le colonne con `buildJoinedColumns()`, senza le quali l'entità collegata non viene idratata;
- le aggregazioni e la CROSS JOIN usano `select()` dell'adapter, e l'esempio con la JOIN su subquery, non supportata, è sostituito da una subquery correlata;
- gli esempi di `getEntityByIdWithRelations()` usano solo chiavi esterne dirette;
- gli esempi SQL usano i nomi di tabella previsti dalle convenzioni e gli alias in snake_case;
- le limitazioni attuali sono elencate per intero.

#### `docs/advanced-orm.md` — riscrittura sull'API reale (12.17.2)

Gli esempi costruivano le query da servizi esterni con `$this->postModel->initQuery()`, che è `protected`, e usavano API inesistenti: `ComparisonOperator::greaterThan`, `lessThanOrEqual` e `greaterThanOrEqual`, `DataType::typeArrayInteger` e `typeDateTime`, `find('Post', …)` con il nome breve dell'entità, getter e setter sulle entità (`getAuthorId()`, `setTitle()`), `beginTransaction()`, `commit()` e `rollback()` sul `DataMapper`, `DataMapper::getAdapter()`, `fetchAll()`, `getEntityCollectionByIds()`. La sezione sulle JOIN affermava che il query builder non le supporta. Il documento è stato riscritto:
- le query personalizzate sono metodi del model, con le regole su `setWhere()`, operatori logici, placeholder e nomi delle proprietà;
- `IN` usa un placeholder per ogni valore, legato singolarmente;
- i metodi magici dei model sono descritti com'è il loro comportamento: sono definiti in `BaseModel`, valgono per qualunque proprietà e accettano `null` solo per le proprietà nullable;
- `add{NomeEntità}()` delle `ReferencedEntity` è indicato come disponibile solo per la forma abbreviata della collezione;
- il problema N+1 rimanda all'eager loading con JOIN;
- le transazioni usano `startTransaction()` e `commitTransaction()`, con il rollback automatico dei salvataggi falliti e l'assenza di un metodo di rollback esplicito;
- le aggregazioni e il reporting usano `select()` dell'adapter, che restituisce `StandardEntity`.

#### `docs/performance.md` — riscrittura sull'API reale (12.17.2)

La guida usava le stesse API inesistenti di `advanced-orm.md` e altre ancora (`findRaw()`, `executeBatch()`, `Cache::getHitCount()`, `getMissCount()` e `getAllCachedEntities()`, un file `config/database.php` con chiavi non previste dal framework), proponeva un monitor delle query e un middleware che il framework non ha, e sosteneva che il framework non supporta le JOIN. Il ciclo di paginazione d'esempio leggeva la collezione dopo averla distrutta. Il documento è stato riscritto:
- il problema N+1 si risolve con l'eager loading con JOIN;
- la cache delle entità è descritta com'è il suo comportamento: per `getEntityById()` evita la query, per le altre query sostituisce le entità con l'istanza in memoria, e `Cache::clearEntityCache()` la svuota;
- le elaborazioni di grandi quantità di dati procedono a pagine, svuotando la cache delle entità a ogni pagina;
- la cache applicativa salva valori semplici e non entità;
- il monitoraggio usa la barra di debug, e la configurazione le costanti `DEVELOPMENT_ENVIRONMENT`, `ORM_CACHE` e `DATABASE_*`.

#### `docs/orm.md`, `docs/getting-started.md` e `docs/enumerations.md` — esempi dei model e degli enum dell'ORM (12.17.2)

- **`docs/orm.md`** e **`docs/getting-started.md`**: `getEntityName()` dei model era dichiarato `static`, mentre in `BaseModel` è un metodo d'istanza; l'esempio di `appendSearchCondition()` di `orm.md` usava un metodo `where()` inesistente.
- **`docs/enumerations.md`**: `ComparisonOperator` e `LogicalOperator` erano descritti come enumerazioni con valori stringa e con casi inesistenti (`greaterThan`, `greaterThanOrEqual`, …), e gli esempi usavano un query builder immaginario. Le sezioni di `DataType`, `ComparisonOperator` e `LogicalOperator` mostrano ora l'uso reale con `Query` e la corrispondenza tra valori e `DataType`.

#### `docs/orm.md` — aggregazioni e subquery (12.18.0)

Gli esempi leggevano i risultati delle aggregazioni dalle entità restituite da `DataMapper::find()`, che non hanno proprietà per i valori calcolati, passavano espressioni SQL a `setColumns()`, che ne fa l'escape come nomi di colonna, chiamavano `initQuery()`, che è `protected`, sul model di un'altra entità, e usavano `ComparisonOperator::greaterThan` e `ComparisonOperator::exists`, che non esistono. Le sezioni sono state riscritte:
- i risultati delle aggregazioni si leggono con `select()` dell'adapter, ed è documentato `setCount()`;
- le espressioni SQL nelle colonne si aggiungono con `appendColumn()`;
- le subquery si costruiscono con `new Query()` e `setTable()`, con le regole generali (chiusura, subquery correlate, alias per la stessa tabella, ordine dei valori legati) e con esempi per le subquery come colonna e come primo termine di `appendSubqueryCondition()`, compreso il confronto con una colonna della query esterna.

Rispetto alla 12.x non sono documentati il confronto di una colonna con una subquery, `IN` ed `EXISTS` con una subquery e le JOIN su una subquery, introdotti nella 12.18.0: la guida indica che nella 11.x non sono disponibili.

#### `docs/traits.md` e `docs/upgrade.md` — case inesistenti negli esempi

Gli esempi usavano `Language::it_IT`, mentre il case di `Language` è `italian` (`it_IT` è il suo valore), e `ResponseType::Json`, che non esiste: i case di `ResponseType` sono i codici di stato HTTP. Sostituiti con `Language::italian` e `ResponseType::httpOk`.

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la modifica riguarda solo la documentazione.

---

## [11.9.18] - 2026-11-25 - Query con JOIN, Eager Loading e Proprietà Scalari che Terminano in `Id`

Patch che riporta sulla 11.x le correzioni dell'ORM delle versioni 12.16.1, 12.17.1 e 12.17.2, l'uso delle cifre negli identificatori SQL della 12.14.0 e alcune correzioni minori delle versioni 12.0.1, 12.2.0, 12.12.0, 12.15.1 e 12.18.0 sfuggite ai backport precedenti. Il supporto alle JOIN e all'eager loading è presente dalla 10.1.0, con gli stessi difetti corretti nella 12.x. Non sono riportate le parti legate a funzionalità introdotte nella 12.x, come le condizioni sulle colonne JSON e la cache dei metadati di reflection.

### 🐛 Bug Fix

#### `Orm/HelperClasses/Query` — colonne ambigue nelle condizioni WHERE con JOIN (12.17.2)

Le colonne delle condizioni WHERE non erano qualificate con la tabella. In una query con JOIN, una condizione su una colonna presente in più tabelle (`id`, ma anche `name`, `text`, ecc.) veniva rifiutata da MySQL con l'errore 1052 `Column '…' in WHERE is ambiguous`. `BaseModel::getEntityByIdWithRelations()` falliva quindi sempre, perché filtra per `id` dopo aver aggiunto le JOIN:

```sql
SELECT … FROM `article` LEFT JOIN `user` AS `author` ON … WHERE `id` = ?
```

Ora le colonne delle condizioni WHERE vengono qualificate con la tabella della query, o con il suo alias quando è presente:

```sql
SELECT … FROM `article` LEFT JOIN `user` AS `author` ON … WHERE `article`.`id` = ?
```

La qualificazione riguarda `appendCondition()`, `appendConditionOnEncryptedColumn()` e `appendFulltextCondition()`. Inoltre:
- vale per tutte le query con una tabella impostata tramite `setTable()`, con o senza JOIN, comprese quelle di `UPDATE` e `DELETE` generate da `DataMapper`;
- non si applica alle colonne già qualificate (`appendCondition('author.country', …)`), che restano invariate;
- non si applica alle condizioni HAVING, dove le colonne sono di norma alias della `SELECT`;
- nelle subquery usa la tabella della subquery, cioè la stessa che MySQL sceglie per le colonne non qualificate: le subquery correlate continuano a funzionare.

`Query` passa all'adapter il nome della colonna già qualificato (`article.id`) e lascia all'adapter l'escape, come già avveniva per le colonne qualificate dall'utente: le firme dei metodi di `BaseAdapter` non cambiano.

#### `Orm/HelperClasses/Query::appendJoin()`, `Orm/BaseClasses/BaseAdapter` e `Orm/BaseClasses/BaseModel` — alias delle JOIN in snake_case (12.17.2)

L'alias della tabella principale passava da `escapeTable()` e veniva quindi convertito in snake_case (`parentEvent` → `parent_event`), mentre quello delle JOIN passava da `escapeIdentifier()` e restava invariato (`parentCategory`). Una condizione su una colonna di una relazione con nome composto, come `appendCondition('parentCategory.name', …)`, veniva convertita in `` `parent_category`.`name` `` e MySQL rispondeva con l'errore 1054 `Unknown column`, perché la tabella joinata si chiamava `parentCategory`. Ora anche gli alias delle JOIN vengono convertiti in snake_case, in `appendJoin()`, in `BaseAdapter::buildJoinOnForeignKey()`, in `BaseAdapter::buildJoinedColumns()` e nelle condizioni `ON` delle JOIN annidate di `BaseModel::appendNestedRelationJoin()`:

```sql
LEFT JOIN `category` AS `parent_category` ON `category`.`parent_category_id` = `parent_category`.id
```

Il prefisso delle colonne della tabella joinata nel risultato (`parentCategory__name`) non cambia, perché serve all'idratazione.

#### `Orm/BaseClasses/BaseResultSet` — entità collegate tramite JOIN mai idratate con l'adapter MySQL (12.17.2)

L'adapter MySQL salva l'alias delle JOIN nei metadati con i backtick (`` `author` ``), mentre le colonne della tabella collegata arrivano nel risultato con il prefisso senza backtick (`author__name`). `getEntityClassForAlias()` confrontava i due valori, non trovava corrispondenze e saltava l'entità collegata. Ogni relazione richiesta all'eager loading (`getEntityByIdWithRelations()`, `getEntityCollectionWithRelations()`) veniva poi caricata in modo lazy. I risultati erano corretti, ma ogni relazione costava una query in più per riga. Ora i metadati delle JOIN contengono anche la chiave `aliasPath`, con il nome della relazione così com'è, e `getEntityClassForAlias()` usa quella.

#### `Orm/BaseClasses/BaseModel::loadCollectionForEntities()` — eager loading delle collection sempre in errore (12.17.2)

`getEntityCollectionWithRelations()` con una collection (`['articleCollection']`, `['sonCollection']`) passava da `loadCollectionForEntities()`, che chiama `getForeignKeyName()` sulle entità. Il metodo era `protected` in `ReferencedEntity` e `SelfReferencedEntity`: la chiamata finiva nel `__call()` dell'entità, che sollevava `EntityException: getForeignKeyName`. Ora `getForeignKeyName()` è pubblico, come `getCollectionDataInformation()`.

Per raggruppare i figli per entità padre, inoltre, `loadCollectionForEntities()` leggeva la proprietà della chiave esterna di ogni figlio, caricando in modo lazy l'entità padre. Ora legge l'id con `getForeignKeyIndexes()`, senza query aggiuntive.

#### `Orm/BaseClasses/BaseModel::appendNestedRelationJoin()` — JOIN ripetute per i segmenti condivisi (12.17.2)

Con le relazioni annidate in forma di array (`['author' => ['country']]`) o con più percorsi che iniziano dalla stessa relazione (`['author.country', 'author.publisher']`), la JOIN del segmento comune veniva aggiunta una volta per percorso, con lo stesso alias. MySQL rifiutava la query con l'errore 1066 `Not unique table/alias`. Ora la JOIN di un segmento già presente nella query non viene ripetuta. La sola notazione puntata con un unico percorso (`['author.country']`) funzionava già.

#### `Orm/BaseClasses/BaseAdapter::buildJoinClause()` — CROSS JOIN con clausola `ON` vuota (12.17.2)

La clausola `ON` veniva aggiunta a ogni JOIN, anche senza condizione: una CROSS JOIN diventava `` CROSS JOIN `color` AS `color` ON `` e la query non era valida. Ora `ON` viene omessa quando la condizione è vuota.

#### `Orm/Enumerations/Keyword::groupBy` — `GROUP_BY` al posto di `GROUP BY` (12.17.2)

La parola chiave restituita per l'adapter MySQL era `GROUP_BY`, per cui qualunque query con `setGroupBy()` veniva rifiutata dal database. Ora è `GROUP BY`.

#### `Orm/HelperClasses/Query` — colonne di default qualificate con il nome della tabella invece che con l'alias (12.17.1)

Dalla 10.1.0, con l'introduzione delle JOIN, le colonne di default di una `SELECT` vengono qualificate con la tabella (`tabella.*`) anziché essere un semplice `*`. `Query` usava però sempre il nome della tabella, anche quando `setTable()` riceveva un alias. Una volta assegnato l'alias, MySQL non riconosce più il nome della tabella in quella query:

```sql
SELECT `event`.* FROM `event` as `parent_event` WHERE ...
```

e risponde con `Unknown table 'event'`. Il difetto riguardava sia la `SELECT` senza colonne esplicite, sia i metodi che aggiungono una colonna a quelle di default, come `appendColumn()` e le aggregazioni con `$append = true`. Ora le colonne vengono qualificate con l'alias:

```sql
SELECT `parent_event`.* FROM `event` as `parent_event` WHERE ...
```

#### `Orm/HelperClasses/Query::appendJoinOnForeignKey()` — condizione `ON` non valida con l'alias (12.17.1)

La tabella principale veniva passata a `BaseAdapter::buildJoinOnForeignKey()` comprensiva della dichiarazione dell'alias, e la condizione risultante (`` `event` as `parent_event`.`x_id` = ... ``) non era SQL valido. Ora viene passato l'alias, e la condizione diventa `` `parent_event`.`x_id` = ... ``. La correzione vale anche per le JOIN generate dall'eager loading dei model quando la query ha un alias.

#### `Orm/BaseClasses/BaseResultSet` — proprietà scalari con suffisso `Id` mai caricate (12.16.1)

In scrittura il suffisso `_id` viene aggiunto alla colonna solo se la proprietà è di tipo entità. Una proprietà `protected int $externalEventId;` viene quindi salvata correttamente nella colonna `external_event_id`. In lettura, invece, il nome della proprietà veniva ricavato dalla colonna con `NotationManager::convertColumnNameToPropertyName()`, che toglie sempre il suffisso `_id` senza considerare il tipo. La colonna `external_event_id` veniva cercata nella proprietà `externalEvent`. Se la proprietà non esisteva, il valore veniva scartato e `externalEventId` non veniva mai caricata. Se esisteva una proprietà scalare `externalEvent`, il valore di `external_event_id` sovrascriveva quello della colonna `external_event`.

La lettura segue ora la stessa regola della scrittura, basata sul tipo, sia per l'entità principale (`convertToBaseEntity()`) sia per quelle collegate tramite JOIN (`hydrateRelatedEntity()`). Una colonna che termina in `_id` viene assegnata alla proprietà senza suffisso solo se questa esiste ed è di tipo entità. Altrimenti, se l'entità ha una proprietà con il nome completo della colonna (`externalEventId`), il valore viene assegnato a quella. Negli altri casi il comportamento resta quello precedente. `NotationManager::convertColumnNameToPropertyName()` non cambia.

#### `Orm/BaseClasses/BaseAdapter::escapeIdentifier()` — cifre rimosse dagli identificatori SQL (12.14.0)

`NotationManager` tratta i numeri come parte della parola che li precede nelle conversioni tra `StudlyCaps`/`camelCase` e `snake_case` (`Oauth2Client` ↔ `oauth2_client`, `sha256Hash` ↔ `sha256_hash`), ma `escapeIdentifier()` rimuoveva qualsiasi carattere diverso da lettere e underscore: l'entità `Oauth2Client` veniva salvata nella tabella `` `oauth_client` `` e la proprietà `sha256Hash` nella colonna `` `sha_hash` ``, senza alcun errore. `escapeIdentifier()` conserva ora anche le cifre, purché nel database il numero faccia parte della parola che lo precede senza un underscore aggiuntivo prima della cifra.

#### `Orm/HelperClasses/DataMapper/TransactionManager::rollback()` — entità processate non svuotate (12.18.0)

Al commit l'elenco delle entità già processate nella transazione viene svuotato, al rollback no. Dopo il fallimento di un salvataggio, un nuovo `save()` della stessa entità nella stessa richiesta restituiva `true` senza eseguire alcuna query. Ora anche il rollback svuota l'elenco.

#### `Core/HelperClasses/Dispatcher/ResourceMaker::sendCacheHeaders()` — header `Expires` non valido (12.12.0)

La data dell'header `Expires` delle risorse statiche usava il formato dei cookie (`Wed, 25-Nov-2026 10:00:00 GMT`) invece di quello HTTP (`Wed, 25 Nov 2026 10:00:00 GMT`), e i client potevano ignorarla.

#### `Console/Services/Upgrade/UpgradeManager` — warning scartati per i file senza modifiche automatiche (12.0.1)

I warning raccolti dai transformer venivano inclusi nel report solo per i file modificati automaticamente: un file che richiedeva solo una revisione manuale, come una chiamata a `setResponseType()` troppo complessa per essere convertita, non compariva nel report. Ora i suoi warning vengono riportati, e il file resta conteggiato tra quelli non modificati.

#### `Sample/Controllers/SampleController::protected()` — metodi inesistenti su `Authentication` (12.0.1)

L'azione del modulo demo chiamava `isLogged()`, `getAuthenticatedUser()` e `getUserIdentifier()`, che non esistono su `Security\HttpClasses\Authentication`, e la view `sample/protected.php` non esisteva: ogni richiesta a `/sample/protected` falliva con un `Error`. L'azione verifica ora la sessione con `Session::hasItem('userId')`, come nell'esempio di login di `docs/security.md`.

#### `Sample/robots.txt` e `Sample/sitemap.xml` — non raggiungibili (12.0.1)

`ResourceHandler::handleResourceFile()` cerca i file statici del modulo applicativo nella sua cartella `Assets/`, non nella root del modulo: le richieste a `/robots.txt` e `/sitemap.xml` del sito demo restituivano la pagina di errore. I due file sono stati spostati in `Sample/Assets/`.

#### `Config/config.php` — la root del sito demo serviva la pagina degli esempi invece della homepage (12.0.1)

`DEFAULT_PATH` era impostato su `sample`: `RouteResolver::parsePath()` lo usa come controller quando l'URL è vuoto, quindi ogni richiesta a `/` risolveva a `SampleController::index()` invece che a `HomeController::index()`, mentre il logo, la voce "Home" del menu, le breadcrumb e `sitemap.xml` indicano `/` come homepage. `DEFAULT_PATH` è ora `home`.

### 🔧 Manutenzione

#### `Core/Traits/ReferencedSelectableEnumeration` — parametro implicitamente nullable (12.2.0)

`getChoiceByReferencedEnumeration()` dichiarava `\UnitEnum $referencedEnumeration = null`, che dalla PHP 8.4 emette un avviso di deprecazione a ogni caricamento del trait. Il tipo è ora `?\UnitEnum`.

#### `Core/HelperClasses/Filter` e `Orm/Adapters/AdapterMysql` — `is_int()` al posto di `is_integer()` (12.15.1)

PHP 8.6 depreca l'alias `is_integer()`. Le due occorrenze sono state sostituite con `is_int()`.

**File modificati**:
- **`Orm/HelperClasses/Query.php`**: la proprietà `$tableName` è sostituita da `$tableReference`, che contiene l'alias quando è presente; nuova proprietà `$tableReferenceName` e nuovi metodi privati `qualifyColumn()`, `qualifyColumnForCurrentCondition()` e `appendToCurrentCondition()`; alias di `appendJoin()` convertito con `escapeTable()` e chiave `aliasPath` nei metadati
- **`Orm/BaseClasses/BaseAdapter.php`**: `escapeIdentifier()` mantiene le cifre; alias convertito con `escapeTable()` in `buildJoinOnForeignKey()` e `buildJoinedColumns()`; chiave `aliasPath` nei metadati di `buildJoinOnForeignKey()`; clausola `ON` omessa in `buildJoinClause()` per le JOIN senza condizione
- **`Orm/BaseClasses/BaseModel.php`**: alias convertiti con `escapeTable()` nelle condizioni `ON` di `appendNestedRelationJoin()`; nuovi metodi privati `isRelationJoined()` e `appendRelationSegmentJoin()`; raggruppamento dei figli in `loadCollectionForEntities()` tramite `getForeignKeyIndexes()`
- **`Orm/BaseClasses/BaseResultSet.php`**: nuovi metodi privati `resolvePropertyName()` e `isEntityProperty()`, usati da `convertToBaseEntity()` e `hydrateRelatedEntity()`; `getEntityClassForAlias()` confronta l'alias con `aliasPath`, e con `alias` per i metadati che non hanno questa chiave
- **`Orm/ExtendedClasses/ReferencedEntity.php`** e **`Orm/ExtendedClasses/SelfReferencedEntity.php`**: `getForeignKeyName()` da `protected` a `public`
- **`Orm/Enumerations/Keyword.php`**: `GROUP BY` per `Keyword::groupBy`
- **`Orm/HelperClasses/DataMapper/TransactionManager.php`**: `rollback()` svuota `ProcessedEntitiesCollection`
- **`Orm/Adapters/AdapterMysql.php`**, **`Core/HelperClasses/Filter.php`**: `is_int()` al posto di `is_integer()`
- **`Core/HelperClasses/Dispatcher/ResourceMaker.php`**: formato HTTP per la data dell'header `Expires`
- **`Core/Traits/ReferencedSelectableEnumeration.php`**: parametro `?\UnitEnum $referencedEnumeration`
- **`Console/Services/Upgrade/UpgradeManager.php`**: report dei warning anche per i file senza modifiche automatiche
- **`Sample/Controllers/SampleController.php`**: `protected()` usa `Session` e non riceve più `Authentication`
- **`Sample/Views/sample/protected.php`**: nuova view
- **`Config/config.php`**: `DEFAULT_PATH` da `"sample"` a `"home"`
- **`Sample/robots.txt`** → **`Sample/Assets/robots.txt`**, **`Sample/sitemap.xml`** → **`Sample/Assets/sitemap.xml`**

### 🧪 Test

- **`Tests/Orm/HelperClasses/QueryTest.php`**: qualificazione delle colonne nel WHERE, anche con alias, con colonna già qualificata, senza tabella impostata e nell'HAVING; colonne di default e JOIN su foreign key con alias della tabella
- **`Tests/Orm/Adapters/AdapterMysqlTest.php`**: SQL generato con l'adapter reale per `buildJoinOnForeignKey()`, `buildJoinedColumns()`, una query con JOIN e condizioni, una CROSS JOIN e una query con alias in cui le condizioni cifrate e fulltext vengono qualificate nel WHERE e non nell'HAVING; `GROUP BY` in `testParseSelect`; cifre in `testEscapeIdentifier()`, `testEscapeTable()` e `testEscapeColumn()`
- **`Tests/Orm/ResultSets/ResultSetMysqlTest.php`**: idratazione di un'entità collegata con i metadati generati da `AdapterMysql`; proprietà scalari con suffisso `Id`, con la nuova entità di test `TestsApplication/Entities/EntityWithExternalIdentifiers`
- **`Tests/Orm/JoinEagerLoadingTest.php`**: eager loading di `sonCollection` e relazioni annidate in forma di array con una sola JOIN per il segmento comune; alias e chiave `aliasPath` nei metadati di `appendJoin()`
- **`Tests/Core/HelperClasses/NotationManagerTest.php`**: casi con cifre nelle conversioni tra notazioni
- **`Tests/Orm/HelperClasses/DataMapper/TransactionManagerTest.php`**: nuovo test sullo svuotamento delle entità processate al rollback
- **`Tests/Console/Services/Upgrade/UpgradeManagerTest.php`**: aggiunto `testUpgradeSurfacesWarningsForFilesWithNoAutomaticChanges()`

### ✅ Backward Compatibility

- **Nessun Breaking Change nell'API pubblica**: le firme dei metodi non cambiano; `getForeignKeyName()` di `ReferencedEntity` e `SelfReferencedEntity` passa da `protected` a `public`, e le eventuali sottoclassi che lo ridefiniscono devono dichiararlo `public`.
- **Cambiamento dell'SQL generato**: nelle condizioni WHERE le colonne sono ora qualificate con la tabella (`` `website_id` = ? `` diventa `` `event`.`website_id` = ? ``), e gli alias delle JOIN sono in snake_case. Il significato delle query non cambia.
- **Condizioni `ON` scritte a mano**: con `appendJoin()` l'alias viene ora convertito in snake_case, per cui una condizione `ON` che lo indica in camelCase (`authorCountry.id`) va riscritta in snake_case (`author_country.id`). Gli alias già in snake_case o di una sola parola non cambiano.
- **Subquery correlate**: una subquery che, con una condizione su una colonna non qualificata, intendeva riferirsi a una colonna della query esterna assente nella propria tabella deve ora qualificare quella colonna esplicitamente.
- **Cifre negli identificatori**: i nomi di entità e proprietà che contengono cifre producono ora tabelle e colonne con le cifre (`Oauth2Client` → `oauth2_client`). Le tabelle e le colonne create con i nomi senza cifre vanno rinominate. I nomi privi di cifre non cambiano.
- **Cambiamento di comportamento osservabile**: in un'entità con una proprietà scalare `x` e una proprietà `xId`, la colonna `x_id` viene ora letta in `xId` e non sovrascrive più `x`.
- **Proprietà rinominata**: la proprietà protetta `Query::$tableName` diventa `$tableReference`. Riguarda solo eventuali sottoclassi di `Query` che la leggono direttamente.
- **Metadati delle JOIN**: `Query::getJoins()` restituisce anche la chiave `aliasPath`.
- **`DEFAULT_PATH` nelle nuove installazioni**: il `Config/configFramework.php` generato da `sisma install` parte ora da `DEFAULT_PATH = "home"` invece di `"sample"`. I progetti esistenti non cambiano.

---

## [11.9.17] - 2026-10-24 - Descrizione di `HTTPS_IS_FORCED` nella Documentazione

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

## [11.9.16] - 2026-10-24 - Correzioni di Sicurezza e Bug Riportate dalla 12.x

Patch che riporta sulla 11.x le correzioni di bug e di sicurezza delle versioni dalla 12.3.1 alla 12.13.1 che riguardano codice presente anche nella 11. Non sono riportate le correzioni legate a funzionalità introdotte nella 12.x: le chiavi di localizzazione composte degli enum (12.2.0), le colonne JSON (12.7.0) e il caricamento di `Config/config.php` nel namespace del modulo (12.13.2).

### 🛡️ Sicurezza

#### `Public/index.php` — `Cache-Control: public` su tutte le risposte (12.12.0)

`index.php` impostava `Pragma: cache` e `Cache-control: public` su ogni richiesta, dopo `Session::start()`, sostituendo gli header anti-cache inviati da `session_start()`. Un reverse proxy o una CDN potevano quindi mettere in cache e servire ad altri utenti pagine generate con i dati della sessione. Gli header sono stati rimossi: le pagine generate dai controller mantengono gli header anti-cache della sessione. Le risorse servite da `ResourceMaker` continuano a ricevere `Cache-Control: public` e la scadenza di 60 secondi già presente, e ora rimuovono il `Pragma: no-cache` della sessione. Diversamente dalla 12.12.0, la durata della cache delle risorse statiche non diventa configurabile.

#### `Security/HttpClasses/Authentication::checkCsrfToken()` — confronto del token non a tempo costante (12.9.0)

Il token inviato dal form era confrontato con quello in sessione tramite `===`, il cui tempo di esecuzione dipende dalla posizione del primo carattere diverso. Il confronto usa ora `hash_equals()`, come già `Session::isValidSession()`.

#### `Orm/HelperClasses/DataMapper::parseSingleProperty()` — vettore d'inizializzazione riusato negli update (12.11.0)

Il vettore d'inizializzazione veniva generato solo se l'entità non ne aveva già uno: a ogni update le proprietà cifrate venivano ricifrate con lo stesso vettore e la stessa chiave. Con `AES-256-CBC` questo rivela quando due versioni di un campo iniziano con gli stessi 16 byte. Il vettore viene ora rigenerato a ogni salvataggio. Fa eccezione un'entità caricata solo in parte: se una delle sue proprietà cifrate non è inizializzata, non verrebbe ricifrata e diventerebbe illeggibile, quindi il vettore caricato viene mantenuto, come in precedenza. Il vettore resta condiviso tra le proprietà cifrate della stessa riga: il vettore per proprietà, introdotto nella 12.11.0, è una nuova funzionalità e non viene riportato.

#### `Core/HelperClasses/Encryptor::createInitializationVector()` — `random_bytes()` al posto di `openssl_random_pseudo_bytes()` (12.11.0)

I vettori d'inizializzazione sono ora generati con `random_bytes()`, il generatore crittograficamente sicuro standard di PHP, che non dipende dall'estensione OpenSSL e solleva un'eccezione se non può produrre byte sicuri. `openssl_random_pseudo_bytes()` era già sicura dalla PHP 7.4 in poi: si tratta di un rafforzamento, non della correzione di vettori deboli.

### 🐛 Bug Fix

#### `Core/HelperClasses/Templater::generateTemplate()` — le label di localizzazione sovrascrivevano le variabili passate dal codice (12.3.1)

`generateTemplate()` combinava le variabili e le label con `array_merge($vars, $locale)`, che a parità di chiave dà precedenza al secondo array: la label del file di localizzazione sostituiva la variabile passata dal chiamante, al contrario di quanto avviene nelle view con `RenderService`. L'ordine degli argomenti è stato invertito: le label sono valori di default che le variabili possono sovrascrivere.

#### `Core/HelperClasses/Localizator` — sezioni e `common` radice obbligatori (12.4.0)

`getPageLocaleArray()` leggeva `$locale['pages']['common']` senza verificarne l'esistenza, e `getTemplateLocaleArray()` passava `$locale['templates']` direttamente ad `array_key_exists()`: un file di localizzazione privo di `pages.common`, di `pages` o di `templates` produceva un warning seguito da un `TypeError`. Tutti e tre sono ora facoltativi, e la loro assenza equivale a una sezione vuota.

#### `Orm/BaseClasses/BaseResultSet::convertToBaseEntity()` — colonna del vettore di inizializzazione assente dal risultato (12.10.0)

Per una proprietà cifrata con valore non nullo, l'entità principale leggeva la colonna del vettore di inizializzazione senza verificarne la presenza: se la query non la selezionava, l'accesso sollevava il warning `Undefined property` su `\stdClass`. Il controllo `isset()` già presente nell'idratazione delle entità collegate è ora applicato anche all'entità principale; in assenza del vettore il valore è restituito così com'è.

#### `Orm/BaseClasses/BaseResultSet` — valori cifrati `''` e `'0'` letti come testo cifrato (12.11.0)

Il risultato di `Encryptor::decryptString()` era scelto con l'operatore `?:`, che scarta tutti i valori falsy e non solo il `false` restituito in caso di errore: una proprietà cifrata con valore `''` o `'0'` veniva idratata con il testo cifrato. Il valore decifrato viene ora scartato solo se è `false`.

#### `Core/HelperClasses/Dispatcher::run()` — corpo delle richieste `POST` perso con la query string (12.12.0)

Il redirect della riscrittura della query string veniva eseguito con qualunque metodo: una `POST` verso un URL con query string (un webhook come `/api/webhook?provider=stripe` o un form con `action` contenente parametri) veniva trasformata dal client in una `GET` e il corpo della richiesta andava perso. La riscrittura è ora eseguita solo per `GET` e `HEAD`; per gli altri metodi `ActionArgumentsParser` legge i parametri direttamente dalla query string e li unisce a quelli del percorso, che hanno la precedenza.

#### `Core/Services/RouterService::reloadWithParsedQueryString()` — errore fatale con parametri array (12.12.0)

Un parametro array come `?tag[]=php&tag[]=orm` veniva passato a `urlencode()`, che solleva un `TypeError`. Le liste semplici sono ora riscritte ripetendo la chiave (`tag/php/tag/orm/`), come già accettato dal parser; gli array associativi e annidati, come `?filter[status]=active&filter[tags][]=php`, usano la notazione con parentesi codificata (`filter%5Bstatus%5D/active/filter%5Btags%5D%5B%5D/php/`), che `ActionArgumentsParser` ricostruisce con `parse_str()`.

#### `Core/Services/RouterService::reloadWithParsedQueryString()` — query string sulla root (12.12.0)

Una richiesta alla root con query string, come `/?page=2`, veniva riscritta in `/page/2/` e `page` veniva interpretato come nome del controller. La root viene ora riscritta nel percorso predefinito (`/<DEFAULT_PATH>/<DEFAULT_ACTION>/page/2/`).

#### `Core/HelperClasses/Dispatcher/RouteResolver::parsePath()` — valore vuoto in coda perso (12.12.0)

Un parametro vuoto in fondo alla query string (`?page=2&q=`) produce un percorso che termina con `q//`. `parsePath()` rimuoveva con `rtrim()` tutti gli slash finali, `q` restava senza valore e veniva scartato. Viene ora rimosso un solo slash e `q` riceve il valore `''`. `injectDefaultController()` non usa più `array_pop()` per togliere l'action di default iniettata, che con un elemento vuoto in coda avrebbe rimosso quest'ultimo al posto dell'action, e gli argomenti passati ai `CallableController` sono ripuliti dagli elementi vuoti in coda come in precedenza.

#### `Core/HelperClasses/Dispatcher/ActionArgumentsParser` — `TypeError` con slash multipli in coda (12.12.0)

Con più elementi vuoti in coda, come in `/home/index///`, `cleanArrayShift()` esauriva gli argomenti e restituiva `null` da un metodo con tipo di ritorno `string`, causando un errore 500. Il parser scarta ora gli elementi vuoti prima di ogni coppia chiave/valore e si ferma quando non ne resta una completa.

#### `Core/HelperClasses/Session::hasItem()`, `getItem()` e `unsetItem()` — chiavi annidate inesistenti create in sessione (12.13.0)

Con una chiave annidata, come `cart[items][0]`, i tre metodi passavano `$_SESSION['cart']` per riferimento ai rispettivi metodi ricorsivi, e PHP crea gli elementi inesistenti passati per riferimento: un semplice `Session::hasItem('cart[items][0]')` su una sessione vuota restituiva `false` ma lasciava in sessione `['cart' => ['items' => null]]`, e un successivo `Session::hasItem('cart')` restituiva `true`. I metodi ricorsivi di `hasItem()` e `getItem()` ricevono ora i valori per copia e trattano come assente un livello mancante; quello di `unsetItem()` scende solo nei livelli esistenti.

#### `Orm/Adapters/AdapterMysql::close()` — errore a ogni chiusura (12.13.1)

`close()` eseguiva `unset(self::$connection)`, ma PHP non consente l'`unset` di una proprietà statica: con una connessione aperta il metodo sollevava sempre `Error: Attempt to unset static property` e la connessione non veniva chiusa. Ora `close()` azzera la connessione.

#### `Orm/BaseClasses/BaseAdapter::ensureConnected()` — nessuna riconnessione dopo `close()` (12.13.1)

La connessione è statica e condivisa da tutti gli adapter, mentre `isConnected` è una proprietà di ogni singola istanza. Dopo una chiusura `isConnected` restava `true` e `ensureConnected()` non riapriva la connessione: le query successive restituivano `null` e le esecuzioni `false` senza sollevare errori. `ensureConnected()` verifica ora anche che la connessione condivisa sia aperta, e `close()` azzera `isConnected`.

#### `Orm/Adapters/AdapterMysql::getLastErrorCode()` — `TypeError` prima della prima operazione (12.13.1)

`PDO::errorCode()` restituisce `null` se sulla connessione non è ancora stata eseguita alcuna operazione, e il metodo, dichiarato `string`, sollevava un `TypeError`. Il metodo restituisce ora `''` in questo caso, e `'-1'` come stringa in assenza di connessione al posto dell'intero `-1`, prima convertito implicitamente.

#### `Orm/Adapters/AdapterMysql::lastInsertIdToDelegateAdapter()` — ID non validi assegnati all'entità (12.13.1)

`DataMapper::insert()` assegnava all'entità l'ID restituito da `lastInsertId()` senza verificarlo: con una tabella senza `AUTO_INCREMENT` l'entità riceveva `id = 0` e al salvataggio successivo veniva inserita una seconda riga; senza connessione riceveva `id = -1` e l'`UPDATE` successivo non trovava alcuna riga ma risultava riuscito; un ID oltre `PHP_INT_MAX` sollevava un `TypeError` non descrittivo. Il metodo solleva ora un'`AdapterException` se l'ID non è un intero positivo o se non c'è connessione.

**File modificati**:
- **`Public/index.php`**: rimossi gli header `Pragma: cache` e `Cache-control: public`
- **`Core/HelperClasses/Dispatcher/ResourceMaker.php`**: il nuovo metodo privato `sendCacheHeaders()` rimuove `Pragma` e imposta `Cache-Control: public` e `Expires` sulle risorse servite
- **`Security/HttpClasses/Authentication.php`**: `checkCsrfToken()` confronta il token con `hash_equals()`
- **`Orm/HelperClasses/DataMapper.php`**: `parseSingleProperty()` rigenera il vettore d'inizializzazione a ogni salvataggio; il nuovo metodo privato `initializationVectorIsRenewable()` mantiene il vettore caricato quando una proprietà cifrata non è inizializzata
- **`Core/HelperClasses/Encryptor.php`**: `createInitializationVector()` usa `random_bytes()`
- **`Core/HelperClasses/Templater.php`**: `generateTemplate()` usa `array_merge($localizator->getTemplateLocaleArray($template), $vars)`
- **`Core/HelperClasses/Localizator.php`**: `getPageLocaleArray()` e `getTemplateLocaleArray()` trattano come vuote le sezioni assenti
- **`Orm/BaseClasses/BaseResultSet.php`**: `convertToBaseEntity()` verifica la presenza della colonna del vettore d'inizializzazione; la decifratura, estratta nel nuovo metodo privato `decryptValue()`, scarta il risultato solo se è `false`
- **`Core/HelperClasses/Dispatcher.php`**: la riscrittura della query string è limitata a `GET` e `HEAD`; gli argomenti vengono analizzati anche per le action senza parametri; il nuovo metodo privato `getCallableArguments()` ripulisce gli elementi vuoti in coda per i `CallableController`
- **`Core/HelperClasses/Dispatcher/ActionArgumentsParser.php`**: `parseActionArguments()` unisce i parametri della query string a quelli del percorso; `convertUrlArgumentsToAssociative()` scarta gli elementi vuoti e ricostruisce le chiavi con parentesi con `parse_str()`; `cleanArrayShift()` sostituito da `removeLeadingEmptyArguments()` e `convertArgumentKey()`
- **`Core/HelperClasses/Dispatcher/RouteResolver.php`**: `parsePath()` rimuove un solo slash finale; `injectDefaultController()` non usa più `array_pop()`; il nuovo metodo privato `buildPathFromParts()` conserva lo slash finale dopo un elemento vuoto
- **`Core/Services/RouterService.php`**: `reloadWithParsedQueryString()` accetta un `Config` opzionale, riscrive la root nel percorso predefinito e gestisce i parametri array tramite i nuovi metodi privati `appendQueryArguments()`, `isScalarList()` e `appendQueryArgument()`
- **`Core/HelperClasses/Session.php`**: `hasItemRecursive()` e `getItemRecursive()` ricevono i valori per copia, `unsetItemRecursive()` scende solo nei livelli esistenti, e tutti e tre partono da `$_SESSION` con la chiave base come primo livello
- **`Orm/Adapters/AdapterMysql.php`**: `close()` azzera la connessione e `isConnected` senza `unset()`; `getLastErrorCode()` restituisce `'-1'` senza connessione e `''` se `PDO::errorCode()` restituisce `null`; `lastInsertIdToDelegateAdapter()` valida l'ID con `FILTER_VALIDATE_INT` e solleva `AdapterException` senza connessione o con un ID non positivo
- **`Orm/BaseClasses/BaseAdapter.php`**: `ensureConnected()` riapre la connessione anche quando quella condivisa è stata chiusa
- **`Tests/Core/HelperClasses/TemplaterTest.php`**: aggiunto `testGenerateTemplateVarsOverrideLocaleLabels()`
- **`Tests/Core/HelperClasses/LocalizatorTest.php`**: aggiunti `testGetPageLocaleArrayWithoutRootCommon()`, `testGetPageLocaleArrayWithoutPagesSection()` e `testGetTemplateLocaleArrayWithoutTemplatesSection()`
- **`Tests/Orm/HelperClasses/DataMapperTest.php`**: `testSaveNewEntityWithEncryptedPropertyOne()`, `testSaveNewEntityWithEncryptedPropertyTwo()` e `testSaveEntityWithNullEncryptedPropertyKeepsNull()` verificano che l'update scriva un vettore nuovo; aggiunto `testUpdatePartiallyLoadedEntityKeepsInitializationVector()`
- **`Tests/Orm/ResultSets/ResultSetMysqlTest.php`**: aggiunti `testFetchWithFalsyEncryptedPropertyValues()` e `testFetchWithEncryptedPropertyWithoutInitializationVectorColumn()`; il `setUp()` registra un `BaseAdapter` di default, perché i test che idratano entità fallivano se eseguiti senza il resto della suite
- **`Tests/Core/HelperClasses/DispatcherTest.php`**: aggiunti `testPostWithQueryStringDoesNotReload()`, `testPathWithTrailingEmptyParameter()`, `testPathWithMultipleTrailingSlashes()`, `testPathWithEmptyValueFollowedByOtherParameters()` e `testPathWithNestedArrayParameters()`
- **`Tests/Core/Services/RouterServiceTest.php`**: aggiunti `testReloadWithParsedQueryStringHandlesArrayValues()`, `testReloadWithParsedQueryStringHandlesNestedArrayValues()` e `testReloadWithParsedQueryStringOnRootPath()`
- **`Tests/Core/HelperClasses/SessionTest.php`**: aggiunto `testReadingMissingNestedItemDoesNotWriteSession()`
- **`Tests/Orm/Adapters/AdapterMysqlTest.php`**: aggiunti `testCloseReleasesConnection()`, `testOperationAfterCloseReconnects()`, `testOperationAfterCloseByAnotherAdapterReconnects()`, `testGetLastErrorCodeBeforeAnyOperation()`, `testLastInsertIdWithoutConnection()` e `testInvalidLastInsertId()`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: firme pubbliche invariate; `RouterService::reloadWithParsedQueryString()` riceve un secondo parametro opzionale.
- **`Public/index.php` dei progetti esistenti**: il file viene copiato nel progetto in installazione e non è aggiornato dall'aggiornamento del framework. Per applicare la correzione rimuovere da `Public/index.php` del progetto le righe `header('Pragma: cache');` e `header('Cache-control: public');`.
- **Cambiamento di comportamento osservabile**: a ogni update di un'entità con proprietà cifrate il vettore d'inizializzazione cambia, e con esso il testo cifrato di tutte le proprietà cifrate della riga.
- **Cambiamento di comportamento osservabile**: nei template generati da `Templater`, a parità di chiave la variabile passata dal codice prevale sulla label di localizzazione.
- **Cambiamento di comportamento osservabile**: le richieste diverse da `GET` e `HEAD` con query string non vengono più reindirizzate; i parametri della query string arrivano all'action insieme a quelli del percorso.
- **Cambiamento di comportamento osservabile**: `Session::hasItem()`, `getItem()` e `unsetItem()` con chiavi annidate non creano più in sessione i livelli inesistenti.
- **Cambiamento di comportamento osservabile**: dopo `close()` la prima operazione di un adapter riapre la connessione, e `lastInsertId()` solleva `AdapterException` invece di restituire `-1` o un ID non positivo. Il salvataggio di un'entità in una tabella senza `AUTO_INCREMENT` fallisce ora con un'eccezione; prima riusciva, ma assegnava all'entità `id = 0` e duplicava la riga al salvataggio successivo.

---

## [11.9.15] - 2026-10-22 - Esempi di Configurazione Non Validi nelle Best Practices

Patch della documentazione che corregge due esempi della sezione "Best Practices" di `docs/configuration-reference.md` che non compilavano. Riporta sulla 11.x la correzione della 12.14.1.

### 📖 Documentazione

#### `docs/configuration-reference.md` — costanti dichiarate con `const` dentro un blocco `if` e con `$_ENV`

L'esempio "Configurazione per Performance" dichiarava `ORM_CACHE`, `LOG_VERBOSE_ACTIVE` e i limiti del log con `const` dentro due blocchi `if (DEVELOPMENT_ENVIRONMENT)`, mentre `const` può essere usata solo al livello più esterno di un file o di un namespace. L'esempio "Gestione Password e Chiavi" indicava come forma corretta `const DATABASE_PASSWORD = $_ENV['DB_PASSWORD'] ?? '';`, ma `const` accetta solo espressioni costanti, e `$_ENV` non lo è. Entrambi gli esempi producevano un errore fatale di compilazione.

Il primo esempio usa ora espressioni costanti su `DEVELOPMENT_ENVIRONMENT` (`const ORM_CACHE = !DEVELOPMENT_ENVIRONMENT;`) e dichiara entrambi i limiti del log, perché `Logger` e `SismaLogger` scelgono l'uno o l'altro in base all'ambiente. Il secondo usa `define()` con `getenv()`, lo stesso schema di `Config/config.php`, con i nomi delle variabili d'ambiente letti dal framework (`DATABASE_PASSWORD`, `ENCRYPTION_PASSPHRASE`).

**File modificati**:
- **`docs/configuration-reference.md`**: corretti gli esempi "Gestione Password e Chiavi" e "Configurazione per Performance" della sezione "Best Practices"

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la modifica riguarda solo la documentazione.

---

## [11.9.14] - 2026-10-17 - Sessione: Richieste Concorrenti, Cookie su Porte Non Standard, Token Anti-Dirottamento; Esclusione di un'Entità nelle Query per Relazione e per Padre

Patch che riporta sul ramo 11.x le correzioni delle versioni 12.8.2 e 12.9.1. Corregge tre difetti di `Session`: la rotazione dell'ID a ogni richiesta disconnetteva l'utente al caricamento di una normale pagina, il cookie di sessione veniva scartato dai browser sulle porte non standard, e il token anti-dirottamento veniva riscritto a ogni richiesta, rendendo `isValidSession()` sempre vero. Corregge inoltre `DependentModel::getOtherEntityCollectionByEntity()` e `SelfReferencedModel::getOtherEntityCollectionByParent()`, che generavano una query su una colonna inesistente; il primo perdeva anche il valore dell'entità esclusa e non accettava `null`.

### 🐛 Bug Fix

#### `Core/HelperClasses/Session::start()` — sessione persa con richieste concorrenti

Ogni richiesta ruotava l'ID con `session_regenerate_id(true)`, che cancella subito la sessione precedente. Il problema non riguarda solo i tab multipli e le chiamate `fetch` in parallelo, ma anche il caso più comune: quando fogli di stile e script passano dal front controller, il browser li richiede in parallelo con lo stesso cookie della pagina. La prima richiesta servita ruota l'ID e cancella la sessione, le altre ricevono una sessione vuota, e il browser conserva il cookie dell'ultima risposta arrivata. L'utente risultava disconnesso già al caricamento di una pagina con un foglio di stile e uno script.

La rotazione a ogni richiesta resta, ma con un periodo di grazia, secondo lo schema indicato dal manuale di PHP per `session_regenerate_id()` e senza un session handler dedicato: `rotate()` crea il nuovo ID con `session_regenerate_id(false)`, che ne eredita i dati, e marca la vecchia sessione con l'istante della rotazione e il nuovo ID (`Session::ROTATED_AT_KEY`, `Session::NEXT_SESSION_ID_KEY`). Una richiesta che si presenta con un ID già ruotato da meno di `Session::ROTATION_GRACE_SECONDS` (30 secondi) viene agganciata alla sessione corrente, seguendo anche più rotazioni consecutive (`followRotation()`), e non ruota di nuovo; oltre il periodo di grazia riceve una sessione vuota, come prima. Entrambe le sessioni esistono quando vengono riaperte, quindi la rotazione funziona anche con `session.use_strict_mode` attivo.

#### `Core/HelperClasses/Session::start()` — cookie scartato sulle porte non standard

Il parametro `domain` del cookie valeva `HTTP_HOST`, che su una porta diversa da 80 e 443 contiene anche la porta (`localhost:8080`): un attributo `Domain` con la porta non è valido e i browser scartavano il cookie, per cui il login non funzionava in sviluppo né in qualunque installazione su porta non standard. Anche senza porta, un `Domain` esplicito estende il cookie a tutti i sottodomini. `domain` non viene più impostato: il cookie resta legato all'host esatto che l'ha emesso.

#### `Core/HelperClasses/Session::start()` — token anti-dirottamento riscritto a ogni richiesta

`start()` registrava a ogni richiesta l'impronta di `User-Agent` e indirizzo IP del client corrente, e `isValidSession()` la confrontava con l'impronta della stessa richiesta: il confronto era sempre vero e non poteva rilevare una sessione usata da un altro client. Il token viene ora registrato solo alla creazione della sessione.

#### `Orm/ExtendedClasses/DependentModel::getOtherEntityCollectionByEntity()` e `Orm/ExtendedClasses/SelfReferencedModel::getOtherEntityCollectionByParent()` — condizione di esclusione sulla colonna `id_id`

La condizione che esclude l'entità passata veniva aggiunta con `appendCondition('id', ComparisonOperator::notEqual, Placeholder::placeholder, true)`. Il quarto parametro indica una foreign key, il cui nome colonna riceve il suffisso `Id` (`NotationManager::convertPropertyNameToColumnName()`): la condizione diventava `id_id <> ?`, su una colonna che nella tabella non esiste, e la query falliva con un errore SQL. La condizione è ora generata sulla colonna `id`, come in `BaseModel::getOtherEntityCollection()`.

#### `Orm/ExtendedClasses/DependentModel::getOtherEntityCollectionByEntity()` — valore dell'entità esclusa perso

Quando `$baseEntity` era valorizzata, il suo valore e il suo tipo sostituivano gli array `$bindValues` e `$bindTypes` invece di esservi aggiunti: la query aveva due placeholder (`id <> ? AND ..._id = ?`) e un solo valore, con un errore sul numero dei parametri o, a seconda del driver, l'entità di riferimento legata al placeholder dell'esclusione. I due valori sono ora entrambi legati, nell'ordine dei placeholder.

#### `Orm/ExtendedClasses/DependentModel::getOtherEntityCollectionByEntity()` — `null` non accettato

Il metodo prevede un ramo per `$baseEntity === null`, che genera la condizione `..._id IS NULL`, ma il parametro era dichiarato `BaseEntity`: passare `null` sollevava un `TypeError` prima di eseguire il metodo, e il ramo non era raggiungibile. Il parametro è ora `?BaseEntity $baseEntity = null`, come `$parentEntity` in `SelfReferencedModel::getOtherEntityCollectionByParent()`.

I test esistenti verificavano solo il numero delle chiamate ad `appendCondition()`, senza controllarne gli argomenti né i valori passati a `DataMapper::find()`. Inoltre `testGetOtherEntityCollectionByEntityWithNullEntity()`, nonostante il nome, passava un'entità invece di `null`.

### 📖 Documentazione

#### `docs/security.md` — costanti di sessione e CSRF inesistenti

La sezione "Configurazione Sicurezza Produzione" elencava le costanti `SESSION_COOKIE_SECURE`, `SESSION_COOKIE_HTTPONLY`, `SESSION_COOKIE_SAMESITE`, `CSRF_TOKEN_NAME` e `CSRF_TOKEN_EXPIRY`, che il framework non definisce né legge. Al loro posto ci sono ora le sezioni "Cookie di Sessione", "Rotazione dell'ID di Sessione" e "Protezione CSRF", che descrivono i parametri effettivamente impostati da `Session::start()` e il funzionamento di `Authentication::checkCsrfToken()`. Anche l'esempio di `getSimpleRandomToken()` salvava il token CSRF in `$_SESSION['csrf_token']`, mentre `checkCsrfToken()` lo cerca in `csrfToken`, quindi un'applicazione che seguiva l'esempio non superava mai il controllo. L'esempio usa ora `Session::setItem('csrfToken', ...)`. Corretto anche il token d'esempio, lungo 40 caratteri invece di 32.

**File modificati**:
- **`Core/HelperClasses/Session.php`**: `start()` non imposta più `domain`, ruota con periodo di grazia e registra il token solo se assente; aggiunti i metodi privati `followRotation()` e `rotate()` e le costanti pubbliche `ROTATION_GRACE_SECONDS`, `ROTATED_AT_KEY` e `NEXT_SESSION_ID_KEY`
- **`Orm/ExtendedClasses/DependentModel.php`**: `getOtherEntityCollectionByEntity()` genera la condizione di esclusione sulla colonna `id`, aggiunge valore e tipo di `$baseEntity` ai bind invece di sostituirli e accetta `?BaseEntity $baseEntity = null`
- **`Orm/ExtendedClasses/SelfReferencedModel.php`**: `getOtherEntityCollectionByParent()` genera la condizione di esclusione sulla colonna `id`
- **`Tests/Core/HelperClasses/SessionTest.php`**: `testSessionRegenerateIdInvalidatesPreviousId()` sostituito da `testSessionRotationKeepsDataAlongLegitimateChain()`, `testStaleSessionIdWithinGracePeriodFollowsCurrentSession()` e `testStaleSessionIdAfterGracePeriodGetsEmptySession()`; aggiunti `testSessionCookieIsBoundToExactHost()` e `testSessionTokenIsBoundToFirstRequest()`. I test sul periodo di grazia, sul cookie e sul token falliscono contro l'implementazione precedente
- **`Tests/Orm/ExtendedClasses/DependentModelTest.php`**: `testGetOtherEntityCollectionByEntity()` e `testGetOtherEntityCollectionByEntityWithNullEntity()` verificano gli argomenti di ogni chiamata ad `appendCondition()` e i valori e i tipi passati a `find()`; il secondo passa ora `null`. Entrambi falliscono contro l'implementazione precedente
- **`Tests/Orm/ExtendedClasses/SelfReferencedModelTest.php`**: `testGetOtherEntityCollectionByParent()` verifica gli argomenti di `appendCondition()` e di `find()`; aggiunto `testGetOtherEntityCollectionByParentWithNullParent()`. Entrambi falliscono contro l'implementazione precedente
- **`docs/security.md`**: sostituite le costanti inesistenti con le sezioni "Cookie di Sessione", "Rotazione dell'ID di Sessione" e "Protezione CSRF"; corretto l'esempio di `getSimpleRandomToken()`
- **`docs/orm.md`**: documentati `getOtherEntityCollectionByEntity()` nella sezione "Metodi per Relazioni" e `getOtherEntityCollectionByParent()` nella sezione "Query Gerarchiche"
- **`docs-phpdoc/`**: rigenerazione completa. Oltre alle pagine di `Session` (nuove costanti pubbliche), `DependentModel` e `SelfReferencedModel` (firma di `getOtherEntityCollectionByEntity()`), si allineano al codice le pagine non rigenerate dalle patch precedenti: `Filter`, `BaseController`, `BaseForm`, `RenderService`, `SelfReferencedEnumeration`, `MultipleSelfReferencedEnumeration`, `BaseCommand` e i comandi console, insieme all'indice di ricerca e al report delle deprecazioni

### ✅ Backward Compatibility

- **Nessun Breaking Change per le chiamate**: sono state aggiunte solo costanti pubbliche a `Session`; la firma di `getOtherEntityCollectionByEntity()` passa da `BaseEntity $baseEntity` a `?BaseEntity $baseEntity = null`, un allargamento compatibile con tutte le chiamate esistenti.
- **Sottoclassi che ridefiniscono `getOtherEntityCollectionByEntity()`**: un override che dichiara ancora `BaseEntity $baseEntity` restringe il tipo del parametro e PHP lo rifiuta con un errore fatale al caricamento della classe; va allineato a `?BaseEntity $baseEntity = null`.
- **Cambiamento di comportamento osservabile — rotazione**: una richiesta concorrente con un cookie appena superato ritrova la sessione corrente invece di riceverne una vuota; un ID ruotato resta utilizzabile per al massimo 30 secondi, invece di diventare subito inutilizzabile.
- **Cambiamento di comportamento osservabile — cookie**: il cookie di sessione non ha più l'attributo `Domain` e non viene inviato ai sottodomini dell'host che l'ha emesso. Un'applicazione che condivideva la sessione tra sottodomini deve impostare `domain` con un override di `Session`.
- **Cambiamento di comportamento osservabile — token**: `isValidSession()` restituisce `false` quando `User-Agent` o indirizzo IP del client sono cambiati dall'apertura della sessione (per esempio un dispositivo mobile che cambia rete). Il framework non chiama `isValidSession()`: il comportamento cambia solo per le applicazioni che la usano.
- **Cambiamento di comportamento osservabile — query di esclusione**: `getOtherEntityCollectionByEntity()` e `getOtherEntityCollectionByParent()`, che prima fallivano con un errore SQL, restituiscono ora le entità attese.

---

## [11.9.13] - 2026-10-13 - Proprietà Cifrate con Valore Nullo

Patch che riporta sul ramo 11.x la correzione della versione 12.8.1: permette di salvare e leggere un'entità con una proprietà cifrata facoltativa che vale `null`; fino alla 11.9.12 entrambe le operazioni sollevavano un `TypeError`.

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

## [11.9.12] - 2026-10-04 - Codice d'Uscita della Console, Testo d'Aiuto Solo su Richiesta e Correzioni alla Barra di Debug

Patch che riporta sul ramo 11.x le correzioni delle versioni 12.4.1 e 12.4.2: il comando `sisma` esce con un codice diverso da zero quando un comando fallisce, il testo d'aiuto dei comandi viene stampato solo con l'opzione `--help`, e la barra di debug non eredita più la tipografia della pagina e apre i pannelli al primo click. Vengono inoltre rimossi due asset della barra di debug non più utilizzati.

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
- **`Console/sisma`**: il valore restituito da `CommandDispatcher::run()` determina il codice d'uscita
- **`Console/BaseClasses/BaseCommand.php`**: `run()` chiama `configure()` solo con `--help` e stampa un suggerimento in caso di fallimento
- **`Console/HelperClasses/CommandDispatcher.php`**: messaggio d'uso aggiornato
- **`Structural/Templates/debugBar.tpl`**: aggiunte le proprietà tipografiche descritte sopra; il toggle dei pannelli usa `getComputedStyle(targetDebugBarBody).display` invece di `targetDebugBarBody.style.display`
- **`Structural/Assets/css/debugBar.css`**, **`Structural/Assets/javascript/jquery.debugBar.js`**: eliminati
- **`Tests/Core/HelperClasses/DispatcherTest.php`**: `testStructuralFileFopen()` richiede `/svg/logo.svg` invece di `/css/debugBar.css`
- **`Tests/Console/Commands/UpgradeCommandTest.php`**, **`Tests/Console/Commands/InstallationCommandTest.php`**, **`Tests/Console/Commands/ScaffoldCommandTest.php`**: i test sul testo d'aiuto impostano l'opzione `help`; `InstallationCommandTest::testExecuteWithMissingProjectName()` verifica ora l'assenza del blocco d'aiuto e la presenza del suggerimento; aggiunti a `ScaffoldCommandTest` i test `testFailedExecutionShowsHelpHintWithoutUsage()` e `testHelpOptionDoesNotExecuteCommand()`, ed estesa `testSuccessfulExecution()` per verificare l'assenza del testo d'aiuto

### ✅ Backward Compatibility

- **Nessun Breaking Change**: nessuna firma pubblica è cambiata; `configure()` resta astratto e i comandi dei moduli non richiedono modifiche.
- **Cambiamento di comportamento osservabile**: il testo d'aiuto di un comando non viene più stampato a ogni esecuzione, ma solo con `--help`. Chi lanciava un comando senza argomenti per leggerne l'uso deve ora aggiungere `--help`.
- **Cambiamento di comportamento osservabile**: un comando che fallisce restituendo `false` fa uscire `sisma` con codice 1 invece di 0. Gli script che invocano `sisma` vedono ora i fallimenti che prima venivano ignorati.
- **Cambiamento di comportamento osservabile**: la barra di debug, visibile solo in ambiente di sviluppo, non eredita più font, dimensione e interlinea dalla pagina.
- **Asset rimossi**: gli URL `/css/debugBar.css` e `/javascript/jquery.debugBar.js` non sono più serviti dagli asset strutturali. Non erano documentati né usati dal framework; un'applicazione che li includesse esplicitamente nel proprio layout riceverà ora un 404.

---

## [11.9.11] - 2026-09-08 - Correzione Import Mancante in MultipleSelfReferencedEnumeration

Patch che corregge un fatal error latente nel trait `MultipleSelfReferencedEnumeration`: il metodo `getChoiceByMultipleParent()` dichiara il parametro `Language $language`, ma il file non importava la classe `SismaFramework\Core\Enumerations\Language`.

### 🐛 Bug Fix

#### `Core/Traits/MultipleSelfReferencedEnumeration::getChoiceByMultipleParent()` — `Language` referenziata senza `use`, fatal error a runtime

Qualunque enum concreto che usa questo trait e richiama `getChoiceByMultipleParent()` incontra un `Error: Class "SismaFramework\Core\Traits\Language" not found` a runtime, perché PHP risolve i tipi non importati nel namespace corrente (`Core\Traits`) invece che in quello reale della classe (`Core\Enumerations`). Il difetto è passato inosservato perché nessun enum in questa codebase (né applicativo né di test) usa attualmente il trait — copertura di test pari a zero su questo metodo.

Aggiunta la dichiarazione `use SismaFramework\Core\Enumerations\Language;` in testa al file.

**File modificati**:
- **`Core/Traits/MultipleSelfReferencedEnumeration.php`**: aggiunto `use SismaFramework\Core\Enumerations\Language;`

### ✅ Backward Compatibility

- **Nessun Breaking Change**: la firma pubblica del metodo non cambia; viene risolto un fatal error che rendeva il metodo inutilizzabile in qualsiasi enum concreto.

---

## [11.9.10] - 2026-09-08 - Correzione Rilevamento Foreign Key Null in buildPropertiesConditions()

Patch che corregge un difetto di `DependentModel::buildPropertiesConditions()`, il metodo che traduce le proprietà passate ai metodi di ricerca su relazione (`countEntityCollectionByEntity()`, `getEntityCollectionByEntity()`, `deleteEntityCollectionByEntity()`, i finder magici generati da `__call()`) in condizioni SQL: per una proprietà foreign key (dichiarata come sottoclasse di `ReferencedEntity`) valorizzata con `null`, il metodo generava una condizione sulla colonna sbagliata, priva del suffisso `Id` richiesto dalla convenzione di naming dell'ORM.

### 🐛 Bug Fix

#### `Orm/ExtendedClasses/DependentModel::buildPropertiesConditions()` — ricerca per foreign key null risolta sulla colonna sbagliata

Il quarto parametro di `Query::appendCondition()` (`bool $foreignKey`) indica all'adapter se il nome colonna va risolto con il suffisso `Id` (`NotationManager::convertPropertyNameToColumnName($name, true)`, es. `relatedEntity` → `related_entity_id`) invece che come proprietà scalare (`relatedEntity` → `related_entity`). `buildPropertiesConditions()` determinava questo flag con `$propertyValue instanceof ReferencedEntity` — un controllo sul valore a runtime, non sul tipo dichiarato della proprietà. Per qualunque proprietà foreign key interrogata con valore `null` (il caso d'uso esplicito di una ricerca "dove la relazione è assente"), `null instanceof ReferencedEntity` è sempre `false`, indipendentemente dal tipo dichiarato della proprietà sull'entità: il metodo trattava quindi la colonna come se fosse scalare, generando una condizione `WHERE related_entity IS NULL` invece di `WHERE related_entity_id IS NULL` — una colonna che nella tabella non esiste, con conseguente errore SQL a runtime per qualunque ricerca su una foreign key nullable valorizzata a `null`.

`buildPropertiesConditions()` determina ora se una proprietà è una foreign key leggendo il tipo dichiarato tramite `ReflectionProperty::getType()` e `is_subclass_of(..., ReferencedEntity::class)`, indipendentemente dal valore effettivo — corretto sia per il ramo `null` che per quello non-null, ed eliminando la necessità di istanziare una seconda volta `ReflectionProperty` nel ramo non-null (già usata per calcolare `$bindTypes`).

Nessun test esistente copriva questo percorso: `testCountEntityCollectionByEntityWithNullEntity` e `testCountEntityCollectionByEntityAndBuiltinPropertyWithNull` invocano già `countEntityCollectionByEntity()` con valore `null` su una proprietà foreign key, ma verificano solo che `appendCondition()` venga chiamato, senza asserire il valore del quarto parametro.

**File modificati**:
- **`Orm/ExtendedClasses/DependentModel.php`**: `buildPropertiesConditions()`, il rilevamento foreign key usa ora `is_subclass_of($reflectionProperty->getType()->getName(), ReferencedEntity::class)` invece di `$propertyValue instanceof ReferencedEntity`, in entrambi i rami (null e non-null)
- **`Tests/Orm/ExtendedClasses/DependentModelTest.php`**: aggiunto `testBuildPropertiesConditionsPassesCorrectFourthParameterForNullForeignKeyValue()`, che invoca `countEntityCollectionByEntity()` con `null` su una proprietà `?ReferencedEntity` e asserisce che il quarto parametro di `appendCondition()` sia `true`; fallisce contro l'implementazione precedente

### ✅ Backward Compatibility

- **Nessun Breaking Change**: `buildPropertiesConditions()` è `protected` e non fa parte del contratto pubblico consumato direttamente dalle applicazioni; nessuna firma è cambiata.
- **Cambiamento di comportamento osservabile**: le ricerche per proprietà foreign key nullable valorizzate a `null` (via `countEntityCollectionByEntity()`/`getEntityCollectionByEntity()`/`deleteEntityCollectionByEntity()` o i finder magici equivalenti), che prima fallivano con un errore SQL per colonna inesistente, ora restituiscono il risultato corretto.

---

## [11.9.8] - 2026-08-27 - Correzione Bug in appendItem() e Rafforzamento della Sicurezza delle Sessioni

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

## [11.9.8] - 2026-08-11 - Correzione Firma getParent() in SelfReferencedEnumeration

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

## [11.9.7] - 2026-08-05 - Ripristino della Propagazione dell'Istanza Debugger Condivisa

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

## [11.9.6] - 2026-08-01 - Correzione Gestione Valori Non Stringa in Filter::customFilter()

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

## [11.9.5] - 2026-07-23 - Correzione Corruzione Slug Numerici nel Dispatch verso CallableController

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

## [11.9.4] - 2026-07-18 - Correzione Permessi Cache/Logs/filesystemMedia Mai Applicati in Installazione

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

## [11.9.3] - 2026-07-13 - Buffer-Involucro per il Recovery degli Errori Residui in Sviluppo

Patch che completa la correzione avviata in 11.9.2. La guardia `headers_sent()` introdotta in quella release per evitare la cascata di pagine d'errore duplicate in produzione impediva, come effetto collaterale non voluto, anche la visualizzazione della pagina di dettaglio per i warning residui in ambiente di sviluppo: da quando `RenderService` scarica realmente l'output a fine rendering (11.9.1), all'avvio della shutdown function registrata da `registerNonThrowableErrorHandler()` (che PHP esegue solo alla terminazione effettiva dello script) gli header risultavano ormai quasi sempre già inviati per qualunque richiesta completata con successo, facendo uscire la guardia prima ancora di controllare l'ambiente. Il risultato era la contraddizione esplicitamente esclusa dal changelog 11.9.2: un warning residuo, anche in sviluppo, non generava più `visibleError`.

### 🐛 Bug Fix

#### `Core/HelperClasses/ErrorHandler::registerNonThrowableErrorHandler()` — warning residui non mostravano più la pagina di dettaglio in sviluppo

La causa non era l'ordine dei controlli nella shutdown function, ma il fatto che il contenuto della risposta fosse già stato scaricato per davvero (quindi irrecuperabile) ben prima che la shutdown function avesse la possibilità di intervenire. PHP mantiene invece aperti i buffer di output durante l'esecuzione delle shutdown function, scaricandoli automaticamente solo al termine di tutte — la stessa proprietà su cui si basava implicitamente il comportamento (corretto) precedente alla chiusura esplicita del buffer introdotta in 11.9.1.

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

## [11.9.2] - 2026-07-04 - Correzione Ordine `http_response_code()`/Flush e Cascata di Pagine d'Errore Duplicate

Patch che corregge due difetti resi visibili dalla chiusura esplicita del buffer introdotta in 11.9.1: impostare il codice di risposta HTTP dopo aver già scaricato l'output al client, e una shutdown function che non distingueva un errore fatale reale da un semplice warning residuo né verificava se una risposta fosse già stata inviata.

### 🐛 Bug Fixes

#### `Core/Services/RenderService` — `http_response_code()` impostato dopo l'invio dell'output

Da quando `BufferManager::flush()` chiude realmente tutti i livelli di buffer del framework fino al floor (11.9.1), invocarlo durante il rendering scarica per davvero il contenuto al client, gli header compresi. `generateView()`, `generateData()` e `generateJson()` costruivano però l'oggetto `Response` — il cui costruttore chiama `http_response_code()` per impostare il codice desiderato (es. `500` per una pagina d'errore) — solo *dopo* aver chiamato `BufferManager::flush()`. A quel punto gli header erano già stati inviati, e PHP generava il warning `http_response_code(): Cannot set response code - headers already sent (output started at .../BufferManager.php:55)`.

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

## [11.9.1] - 2026-07-04 - Correzione Dispatcher e Gestione Livelli di Buffer

Patch che corregge tre problemi: uno nella risoluzione dei parametri del costruttore in `ControllerFactory`, uno nella pulizia dei livelli di output buffering in `BufferManager`, e uno nella chiusura esplicita del buffer di rendering in `RenderService`. Quest'ultima correzione ha permesso di eliminare un workaround diventato necessario nella suite di test e ha reso visibili due difetti preesistenti che il workaround mascherava.

### 🐛 Bug Fixes

#### `Core/HelperClasses/Dispatcher/ControllerFactory::createController()` — Risoluzione errata dei parametri del costruttore

La condizione che decide se istanziare il controller iniettando direttamente `DataMapper` e `Debugger` verificava solo che il primo parametro del costruttore fosse di tipo `DataMapper`, senza controllare né il numero complessivo di parametri né il tipo del secondo. Un controller con un solo parametro `DataMapper` veniva quindi trattato come se accettasse anche un secondo parametro `Debugger` (passato comunque da `new $controllerClassName($this->dataMapper, $this->debugger)`), causando un `ArgumentCountError` a runtime; viceversa un costruttore con `DataMapper` seguito da un parametro di tipo diverso da `Debugger` veniva iniettato in modo scorretto.

La condizione ora distingue esplicitamente tre casi validi per l'iniezione diretta: nessun parametro, un solo parametro di tipo `DataMapper`, oppure esattamente due parametri di tipo `DataMapper` e `Debugger` in quest'ordine. In ogni altro caso i parametri vengono risolti tramite `resolveConstructorArguments()`, come già avveniva.

**File modificati**:
- **`Core/HelperClasses/Dispatcher/ControllerFactory.php`**: `createController()` verifica numero e tipo dei parametri prima di procedere all'iniezione diretta

#### `Core/HelperClasses/BufferManager` — Livelli di buffer non ripuliti in caso di errore

`clear()` e `flush()` agivano su un solo livello di buffering (`ob_clean()`/`ob_flush()`), assumendo implicitamente che ne fosse stato aperto al massimo uno con `start()`. Quando più livelli di buffer risultavano attivi contemporaneamente (ad esempio in seguito a un errore che aveva impedito la chiusura di un livello precedente), solo il livello più interno veniva ripulito, lasciando gli altri livelli — con il relativo contenuto residuo — attivi.

Aggiunta la proprietà statica `$baseLevel`, che memorizza il livello di `ob_get_level()` rilevato al primo utilizzo della classe (`ensureBaseLevel()`, invocato da `start()`, `clear()` e `flush()`). `clear()` e `flush()` ora iterano con `ob_end_clean()`/`ob_end_flush()` finché il livello corrente resta superiore a questo livello di base, ripulendo tutti i livelli di buffer aperti dal framework senza intaccare eventuale buffering preesistente all'esterno (es. quello del web server).

**File modificati**:
- **`Core/HelperClasses/BufferManager.php`**: aggiunta `$baseLevel` e `ensureBaseLevel()`; `clear()` e `flush()` ripuliscono tutti i livelli di buffer sopra il livello di base tramite `ob_end_clean()`/`ob_end_flush()`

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

- **Nessun Breaking Change**: le firme pubbliche di `ControllerFactory::createController()`, `BufferManager` e `RenderService` restano invariate; le correzioni intervengono solo sulla logica interna.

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
