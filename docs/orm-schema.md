# Generazione dello Schema del Database

Il comando `sisma orm-schema` crea le tabelle del database a partire dalle entità dei moduli configurati in `MODULE_FOLDERS`. Le colonne si ricavano dai tipi delle proprietà, le chiavi esterne dalle proprietà che puntano ad altre entità e gli indici dall'attributo `#[Index]`. Le informazioni che il tipo PHP non esprime, come la lunghezza di una stringa o la precisione di un decimale, si aggiungono con l'attributo `#[Column]`.

Il comando crea solo le tabelle che non esistono ancora e lascia intatte quelle esistenti: non modifica colonne, indici o chiavi esterne di una tabella già creata. Per allineare un database esistente a entità modificate servono ancora istruzioni SQL scritte a mano.

## Uso del Comando

```bash
php SismaFramework/Console/sisma orm-schema [<modulo>]
```

Con il nome di un modulo, che deve essere presente in `MODULE_FOLDERS`, l'operazione si limita alle sue entità.

| Opzione | Effetto |
|---|---|
| `--dry-run` | Stampa le istruzioni SQL che verrebbero eseguite sul database, senza eseguirle |
| `--output=<file>` | Scrive nel file indicato le istruzioni SQL che verrebbero eseguite sul database, senza eseguirle |
| `--empty-database` | Genera lo script SQL di tutte le tabelle per un database vuoto, senza collegarsi al database; lo stampa, o lo scrive nel file indicato con `--output` |

Senza opzioni il comando si collega al database configurato in `ORM_DATABASE_*`, crea le tabelle mancanti con i loro indici, poi aggiunge le chiavi esterne delle tabelle appena create, e infine elenca le tabelle create e quelle già esistenti. Le chiavi esterne si aggiungono dopo aver creato tutte le tabelle, per cui l'ordine delle entità e i riferimenti circolari non sono un problema. Indicando un modulo, le tabelle referenziate da entità di altri moduli devono già esistere.

`--dry-run` e `--output` si collegano al database come l'esecuzione normale e mostrano esattamente le istruzioni che questa eseguirebbe, cioè quelle delle sole tabelle mancanti: servono a rivedere l'SQL prima di eseguirlo. Con `--empty-database` lo script contiene invece tutte le tabelle e non serve un database: è utile per preparare l'SQL di un'installazione nuova.

```bash
php SismaFramework/Console/sisma orm-schema --empty-database --output=schema.sql
```

Vengono considerate le classi concrete che estendono `BaseEntity` nella cartella `ENTITY_PATH` di ogni modulo. Due entità che darebbero lo stesso nome di tabella, perché hanno lo stesso nome di classe in moduli diversi, fanno fallire il comando prima di qualsiasi modifica.

## Tabelle e Colonne

Il nome della tabella e quelli delle colonne seguono le stesse convenzioni del `DataMapper`: il nome della classe e quelli delle proprietà in snake case, con il suffisso `_id` per le chiavi esterne. Le tabelle usano il motore InnoDB, con il charset e la collation di `ORM_SCHEMA_CHARACTER_SET` e `ORM_SCHEMA_COLLATION`.

| Proprietà | Colonna MySQL |
|---|---|
| chiave primaria (`DEFAULT_PRIMARY_KEY_PROPERTY_NAME`, di tipo `int`) | `INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY` |
| `int` | `INT` (con segno, perché il valore può essere negativo), o `INT UNSIGNED` con `#[Column(unsigned: true)]` |
| `float` | `DOUBLE`, o `DECIMAL(p,s)` con `#[Column(precision: p, scale: s)]` |
| `bool` | `TINYINT(1)` |
| `string` | `VARCHAR(ORM_SCHEMA_DEFAULT_STRING_LENGTH)`, o `VARCHAR(n)` con `#[Column(length: n)]`, o `TEXT` con `#[Column(type: ColumnType::text)]`, o `LONGBLOB` con `#[Column(type: ColumnType::blob)]` per i dati binari |
| enum con valori stringa | `ENUM(...)` con i valori dei casi |
| enum con valori interi | `INT` |
| `SismaDate` / `SismaDateTime` / `SismaTime` | `DATE` / `DATETIME` / `TIME` |
| `SismaJson` | `JSON` |
| entità | `INT UNSIGNED` con chiave esterna verso la tabella dell'entità, `ON DELETE RESTRICT ON UPDATE CASCADE` salvo un'azione diversa dichiarata con `#[ForeignKey]` |
| documento dell'ODM | `VARCHAR(ORM_SCHEMA_DEFAULT_STRING_LENGTH)` per l'identificativo, senza chiave esterna |
| proprietà con `#[Encrypted]` | `TEXT`, per il testo cifrato in base64 |
| vettore di inizializzazione di una proprietà cifrata | `VARBINARY(INITIALIZATION_VECTOR_BYTES)` |

