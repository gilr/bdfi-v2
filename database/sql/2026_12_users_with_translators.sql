-- Utilisateurs : préférence "with_translators", zone Traducteurs présente dans le menu latéral (non par défaut).
-- Équivalent de database/migrations/2026_12_23_200000_add_with_translators_to_users.php
-- (les deux doivent rester strictement identiques). À jouer une seule fois, avant d'envoyer les fichiers.

ALTER TABLE users ADD COLUMN with_translators TINYINT(1) NOT NULL DEFAULT 0 AFTER with_icons;
