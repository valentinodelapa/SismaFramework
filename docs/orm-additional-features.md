# Funzionalità Avanzate dell'ORM

Oltre alle operazioni CRUD di base, l'ORM di SismaFramework offre diverse funzionalità avanzate che migliorano le performance, la sicurezza e l'integrità dei dati.

## Identity Map (Cache per Richiesta)

L'ORM implementa il pattern **Identity Map**. Questo significa che mantiene una cache interna di tutte le entità caricate durante il ciclo di vita di una singola richiesta HTTP.

I vantaggi sono due:
1.  **Performance:** Se richiedi la stessa entità più volte (es. `getEntityById(42)` in punti diversi del codice), la query al database verrà eseguita solo la prima volta. Le richieste successive restituiranno l'oggetto già presente in memoria, riducendo drasticamente le query duplicate.
2.  **Coerenza:** Garantisce che esista una sola istanza di un'entità specifica per richiesta. Se modifichi un'entità in una parte del codice, la modifica sarà visibile in qualsiasi altro punto che fa riferimento a quella stessa entità, prevenendo dati inconsistenti.

Questa cache è automatica ed è attiva quando `ORM_CACHE` vale `true` (il default). Per le query diverse da `getEntityById()` la query viene comunque eseguita, ma le entità già in memoria sostituiscono quelle lette dal database (vedi [Performance](performance.md)).

## Generazione Cache delle Relazioni

Le funzionalità "magiche" dell'ORM, come le collezioni inverse (es. `$user->postCollection`), sono possibili grazie a un file di cache, `entityReferenceCache.json`.

Questo file contiene una mappa di tutte le relazioni tra le entità del tuo progetto. Viene generato automaticamente dal framework analizzando le proprietà tipizzate delle tue classi `Entity`.

Questa cache è fondamentale per:
-   **Risolvere le relazioni inverse:** Permette all'ORM di sapere che `postCollection` su un'entità `User` deve cercare tutte le entità `Post` la cui proprietà `author` è l'utente corrente.
-   **Proteggere l'integrità referenziale:** Viene usata dal componente di Sicurezza (in particolare dalla classe `ReferencedEntityDeletionPermission`) per impedire l'eliminazione di un'entità se è ancora referenziata da altre. Il controllo riguarda le entità che estendono `ReferencedEntity` eliminate con `DataMapper::delete()` o con i metodi di cancellazione dei modelli: `deleteEntityById()`, `deleteEntityCollectionByProperties()`, i metodi magici `deleteBy...()`, `deleteEntityCollectionByParent()` di `SelfDependentModel` e `deleteEntityCollectionByQuery()`, da usare nei metodi personalizzati dei modelli. Nelle cancellazioni dei modelli il controllo riguarda l'intero insieme delle entità eliminate: per ogni chiave esterna che punta all'entità viene eseguito un solo conteggio, con le stesse condizioni della cancellazione, senza caricare le entità; i riferimenti tra entità eliminate nella stessa operazione, come quelli tra padre e figli in `SelfDependentModel`, non bloccano la cancellazione. `DataMapper::deleteBatch()` esegue invece la `DELETE` così com'è, senza controlli, come l'SQL eseguito direttamente con l'adapter. Il controllo avviene prima della cancellazione e non può escludere un riferimento aggiunto nel frattempo da un'altra richiesta: solo un vincolo `FOREIGN KEY` nel database lo garantisce. Lo stesso controllo, nelle cancellazioni singole e in quelle dei modelli, considera anche i documenti dell'ODM che dichiarano un riferimento all'entità, ricavati da una mappa separata salvata nel file `DOCUMENT_REFERENCE_CACHE_PATH` (vedi [Integrità referenziale](odm.md#integrità-referenziale)).

Il percorso di questo file è definito nel file `Config/config.php` tramite le costanti `REFERENCE_CACHE_DIRECTORY` e `ENTITY_REFERENCE_CACHE_PATH`. In un progetto installato con `sisma install`, si trova in:

```
Cache/entityReferenceCache.json
```

Se questo file diventa obsoleto (ad esempio, dopo aver aggiunto una nuova relazione), puoi semplicemente eliminarlo. Il framework lo rigenererà automaticamente alla richiesta successiva.

* * *

[Indice](index.md) | Precedente: [Introduzione all'ORM](orm.md) | Successivo: [Sicurezza](security.md)
