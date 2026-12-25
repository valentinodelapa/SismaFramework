-- =====================================================
-- Dati di esempio del Sample di SismaFramework
-- =====================================================
-- Le tabelle si creano dalle entità del Sample con il comando:
--
--   php Console/sisma orm-schema SismaFramework
--
-- Questo script svuota le tabelle e le popola con dati di esempio
-- per provare tutte le funzionalità del Sample. Si può rieseguire.

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `sample_multiple_dependent_entity`;
TRUNCATE TABLE `sample_self_referenced_entity`;
TRUNCATE TABLE `sample_dependent_entity`;
TRUNCATE TABLE `sample_base_entity`;
TRUNCATE TABLE `sample_referenced_entity`;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- POPOLAMENTO DATI DI ESEMPIO
-- =====================================================

-- Inserimento Autori (sample_referenced_entity)
-- NOTA: email e internal_notes sono crittografate, quindi inseriamo placeholder
-- Il framework le crittograferà automaticamente quando inserite tramite ORM

INSERT INTO `sample_referenced_entity` (`full_name`, `email`, `email_initialization_vector`, `bio`, `verified`) VALUES
('Mario Rossi', 'ENCRYPTED_DATA_PLACEHOLDER', NULL, 'Sviluppatore PHP senior con 10+ anni di esperienza in framework MVC e architetture enterprise.', 1),
('Laura Bianchi', 'ENCRYPTED_DATA_PLACEHOLDER', NULL, 'Tech writer e content creator specializzata in tutorial di programmazione e best practices.', 1),
('Giuseppe Verdi', 'ENCRYPTED_DATA_PLACEHOLDER', NULL, 'Full-stack developer appassionato di ORM e database optimization.', 0),
('Anna Neri', 'ENCRYPTED_DATA_PLACEHOLDER', NULL, NULL, 0),
('Paolo Ferrari', 'ENCRYPTED_DATA_PLACEHOLDER', NULL, 'DevOps engineer con focus su CI/CD e cloud infrastructure.', 1);

-- Inserimento Articoli Base (sample_base_entity)
INSERT INTO `sample_base_entity` (`title`, `content`, `rating`, `featured`, `published_at`, `status`, `internal_notes`, `internal_notes_initialization_vector`) VALUES
('Introduzione a SismaFramework', 'SismaFramework è un framework PHP moderno che sfrutta le potenzialità di PHP 8.3+ per creare applicazioni web robuste e manutenibili. In questo articolo esploreremo le caratteristiche principali.', 4.5, 1, '2025-01-15 10:00:00', 'P', NULL, NULL),
('ORM e Data Mapper Pattern', 'Il pattern Data Mapper separa la logica di business dalla persistenza dei dati, permettendo un codice più pulito e testabile. Scopriamo come implementarlo correttamente.', 4.8, 1, '2025-01-16 14:30:00', 'P', 'ENCRYPTED_NOTES_PLACEHOLDER', NULL),
('Lazy Loading nelle Relazioni', 'Il lazy loading è una tecnica per ottimizzare le performance caricando i dati solo quando necessario. Vediamo come SismaFramework lo implementa automaticamente.', 4.2, 0, '2025-01-17 09:15:00', 'P', NULL, NULL),
('BackedEnum in PHP 8.1+', 'Gli enum tipizzati di PHP 8.1+ permettono di rappresentare valori fissi in modo type-safe. Un must-have per ogni applicazione moderna.', 4.6, 1, '2025-01-18 16:45:00', 'P', NULL, NULL),
('Query Builder Avanzato', 'Costruire query complesse in modo programmatico e sicuro usando il Query Builder del framework.', 3.9, 0, '2025-01-19 11:20:00', 'P', NULL, NULL),
('Crittografia a Livello di Entity', 'Come proteggere dati sensibili crittografandoli automaticamente a livello di entity properties.', 4.7, 1, '2025-01-20 13:00:00', 'P', 'ENCRYPTED_NOTES_PLACEHOLDER', NULL),
('Bozza: Dependency Injection', 'Articolo in lavorazione sulla dependency injection automatica nel framework...', 0.0, 0, '2025-01-21 08:00:00', 'D', NULL, NULL),
('Archiviato: Old Tutorial', 'Vecchio tutorial non più attuale, mantenuto per riferimento storico.', 3.5, 0, '2024-12-01 10:00:00', 'A', NULL, NULL),
('Routing Avanzato', 'Gestione del routing con parametri tipizzati, entity injection ed enum binding.', 4.4, 0, '2025-01-22 15:30:00', 'P', NULL, NULL),
('Testing con PHPUnit', 'Strategie per testare applicazioni costruite con SismaFramework usando PHPUnit e mock objects.', 4.1, 0, '2025-01-23 12:00:00', 'P', NULL, NULL);

