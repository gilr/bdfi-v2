-- Traducteurs dans la table auteurs (étape 2 : schéma seul, aucune donnée).
-- "title_translator" relie une œuvre à ses traducteurs ("stage" : 1 = traduction, 2+ = révisions ;
-- "order" : rang dans l'étape). Compteurs indexés et indicateur "is_author" (vrai par défaut) dans authors.
-- Équivalent de database/migrations/2026_12_20_100000_create_title_translator_table.php
-- (les deux doivent rester strictement identiques). À jouer une seule fois.

-- 1. Table de liaison œuvre / traducteur
CREATE TABLE title_translator (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  author_id INT UNSIGNED NOT NULL,
  title_id INT UNSIGNED NOT NULL,
  stage TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  created_by SMALLINT UNSIGNED NULL,
  updated_by SMALLINT UNSIGNED NULL,
  deleted_by SMALLINT UNSIGNED NULL,
  deleted_at TIMESTAMP NULL,
  PRIMARY KEY (id),
  CONSTRAINT title_translator_author_id_foreign FOREIGN KEY (author_id) REFERENCES authors (id) ON DELETE RESTRICT,
  CONSTRAINT title_translator_title_id_foreign FOREIGN KEY (title_id) REFERENCES titles (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Auteurs : indicateur "auteur" (vrai pour toutes les fiches existantes) et compteurs indexés
ALTER TABLE authors
  ADD COLUMN is_author TINYINT(1) NOT NULL DEFAULT 1 AFTER is_pseudonym,
  ADD COLUMN titles_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_author,
  ADD COLUMN translations_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER titles_count,
  ADD INDEX authors_titles_count_index (titles_count),
  ADD INDEX authors_translations_count_index (translations_count);
