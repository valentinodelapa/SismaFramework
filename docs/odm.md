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

1. **Documento (`BaseDocument`):** rappresenta un documento del database. I campi noti si dichiarano come proprietà tipizzate, come nelle entità dell'ORM; a differenza di un'entità, un documento accetta anche campi non dichiarati, rispecchiando la natura schema-less dei database documentali.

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

Crea una classe che estende `BaseDocument`. Dichiara i campi come proprietà `protected` tipizzate e restituisci il nome della collezione MongoDB in `getCollectionName()`.

```php
namespace MyModule\App\Documents;

use SismaFramework\Odm\Attributes\ListOf;
use SismaFramework\Odm\BaseClasses\BaseDocument;
use SismaFramework\Orm\Attributes\DefaultValue;
use SismaFramework\Orm\CustomTypes\SismaDateTime;

class ArticleDocument extends BaseDocument
{
    protected string $title;
    protected ?string $content;
    protected ArticleStatus $status = ArticleStatus::draft;
    protected int $viewCount = 0;
    #[ListOf('string')]
    protected array $tags = [];
    #[DefaultValue]
    protected SismaDateTime $createdAt;

    #[\Override]
    public function getCollectionName(): string
    {
        return 'articles'; // nome della collezione MongoDB
    }
}
```

I campi, dichiarati o no, sono accessibili come proprietà:

```php
$article = new ArticleDocument();
$article->title   = 'Il mio primo articolo';
$article->content = 'Contenuto dell\'articolo...';
$article->tags    = ['php', 'mongodb', 'odm'];
$article->source  = 'newsletter'; // campo non dichiarato: viene salvato così com'è
```

L'identificativo `_id` è già dichiarato da `BaseDocument` e viene valorizzato dal database.

### Valori di default

