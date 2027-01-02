# Scaffolding

La libreria è dotata di un meccanismo di scaffolding che, data un'entità, ne genera i seguenti relativi componenti con le implementazioni di base descritte:

- `Controller`: viene generato implementando il pattern CRUD con i metodi `index`, `create`, `update` e `delete`

- `Model`: nel comando può essere indicata la tipologia della classe astratta che lo stesso dovrà estendere (`BaseModel`, `DependentModel` o `SelfDependentModel`). Qualora la scelta non venga esplicitata, il sistema effettuerà un controllo tramite il quale stabilirà in autonomia la classe astratta da estendere.

- `Form`: nell'implementazione base, verranno implementati i filtri standard per tutte le proprietà dell'entità. Il sistema analizza automaticamente il tipo di ogni proprietà e genera il filtro appropriato (vedi sezione "Generazione Automatica dei Filtri" sotto).

- `Views`: nella cartella delle viste del modulo verrà creata la cartella che si riferisce al controller, con il nome dell'entità in camelCase (`product` per `Product`), la stessa da cui il controller generato renderizza le viste; al suo interno verranno creati (vuoti) i files relativi alle view `index`, `create` e `update`

Tale comando presuppone che l'entità di riferimento sia stata precedentemente creata manualmente dallo sviluppatore.

## Generazione Automatica dei Filtri

Il sistema di scaffolding analizza ogni proprietà dell'entità tramite **Reflection** e genera automaticamente il filtro di validazione appropriato nel Form. La mappatura avviene secondo la seguente logica:

### Tipi Supportati e Filtri Generati

| Tipo Proprietà | FilterType Generato | Descrizione |
|----------------|---------------------|-------------|
| `int` | `FilterType::isInteger` | Valida numeri interi |
| `float` | `FilterType::isFloat` | Valida numeri decimali |
| `string` | `FilterType::isString` | Valida stringhe di testo |
| `bool` | `FilterType::isBoolean` | Valida valori booleani |
| `BaseEntity` (e sottoclassi) | `FilterType::isEntity` | Valida entità referenziate |
| `BaseDocument` (e sottoclassi) | `FilterType::isDocument` | Valida documenti dell'[ODM](odm.md) referenziati |
| `BackedEnum` | `FilterType::isEnumeration` | Valida enum PHP 8.1+ |
| `SismaDate` | `FilterType::isDate` | Valida date |
| `SismaDateTime` | `FilterType::isDatetime` | Valida date con orario |
| `SismaTime` | `FilterType::isTime` | Valida orari |
| `SismaJson` | `FilterType::isJson` | Valida documenti JSON (oggetti o array) |

### Gestione Proprietà Nullable

Se una proprietà è dichiarata **nullable** (es. `?string`, `?int`), il sistema aggiunge automaticamente un array di parametri vuoto e il flag `true` come quarto argomento di `addFilterFieldMode()`, per permettere valori nulli:

```php
// Proprietà non-nullable
protected string $title;
// Genera: $this->addFilterFieldMode("title", FilterType::isString);

// Proprietà nullable
protected ?string $description;
// Genera: $this->addFilterFieldMode("description", FilterType::isString, [], true);
```

### Esempio di Form Generato

Data questa entità:

```php
class Product extends BaseEntity
{
    protected int $id;
    protected string $name;
    protected ?string $description;
    protected float $price;
    protected bool $inStock;
    protected SismaDateTime $createdAt;
    protected Category $category;
    protected ProductStatus $status; // BackedEnum
}
```

Il sistema genererà automaticamente questo codice nel Form:

```php
protected function setFilterFieldsMode(): void
{
    $this->addFilterFieldMode("id", FilterType::isInteger)
         ->addFilterFieldMode("name", FilterType::isString)
         ->addFilterFieldMode("description", FilterType::isString, [], true)
         ->addFilterFieldMode("price", FilterType::isFloat)
         ->addFilterFieldMode("inStock", FilterType::isBoolean)
         ->addFilterFieldMode("createdAt", FilterType::isDatetime)
         ->addFilterFieldMode("category", FilterType::isEntity)
         ->addFilterFieldMode("status", FilterType::isEnumeration);
}
```

### Personalizzazione Post-Generazione

Dopo la generazione, è possibile personalizzare i filtri manualmente, ad esempio:

- Aggiungendo validazioni di lunghezza per le stringhe
- Specificando range per i numeri
- Aggiungendo filtri custom nel metodo `customFilter()`
- Implementando logica di validazione complessa

**Esempio di personalizzazione:**

