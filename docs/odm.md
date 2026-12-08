# Introduzione all'ODM (Object Document Mapper)

L'**Object-Document Mapper (ODM)** di SismaFramework ti permette di interagire con database documentali (come MongoDB) utilizzando oggetti PHP, con la stessa filosofia del [Data Mapper ORM](orm.md) ma applicata al paradigma dei documenti.

L'ODM è un sistema **parallelo e indipendente** dall'ORM: puoi usarli entrambi nella stessa applicazione per gestire dati relazionali con MySQL e dati documentali con MongoDB senza conflitti.

## Prerequisiti

Per usare l'ODM con MongoDB sono necessari:

1. **Estensione PHP** `ext-mongodb` (installazione via PECL o package manager di sistema):
   ```bash
   pecl install mongodb
   # oppure su Debian/Ubuntu:
   apt install php-mongodb
   ```

2. **Libreria Composer** `mongodb/mongodb`:
   ```bash
   composer require mongodb/mongodb
   ```

> L'ODM è progettato in modo che solo i due file concreti (`AdapterMongodb` e `ResultSetMongodb`) dipendano dal driver MongoDB. Tutti gli altri livelli sono agnostici rispetto al database documentale scelto.

## I Componenti Chiave

L'ODM si basa su tre tipi di classi principali:

1. **Documento (`BaseDocument`):** rappresenta un documento del database. A differenza delle Entità dell'ORM, non ha proprietà PHP dichiarate staticamente: i campi sono flessibili e vengono gestiti tramite un array interno, rispecchiando la natura schema-less dei database documentali.

2. **Modello (`BaseModel`, namespace `Odm\BaseClasses`):** il repository che costruisce le query e coordina le operazioni di lettura/scrittura. Equivalente di `BaseModel` nell'ORM (namespace `Orm\BaseClasses`).

3. **DocumentMapper:** il coordinatore della persistenza. Decide se eseguire un insert o un update, e delega all'adapter concreto.

---

## Configurazione

`Config/config.php` (e quindi `Config/configFramework.php` generato in installazione) definisce già le costanti ODM, lette tramite `getenv()` con fallback a stringa vuota, esattamente come le omologhe ORM:

```php
// Tipo di adapter ODM da usare (valore stringa del case di Odm\Enumerations\AdapterType)
const DEFAULT_ODM_ADAPTER_TYPE = "mongodb";

// Credenziali MongoDB
define(__NAMESPACE__ . '\ODM_DATABASE_HOST', getenv('ODM_DATABASE_HOST') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_NAME', getenv('ODM_DATABASE_NAME') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_PASSWORD', getenv('ODM_DATABASE_PASSWORD') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_PORT', getenv('ODM_DATABASE_PORT') ?: "");
define(__NAMESPACE__ . '\ODM_DATABASE_USERNAME', getenv('ODM_DATABASE_USERNAME') ?: "");

// URI di connessione completo, alternativo ai valori precedenti
define(__NAMESPACE__ . '\ODM_DATABASE_URI', getenv('ODM_DATABASE_URI') ?: "");
```

Se `ODM_DATABASE_URI` è valorizzata viene usata così com'è, e host, porta, username e password vengono ignorati: è il modo per collegarsi a un servizio gestito con un URI `mongodb+srv://` o per passare opzioni di connessione (`replicaSet`, `authSource`, `tls`, ...). Altrimenti l'URI viene costruito da host e porta, aggiungendo le credenziali solo se l'username è valorizzato. `ODM_DATABASE_NAME` è sempre obbligatoria.

Puoi impostare questi valori in tre modi, dal più al meno indicato:

1. **Variabili d'ambiente** (`ODM_DATABASE_HOST`, `ODM_DATABASE_PORT`, `ODM_DATABASE_NAME`, `ODM_DATABASE_USERNAME`, `ODM_DATABASE_PASSWORD`, `ODM_DATABASE_URI`), ad esempio tramite un `env_file` Docker o `SetEnv` del web server. È l'approccio consigliato perché non scrive credenziali in un file versionato. Vedi `.env.example` nella root del framework.
2. **Comando di installazione**: `sisma install NomeProgetto --odm-host=... --odm-name=... --odm-user=... --odm-pass=... --odm-port=...` oppure rispondendo "sì" al prompt interattivo dedicato al database non relazionale (vedi [Installazione](installation.md)).
3. **Modifica manuale** di `Config/configFramework.php` dopo l'installazione.

