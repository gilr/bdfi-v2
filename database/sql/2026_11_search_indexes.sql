-- =====================================================================================
-- Index de recherche et de tri pour les pages publiques (accès aux fiches par slug,
-- index par initiale et tris par nom, accueil et programme sur publications).
--
-- Équivalent "à la main" (pour phpMyAdmin, sans artisan) de la migration Laravel :
--   - 2026_11_28_100000_add_search_indexes
-- Les deux doivent rester strictement identiques (mêmes noms d'index que ceux générés par Laravel).
--
-- Aucune donnée n'est modifiée : seuls des index sont ajoutés. Durée : quelques secondes par table.
-- À exécuter en 3 ÉTAPES SÉPARÉES (chacune son propre "Exécuter" dans phpMyAdmin).
-- =====================================================================================


-- ======================== ÉTAPE 1/3 : contrôle préalable (lecture seule) ========================
-- Chaque requête doit renvoyer 0 ligne. Sinon, les index listés existent déjà : retirer de l'étape 2
-- les lignes "ADD INDEX" correspondantes (sinon erreur "Duplicate key name").
-- (SHOW INDEX plutôt que information_schema, qui peut être illisible chez l'hébergeur : cas de la production)
SHOW INDEX FROM `authors` WHERE `Key_name` IN ('authors_slug_index', 'authors_name_index');
SHOW INDEX FROM `publications` WHERE `Key_name` IN ('publications_slug_index', 'publications_name_index', 'publications_status_index', 'publications_approximate_parution_index', 'publications_created_at_index', 'publications_updated_at_index');
SHOW INDEX FROM `titles` WHERE `Key_name` IN ('titles_slug_index', 'titles_name_index');
SHOW INDEX FROM `collections` WHERE `Key_name` IN ('collections_slug_index', 'collections_name_index');
SHOW INDEX FROM `publishers` WHERE `Key_name` IN ('publishers_slug_index', 'publishers_name_index');
SHOW INDEX FROM `cycles` WHERE `Key_name` IN ('cycles_slug_index', 'cycles_name_index');
SHOW INDEX FROM `awards` WHERE `Key_name` IN ('awards_slug_index');
SHOW INDEX FROM `events` WHERE `Key_name` IN ('events_slug_index');
SHOW INDEX FROM `reprints` WHERE `Key_name` IN ('reprints_slug_index');


-- ======================== ÉTAPE 2/3 : création des index ========================
ALTER TABLE `authors`
  ADD INDEX `authors_slug_index` (`slug`),
  ADD INDEX `authors_name_index` (`name`);

ALTER TABLE `publications`
  ADD INDEX `publications_slug_index` (`slug`),
  ADD INDEX `publications_name_index` (`name`),
  ADD INDEX `publications_status_index` (`status`),
  ADD INDEX `publications_approximate_parution_index` (`approximate_parution`),
  ADD INDEX `publications_created_at_index` (`created_at`),
  ADD INDEX `publications_updated_at_index` (`updated_at`);

ALTER TABLE `titles`
  ADD INDEX `titles_slug_index` (`slug`),
  ADD INDEX `titles_name_index` (`name`);

ALTER TABLE `collections`
  ADD INDEX `collections_slug_index` (`slug`),
  ADD INDEX `collections_name_index` (`name`);

ALTER TABLE `publishers`
  ADD INDEX `publishers_slug_index` (`slug`),
  ADD INDEX `publishers_name_index` (`name`);

ALTER TABLE `cycles`
  ADD INDEX `cycles_slug_index` (`slug`),
  ADD INDEX `cycles_name_index` (`name`);

ALTER TABLE `awards`
  ADD INDEX `awards_slug_index` (`slug`);

ALTER TABLE `events`
  ADD INDEX `events_slug_index` (`slug`);

ALTER TABLE `reprints`
  ADD INDEX `reprints_slug_index` (`slug`);


-- ======================== ÉTAPE 3/3 : table des migrations Laravel ========================
-- Enregistre la migration comme déjà exécutée (pour qu'un éventuel "artisan migrate"
-- futur ne tente pas de recréer les index).
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_28_100000_add_search_indexes', t.`next_batch`
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS `next_batch` FROM `migrations`) t
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_28_100000_add_search_indexes');

-- Contrôle final (lecture seule) : 19 lignes d'index au total sur ces 9 requêtes (publications : 6,
-- authors, titles, collections, publishers et cycles : 2 chacune, awards, events et reprints : 1),
-- puis la ligne de la migration.
-- (SHOW INDEX plutôt que information_schema, qui peut être illisible chez l'hébergeur : cas de la production)
SHOW INDEX FROM `authors` WHERE `Key_name` IN ('authors_slug_index', 'authors_name_index');
SHOW INDEX FROM `publications` WHERE `Key_name` IN ('publications_slug_index', 'publications_name_index', 'publications_status_index', 'publications_approximate_parution_index', 'publications_created_at_index', 'publications_updated_at_index');
SHOW INDEX FROM `titles` WHERE `Key_name` IN ('titles_slug_index', 'titles_name_index');
SHOW INDEX FROM `collections` WHERE `Key_name` IN ('collections_slug_index', 'collections_name_index');
SHOW INDEX FROM `publishers` WHERE `Key_name` IN ('publishers_slug_index', 'publishers_name_index');
SHOW INDEX FROM `cycles` WHERE `Key_name` IN ('cycles_slug_index', 'cycles_name_index');
SHOW INDEX FROM `awards` WHERE `Key_name` IN ('awards_slug_index');
SHOW INDEX FROM `events` WHERE `Key_name` IN ('events_slug_index');
SHOW INDEX FROM `reprints` WHERE `Key_name` IN ('reprints_slug_index');

SELECT `migration`, `batch` FROM `migrations` WHERE `migration` = '2026_11_28_100000_add_search_indexes';