```php
protected function setFilterFieldsMode(): void
{
    $this->addFilterFieldMode("id", FilterType::isInteger)
         ->addFilterFieldMode("name", FilterType::isLimitString, [3, 100]) // Min 3, Max 100 caratteri
         ->addFilterFieldMode("description", FilterType::isString, [], true)
         ->addFilterFieldMode("price", FilterType::isFloat)
         ->addFilterFieldMode("inStock", FilterType::isBoolean)
         ->addFilterFieldMode("createdAt", FilterType::isDatetime)
         ->addFilterFieldMode("category", FilterType::isEntity)
         ->addFilterFieldMode("status", FilterType::isEnumeration);
}
```

## Funzionamento

Lo scaffolding viene eseguito tramite un comando da lanciare dalla riga di comando dalla root del progetto.

### Sintassi del comando

Il comando per avviare il processo di scaffolding è il seguente:

```bash
php SismaFramework/Console/sisma scaffold <entity> <module> [options]
```

### Argomenti

Il comando richiede due argomenti obbligatori:

- `<entity>`: Il nome della classe dell'entità per la quale generare i file (es. `Product`).
- `<module>`: Il nome del modulo in cui si trova l'entità e dove verranno creati i nuovi file (es. `Catalog`).

### Opzioni

È possibile personalizzare il comportamento del comando tramite le seguenti opzioni:

- `--force`: Se i file da generare (Controller, Model, Form, Views) esistono già, questa opzione forza la loro sovrascrittura. In assenza di questa opzione, il comando si interromperà con un errore per prevenire la perdita di dati.

- `--type=<TIPO>`: Permette di specificare esplicitamente il tipo di modello da generare. I valori accettati sono:
  
  - `BaseModel`
  - `DependentModel`
  - `SelfDependentModel`
    Se questa opzione non viene fornita, il sistema analizzerà l'entità per determinare automaticamente il tipo di modello più appropriato. Ad esempio, se l'entità estende `SelfReferencedEntity`, verrà generato un `SelfDependentModel`. Se ha proprietà che sono altre entità, verrà generato un `DependentModel`. Altrimenti, verrà generato un `BaseModel`.