Se non viene configurato nulla, le costanti restano stringhe vuote e l'adapter MongoDB non potrà connettersi.

---

## Creare un Documento

Crea una classe che estende `BaseDocument`. Definisci i valori di default dei campi in `setPropertyDefaultValue()` e restituisci il nome della collezione MongoDB in `getCollectionName()`.

```php
namespace MyModule\App\Documents;

use SismaFramework\Odm\BaseClasses\BaseDocument;

class ArticleDocument extends BaseDocument
{
    #[\Override]
    public function getCollectionName(): string
    {
        return 'articles'; // nome della collezione MongoDB
    }

    #[\Override]
    protected function setPropertyDefaultValue(): void
    {
        $this->status    = 'draft';
        $this->viewCount = 0;
        $this->tags      = [];
    }
}
```

I campi sono accessibili come proprietà PHP normali:

```php
$article = new ArticleDocument();
$article->title   = 'Il mio primo articolo';
$article->content = 'Contenuto dell\'articolo...';
$article->tags    = ['php', 'mongodb', 'odm'];
```

### Campi Embedded

I documenti possono contenere documenti annidati (embedded) semplicemente assegnando array o altri oggetti ai campi:

```php
$article->author = [
    'name'  => 'Valentino',
    'email' => 'valentino@example.com',
];
```

### Tipi dei valori

L'adapter salva i valori nei tipi nativi del database:

| Valore PHP | Salvato in MongoDB come | Riletto, se il campo non è dichiarato, come |
|---|---|---|
| `SismaDateTime`, `SismaDate`, qualsiasi `DateTimeInterface` | `UTCDateTime` | `SismaDateTime` nel fuso orario predefinito |
| `bool`, `int`, `float`, `string`, `null` | tipo nativo | stesso tipo |
| array | array o documento annidato | array |
| entità (`BaseEntity`) | `id` dell'entità | `int` |
| documento (`BaseDocument`) | `_id` del documento, come stringa | `string` |
| enum | `value` del case | valore grezzo (`int` o `string`) |
| `SismaTime` | stringa `H:i:s` | `string` |
| `SismaJson` | documento annidato | array |

MongoDB conosce solo i propri tipi: enum, riferimenti, orari e JSON tornano come valore grezzo, a meno che il documento non dichiari il tipo del campo (vedi sotto).

Le stesse conversioni si applicano ai valori dei filtri, per cui puoi filtrare passando direttamente date, enum, entità e documenti:

```php
$model->findByStatus(ArticleStatus::published);
$model->findByAuthor($authorDocument);
```

### Dichiarare i tipi dei campi

Il documento resta senza schema, ma può dichiarare in `getFieldTypes()` il tipo dei campi che vanno ricostruiti in lettura. La dichiarazione è facoltativa e parziale: i campi elencati vengono convertiti, tutti gli altri restano liberi. Dichiarare un campo non lo rende obbligatorio: significa solo "se c'è, è di questo tipo".

```php
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaJson;

class ArticleDocument extends BaseDocument
{
    #[\Override]
    protected function getFieldTypes(): array
    {
        return [
            'status' => ArticleStatus::class,       // enum
            'categories' => [Category::class],      // lista di enum
            'publishedOn' => SismaDate::class,
            'metadata' => SismaJson::class,
            'author' => AuthorDocument::class,      // riferimento a un documento
            'relatedArticles' => [ArticleDocument::class],
            'owner' => User::class,                 // riferimento a un'entità dell'ORM
        ];
    }
}
```

Tipi supportati: enum con valore (`BackedEnum`), `SismaDate`, `SismaDateTime`, `SismaTime`, `SismaJson`, documenti (`BaseDocument`) ed entità (`BaseEntity`); una lista si dichiara racchiudendo la classe tra parentesi quadre. Per un campo dichiarato:

- **in lettura** il valore viene ricostruito nel tipo dichiarato;
- **in scrittura** il valore assegnato viene convertito subito: `$article->status = 'published'` diventa `ArticleStatus::published`, e un valore non valido lancia `FieldTypeException`;
- **i riferimenti** a documenti ed entità vengono caricati in modo lazy, al primo accesso alla proprietà, come le chiavi esterne dell'ORM. Finché non vi accedi il documento contiene solo l'identificativo, senza query aggiuntive.

### Rimuovere un campo

`unset()` rimuove il campo dal documento; al salvataggio il campo viene eliminato anche dal database:

```php
unset($article->subtitle);
$model->save($article);
```

---

## Creare un Modello

Il modello espone i metodi di accesso al database. Estende `SismaFramework\Odm\BaseClasses\BaseModel` e implementa `getDocumentName()` per indicare quale documento gestisce.

```php
namespace MyModule\App\DocumentModels;

use SismaFramework\Odm\BaseClasses\BaseModel;
use MyModule\App\Documents\ArticleDocument;

class ArticleDocumentModel extends BaseModel
{
    #[\Override]
    public function getDocumentName(): string
    {
        return ArticleDocument::class;
    }

    // Metodo personalizzato opzionale
    public function getPublishedArticles(): \SismaFramework\Orm\CustomTypes\SismaCollection
    {
        $query = (new \SismaFramework\Odm\HelperClasses\DocumentQuery())
            ->where('status', \SismaFramework\Odm\Enumerations\FilterOperator::equal, 'published')
            ->orderBy('publishedAt', \SismaFramework\Odm\Enumerations\Indexing::desc);
        return $this->getDocumentCollection($query);
    }
}
```

---

## Operazioni CRUD

### Creare e salvare un documento

```php
$model   = new ArticleDocumentModel();
$article = new ArticleDocument();

$article->title   = 'Titolo';
$article->content = 'Contenuto';
$article->status  = 'published';

$model->save($article);

// Dopo il salvataggio, $article->_id contiene l'ObjectId assegnato da MongoDB
echo $article->_id; // es. "664f3a2c1b2e4f0012ab3d45"
```

### Leggere documenti

```php
// Tutti i documenti
$articles = $model->getDocumentCollection();

// Con filtro, ordinamento e paginazione
$query = (new DocumentQuery())
    ->where('status', FilterOperator::equal, 'published')
    ->orderBy('publishedAt', Indexing::desc)
    ->limit(10)
    ->offset(20);
$articles = $model->getDocumentCollection($query);

// Per ID
$article = $model->getDocumentById('664f3a2c1b2e4f0012ab3d45');

// Conteggio
$total = $model->countDocumentCollection($query);
```

### Aggiornare un documento

```php
$article = $model->getDocumentById('664f3a2c1b2e4f0012ab3d45');
$article->title = 'Titolo aggiornato';
$model->save($article); // esegue un UPDATE perché _id è già presente
```

> **Debug bar:** in ambiente di sviluppo ogni operazione viene registrata tra le query della debug bar, nella sintassi della shell di MongoDB e con i valori sostituiti da `?`, come i parametri delle query SQL: ad esempio `db.articles.find({"status":{"$eq":"?"}}).sort({"publishedAt":-1}).limit(10)`.

> **Change tracking automatico:** il documento tiene traccia delle modifiche tramite la proprietà `$modified`. Se non hai modificato nulla dopo un `getDocumentById()`, il metodo `save()` non esegue alcuna query.

### Eliminare un documento

```php
$model->deleteDocumentById('664f3a2c1b2e4f0012ab3d45');
```

### Operazioni su più documenti

```php
// Salva più documenti: i nuovi vengono inseriti con un'unica operazione
$model->saveCollection([$firstArticle, $secondArticle, $thirdArticle]);

// Aggiorna tutti i documenti che rispettano il filtro, rimuovendo eventuali campi
$query = (new DocumentQuery())->where('status', FilterOperator::equal, ArticleStatus::draft);
$modifiedCount = $model->updateDocumentCollection($query, ['status' => ArticleStatus::archived], ['reviewNotes']);

// Elimina tutti i documenti che rispettano il filtro
$deletedCount = $model->deleteByStatus(ArticleStatus::archived);
```

### Operazioni sugli array

