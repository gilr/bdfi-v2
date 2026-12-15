-- Textes : "merged_into_id" garde, sur un texte supprimé par fusion de doublons, le numéro du texte conservé
-- (redirection de l'ancienne URL /oeuvres/{slug}).
-- Équivalent de database/migrations/2026_12_13_100000_add_merged_into_id_to_titles.php
-- (les deux doivent rester strictement identiques). À jouer une seule fois.

ALTER TABLE titles ADD COLUMN merged_into_id BIGINT UNSIGNED NULL AFTER parent_id;