- `--document`: il primo argomento indica un documento dell'[ODM](odm.md) invece di un'entità (vedi [Scaffolding dei documenti](#scaffolding-dei-documenti)). Non è compatibile con `--type`.

- `--template=<PERCORSO>`: Permette di specificare un percorso a una cartella contenente template personalizzati per la generazione dei file. Se questa opzione non viene specificata, verranno utilizzati i template predefiniti del framework. La cartella deve avere la seguente struttura:
  
  - `Controllers/`
    - `EntityController.tpl`
  - `Forms/`
    - `EntityForm.tpl`
  - `Models/`
    - `EntityModel.tpl`
  - `Views/`
    - `crud/`
      - `create.tpl`
      - `index.tpl`
      - `update.tpl`

  Con `--document` i template usati sono `Controllers/DocumentController.tpl`, `DocumentForms/DocumentForm.tpl`, `DocumentModels/DocumentModel.tpl` e le stesse viste. Le cartelle rispecchiano quelle del modulo applicativo in cui vengono generati i file; fino alla 13.0.0 i template stavano tutti nella cartella principale, con i nomi `Controller.tpl`, `Form.tpl`, `Model.tpl`, `DocumentController.tpl`, `DocumentForm.tpl` e `DocumentModel.tpl`, e le viste direttamente in `Views/` (vedi [UPGRADING.md](../UPGRADING.md)).

### Prerequisiti e Struttura delle Cartelle

Per il corretto funzionamento dello scaffolding, è necessario che:

1. La classe dell'entità esista già all'interno del modulo specificato, nel percorso `<NomeModulo>/Application/Entities/<NomeEntita>.php`.
2. Esistano la cartella del modulo e la sua cartella `Application/`: in caso contrario il comando termina con un errore.

Le cartelle `Controllers`, `Models`, `Forms`, `Entities` e `Views` di `<NomeModulo>/Application/`, se mancano, vengono create automaticamente. I loro nomi sono quelli delle costanti `CONTROLLERS`, `MODELS`, `FORMS`, `ENTITIES` e `VIEWS` della configurazione, e i file vengono generati nelle stesse cartelle. Al termine il comando elenca i file generati.

### Esempio di utilizzo

Supponiamo di aver creato un'entità `Product` nel modulo `Catalog`. Per generare il controller, il modello, il form e le viste di base, si può eseguire il seguente comando dalla root del progetto:

```bash
php SismaFramework/Console/sisma scaffold Product Catalog
```

Questo comando creerà i seguenti file:

- `Catalog/Application/Controllers/ProductController.php`
- `Catalog/Application/Models/ProductModel.php`
- `Catalog/Application/Forms/ProductForm.php`
- `Catalog/Application/Views/product/index.php` (e gli altri file delle viste)

Se i file esistono già e si desidera sovrascriverli, si può usare:

```bash
php SismaFramework/Console/sisma scaffold Product Catalog --force
```

Per forzare un tipo di modello specifico:

```bash
php SismaFramework/Console/sisma scaffold Product Catalog --type=DependentModel
```

Per utilizzare template personalizzati:

```bash
php SismaFramework/Console/sisma scaffold Product Catalog --template=/path/to/custom/templates
```

## Scaffolding dei documenti

Con l'opzione `--document` lo scaffolding parte da un documento dell'[ODM](odm.md), come per le entità: il documento va scritto prima dallo sviluppatore, nella cartella indicata da `DOCUMENT_PATH` (`Application/Documents/` per default) e nel namespace `DOCUMENT_NAMESPACE`. Se non esiste, il comando termina con un errore.

```bash
php SismaFramework/Console/sisma scaffold Article Blog --document
```

Per un documento che estende `BaseDocument` vengono generati:

- `DocumentModels/<Nome>Model.php`: il modello, che estende `Odm\BaseClasses\BaseModel`, nel namespace `DOCUMENT_MODEL_NAMESPACE`, da cui il framework lo ricava per risolvere i documenti negli argomenti delle action
- `<DOCUMENT_FORMS>/<Nome>Form.php` (`DocumentForms` per default): il form, che estende `Odm\BaseClasses\BaseForm`
- `Controllers/<Nome>Controller.php`: il controller CRUD con `index`, `create`, `update` e `delete`, che salva ed elimina tramite il `DocumentMapper` del controller
- `Views/<nome>/`: le viste `index`, `create` e `update`, vuote, nella cartella con il nome del documento in camelCase (`article` per `Article`), da cui il controller generato le renderizza

Un sotto-documento incorporato, che estende `BaseEmbeddedDocument`, non ha collezione né `_id`: per esso viene generato solo il form.

Il comando elenca al termine i file generati.

### Filtri dei documenti

I filtri vengono ricavati dai campi dichiarati come proprietà del documento, con la stessa corrispondenza delle entità (`int` → `isInteger`, `SismaDateTime` → `isDatetime`, enum → `isEnumeration`, entità → `isEntity`, e così via) e, come per le entità, un campo nullable genera un filtro facoltativo (`[], true`). In più:

| Tipo dichiarato | Codice generato |
|-----------------|-----------------|
| Documento (`BaseDocument`) | `FilterType::isDocument` in `setFilterFieldsMode()` |
| Lista (`array`, con o senza `#[ListOf]`) | `FilterType::isArray` in `setFilterFieldsMode()` |
| Sotto-documento incorporato (`BaseEmbeddedDocument`), singolo o in lista | `addDocumentFromForm()` in `setDocumentFromForm()`, con il form del sotto-documento |

I campi non dichiarati, e quelli dichiarati senza tipo o come `mixed`, non sono visibili allo scaffolding: i loro filtri vanno aggiunti a mano.

Il form di un sotto-documento incorporato viene generato nella stessa cartella se non esiste ancora, anche per i sotto-documenti annidati; un form già presente non viene sovrascritto, nemmeno con `--force`. Per rigenerarlo si esegue lo scaffolding del sotto-documento stesso.

**Esempio**: dato il documento

```php
class Article extends BaseDocument
{
    protected string $title;
    protected ?SismaDateTime $publishedAt;
    protected Author $author;
    #[ListOf('string')]
    protected array $tags = [];
    #[ListOf(Comment::class)]
    protected array $comments = [];
}
```

dove `Author` è un documento e `Comment` un sotto-documento incorporato, il form generato contiene:

```php
protected function setFilterFieldsMode(): void
{
    $this->addFilterFieldMode("title", FilterType::isString)
        ->addFilterFieldMode("publishedAt", FilterType::isDatetime, [], true)
        ->addFilterFieldMode("author", FilterType::isDocument)
        ->addFilterFieldMode("tags", FilterType::isArray);
}

protected function setDocumentFromForm(): void
{
    $this->addDocumentFromForm("comments", CommentForm::class);
}
```

e viene generato anche `CommentForm`, se manca.
