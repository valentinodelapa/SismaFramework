# Sample - Sito e Esempi di SismaFramework

Questa cartella contiene il **sito ufficiale del framework** con documentazione integrata ed esempi completi funzionanti.

## 🌐 Sito del Framework

Il modulo Sample include:

### 1. **Homepage** (`/home/index`)
- Landing page professionale con hero section
- Panoramica features del framework
- Quick start guide
- Link a documentazione ed esempi

### 2. **Documentazione Integrata** (`/docs/*`)
- **`/docs/index`** - Indice completo della documentazione
- **`/docs/view/file/{nome-file}`** - Viewer Markdown con:
  - Parser Markdown → HTML
  - Syntax highlighting per code blocks
  - Sidebar con navigazione
  - Navigation prev/next
  - Link per edit su GitHub

### 3. **Esempi Live** (`/sample/*`)
- Demo interattive di tutte le funzionalità
- Codice commentato e spiegato
- Best practices in azione

## 📁 Struttura

```
Sample/
├── Controllers/
│   ├── HomeController.php      # Landing page del framework
│   ├── DocsController.php      # Viewer documentazione MD
│   └── SampleController.php    # Esempi tecnici
├── Entities/                   # Entity con tipi diversi, relazioni e crittografia
├── Enumerations/               # BackedEnum personalizzate
├── Models/                     # Model con query custom e gestione relazioni
└── Views/
    ├── home/                   # Homepage e presentazione
    ├── docs/                   # Viewer documentazione
    ├── sample/                 # Esempi tecnici
    └── commonParts/
        ├── siteLayoutHeader.php # Header + navbar del layout comune
        └── siteLayoutFooter.php # Footer del layout comune
```

## 🚀 Come Utilizzare gli Esempi

### 1. **Configurazione Database**

Prima di utilizzare gli esempi, crea le tabelle nel database configurato in `ORM_DATABASE_*`. Dalla cartella del framework:

```bash
php Console/sisma orm-schema SismaFramework
```

Il comando crea le tabelle delle entità del Sample, con indici e chiavi esterne, a partire dagli attributi `#[Column]` e `#[Index]` delle entità (vedi [Generazione dello Schema del Database](../docs/orm-schema.md)). Con `--dry-run` stampa le istruzioni SQL senza eseguirle, e con `--empty-database` genera lo script completo senza bisogno di un database.

### 2. **Popola il Database (Opzionale)**

`database_setup.sql` svuota le tabelle e le popola con autori, articoli e categorie di esempio:

```bash
mysql -u <utente> -p <database> < Sample/database_setup.sql
```

In alternativa puoi inserire i dati a mano o creare delle Fixtures seguendo la documentazione.

### 3. **Naviga gli Esempi**

Accedi all'applicazione e visita:

- **`/sample/index`** - Pagina principale con tutti gli esempi
- **`/sample/show-article/id/1`** - Entity Injection
- **`/sample/filter-by-status/status/P`** - Enum Parameter Binding
- **`/sample/articles-by-author/authorId/1`** - Relazioni e Lazy Loading
- **`/sample/search?q=test`** - Request Autowiring
- **`/sample/protected`** - Authentication

## 📚 Cosa Dimostrano gli Esempi

### **Entities**

#### **SampleBaseEntity** (BaseEntity)
Mostra l'uso di:
- ✅ Tipi nativi: `int`, `string`, `float`, `bool`
- ✅ Custom types: `SismaDateTime`
- ✅ BackedEnum: `ArticleStatus`
- ✅ Proprietà nullable
- ✅ Crittografia: `internalNotes` viene crittografata nel DB
- ✅ Valori di default: nella dichiarazione per scalari ed enum (`status`), con `#[DefaultValue]` per gli oggetti (`publishedAt`)

#### **SampleReferencedEntity** (ReferencedEntity)
Mostra:
- ✅ Entità referenziata da altre entità
- ✅ Cache automatica per performance
- ✅ Collezioni inverse: `$author->sampleDependentEntityCollection`
- ✅ Crittografia email

#### **SampleDependentEntity** (BaseEntity con relazione)
Mostra:
- ✅ Relazione Many-to-One
- ✅ Lazy Loading dell'autore
- ✅ Naming convention: `sampleReferencedEntity` → `sample_referenced_entity_id`

### **Models**

#### **SampleBaseEntityModel**
Dimostra:
- ✅ Ricerca testuale con `appendSearchCondition()`
- ✅ Metodi custom: `getPublishedArticles()`, `getFeaturedArticles()`
- ✅ Query Builder avanzato
- ✅ Conteggi con filtri enum

#### **SampleDependentEntityModel** (DependentModel)
Dimostra:
- ✅ Query basate su relazioni: `getArticlesByAuthor()`
- ✅ Metodi magici: `getBySampleReferencedEntity()`
- ✅ JOIN per evitare problema N+1
- ✅ Conteggi su entità correlate

### **Controller**

Il **SampleController** mostra:

1. **Entity Injection** - `showArticle(SampleBaseEntity $article)`
2. **Enum Binding** - `filterByStatus(ArticleStatus $status)`
3. **Autowiring Request** - `search(Request $request)`
4. **Autowiring Authentication** - `protected(Authentication $auth)`
5. **Custom Type Binding** - `articlesByDate(SismaDateTime $date)`
6. **Relazioni e Lazy Loading** - `articlesByAuthor(int $authorId)`

### **Enumerations**

**ArticleStatus** (BackedEnum) mostra:
- ✅ Valori tipizzati: `DRAFT = 'D'`, `PUBLISHED = 'P'`, `ARCHIVED = 'A'`
- ✅ Metodi custom: `getLabel()`, `isPublic()`
- ✅ Trait `SelectableEnumeration` per uso in form

### **Views**

Le viste dimostrano:
- ✅ Accesso sicuro ai dati: `htmlspecialchars()`
- ✅ Uso di proprietà entity: `$article->getTitle()`
- ✅ Metodi enum: `$status->getLabel()`
- ✅ Formattazione date: `$date->format('d/m/Y')`
- ✅ Controllo nullable: `$article->getContent() ?? ''`

## 🎯 Percorso di Apprendimento Consigliato

1. **Inizia con**: `/sample/index` per vedere tutti gli esempi
2. **Studia le Entity** in `Entities/` per capire la mappatura ORM
3. **Esplora i Model** in `Models/` per le query
4. **Analizza il Controller** in `Controllers/SampleController.php` per l'autowiring
5. **Guarda le Viste** in `Views/sample/` per il rendering

## 🔗 Link Utili

- [Documentazione Completa](../docs/index.md)
- [Guida Getting Started](../docs/getting-started.md)
- [ORM Guide](../docs/orm.md)
- [Controller Guide](../docs/controllers.md)

## 💡 Suggerimenti

- Gli esempi sono **funzionanti** e possono essere usati come template
- Copia e adatta il codice per i tuoi progetti
- Usa gli esempi per capire le best practices del framework
- Le Entity mostrano tutti i tipi supportati dall'ORM
- Il Controller mostra tutte le funzionalità di autowiring/binding

---

**Buon apprendimento con SismaFramework! 🚀**