Una proprietà nullable (`?string`) diventa una colonna `NULL`, le altre `NOT NULL`. Il valore iniziale scritto nella dichiarazione della proprietà (`protected bool $published = false;`) diventa il `DEFAULT` della colonna; per gli enum si usa il valore del caso. I valori assegnati con `#[DefaultValue]` sono oggetti creati a runtime e non hanno un equivalente nel database.

Gli enum senza valori (`enum Status { case active; }`) e i tipi non elencati non possono essere salvati in una colonna: il comando si ferma indicando la proprietà.

Chiavi primarie e chiavi esterne sono `INT UNSIGNED`, per cui una tabella generata può referenziare una tabella esistente creata con la stessa convenzione: MySQL accetta una chiave esterna solo tra colonne dello stesso tipo, segno compreso. La chiave esterna usa `ON DELETE RESTRICT` come protezione aggiuntiva, perché l'integrità referenziale è già garantita dall'applicazione, che impedisce di eliminare un'entità ancora referenziata (vedi [Introduzione all'ORM](orm.md)), e `ON UPDATE CASCADE`, che riporta sulle righe che la referenziano un eventuale cambio della chiave primaria. InnoDB crea da sé un indice sulla colonna di ogni chiave esterna.

## L'Attributo `#[Column]`

`#[Column]` personalizza la colonna di una proprietà `int`, `string` o `float`. Lo legge solo la generazione dello schema: il comportamento dell'entità a runtime non cambia.

```php
use SismaFramework\Orm\Attributes\Column;
use SismaFramework\Orm\BaseClasses\BaseEntity;
use SismaFramework\Orm\Enumerations\ColumnType;

class Article extends BaseEntity
{
    protected int $id;

    #[Column(length: 100)]
    protected string $title;

    #[Column(type: ColumnType::text)]
    protected ?string $body = null;

    #[Column(precision: 10, scale: 2)]
    protected float $price = 0.0;

    #[Column(unsigned: true)]
    protected int $views = 0;

    protected string $slug;
}
```

| Parametro | Applicabile a | Effetto |
|---|---|---|
| `type` | `string` (`ColumnType::string`, `ColumnType::text`, `ColumnType::blob`), `float` (`ColumnType::double`, `ColumnType::decimal`) | sceglie il tipo della colonna |
| `length` | colonne `string` | lunghezza del `VARCHAR` |
| `precision`, `scale` | colonne `decimal` | cifre totali e cifre decimali; `precision` implica `decimal` ed è obbligatoria con `ColumnType::decimal` |
| `unsigned` | `int` | colonna `INT UNSIGNED`, per i valori che non possono essere negativi, come i contatori |

Le colonne che il framework gestisce da sé, cioè chiave primaria, chiavi esterne, riferimenti a documenti, proprietà cifrate e vettori di inizializzazione, non accettano `#[Column]`. Un parametro non applicabile alla proprietà fa fallire la generazione con un messaggio che indica la proprietà.

Per le stringhe il default è `VARCHAR` e non `TEXT` perché una colonna `VARCHAR` si può indicizzare per intero e rendere unica, e accetta un valore di default. Per i testi lunghi, come contenuti o descrizioni, si usa `ColumnType::text`, e per i dati binari, come il contenuto di un file, `ColumnType::blob`, che crea una colonna `LONGBLOB`; come `TEXT`, una colonna `LONGBLOB` non può far parte di un indice.