I default si scrivono come nell'ORM: nella dichiarazione per scalari, array ed enum, con l'attributo `#[DefaultValue]` per gli oggetti, che vengono creati di nuovo per ogni documento (vedi [Valori di Default](orm.md#valori-di-default)). `#[DefaultValue]` si può usare anche sui sotto-documenti incorporati, ma non sui riferimenti a documenti ed entità: una nuova istanza non ha ancora un identificativo a cui riferirsi, e il documento lancia `FieldTypeException` alla costruzione.

Un documento letto dal database può non contenere un campo, perché è stato salvato prima che il campo venisse aggiunto alla classe: in questo caso il campo assume il valore di default, e viene scritto nel database al primo salvataggio del documento. La lettura da sola non rende il documento modificato. I filtri delle query lavorano invece sui dati salvati: `where('viewCount', FilterOperator::equal, 0)` non trova i documenti in cui il campo manca.

> **Attenzione:** `#[DefaultValue]` senza argomenti su una data vale il momento della creazione dell'oggetto, anche per un documento letto dal database in cui il campo manca. Se la differenza è importante, aggiungi il campo ai documenti esistenti con `updateDocumentCollection()` o dichiaralo nullable.

### Campi Embedded

I documenti possono contenere documenti annidati (embedded) semplicemente assegnando array ai campi:

```php
$article->author = [
    'name'  => 'Valentino',
    'email' => 'valentino@example.com',
];
```

Un array resta un array, senza tipi né tracciamento delle modifiche dei singoli valori. Quando il documento annidato ha una struttura propria conviene dichiararlo come sotto-documento tipizzato (vedi [Sotto-documenti incorporati](#sotto-documenti-incorporati)).

### Tipi dei valori

L'adapter salva i valori nei tipi nativi del database:

| Valore PHP | Salvato in MongoDB come | Riletto, se il campo non è dichiarato, come |
|---|---|---|
| `SismaDateTime`, `SismaDate`, qualsiasi `DateTimeInterface` | `UTCDateTime` | `SismaDateTime` nel fuso orario predefinito |
| `bool`, `int`, `float`, `string`, `null` | tipo nativo | stesso tipo |
| array | array o documento annidato | array |
| entità (`BaseEntity`) | `id` dell'entità | `int` |
| documento (`BaseDocument`) | `ObjectId` del documento | `string` |
| enum | `value` del case | valore grezzo (`int` o `string`) |
| `SismaTime` | stringa `H:i:s` | `string` |
| `SismaJson` | documento annidato | array |

MongoDB conosce solo i propri tipi: enum, riferimenti, orari e JSON tornano come valore grezzo, a meno che il documento non dichiari il tipo del campo (vedi sotto).

Un riferimento a un documento viene salvato come `ObjectId`, il tipo con cui MongoDB identifica i documenti, così le `$lookup` di `aggregate()` e gli strumenti esterni come Compass lo riconoscono senza conversioni. Nel codice l'identificativo resta una stringa. Il framework sa che un valore è un riferimento in due casi: quando assegni o filtri un oggetto `BaseDocument`, oppure quando il campo è dichiarato come riferimento a un documento, e allora basta anche l'identificativo come stringa. Una stringa assegnata a un campo non dichiarato resta una stringa, perché da sola non si distingue da un testo qualsiasi. Gli identificativi che non hanno il formato di un ObjectId, ad esempio quelli di collezioni importate, vengono salvati come stringhe.

Le stesse conversioni si applicano ai valori dei filtri, per cui puoi filtrare passando direttamente date, enum, entità e documenti:

```php
$model->findByStatus(ArticleStatus::published);
$model->findByAuthor($authorDocument);
```

Sui campi dichiarati come riferimento a un documento il filtro accetta anche l'identificativo come stringa, sia nei campi del documento sia in quelli dei sotto-documenti incorporati:

```php
$query = (new DocumentQuery())->where('author', FilterOperator::equal, '664f3a2c1b2e4f0012ab3d45');
$query = (new DocumentQuery())->where('comments.author', FilterOperator::equal, $authorId);
```

### Dichiarare i tipi dei campi

La dichiarazione è facoltativa e parziale: i campi dichiarati come proprietà vengono convertiti nel loro tipo, tutti gli altri restano liberi.

```php
use SismaFramework\Odm\Attributes\ListOf;
use SismaFramework\Orm\CustomTypes\SismaDate;
use SismaFramework\Orm\CustomTypes\SismaJson;

class ArticleDocument extends BaseDocument
{
    protected ArticleStatus $status = ArticleStatus::draft; // enum
    #[ListOf(Category::class)]
    protected array $categories = [];                       // lista di enum
    protected ?SismaDate $publishedOn;
    protected ?SismaJson $metadata;
    protected AuthorDocument $author;                       // riferimento a un documento
    #[ListOf(ArticleDocument::class)]
    protected array $relatedArticles = [];
    protected ?User $owner;                                 // riferimento a un'entità dell'ORM
    // ...
}
```

Tipi supportati: `int`, `float`, `bool`, `string` e `array`, enum con valore (`BackedEnum`), `SismaDate`, `SismaDateTime`, `SismaTime`, `SismaJson`, sotto-documenti incorporati (`BaseEmbeddedDocument`), documenti (`BaseDocument`) ed entità (`BaseEntity`). PHP non permette di indicare il tipo degli elementi di un array, quindi per una lista si aggiunge l'attributo `#[ListOf]` con uno di questi tipi, `array` escluso; un `array` senza attributo contiene valori grezzi. Una proprietà senza tipo o di tipo `mixed` è un campo libero, che può comunque avere un default.

Per un campo dichiarato:

- **in lettura** il valore viene ricostruito nel tipo dichiarato;
- **in scrittura** il valore assegnato viene convertito subito: `$article->status = 'published'` diventa `ArticleStatus::published`, e un valore non valido lancia `FieldTypeException`;
- **i riferimenti** a documenti ed entità vengono caricati in modo lazy, al primo accesso alla proprietà, come le chiavi esterne dell'ORM. Finché non vi accedi il documento contiene solo l'identificativo, senza query aggiuntive. Per evitare una query per ogni documento di una collezione, i riferimenti a documenti si possono caricare in anticipo (vedi [Caricare i riferimenti in anticipo](#caricare-i-riferimenti-in-anticipo)).

Le stesse regole valgono per il codice interno al documento: un metodo che legge o assegna `$this->author` passa dalla stessa conversione, dal caricamento lazy e dal tracciamento delle modifiche.

#### Campi nullable e campi mancanti

| Dichiarazione | Campo mancante e senza default | Assegnazione di `null` |
|---|---|---|
| `protected ?string $content;` | vale `null` | ammessa |
| `protected string $title;` | la lettura lancia `FieldTypeException` | lancia `FieldTypeException` |
| non dichiarato | vale `null` | ammessa |

`isset($article->title)` e `$article->title ?? ''` non lanciano eccezioni, quindi si usano per i campi non nullable che potrebbero mancare. Un `null` presente nel database per un campo non nullable viene trattato come un campo mancante, così un vecchio documento incompleto non impedisce di leggere la collezione.

#### Proprietà che non sono campi

Le proprietà `private` e quelle statiche non sono campi: non vengono salvate e restano a disposizione del documento per il proprio stato interno. Lo stesso vale per le proprietà con hook di PHP 8.4, utili per i valori calcolati. I campi ereditati da una classe base, anche astratta, sono campi come gli altri.

Una dichiarazione che il framework non può gestire lancia un'eccezione alla prima costruzione del documento, invece di essere ignorata: tipi unione, classi non supportate, campi `readonly`, `#[ListOf]` su una proprietà che non è un `array`, `#[Encrypted]`, disponibile solo per le entità, e attributi inesistenti, ad esempio per un `use` mancante.

I tipi scalari convertono anche i valori che arrivano come stringhe, ad esempio da un form: `int` accetta `'42'` ma non `'abc'` né `'1.5'`, `bool` accetta `'1'`, `'true'`, `'on'`, `'yes'` e i rispettivi contrari, e un valore non convertibile lancia `FieldTypeException`.

### Sotto-documenti incorporati

Un sotto-documento incorporato è una classe che estende `BaseEmbeddedDocument`: ha campi, valori predefiniti e tipi dichiarati come un documento, ma non ha collezione né `_id`, perché viene salvato all'interno del documento che lo contiene. Si usa come tipo di un campo, singolo o in lista:

```php
use SismaFramework\Odm\Attributes\ListOf;
use SismaFramework\Odm\BaseClasses\BaseEmbeddedDocument;

class Address extends BaseEmbeddedDocument
{
    protected string $city;
    protected string $country = 'IT';
    protected ?int $floor;
}

class CustomerDocument extends BaseDocument
{
    protected ?Address $address;
    #[ListOf(Comment::class)]
    protected array $comments = [];
    // ...
}
```

In lettura il documento annidato diventa un'istanza della classe dichiarata, e a un campo dichiarato si può assegnare sia un'istanza sia un array, che viene convertito. I campi che mancano nell'array assumono il valore predefinito, come quando il documento viene letto dal database:

```php
$customer->address = ['city' => 'Roma', 'floor' => '2'];
$customer->address->floor;   // 2
$customer->address->country; // 'IT'
```

Le modifiche fatte all'interno di un sotto-documento rendono modificato anche il documento che lo contiene: `isModified()` controlla il documento e tutti i suoi sotto-documenti, anche in lista, e `save()` riscrive il sotto-documento modificato. La proprietà `$modified` indica invece solo le modifiche dirette del documento.

```php
$customer->address->city = 'Milano';
$customer->isModified(); // true
$model->save($customer);
```

> **Elementi di una lista:** per modificare un elemento di una lista passa per una variabile, perché le proprietà del documento sono restituite per valore e PHP non permette di modificarle indirettamente: `$comments = $customer->comments; $comments[0]->text = 'Testo';`. Per aggiungere o togliere elementi riassegna la lista: `$customer->comments = [...$customer->comments, $newComment];`.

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

// Con i riferimenti caricati in anticipo
$articles = $model->getDocumentCollectionWithReferences(['author', 'relatedArticles'], $query);
$article = $model->getDocumentByIdWithReferences('664f3a2c1b2e4f0012ab3d45', ['author']);

// Conteggio
$total = $model->countDocumentCollection($query);
```

`getDocumentCollection()` e gli altri metodi di lettura non modificano la `DocumentQuery` ricevuta: la stessa query si può riusare, ad esempio per il conteggio dopo la lettura di una pagina.

### Caricare i riferimenti in anticipo

Un riferimento letto in modo lazy costa una query la prima volta che vi accedi: su una collezione di cento articoli, leggere l'autore di ognuno significa cento query. `getDocumentCollectionWithReferences()` e `getDocumentByIdWithReferences()` ricevono l'elenco dei campi da caricare subito e, per ogni campo, leggono tutti i documenti riferiti con **una sola** query `_id in [...]`. Funziona sia con i riferimenti singoli sia con le liste; ogni campo deve essere dichiarato come riferimento a un documento, altrimenti viene lanciata `DocumentMapperException`. Un riferimento a un documento che non esiste più resta un identificativo.

Lo stesso caricamento è disponibile da codice con il terzo parametro di `DocumentMapper::find()` e `DocumentMapper::findFirst()`. I riferimenti a entità dell'ORM e i percorsi annidati (`author.company`) restano lazy.

### Aggiornare un documento

```php
$article = $model->getDocumentById('664f3a2c1b2e4f0012ab3d45');
$article->title = 'Titolo aggiornato';
$model->save($article); // esegue un UPDATE perché _id è già presente
```

> **Debug bar:** in ambiente di sviluppo ogni operazione viene registrata tra le query della debug bar, nella sintassi della shell di MongoDB e con i valori sostituiti da `?`, come i parametri delle query SQL: ad esempio `db.articles.find({"status":{"$eq":"?"}}).sort({"publishedAt":-1}).limit(10)`.

> **Change tracking automatico:** il documento tiene traccia delle modifiche tramite la proprietà `$modified` e il metodo `isModified()`, che considera anche i sotto-documenti incorporati. Se non hai modificato nulla dopo un `getDocumentById()`, il metodo `save()` non esegue alcuna query.

> **Cache dei documenti:** con `ODM_CACHE` attiva, ogni documento letto o salvato viene conservato per la durata della richiesta, come le entità con `ORM_CACHE`. Leggendo due volte lo stesso documento si ottiene la stessa istanza, comprese le modifiche non ancora salvate, e `getDocumentById()` non interroga il database per un documento già letto. Le operazioni su più documenti (`updateDocumentCollection()`, `deleteBy…`) e le transazioni annullate svuotano la cache.

### Eliminare un documento

```php
$model->deleteDocumentById('664f3a2c1b2e4f0012ab3d45');
```

#### Integrità referenziale

Un documento a cui puntano altri documenti o entità non può essere eliminato: `DocumentMapper::delete()` e `deleteDocumentById()` lanciano `ReferencedDocumentDeletionException`, come `DataMapper::delete()` dell'ORM lancia `ReferencedEntityDeletionException` per un'entità ancora referenziata. Il controllo considera:

- i documenti che dichiarano un riferimento al documento, anche in una lista o in un sotto-documento incorporato (`comments.author`);
- le entità dell'ORM con una proprietà tipizzata con la classe del documento.

Allo stesso modo un'entità dell'ORM che estende `ReferencedEntity` non può essere eliminata se un documento la dichiara come riferimento.

La mappa dei riferimenti viene costruita leggendo i documenti (cartella `DOCUMENT_PATH`) e le entità (cartella `ENTITY_PATH`) di ogni modulo, e viene salvata nel file indicato da `DOCUMENT_REFERENCE_CACHE_PATH`. Il file viene rigenerato in automatico quando il controllo riguarda una classe che non contiene; se modifichi i riferimenti di una classe già presente, eliminalo, come il file `ENTITY_REFERENCE_CACHE_PATH` dell'ORM.

Anche le cancellazioni multiple del modello, i metodi magici `deleteBy…()` e il metodo protetto `deleteDocumentCollectionByQuery()`, da usare nei metodi personalizzati dei modelli, controllano l'intero insieme dei documenti eliminati, come i metodi di cancellazione dei modelli dell'ORM: leggono gli `_id` dei documenti selezionati e, per ogni campo che può referenziarli, eseguono un solo conteggio con `$in`. I riferimenti tra documenti eliminati nella stessa operazione, come quelli di un campo che punta alla stessa collezione, non bloccano la cancellazione. Le entità che referenziano i documenti vengono contate con `IN`, a blocchi di `REFERENCE_CHECK_CHUNK_SIZE` identificativi. Se un documento dell'insieme è ancora referenziato viene lanciata `ReferencedDocumentDeletionException` e non viene eliminato nulla. `DocumentMapper::deleteBatch()` esegue invece la cancellazione così com'è, senza controlli, come `DataMapper::deleteBatch()` dell'ORM.

Allo stesso modo le cancellazioni multiple dei modelli dell'ORM verificano, per le entità che estendono `ReferencedEntity`, anche i documenti che le referenziano: gli identificativi delle entità selezionate vengono letti con una sola query, solo se qualche documento dichiara un riferimento alla classe.

Il controllo riguarda solo i riferimenti dichiarati. Tra due database diversi non esiste un vincolo nel database né una transazione comune: è un controllo eseguito prima della cancellazione, che non vede le scritture fatte nel frattempo da altre richieste o fuori dal framework.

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

## Form dei documenti

`Odm\BaseClasses\BaseForm` valida una richiesta e ne ricava un documento, come `Orm\BaseClasses\BaseForm` fa con le entità. Il form indica in `getDocumentName()` il documento, o il sotto-documento, che gestisce:

```php
namespace MyModule\App\DocumentForms;

use SismaFramework\Odm\BaseClasses\BaseForm;
use SismaFramework\Orm\Enumerations\FilterType;
use MyModule\App\Documents\CustomerDocument;

class CustomerDocumentForm extends BaseForm
{
    #[\Override]
    protected static function getDocumentName(): string
    {
        return CustomerDocument::class;
    }

    #[\Override]
    protected function injectRequest(): void
    {
    }

    #[\Override]
    protected function setFilterFieldsMode(): void
    {
        $this->addFilterFieldMode('name', FilterType::isString)
            ->addFilterFieldMode('age', FilterType::isInteger, [], true)
            ->addFilterFieldMode('status', FilterType::isEnumeration)
            ->addFilterFieldMode('referrer', FilterType::isDocument, [], true);
    }

    #[\Override]
    protected function setDocumentFromForm(): void
    {
        $this->addDocumentFromForm('address', AddressForm::class)
            ->addDocumentFromForm('comments', CommentForm::class);
    }

    #[\Override]
    protected function customFilter(): bool
    {
        return true;
    }
}
```

```php
public function create(Request $request): Response
{
    $form = new CustomerDocumentForm();
    $form->handleRequest($request);
    if ($form->isSubmitted() && $form->isValid()) {
        $customer = $form->resolveDocument();
        (new CustomerDocumentModel())->save($customer);
        return $this->router->redirect('customer/index');
    }
    $this->vars['customer'] = $form->getDocumentDataToStandardEntity();
    $this->vars['formErrors'] = $form->getFilterErrors();
    return Render::generateView('customer/create', $this->vars, $form->getResponseType());
}
```

Per modificare un documento esistente lo si passa al costruttore: `new CustomerDocumentForm($customer)`.

Il form gestisce **solo i campi per cui è dichiarato un filtro**: gli altri valori della richiesta vengono ignorati. Ogni valore viene convertito nel tipo dichiarato prima di applicare il filtro, per cui `isInteger`, `isBoolean`, `isEnumeration`, `isDate` o `isDocument` ricevono già un intero, un booleano, un case, una data o il documento riferito; i campi senza tipo dichiarato restano stringhe. Un valore che non si può convertire (un intero non numerico, un case inesistente, un riferimento a un documento che non esiste) è un errore del campo, e il form conserva il valore inviato per mostrarlo di nuovo. Un campo `'bool'` assente vale `false`, come una checkbox non selezionata; gli altri campi assenti o vuoti valgono `null`, accettato solo se il filtro lo permette.

`addDocumentFromForm()` collega a un campo il form di un sotto-documento incorporato, singolo o in lista: i valori arrivano annidati nella richiesta (`address[city]`, `comments[0][text]`) e gli errori si leggono con `$formErrors->address->cityError` o `$formErrors->comments[0]->textError`. Nella modifica i sotto-documenti esistenti vengono aggiornati, non sostituiti; per una lista contano le chiavi inviate, per cui un elemento non inviato viene tolto. Il form di un riferimento a un altro documento non è previsto: un riferimento si sceglie tra i documenti esistenti con `FilterType::isDocument`.

`sisma scaffold <Documento> <Modulo> --document` genera, a partire da un documento esistente, il form con i filtri dei campi dichiarati, nella cartella indicata da `DOCUMENT_FORMS` (`DocumentForms` per default), insieme a modello, controller e viste (vedi [Scaffolding](scaffolding.md#scaffolding-dei-documenti)).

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
| `like` | `$regex` | corrisponde al pattern con i caratteri jolly SQL (`%` e `_`) |
| `notLike` | `$not` | non corrisponde al pattern |
| `regex` | `$regex` | corrisponde all'espressione regolare |
| `notRegex` | `$not` | non corrisponde all'espressione regolare |
| `isNull` | `$eq null` | campo assente o null |
| `isNotNull` | `$ne null` | campo presente e non null |

`like` usa la stessa sintassi dell'ORM: `%` sta per qualsiasi sequenza di caratteri, anche vuota, `_` per un solo carattere, e il pattern deve corrispondere all'intero valore (`'mongo%'` trova i valori che iniziano per "mongo", `'%db%'` quelli che contengono "db"). Per cercare un `%`, un `_` o una `\` letterali li si fa precedere da `\`. Tutti gli altri caratteri valgono per sé stessi, per cui il testo inserito dall'utente si può usare senza precauzioni. Il confronto non distingue maiuscole e minuscole.

`regex` e `notRegex` usano invece il valore come espressione regolare, senza escape e senza ancore implicite: `'^[A-Z]{3}-\d+$'`. Anche qui il confronto non distingue maiuscole e minuscole, come `REGEXP` dell'ORM sulle collation `_ci`. Il valore non va composto con il testo inserito dall'utente senza applicargli `preg_quote()`, perché un'espressione costruita ad arte può rallentare il database o restituire l'intera collezione.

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

In una sequenza di condizioni AND ha la precedenza su OR: `a AND b OR c` vale `(a AND b) OR c`. Per un ordine diverso si raggruppano le condizioni con `whereGroup()`, `andWhereGroup()` e `orWhereGroup()`, che ricevono una funzione a cui viene passata una nuova `DocumentQuery`. I gruppi si possono annidare; un gruppo vuoto viene ignorato.

```php
// status = 'published' AND (viewCount > 100 OR featured = true)
$query = (new DocumentQuery())
    ->where('status', FilterOperator::equal, 'published')
    ->andWhereGroup(fn(DocumentQuery $group) => $group
        ->where('viewCount', FilterOperator::greater, 100)
        ->orWhere('featured', FilterOperator::equal, true));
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
| `regex` | operatori `regex` e `notRegex` |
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
├── Attributes/ListOf.php              — tipo degli elementi di un campo lista
├── Traits/OdmKeyword.php              — forza ogni enum a tradursi per ogni adapter
├── Enumerations/
│   ├── AdapterCapability.php          — funzionalità che un adapter può supportare
│   ├── AdapterType.php                — mongodb (+ futuri adapter)
│   ├── ArrayOperation.php             — push, pull, addToSet
│   ├── FilterOperator.php             — operatori di filtro neutri
│   ├── LogicalOperator.php            — and, or
│   └── Indexing.php                   — asc=1, desc=-1
├── BaseClasses/
│   ├── BaseFieldContainer.php         — campi, change tracking e tipi dichiarati
│   ├── BaseDocument.php               — documento con collezione e indici
│   ├── BaseEmbeddedDocument.php       — sotto-documento incorporato
│   ├── BaseForm.php                   — form per documenti e sotto-documenti
│   ├── BaseResultSet.php              — iteratore risultati, agnostico dal driver
│   ├── BaseAdapter.php                — contratto astratto per tutti gli adapter
│   └── BaseModel.php                  — repository base
├── HelperClasses/
│   ├── DocumentQuery.php              — AST neutro (non SQL, non MongoDB)
│   ├── DocumentMapper.php             — coordinatore della persistenza
│   ├── FieldDeclaration.php           — tipo, nullabilità e default di un campo
│   ├── FieldDeclarationReader.php     — lettura dei campi dalle proprietà del documento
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
| Schema | Fisso, definito da proprietà `protected` tipizzate | Campi noti in proprietà `protected` tipizzate, più i campi liberi non dichiarati |
| Primary key | `int $id` (auto-increment SQL) | `string $_id` (ObjectId MongoDB) |
| Relazioni | FK tipizzate, lazy loading, collezioni inverse ed eager loading con join | Sotto-documenti incorporati o riferimenti dichiarati, con lazy loading o caricamento anticipato; nessuna collezione inversa |
| Query builder | `Query` (frammenti SQL) | `DocumentQuery` (AST neutro) |
| Tipi custom | Ricostruiti dal tipo delle proprietà | Ricostruiti dal tipo delle proprietà dichiarate (vedi [Dichiarare i tipi dei campi](#dichiarare-i-tipi-dei-campi)) |
| Indici | Nello schema SQL | Dichiarati in `getIndexes()` e creati con `sisma odm-indexes` |
| Transazioni | ACID via PDO | Su replica set o cluster sharded |
| Change tracking | Via `__set` su proprietà dichiarate | Via `__set` su tutti i campi, dichiarati e liberi, esteso ai sotto-documenti con `isModified()` |
| Form | `Orm\BaseClasses\BaseForm` | `Odm\BaseClasses\BaseForm` (vedi [Form dei documenti](#form-dei-documenti)) |
| Proprietà cifrate | Attributo `#[Encrypted]` | Non disponibili |
| Cancellazione dei riferiti | Protetta da `ReferencedEntityDeletionPermission` per le entità che estendono `ReferencedEntity`, anche verso i documenti che le referenziano | Protetta per tutti i documenti, verso documenti ed entità, nelle cancellazioni singole e in quelle multiple del modello (vedi [Integrità referenziale](#integrità-referenziale)) |
