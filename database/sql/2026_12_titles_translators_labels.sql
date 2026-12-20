-- Textes : correction du champ « Nom des traducteurs » (titles.translators) avant le rattachement
-- des traducteurs aux fiches auteurs : écriture « NOM Prénom », nom seul en capitales, « NC » → « ? ».
-- Chaque ligne ne modifie le texte que si son libellé n'a pas changé depuis : rejouer le script est sans effet.
-- Ne passe pas par l'historique de la base (modification directe en SQL).

UPDATE titles SET translators = '?' WHERE id = 1283 AND translators = 'NC';
UPDATE titles SET translators = '?' WHERE id = 1319 AND translators = 'NC';
UPDATE titles SET translators = 'L\'ÉPAULE D\'ORION' WHERE id = 4668 AND translators = 'L\'épaule d\'Orion';
UPDATE titles SET translators = 'L\'ÉPAULE D\'ORION' WHERE id = 4707 AND translators = 'L\'épaule d\'Orion';
UPDATE titles SET translators = 'REIGNAUD Valéry' WHERE id = 5382 AND translators = 'Valéry Reignaud';
UPDATE titles SET translators = 'PETONNET-VINCENT Julie' WHERE id = 5433 AND translators = 'Julie Petonnet-Vincent';
UPDATE titles SET translators = 'GOULLET Gilles' WHERE id = 6687 AND translators = 'Gilles Goullet';
UPDATE titles SET translators = 'ARSON Thierry' WHERE id = 10764 AND translators = 'Thierry Arson';
UPDATE titles SET translators = 'DELARBRE Alice' WHERE id = 11372 AND translators = 'Alice Delarbre';
UPDATE titles SET translators = 'LECLÈRE Cécile' WHERE id = 11397 AND translators = 'Cécile Leclère';
UPDATE titles SET translators = 'DELARBRE Alice' WHERE id = 11437 AND translators = 'Alice Delarbre';
UPDATE titles SET translators = 'DEGRAVE Karen' WHERE id = 11620 AND translators = 'Karen DEGRAVE';
UPDATE titles SET translators = 'DESTHUILLIERS Cécile' WHERE id = 12641 AND translators = 'Desthuilliers Cécile';
UPDATE titles SET translators = 'MICHEL Luce' WHERE id = 12773 AND translators = 'Luce Michel';
UPDATE titles SET translators = 'SCHEUER Tiphaine' WHERE id = 12789 AND translators = 'Scheuer Tiphaine';
UPDATE titles SET translators = 'DARIOT Valérie' WHERE id = 13102 AND translators = 'Dariot Valérie';
UPDATE titles SET translators = '?' WHERE id = 17114 AND translators = 'NC';
UPDATE titles SET translators = 'CATHERINE' WHERE id = 17780 AND translators = 'Catherine';
UPDATE titles SET translators = 'CATHERINE' WHERE id = 17782 AND translators = 'Catherine';
UPDATE titles SET translators = 'CATHERINE' WHERE id = 17783 AND translators = 'Catherine';
UPDATE titles SET translators = 'CATHERINE' WHERE id = 17784 AND translators = 'Catherine';
UPDATE titles SET translators = 'CATHERINE' WHERE id = 17785 AND translators = 'Catherine';
UPDATE titles SET translators = 'PHILIBERT-CAILLAT Laurent' WHERE id = 18299 AND translators = 'Laurent Philibert-Caillat';
UPDATE titles SET translators = 'STUDIO MAKMA' WHERE id = 18319 AND translators = 'Studio Makma';
UPDATE titles SET translators = 'BEESEAN Paul' WHERE id = 24063 AND translators = 'Trad BEESEAN Paul';
UPDATE titles SET translators = 'STEYLINE B. et JAUBERT E.' WHERE id = 24066 AND translators = 'B. Steyline et E. Jaubert';
UPDATE titles SET translators = 'STEYLINE B. et JAUBERT E.' WHERE id = 24067 AND translators = 'B. Steyline et E. Jaubert';
UPDATE titles SET translators = 'JAUBERT E.' WHERE id = 24068 AND translators = 'E. Jaubert';
UPDATE titles SET translators = 'FIERENS Paul' WHERE id = 24071 AND translators = 'Paul Fierens';
UPDATE titles SET translators = 'MESTCHERSKY Elim' WHERE id = 24072 AND translators = 'Elim Mestchersky';
UPDATE titles SET translators = 'RICHARD Justine' WHERE id = 24355 AND translators = 'Justine Richard';
UPDATE titles SET translators = 'YVOIRE Carole d\'' WHERE id = 24356 AND translators = 'Carole d\'Yvoire';
UPDATE titles SET translators = 'RICHARD Justine' WHERE id = 24357 AND translators = 'Justine Richard';