`updateArray()` modifica un campo array direttamente nel database, senza riscrivere l'intero documento: due richieste contemporanee che aggiungono un elemento non si sovrascrivono a vicenda. Il documento in memoria viene allineato.

```php
use SismaFramework\Odm\Enumerations\ArrayOperation;

$model->updateArray($article, ArrayOperation::push, 'tags', 'mongodb');     // aggiunge in coda
$model->updateArray($article, ArrayOperation::addToSet, 'tags', 'php');     // aggiunge solo se assente
$model->updateArray($article, ArrayOperation::pull, 'tags', 'obsolete');    // rimuove tutte le occorrenze
```

### Valori distinti e aggregazioni

```php
// Valori distinti di un campo, convertiti nel tipo dichiarato
$statuses = $model->getDistinctValues('status');

// Pipeline di aggregazione nativa dell'adapter: i risultati sono array grezzi
$totals = $model->aggregate([
    ['$group' => ['_id' => '$status', 'total' => ['$sum' => 1]]],
    ['$sort' => ['total' => -1]],
]);
```

La pipeline di `aggregate()` è scritta nel formato nativo del database ed è la via d'uscita per le elaborazioni che `DocumentQuery` non esprime. I valori PHP al suo interno (date, enum, documenti) vengono convertiti come nei filtri.

### Transazioni

```php
$documentMapper = new DocumentMapper();
$documentMapper->startTransaction();
try {
    $orderModel->save($order);
    $stockModel->updateDocumentCollection($query, ['reserved' => true]);
    $documentMapper->commitTransaction();
} catch (\Throwable $exception) {
    $documentMapper->rollbackTransaction();
    throw $exception;
}
```

`startTransaction()` restituisce `false` se una transazione è già attiva: le operazioni annidate entrano nella transazione esterna. Se il commit fallisce (ad esempio per un conflitto di scrittura) viene lanciata una `DocumentMapperException`.

> **Requisito di MongoDB:** le transazioni funzionano solo su un replica set o su un cluster sharded; su un server singolo la prima operazione nella transazione fallisce. Le singole operazioni su un documento, comprese `updateArray()` e gli aggiornamenti con `save()`, sono comunque atomiche anche senza transazione.

---

## Indici

Un indice permette al database di trovare i documenti in base a un campo senza leggere l'intera collezione; un indice unico garantisce inoltre che due documenti non abbiano lo stesso valore. MongoDB crea automaticamente solo l'indice su `_id`: gli altri si dichiarano nel documento con `getIndexes()`.

```php
use SismaFramework\Odm\Enumerations\Indexing;
use SismaFramework\Odm\HelperClasses\Index;

class ArticleDocument extends BaseDocument
{
    #[\Override]
    public function getIndexes(): array
    {
        return [
            new Index(['slug'], unique: true),
            new Index(['status' => Indexing::asc, 'publishedAt' => Indexing::desc]),
            new Index(['title', 'content'], text: true),
            new Index(['expiresAt'], expireAfterSeconds: 0),
        ];
    }
}
```

| Parametro | Significato |
|---|---|
| `fields` | campi dell'indice: un elenco (ordine crescente) o `campo => Indexing` |
| `unique` | rifiuta i documenti con un valore già presente |
| `sparse` | ignora i documenti privi del campo; con `unique` permette più documenti senza il campo (vedi la nota sotto) |
| `text` | indice testuale, necessario per la ricerca testuale |
| `expireAfterSeconds` | indice TTL: MongoDB elimina il documento quando la data del campo è più vecchia del numero di secondi indicato |
| `name` | nome dell'indice; per default è costruito dai campi, come fa MongoDB (`slug_1`, `title_text_content_text`) |

> **Indici unici su campi facoltativi:** per un indice unico, un documento privo del campo vale come se il campo fosse `null`. Il secondo documento salvato senza quel campo viene quindi rifiutato come duplicato. Se il campo è facoltativo, dichiara l'indice anche `sparse`: `new Index(['code'], unique: true, sparse: true)`.

Gli indici dichiarati si creano con il comando:

```bash
php SismaFramework/Console/sisma odm-indexes
```

