# Installazione e Configurazione

Questa guida ti accompagnerà passo dopo passo nell'installazione e nella configurazione di un nuovo progetto con SismaFramework.

## Prerequisiti

Prima di iniziare, assicurati che il tuo ambiente di sviluppo soddisfi i seguenti requisiti:

* **PHP 8.3** o superiore.
* **Composer** per la gestione delle dipendenze.
* Un web server come **Apache** o **Nginx**.
  * Per Apache, è necessario che il modulo `mod_rewrite` sia abilitato.
* Un database **MySQL** o **MariaDB**.
* **Git** installato sulla tua macchina.

## Procedura di Installazione

L'approccio consigliato per includere SismaFramework nel tuo progetto è tramite **Git submodule**. Questo ti permette di mantenere il codice del framework separato dal tuo codice applicativo, facilitando gli aggiornamenti futuri.

SismaFramework offre **due metodi di installazione**:

1. **Installazione automatica tramite CLI** (consigliato)
2. **Installazione manuale**

---

## Metodo 1: Installazione Automatica (CLI)

Il metodo più rapido e sicuro per configurare un nuovo progetto è utilizzare il comando di installazione fornito dal framework.

### Passo 1: Crea il progetto e aggiungi il framework

```bash
mkdir il-mio-progetto
cd il-mio-progetto
git init
git submodule add https://github.com/valentinodelapa/SismaFramework.git
```

### Passo 2: Esegui il comando di installazione

> **Nota sul comando `sisma`**
> A partire dalla versione 11.5.0, lo script include lo shebang `#!/usr/bin/env php` ed è affiancato da un wrapper `sisma.bat` per Windows. Questo consente di invocarlo direttamente come:
> ```bash
> sisma install NomeDelProgetto
> ```
> Se il comando non è nel `PATH` o i permessi di esecuzione non sono stati impostati, usa la forma esplicita:
> ```bash
> php SismaFramework/Console/sisma install NomeDelProgetto
> ```

```bash
sisma install NomeDelProgetto
```