-- Inserimento Articoli con Autore (sample_dependent_entity)
INSERT INTO `sample_dependent_entity` (`title`, `content`, `created_at`, `status`, `views`, `sample_referenced_entity_id`) VALUES
('Il mio primo articolo', 'Contenuto del primo articolo scritto da Mario Rossi. Parla di architettura software e best practices.', '2025-01-10 10:00:00', 'P', 150, 1),
('Pattern MVC Spiegato', 'Una guida completa al pattern Model-View-Controller scritta da Laura Bianchi.', '2025-01-11 14:00:00', 'P', 320, 2),
('Database Optimization Tips', 'Giuseppe Verdi condivide i suoi trucchi per ottimizzare query e indici database.', '2025-01-12 09:30:00', 'P', 280, 3),
('Sicurezza nelle Web App', 'Mario Rossi spiega come proteggere le applicazioni web da vulnerabilità comuni.', '2025-01-13 16:00:00', 'P', 510, 1),
('Tutorial: Costruire un Blog', 'Laura Bianchi guida passo-passo nella creazione di un blog con SismaFramework.', '2025-01-14 11:00:00', 'P', 890, 2),
('Bozza: Performance Tuning', 'Articolo in bozza di Giuseppe Verdi su come migliorare le performance.', '2025-01-15 08:00:00', 'D', 5, 3),
('CI/CD per PHP', 'Paolo Ferrari presenta una pipeline completa per continuous integration e deployment.', '2025-01-16 13:30:00', 'P', 420, 5),
('Docker per Sviluppatori', 'Come containerizzare applicazioni PHP usando Docker e Docker Compose.', '2025-01-17 10:15:00', 'P', 680, 5),
('Note di Anna', 'Un breve articolo di test scritto da Anna Neri.', '2025-01-18 15:00:00', 'D', 2, 4),
('Migrazione Legacy Code', 'Mario Rossi condivide strategie per migrare vecchio codice a framework moderni.', '2025-01-19 12:45:00', 'P', 340, 1);

-- Inserimento Categorie Gerarchiche (sample_self_referenced_entity)
INSERT INTO `sample_self_referenced_entity` (`name`, `parent_sample_self_referenced_entity_id`) VALUES
('Programming', NULL),
('PHP', 1),
('JavaScript', 1),
('Frameworks', 2),
('Laravel', 4),
('Symfony', 4),
('SismaFramework', 4),
('Frontend', 3),
('React', 8),
('Vue.js', 8),
('Database', NULL),
('MySQL', 11),
('PostgreSQL', 11),
('DevOps', NULL),
('Docker', 14),
('Kubernetes', 14);

-- Inserimento Multiple Dependencies (sample_multiple_dependent_entity)
INSERT INTO `sample_multiple_dependent_entity` (`name`, `sample_referenced_entity_one_id`, `sample_referenced_entity_two_id`) VALUES
('Collaborazione Mario-Laura', 1, 2),
('Review Giuseppe-Paolo', 3, 5),
('Pair Programming Mario-Giuseppe', 1, 3);

-- =====================================================
-- VERIFICA DATI INSERITI
-- =====================================================

SELECT
    'sample_referenced_entity' as tabella,
    COUNT(*) as record_inseriti
FROM sample_referenced_entity
UNION ALL
SELECT
    'sample_base_entity',
    COUNT(*)
FROM sample_base_entity
UNION ALL
SELECT
    'sample_dependent_entity',
    COUNT(*)
FROM sample_dependent_entity
UNION ALL
SELECT
    'sample_self_referenced_entity',
    COUNT(*)
FROM sample_self_referenced_entity
UNION ALL
SELECT
    'sample_multiple_dependent_entity',
    COUNT(*)
FROM sample_multiple_dependent_entity;

-- =====================================================
-- FINE SCRIPT
-- =====================================================
-- Database popolato con successo!
-- Puoi ora testare tutte le funzionalità del Sample.
--
-- NOTE IMPORTANTI:
-- - Email e internal_notes contengono placeholder perché vengono
--   crittografate automaticamente dal framework quando inserite tramite ORM
-- - Per avere dati reali crittografati, usa il framework per inserire i dati