Il comando scorre i documenti di ogni modulo (cartella indicata da `DOCUMENT_PATH`) e crea gli indici che non esistono ancora; rilanciarlo non ha effetti su quelli già presenti, per cui può far parte della procedura di deploy. Gli indici presenti nel database ma non dichiarati vengono solo segnalati; con `--drop-undeclared` vengono eliminati. Un indice esistente viene riconosciuto dal nome: se cambi la definizione di un indice, cambiagli anche il nome oppure eliminalo con `--drop-undeclared` prima di ricrearlo.

La stessa sincronizzazione è disponibile da codice con `DocumentMapper::synchronizeIndexes(ArticleDocument::class)`.

### Ricerca testuale

Con un indice testuale, `search()` cerca le parole nei campi indicizzati e si combina con le altre condizioni:

```php
$query = (new DocumentQuery())
    ->where('status', FilterOperator::equal, ArticleStatus::published)
    ->search('mongodb php');
$articles = $model->getDocumentCollection($query);
```

---

## DocumentQuery in Dettaglio

`DocumentQuery` è il query builder dell'ODM. Non produce SQL né array MongoDB: accumula le condizioni in una struttura neutra che ogni adapter compila nel proprio formato nativo.

### Operatori di filtro (`FilterOperator`)

| Case | MongoDB | Significato |
|---|---|---|
| `equal` | `$eq` | uguale |
| `notEqual` | `$ne` | diverso |
| `greater` | `$gt` | maggiore di |
| `greaterOrEqual` | `$gte` | maggiore o uguale |
| `less` | `$lt` | minore di |
| `lessOrEqual` | `$lte` | minore o uguale |
| `in` | `$in` | contenuto nell'array |
| `notIn` | `$nin` | non contenuto nell'array |
| `like` | `$regex` | espressione regolare (case-insensitive) |
| `notLike` | `$not` | negazione di regex |
| `isNull` | `$eq null` | campo assente o null |
| `isNotNull` | `$ne null` | campo presente e non null |

### Condizioni multiple

```php
// AND: tutte le condizioni devono essere vere
$query = (new DocumentQuery())
    ->where('status', FilterOperator::equal, 'active')
    ->andWhere('viewCount', FilterOperator::greater, 100);

// OR: almeno una condizione deve essere vera
$query = (new DocumentQuery())
    ->where('status', FilterOperator::equal, 'published')
    ->orWhere('status', FilterOperator::equal, 'featured');
```

### Ordinamento e paginazione

```php
$query = (new DocumentQuery())
    ->orderBy('publishedAt', Indexing::desc)
    ->orderBy('title', Indexing::asc)
    ->limit(10)
    ->offset(0);
```

---

## Architettura dell'ODM

L'ODM è progettato per essere **agnostico rispetto al database documentale**: documenti, query, indici e operazioni sugli array sono descritti in forma neutra, e ogni adapter li traduce nel formato del proprio database. Copre i database **a documenti** (MongoDB, CouchDB, Couchbase, Firestore e simili); i database chiave-valore, a colonne o a grafo hanno un modello dei dati diverso e non rientrano nell'ODM.

Aggiungere il supporto per un nuovo database documentale richiede:

1. Aggiungere un case a `AdapterType` (es. `case couchdb = 'couchdb'`)
2. Aggiungere la traduzione degli operatori nei `match` di `FilterOperator`, `LogicalOperator` e `ArrayOperation`
3. Creare `AdapterCouchdb` che estende `Odm\BaseClasses\BaseAdapter`
4. Creare `ResultSetCouchdb` che estende `Odm\BaseClasses\BaseResultSet`

Nessuna modifica a `BaseDocument`, `DocumentMapper`, `DocumentQuery` o `BaseModel`.

Il contratto di `BaseAdapter` comprende lettura (`find`, `distinct`, `aggregate`, `count`), scrittura (`insert`, `insertMany`, `update`, `updateMany`, `updateArray`, `delete`, `deleteMany`), indici (`createIndex`, `dropIndex`, `listIndexes`) e transazioni (`beginTransaction`, `commitTransaction`, `rollbackTransaction`). L'elenco dei metodi astratti resta invariato per tutta la versione 13: le funzionalità introdotte nelle versioni minori arriveranno come metodi con un'implementazione di default, così un adapter scritto per la 13.0 continuerà a funzionare.