Questo comando creerà automaticamente:
- La cartella `Config/` con il file `configFramework.php` pre-configurato con il nome del progetto e il file `bootstrap.php`, che carica la configurazione del progetto e `vendor/autoload.php` (vedi [Bootstrap del Progetto](configuration-reference.md#bootstrap-del-progetto-e-configurazioni-dei-moduli))
- La cartella `Public/` con `index.php` configurato (path dell'autoloader aggiornati automaticamente) e il relativo `.htaccess`
- Il file `.htaccess` nella root del progetto, che indirizza le richieste alla cartella `Public/`
- Le cartelle `Cache/`, `Logs/` e `filesystemMedia/` con permessi **0777** (lettura, scrittura, esecuzione per tutti)
- Il file `composer.json` del progetto, che richiede la libreria PSR-3 per il logging standard
- Il modulo applicativo, con il nome del progetto (`NomeDelProgetto/Application/`), registrato in `MODULE_FOLDERS` e con le sottocartelle per controller, model, entità, fixture, viste, form, asset, localizzazioni, permessi, voter, enumerazioni e template
- Nel modulo, un `HomeController` che risponde alla home (`DEFAULT_PATH` vale `home`) e mostra le pagine di errore e di notifica, con le viste `home/index`, `home/error` e `home/notify`, e il file di localizzazione della lingua configurata (`Locales/it_IT.json`) con le label di queste viste. `Public/index.php` passa `HomeController` a `ErrorHandler::handleBaseException()` (vedi [Pagine di Errore del Progetto](error-handling-and-logging.md#pagine-di-errore-del-progetto))

Il nome del progetto diventa il namespace del modulo applicativo: può contenere solo lettere, cifre e underscore, e non può iniziare con una cifra (ad esempio `MioProgetto`, non `mio-progetto`).

#### Configurazione Interattiva del Database

Il comando di installazione supporta la **configurazione interattiva** dei parametri del database relazionale (ORM) e di quello non relazionale (ODM), gestiti tramite due domande indipendenti: puoi configurare uno, l'altro, entrambi o nessuno, in base a cosa usa effettivamente il tuo progetto. Se non vengono passati parametri da riga di comando né rilevate variabili d'ambiente già impostate, il sistema chiede interattivamente:

```
Installing SismaFramework project: MyProject

Relational Database Configuration (ORM, optional)
Press Enter to skip each field or use defaults.

Is there a relational database to configure? [y/N]: y
Database Host [127.0.0.1]: localhost
Database Port [3306]: 3306
Database Name []: myproject_db
Database Username []: root
Database Password: ********

Non-Relational Database Configuration (ODM, optional)
Press Enter to skip each field or use defaults.

Is there a non-relational database to configure? [y/N]: y
Database Host [127.0.0.1]: localhost
Database Port [27017]: 27017
Database Name []: myproject_documents
Database Username []: root
Database Password: ********

Creating project structure...
```

**Note sulla configurazione interattiva:**
- La password viene inserita in modo nascosto (su Linux/macOS)
- È possibile premere Invio per accettare i valori predefiniti
- Rispondere "N" a una delle due domande salta solo quella configurazione (es. puoi configurare solo l'ODM se non usi un database relazionale)
- Se vengono rilevate variabili d'ambiente `ORM_DATABASE_*` e/o `ODM_DATABASE_*` già impostate (es. da un `env_file` Docker), la rispettiva domanda viene saltata automaticamente: `Config/configFramework.php` legge quei valori tramite `getenv()` a runtime, quindi non serve scriverli nel file
- `--skip-db` salta completamente entrambe le configurazioni (nessuna richiesta interattiva)

#### Opzioni da Riga di Comando

Se preferisci evitare la configurazione interattiva, puoi passare i parametri direttamente da riga di comando, separatamente per ORM e ODM:

```bash
sisma install NomeDelProgetto \
  --db-host=localhost \
  --db-name=mio_database \
  --db-user=root \
  --db-pass=password \
  --db-port=3306 \
  --odm-host=localhost \
  --odm-name=mio_database \
  --odm-user=root \
  --odm-pass=password \
  --odm-port=27017
```

**Opzioni:**
- `--force` - Forza la sovrascrittura di file esistenti
- `--skip-db` - Salta completamente la configurazione database (nessuna richiesta interattiva)
- `--db-host=HOST` - Host del database relazionale/ORM (default: 127.0.0.1)
- `--db-name=NAME` - Nome del database relazionale/ORM
- `--db-user=USER` - Username del database relazionale/ORM
- `--db-pass=PASS` - Password del database relazionale/ORM
- `--db-port=PORT` - Porta del database relazionale/ORM (default: 3306)
- `--odm-host=HOST` - Host del database non relazionale/ODM (default: 127.0.0.1)
- `--odm-name=NAME` - Nome del database non relazionale/ODM
- `--odm-user=USER` - Username del database non relazionale/ODM
- `--odm-pass=PASS` - Password del database non relazionale/ODM
- `--odm-port=PORT` - Porta del database non relazionale/ODM (default: 27017)

Le due configurazioni sono indipendenti: puoi passare solo le opzioni `--db-*` (progetto solo ORM), solo le `--odm-*` (progetto solo ODM/MongoDB), entrambe, o nessuna (in tal caso, se non ci sono variabili d'ambiente rilevate, verrà comunque chiesta la configurazione interattiva per la parte mancante, salvo `--skip-db`).

**Esempi:**

```bash
# Installazione con configurazione interattiva (default)
sisma install BlogPersonale

# Installazione senza configurazione database
sisma install BlogPersonale --skip-db

# Installazione con solo database relazionale (MySQL/MariaDB)
sisma install BlogPersonale \
  --db-host=localhost \
  --db-name=blog_db \
  --db-user=root \
  --db-pass=mypassword

# Installazione con solo database non relazionale (MongoDB)
sisma install BlogPersonale \
  --odm-name=blog_documents \
  --odm-user=root \
  --odm-pass=mypassword
```

#### Comportamento con File Esistenti

Se esegui il comando `install` in una directory dove `Config/configFramework.php` esiste già, il comando **fallirà** per proteggere da sovrascritture accidentali. Un `Config/bootstrap.php` già presente viene lasciato invariato. Per forzare la sovrascrittura, usa l'opzione `--force`:

```bash
sisma install MyProject --force
```

⚠️ **Attenzione:** L'opzione `--force` sovrascriverà tutti i file di configurazione esistenti, compreso `Config/bootstrap.php` con le configurazioni dei moduli che vi hai aggiunto. Usala solo se sei sicuro.

#### Note sui Permessi delle Cartelle

Le cartelle `Cache/`, `Logs/` e `filesystemMedia/` vengono create con **permessi 0777** (rwxrwxrwx) per garantire che il web server possa scrivere log e file temporanei.

Se il tuo ambiente richiede permessi più restrittivi per motivi di sicurezza, puoi modificarli manualmente dopo l'installazione:

```bash
# Per ambienti multi-utente più sicuri
chmod 755 Cache Logs filesystemMedia
```

### Passo 3: Installa le dipendenze

Nella root del progetto, installa le dipendenze del `composer.json` generato:

```bash
composer install
```

`Config/bootstrap.php` carica l'autoloader di Composer del progetto (`vendor/autoload.php`). Le dipendenze di sviluppo del framework, come PHPUnit, servono solo a chi contribuisce al framework: non serve eseguire `composer install` nella cartella `SismaFramework`.

### Passo 4: Configura il Web Server

Con Apache non serve altro: il comando di installazione copia il `.htaccess` della root, che indirizza tutte le richieste a `Public/`, e quello di `Public/`, che le passa a `index.php`. Il routing legge il percorso dall'URL della richiesta (`REQUEST_URI`). Con `mod_rewrite` abilitato, la tua applicazione è ora pronta! ✅

Con Nginx, imposta `Public/` come document root e inoltra a `index.php` le richieste che non corrispondono a un file:

```nginx
root /percorso/del/progetto/Public;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

---

## Metodo 2: Installazione Manuale

Se preferisci configurare manualmente il progetto, segui questi passaggi.

### Passo 1: Crea il tuo progetto e aggiungi il framework

1. Crea la cartella principale per il tuo nuovo progetto e inizializza un repository Git:

   ```bash
   mkdir il-mio-progetto
   cd il-mio-progetto
   git init
   ```

2. Aggiungi SismaFramework come submodule:

   ```bash
   git submodule add https://github.com/valentinodelapa/SismaFramework.git
   ```

   Questo creerà una cartella `SismaFramework` all'interno del tuo progetto.

3. Installa nella root del progetto la libreria PSR-3, l'unica dipendenza del framework, che crea il `composer.json` del progetto e l'autoloader `vendor/autoload.php` caricato da `Config/bootstrap.php`:

   ```bash
   composer require psr/log
   ```

### Passo 2: Prepara la struttura del progetto

Per garantire che gli aggiornamenti del framework non sovrascrivano le tue configurazioni, devi copiare il file di configurazione del framework, il file di bootstrap e la cartella `Public` dalla libreria alla root del tuo progetto. Il file di configurazione va copiato come `Config/configFramework.php`; gli altri file di `SismaFramework/Config/` (come `openssl.cnf`) restano nel modulo, da cui il framework li legge.

```bash
mkdir Config
cp SismaFramework/Config/config.php Config/configFramework.php
cp SismaFramework/Config/bootstrap.php Config/bootstrap.php
cp -R SismaFramework/Public/ .
cp SismaFramework/.htaccess .
```

Nel bootstrap copiato sostituisci `'config.php'` con `'configFramework.php'`, così che carichi la configurazione del progetto:

```bash
sed -i "s/'config.php'/'configFramework.php'/" Config/bootstrap.php
```

Nel file copiato sostituisci il namespace del modulo con quello del progetto, cioè la riga `namespace SismaFramework\Config;` con `namespace Config;`:

```bash
sed -i 's/^namespace SismaFramework\\Config;/namespace Config;/' Config/configFramework.php
```

Il framework cerca ogni costante prima nel namespace `Config` (il tuo file) e poi in `SismaFramework\Config` (il file del modulo, che fornisce i valori di default): lasciando il namespace del modulo le costanti verrebbero dichiarate due volte. Vedi [Configurazione del Progetto e Valori di Default](configuration-reference.md#configurazione-del-progetto-e-valori-di-default).

Crea le cartelle necessarie con i permessi appropriati:

```bash
mkdir Cache Logs filesystemMedia
chmod 777 Cache Logs filesystemMedia  # 0777 = rwxrwxrwx (tutti possono leggere, scrivere, eseguire)
```

**Nota:** I permessi 0777 sono necessari affinché il web server possa scrivere log e file temporanei. Per ambienti più sicuri, considera l'uso di permessi più restrittivi (es. 0755) se il web server ha lo stesso proprietario delle cartelle.

La struttura della tua cartella di progetto dovrebbe ora essere simile a questa:

```
il-mio-progetto/
├── Cache/
├── .htaccess
├── Config/
│   ├── bootstrap.php
│   └── configFramework.php
├── Logs/
├── Public/
│   ├── .htaccess
│   └── index.php
├── filesystemMedia/
├── SismaFramework/
│   └── ... (codice del framework)
├── vendor/
├── composer.json
└── composer.lock
```

### Passo 3: Configura i file principali

Ora devi modificare i file che hai appena copiato per farli puntare correttamente alla libreria nella sottocartella `SismaFramework`.

1. **Modifica `Public/index.php`**

   Apri il file `Public/index.php` e modifica il percorso dell'autoloader per puntare alla sottocartella `SismaFramework`. Il bootstrap resta quello del progetto, in `Config/bootstrap.php`.

   _Cerca questa riga:_

   ```php
   require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Autoload' . DIRECTORY_SEPARATOR . 'autoload.php';
   ```

   _E modificala in:_

   ```php
   require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'SismaFramework' . DIRECTORY_SEPARATOR . 'Autoload' . DIRECTORY_SEPARATOR . 'autoload.php';
   ```

2. **Modifica `Config/configFramework.php`**

   Apri il file `Config/configFramework.php` e imposta le costanti necessarie per il tuo ambiente.

   * **Impostazioni del Progetto:** il file copiato contiene i valori del modulo del framework, da adattare al progetto come fa il comando di installazione:

     ```php
     const PROJECT = 'NomeDelTuoProgetto';
     const APPLICATION = 'Application';   // nel modulo vale 'Sample'
     const MODULE_FOLDERS = [];           // nel modulo vale ['SismaFramework']: aggiungi qui i tuoi moduli

     // Il file si trova in Config/ del progetto, un livello sotto la root: rimuovi un DIRECTORY_UP
     const ROOT_PATH = __DIR__ . DIRECTORY_SEPARATOR . DIRECTORY_UP . DIRECTORY_SEPARATOR;

     // Cache e log nelle cartelle Cache/ e Logs/ della root del progetto
     const REFERENCE_CACHE_DIRECTORY = ROOT_PATH . CACHE . DIRECTORY_SEPARATOR;
     const LOG_DIRECTORY_PATH = ROOT_PATH . LOGS . DIRECTORY_SEPARATOR;
     ```

   * **Impostazioni del Database Relazionale (ORM):** le credenziali sono lette dalle variabili d'ambiente `ORM_DATABASE_*`; il secondo valore di ogni riga è quello usato quando la variabile non è impostata. Imposta le variabili d'ambiente (consigliato in produzione) oppure modifica questi valori, senza aggiungere altre dichiarazioni delle stesse costanti. `DEFAULT_ORM_ADAPTER_TYPE` vale `'mysql'`, l'adapter per MySQL e MariaDB.

     ```php
     define(__NAMESPACE__ . '\ORM_DATABASE_HOST', getenv('ORM_DATABASE_HOST') ?: "127.0.0.1");
     define(__NAMESPACE__ . '\ORM_DATABASE_NAME', getenv('ORM_DATABASE_NAME') ?: "nome_database");
     define(__NAMESPACE__ . '\ORM_DATABASE_PASSWORD', getenv('ORM_DATABASE_PASSWORD') ?: "password_db");
     define(__NAMESPACE__ . '\ORM_DATABASE_PORT', getenv('ORM_DATABASE_PORT') ?: "3306");
     define(__NAMESPACE__ . '\ORM_DATABASE_USERNAME', getenv('ORM_DATABASE_USERNAME') ?: "utente_db");
     ```

   * **Impostazioni del Database Non Relazionale (ODM, opzionale):** se il tuo progetto usa anche MongoDB, configura allo stesso modo le costanti `ODM_DATABASE_*`, lette dalle variabili d'ambiente omonime. `DEFAULT_ODM_ADAPTER_TYPE` vale `'mongodb'`. Vedi la guida [ODM](odm.md) per i dettagli.

     ```php
     define(__NAMESPACE__ . '\ODM_DATABASE_HOST', getenv('ODM_DATABASE_HOST') ?: "127.0.0.1");
     define(__NAMESPACE__ . '\ODM_DATABASE_NAME', getenv('ODM_DATABASE_NAME') ?: "nome_database");
     define(__NAMESPACE__ . '\ODM_DATABASE_PASSWORD', getenv('ODM_DATABASE_PASSWORD') ?: "password_db");
     define(__NAMESPACE__ . '\ODM_DATABASE_PORT', getenv('ODM_DATABASE_PORT') ?: "27017");
     define(__NAMESPACE__ . '\ODM_DATABASE_USERNAME', getenv('ODM_DATABASE_USERNAME') ?: "utente_db");
     ```

   * **Chiave di Cifratura:** Genera una chiave sicura e impostala nella variabile d'ambiente `ENCRYPTION_PASSPHRASE`, o come valore di ripiego della riga corrispondente. È fondamentale per la crittografia dei dati.

     ```php
     define(__NAMESPACE__ . '\ENCRYPTION_PASSPHRASE', getenv('ENCRYPTION_PASSPHRASE') ?: "una-frase-segreta-molto-lunga-e-casuale");
     ```

### Passo 4: Configura il Web Server

Il framework utilizza un unico punto di accesso (`Public/index.php`). Tutte le richieste devono essere reindirizzate a questo file.

Con Apache bastano i due `.htaccess` copiati al passo 2: quello della root indirizza le richieste a `Public/`, quello di `Public/` le passa a `index.php`. Con Nginx, imposta `Public/` come document root e inoltra a `index.php` le richieste che non corrispondono a un file, come indicato nel [metodo automatico](#passo-4-configura-il-web-server).

### Passo 5: Crea il Modulo Applicativo

Crea il modulo del progetto (ad esempio `MioProgetto/Application/`), registralo in `MODULE_FOLDERS` e aggiungi un controller che implementa `DefaultControllerInterface`, da passare a `ErrorHandler::handleBaseException()` in `Public/index.php`: senza, in produzione le pagine di errore non funzionano. Il modo più semplice è partire dai file che genera il metodo automatico, descritti in [Pagine di Errore del Progetto](error-handling-and-logging.md#pagine-di-errore-del-progetto).

A questo punto, la tua applicazione dovrebbe essere configurata e funzionante. Punta il tuo browser all'URL del progetto per verificare.

---

## Prossimi Passi

Dopo aver completato l'installazione:

1. Verifica che l'applicazione funzioni accedendo all'URL del progetto nel browser
2. Familiarizza con l'[architettura a moduli](module-architecture.md) del framework
3. Consulta la [documentazione completa](index.md) per iniziare a sviluppare

***

[Indice](index.md) | Precedente: [Introduzione al Framework](overview.md) | Successivo: [Architettura a Moduli](module-architecture.md)
