-- Traducteurs, étape 13 (première partie) : suppression de l'ancienne table "translators".
--
-- À jouer APRÈS la mise en ligne du code (commit « Traducteurs, étape 12 »), et après une sauvegarde de la base :
-- la suppression est définitive.

-- 1) Vérification : à jouer seule d'abord. Attendu : 0 dans toutes les colonnes sauf "lignes" (832 en local).
SELECT COUNT(*)                                              AS lignes,
       COALESCE(SUM(author_id IS NOT NULL), 0)               AS reliees_a_un_auteur,
       COALESCE(SUM(COALESCE(first_name, '') <> ''), 0)      AS avec_prenom,
       COALESCE(SUM(COALESCE(legal_name, '') <> ''), 0)      AS avec_nom_legal,
       COALESCE(SUM(COALESCE(alt_names, '') <> ''), 0)       AS avec_autres_noms,
       COALESCE(SUM(COALESCE(information, '') <> ''), 0)     AS avec_information,
       COALESCE(SUM(COALESCE(private, '') <> ''), 0)         AS avec_infos_privees,
       COALESCE(SUM(gender <> '?'), 0)                       AS avec_genre,
       COALESCE(SUM(updated_at > created_at), 0)             AS modifiees,
       (SELECT COUNT(*) FROM revisions WHERE revisionable_type LIKE '%Translator') AS lignes_historique
FROM translators;

-- 2) Suppression : seulement si la vérification est conforme.
DROP TABLE translators;