### Capacità degli adapter

Non tutti i database documentali offrono le stesse funzionalità: molti non hanno aggregazioni o ricerca testuale, alcuni non hanno transazioni o paginazione con offset. Ogni adapter dichiara quello che supporta implementando `supports(AdapterCapability $capability)`:

| `AdapterCapability` | Operazioni interessate |
|---|---|
| `aggregation` | `aggregate()` |
| `arrayOperations` | `updateArray()` |
| `distinct` | `getDistinctValues()` |
| `indexes` | `getIndexes()`, `sisma odm-indexes` |
| `offset` | `DocumentQuery::offset()` |
| `patternMatching` | operatori `like` e `notLike` |
| `textSearch` | `DocumentQuery::search()` e indici testuali |
| `transactions` | `startTransaction()` |

L'adapter MongoDB le supporta tutte. Le operazioni che richiedono una capacità non supportata lanciano `UnsupportedOperationException` (una `AdapterException`) prima di contattare il database. Il codice che deve funzionare con adapter diversi può verificare in anticipo:

```php
if ($model->supports(AdapterCapability::textSearch)) {
    $query->search($searchKey);
} else {
    $query->where('title', FilterOperator::equal, $searchKey);
}
```

Il controllo è fatto da `BaseAdapter` nei metodi pubblici, che poi delegano all'adapter i metodi protetti `...ToDelegateAdapter()`, come nell'ORM: il metodo delegato di un'operazione non supportata non viene mai chiamato, per cui all'adapter basta implementarlo nel modo più semplice, ad esempio restituendo un array vuoto.

```
Odm/
├── Traits/OdmKeyword.php              — forza ogni enum a tradursi per ogni adapter
├── Enumerations/
│   ├── AdapterCapability.php          — funzionalità che un adapter può supportare
│   ├── AdapterType.php                — mongodb (+ futuri adapter)
│   ├── ArrayOperation.php             — push, pull, addToSet
│   ├── FilterOperator.php             — operatori di filtro neutri
│   ├── LogicalOperator.php            — and, or
│   └── Indexing.php                   — asc=1, desc=-1
├── BaseClasses/
│   ├── BaseDocument.php               — documento base con change tracking e tipi dichiarati
│   ├── BaseResultSet.php              — iteratore risultati, agnostico dal driver
│   ├── BaseAdapter.php                — contratto astratto per tutti gli adapter
│   └── BaseModel.php                  — repository base
├── HelperClasses/
│   ├── DocumentQuery.php              — AST neutro (non SQL, non MongoDB)
│   ├── DocumentMapper.php             — coordinatore della persistenza
│   ├── FieldTypeConverter.php         — conversione dei campi dichiarati
│   └── Index.php                      — definizione neutra di un indice
├── Adapters/
│   └── AdapterMongodb.php             ← unico file con dipendenze MongoDB
└── ResultSets/
    └── ResultSetMongodb.php           ← unico file che conosce BSON
```

---

## Differenze rispetto all'ORM

| Aspetto | ORM (`BaseEntity`) | ODM (`BaseDocument`) |
|---|---|---|
| Schema | Fisso, definito da `protected` properties | Flessibile, array interno `$data` |
| Primary key | `int $id` (auto-increment SQL) | `string $_id` (ObjectId MongoDB) |
| Relazioni | FK tipizzate, lazy loading | Embedded documents o riferimenti dichiarati in `getFieldTypes()`, con lazy loading |
| Query builder | `Query` (frammenti SQL) | `DocumentQuery` (AST neutro) |
| Tipi custom | Ricostruiti dal tipo delle proprietà | Ricostruiti per i campi dichiarati in `getFieldTypes()` (vedi [Dichiarare i tipi dei campi](#dichiarare-i-tipi-dei-campi)) |
| Indici | Nello schema SQL | Dichiarati in `getIndexes()` e creati con `sisma odm-indexes` |
| Transazioni | ACID via PDO | Su replica set o cluster sharded |
| Change tracking | Via `__set` su proprietà dichiarate | Via `__set` su array interno |