## L'Attributo `#[ForeignKey]`

L'attributo `#[ForeignKey]`, sulle proprietà che referenziano un'entità, cambia l'azione eseguita dal database quando la riga referenziata viene eliminata:

```php
use SismaFramework\Orm\Attributes\ForeignKey;
use SismaFramework\Orm\Enumerations\ForeignKeyAction;

class SessionToken extends BaseEntity
{
    protected int $id;
    #[ForeignKey(onDelete: ForeignKeyAction::cascade)]
    protected User $user;
    #[ForeignKey(onDelete: ForeignKeyAction::setNull)]
    protected ?Device $device = null;
}
```

| Azione | Effetto dell'eliminazione della riga referenziata |
|---|---|
| `ForeignKeyAction::restrict` (default) | l'eliminazione fallisce finché esistono righe che la referenziano |
| `ForeignKeyAction::cascade` | il database elimina anche le righe che la referenziano (`ON DELETE CASCADE`) |
| `ForeignKeyAction::setNull` | il database imposta a `NULL` la colonna delle righe che la referenziano (`ON DELETE SET NULL`); richiede una proprietà nullable |

L'aggiornamento resta sempre `ON UPDATE CASCADE`. Le altre azioni dell'enumerazione, `noAction` e `setDefault`, non sono ammesse: in InnoDB `NO ACTION` equivale a `RESTRICT` e `SET DEFAULT` non è supportata. Un'azione non ammessa, `setNull` su una proprietà non nullable o l'attributo su una proprietà che non referenzia un'entità fanno fallire la generazione.

Il default `RESTRICT` è la scelta consigliata: le eliminazioni eseguite dal database non passano dall'ORM, per cui le entità già caricate e conservate nella cache dell'ORM non vengono aggiornate e l'eventuale logica dell'applicazione legata all'eliminazione, come la rimozione di file o la scrittura di log, non viene eseguita. Le dipendenze si eliminano quindi nell'applicazione, prima dell'entità referenziata. `cascade` e `setNull` sono adatte a dati puramente tecnici, come token o log, o a schemi condivisi con altre applicazioni.

## L'Attributo `#[Index]`

Gli indici si dichiarano sulla classe dell'entità con l'attributo ripetibile `#[Index]`, uno per indice, come per i documenti dell'[ODM](odm.md#indici). Gli indici dichiarati dalle classi genitrici valgono anche per le sottoclassi.

```php
use SismaFramework\Orm\Attributes\Index;
use SismaFramework\Orm\Enumerations\Indexing;

#[Index(['slug'], unique: true)]
#[Index(['status' => Indexing::asc, 'publishedAt' => Indexing::desc])]
#[Index(['title', 'body'], text: true)]
#[Index(['author', 'status'], name: 'article_author_status')]
class Article extends BaseEntity
{
    // ...
}
```

| Parametro | Significato |
|---|---|
| `properties` | proprietà dell'indice: un elenco (ordine crescente) o `proprietà => Indexing` |
| `unique` | indice unico: rifiuta le righe con valori già presenti |
| `text` | indice `FULLTEXT`, necessario per la ricerca testuale dell'ORM; non può essere unico |
| `name` | nome dell'indice; per default è `tabella_colonne_tipo` (`article_slug_unique`, `article_title_body_text`) |

L'indice si dichiara con i nomi delle proprietà, anche per le chiavi esterne (`author` diventa la colonna `author_id`). Una proprietà che non esiste o che non è salvata in una colonna fa fallire la generazione, così un indice non resta indietro quando si rinomina una proprietà. Le colonne `TEXT` e `JSON` possono far parte solo di un indice testuale, le colonne `LONGBLOB` di nessun indice, e un indice testuale accetta solo colonne di testo.

I nomi di indici e chiavi esterne più lunghi di 64 caratteri, il limite di MySQL, vengono accorciati e completati con un hash del nome originale, così restano unici.
