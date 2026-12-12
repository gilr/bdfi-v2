-- Publications : "approximate_pages" laisse la place à "number" (numéro de l'ouvrage chez son éditeur).
-- Équivalent de database/migrations/2026_12_12_100000_publication_number_replaces_approximate_pages.php
-- (les deux doivent rester strictement identiques). À jouer une seule fois.

-- 1. L'ancien nombre de pages approximatif passe dans "pagination", seulement si aucune des trois valeurs
--    de pagination n'est renseignée (sinon l'approximatif est abandonné, l'exact est déjà là)
UPDATE publications SET pagination = approximate_pages
 WHERE approximate_pages IS NOT NULL AND approximate_pages <> ''
   AND (pagination IS NULL OR pagination = '')
   AND (pages_dpi IS NULL OR pages_dpi = '')
   AND (pages_dpu IS NULL OR pages_dpu = '');

-- 2. Suppression de l'ancien champ, ajout du numéro de l'ouvrage
ALTER TABLE publications DROP COLUMN approximate_pages;
ALTER TABLE publications ADD COLUMN number VARCHAR(255) NULL AFTER isbn;
