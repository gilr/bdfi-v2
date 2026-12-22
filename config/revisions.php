<?php

/*
|--------------------------------------------------------------------------
| Présentation de l'historique des modifications (table revisions)
|--------------------------------------------------------------------------
|
| Utilisé par App\Support\RevisionPresenter pour transformer les révisions
| brutes en phrases lisibles : page /site, et plus tard historique admin
| et historique d'une fiche.
|
| Après modification de ce fichier en production : php artisan config:clear
| (ou config:cache) si la configuration est mise en cache.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Phrases
    |--------------------------------------------------------------------------
    |
    | Une phrase par type d'action. Marqueurs disponibles :
    |   {type}     publication, auteur, cycle...         (voir 'types' plus bas)
    |   {Type}     Publication, Auteur, Cycle...         (majuscule initiale)
    |   {le_type}  la publication, l'auteur, le cycle...
    |   {du_type}  de la publication, de l'auteur, du cycle...
    |   {nom}      nom de la fiche (avec lien si une url est définie pour le type)
    |   {champ}    libellé du champ modifié               (voir 'champs' plus bas)
    |   {ancien}   ancienne valeur mise en forme
    |   {nouveau}  nouvelle valeur mise en forme
    |
    | Actions : creation, suppression, restauration, modification (ancienne et
    | nouvelle valeur présentes), ajout_valeur (le champ était vide),
    | effacement (le champ est vidé).
    |
    */
    'phrases' => [
        'creation'     => 'Ajout {du_type} {nom}',
        'suppression'  => 'Suppression {du_type} {nom}',
        'restauration' => 'Restauration {du_type} {nom}',
        'modification' => 'Modification {du_type} {nom} : {champ}, « {ancien} » devient « {nouveau} »',
        'ajout_valeur' => 'Modification {du_type} {nom} : {champ}, ajout de « {nouveau} »',
        'effacement'   => 'Modification {du_type} {nom} : {champ}, retrait de « {ancien} »',
    ],

    // Longueur maximale d'une valeur affichée (les textes longs sont tronqués)
    'longueur_valeur' => 40,

    // Texte affiché pour une fiche qui n'existe plus (suppression définitive)
    'fiche_disparue' => '(fiche supprimée)',

    /*
    |--------------------------------------------------------------------------
    | Filtrage
    |--------------------------------------------------------------------------
    |
    | Types (modèles) et champs dont les révisions ne sont jamais affichées.
    | Le filtrage est fait dans la requête : les révisions exclues ne prennent
    | pas de place dans la limite du nombre de lignes affichées.
    |
    */
    'types_exclus' => [
        App\Models\User::class,
    ],

    'champs_exclus' => [
        'updated_at',
        'created_by',
        'updated_by',
        'deleted_by',
        'remember_token',
        'slug',
    ],

    // Champs dont l'historique n'est montré qu'aux invités et plus, sur les fiches web
    // et dans les dernières modifications de l'accueil (visiteurs, simples inscrits
    // et contributeurs ne les voient pas)
    'champs_prives' => [
        'private',
    ],

    // Nombre de modifications montrées en bas des fiches web
    'fiche_web_max' => 10,

    /*
    |--------------------------------------------------------------------------
    | Types de fiches
    |--------------------------------------------------------------------------
    |
    |   type  : nom commun, en minuscules
    |   le    : avec article défini
    |   du    : avec "de" + article
    |   nom   : (facultatif) modèle du nom de la fiche, avec des attributs entre
    |           accolades, relations possibles ("{author.name}") ; par défaut
    |           l'attribut "name", sinon "#id"
    |   url   : (facultatif) lien vers la fiche, attributs entre accolades
    |   champs: (facultatif) libellés de champs propres à ce type, prioritaires
    |           sur la liste générale 'champs'
    |
    | Un type absent de cette liste est affiché avec son nom de classe.
    |
    */
    'types' => [
        App\Models\Announcement::class      => ['type' => 'annonce', 'le' => "l'annonce", 'du' => "de l'annonce"],
        App\Models\Article::class           => ['type' => 'article', 'le' => "l'article", 'du' => "de l'article"],
        App\Models\Author::class            => ['type' => 'auteur', 'le' => "l'auteur", 'du' => "de l'auteur",
                                                'nom' => '{first_name} {name}', 'url' => '/auteurs/{slug}'],
        App\Models\AuthorPublication::class => ['type' => 'lien auteur-publication', 'le' => 'le lien auteur-publication', 'du' => 'du lien auteur-publication'],
        App\Models\Award::class             => ['type' => 'prix', 'le' => 'le prix', 'du' => 'du prix', 'url' => '/prix/{slug}'],
        App\Models\AwardCategory::class     => ['type' => 'catégorie de prix', 'le' => 'la catégorie de prix', 'du' => 'de la catégorie de prix',
                                                'url' => '/prix/categorie/{id}'],
        App\Models\AwardWinner::class       => ['type' => 'lauréat', 'le' => 'le lauréat', 'du' => 'du lauréat',
                                                'nom' => '{year} {name}',
                                                'champs' => ['name' => 'nom du lauréat', 'title' => 'titre récompensé', 'vo_title' => 'titre VO']],
        App\Models\Collection::class        => ['type' => 'collection', 'le' => 'la collection', 'du' => 'de la collection', 'url' => '/collections/{slug}'],
        App\Models\Country::class           => ['type' => 'pays', 'le' => 'le pays', 'du' => 'du pays'],
        App\Models\Cycle::class             => ['type' => 'cycle', 'le' => 'le cycle', 'du' => 'du cycle', 'url' => '/series/{slug}'],
        App\Models\Document::class          => ['type' => 'document', 'le' => 'le document', 'du' => 'du document'],
        App\Models\Event::class             => ['type' => 'événement', 'le' => "l'événement", 'du' => "de l'événement", 'url' => '/evenements/{slug}'],
        App\Models\EventOccurrence::class   => ['type' => "occurrence d'événement", 'le' => "l'occurrence d'événement", 'du' => "de l'occurrence d'événement",
                                                'nom' => '{full_name}', 'url' => '/evenements/{event.slug}'],
        App\Models\Illustrator::class       => ['type' => 'illustrateur', 'le' => "l'illustrateur", 'du' => "de l'illustrateur"],
        App\Models\Publication::class       => ['type' => 'publication', 'le' => 'la publication', 'du' => 'de la publication', 'url' => '/publications/{slug}'],
        App\Models\Publisher::class         => ['type' => 'éditeur', 'le' => "l'éditeur", 'du' => "de l'éditeur", 'url' => '/editeurs/{slug}'],
        App\Models\Relationship::class      => ['type' => 'relation', 'le' => 'la relation', 'du' => 'de la relation'],
        App\Models\RelationshipType::class  => ['type' => 'type de relation', 'le' => 'le type de relation', 'du' => 'du type de relation'],
        App\Models\Reprint::class           => ['type' => 'retirage', 'le' => 'le retirage', 'du' => 'du retirage', 'url' => '/retirages/{slug}'],
        App\Models\Signature::class         => ['type' => 'signature', 'le' => 'la signature', 'du' => 'de la signature',
                                                'nom' => '{author.first_name} {author.name} / {signature.first_name} {signature.name}'],
        App\Models\Stat::class              => ['type' => 'statistique', 'le' => 'la statistique', 'du' => 'de la statistique',
                                                'champs' => ['authors' => "nombre d'auteurs", 'series' => 'nombre de séries',
                                                             'references' => 'nombre de références', 'novels' => 'nombre de romans',
                                                             'short_stories' => 'nombre de nouvelles', 'collections' => 'nombre de recueils',
                                                             'magazines' => 'nombre de revues', 'essays' => "nombre d'essais"]],
        App\Models\TableOfContent::class    => ['type' => 'sommaire', 'le' => 'le sommaire', 'du' => 'du sommaire'],
        App\Models\Title::class             => ['type' => 'oeuvre', 'le' => "l'oeuvre", 'du' => "de l'oeuvre", 'url' => '/oeuvres/{slug}'],
        App\Models\Translator::class        => ['type' => 'traducteur', 'le' => 'le traducteur', 'du' => 'du traducteur'],
        App\Models\User::class              => ['type' => 'utilisateur', 'le' => "l'utilisateur", 'du' => "de l'utilisateur"],
        App\Models\Website::class           => ['type' => 'site web', 'le' => 'le site web', 'du' => 'du site web', 'nom' => '{url}'],
        App\Models\WebsiteType::class       => ['type' => 'type de site web', 'le' => 'le type de site web', 'du' => 'du type de site web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Libellés des champs (tous types)
    |--------------------------------------------------------------------------
    |
    | Un champ absent de cette liste est affiché avec son nom technique.
    |
    */
    'champs' => [
        'name'                 => 'nom',
        'first_name'           => 'prénom',
        'nom_bdfi'             => 'nom BDFI',
        'legal_name'           => 'nom légal',
        'alt_names'            => 'autres noms',
        'vo_names'             => 'noms VO',
        'shortname'            => 'nom court',
        'sigle_bdfi'           => 'sigle BDFI',
        'is_pseudonym'         => 'pseudonyme',
        'gender'               => 'genre',
        'country_id'           => 'pays',
        'country2_id'          => 'second pays',
        'birth_date'           => 'date de naissance',
        'birthplace'           => 'lieu de naissance',
        'date_death'           => 'date de décès',
        'place_death'          => 'lieu de décès',
        'is_visible'           => 'visibilité',
        'information'          => 'informations',
        'private'              => 'notes privées',
        'quality'              => 'état de la fiche',
        'status'               => 'statut',
        'type'                 => 'type',
        'cycle'                => 'cycle',
        'cyclenum'             => 'numéro dans le cycle',
        'publisher_id'         => 'éditeur',
        'publisher2_id'        => 'second éditeur',
        'publisher3_id'        => 'troisième éditeur',
        'publisher_name'       => "nom d'éditeur",
        'isbn'                 => 'ISBN',
        'cover'                => 'illustration de couverture',
        'illustrators'         => 'illustrateurs',
        'cover_front'          => 'image de couverture',
        'cover_back'           => 'image de 4e de couverture',
        'cover_spine'          => 'image du dos',
        'is_hardcover'         => 'reliure',
        'has_dustjacket'       => 'jaquette',
        'has_coverflaps'       => 'rabats',
        'is_verified'          => 'vérification',
        'verified_by'          => 'vérifié par',
        'dl'                   => 'dépôt légal',
        'ai'                   => "achevé d'imprimer",
        'edition'              => 'édition',
        'dimensions'           => 'dimensions',
        'thickness'            => 'épaisseur',
        'printer'              => 'imprimeur',
        'printed_price'        => 'prix imprimé',
        'pagination'           => 'pagination',
        'number'               => 'numéro de la publication',
        'approximate_parution' => 'date de parution',
        'approximate_price'    => 'prix',
        'support'              => 'support',
        'format'               => 'format',
        'is_genre'             => 'appartenance aux genres',
        'genre_stat'           => 'genre (statistiques)',
        'target_audience'      => 'public visé',
        'target_age'           => 'âge visé',
        'parent_id'            => 'fiche parente',
        'variant_type'         => 'type de variante',
        'copyright'            => 'copyright',
        'copyright_fr'         => '1ère parution française',
        'is_novelization'      => 'novélisation',
        'is_serial'            => 'parution en épisodes',
        'synopsis'             => 'synopsis',
        'title_vo'             => 'titre VO',
        'pub_vo'               => 'publication VO',
        'translators'          => 'traducteurs',
        'periodicity'          => 'périodicité',
        'year_start'           => 'année de début',
        'year_end'             => 'année de fin',
        'start_date'           => 'date de début',
        'end_date'             => 'date de fin',
        'place'                => 'lieu',
        'url'                  => 'adresse web',
        'is_confirmed'         => 'confirmation',
        'is_full_scope'        => 'couverture complète',
        'publication_date'     => 'date de publication',
        'address'              => 'adresse',
        'given_for'            => 'décerné pour',
        'award_id'             => 'prix',
        'award_category_id'    => 'catégorie de prix',
        'internal_order'       => 'ordre interne',
        'year'                 => 'année',
        'position'             => 'position',
        'author_id'            => 'auteur',
        'author2_id'           => 'second auteur',
        'author3_id'           => 'troisième auteur',
        'title'                => 'titre',
        'title_id'             => 'oeuvre',
        'website_type_id'      => 'type de site',
        'signature_id'         => 'signature',
        'publication_id'       => 'publication',
        'date'                 => 'date',
        // Collections, catégories de prix
        'is_in_v2beta'         => 'présence en V2 bêta',
        'genre'                => 'genre',
        'subgenre'             => 'sous-genre',
        'cible'                => 'cible (âge)',
        'forum_topic_id'       => 'sujet du forum',
        // Publications
        'first_edition_id'     => 'première édition',
        'withband_front'       => 'image du bandeau',
        'withband_back'        => 'image du bandeau de 4e de couverture',
        'withband_spine'       => 'image du bandeau du dos',
        'dustjacket_front'     => 'image de la jaquette',
        'dustjacket_back'      => 'image de 4e de couverture de la jaquette',
        'dustjacket_spine'     => 'image du dos de la jaquette',
        'pages_dpi'            => 'pages DPI',
        'pages_dpu'            => 'pages DPU',
        // Oeuvres
        'merged_into_id'       => 'fusion dans',
        'is_fullserial'        => 'parution complète en épisodes',
        'serial_info'          => 'informations de parution en épisodes',
        // Sommaires
        'level'                => 'niveau',
        'order'                => 'ordre',
        'start_page'           => 'page de début',
        'end_page'             => 'page de fin',
        // Relations entre auteurs
        'author1_id'           => 'premier auteur',
        'relationship_type_id' => 'type de relation',
        'relationship'         => 'relation',
        'reverse_relationship' => 'relation inverse',
        // Divers
        'event_id'             => 'événement',
        'label'                => 'libellé',
        'role'                 => 'rôle',
        'nationality'          => 'nationalité',
        'code'                 => 'code',
        'displayed_text'       => 'texte affiché',
        'is_obsolete'          => 'obsolète',
        'item_type'            => 'type de fiche liée',
        'item_id'              => 'fiche liée',
        'content'              => 'contenu',
        'file'                 => 'fichier',
    ],

    /*
    |--------------------------------------------------------------------------
    | Clés étrangères
    |--------------------------------------------------------------------------
    |
    | Champ => modèle visé : la valeur affichée est le nom de la fiche visée
    | (selon le modèle de nom défini dans 'types') au lieu de son id.
    | 'parent_id' renvoie vers le même modèle que la fiche modifiée.
    |
    */
    'cles_etrangeres' => [
        'country_id'        => App\Models\Country::class,
        'country2_id'       => App\Models\Country::class,
        'publisher_id'      => App\Models\Publisher::class,
        'publisher2_id'     => App\Models\Publisher::class,
        'publisher3_id'     => App\Models\Publisher::class,
        'award_id'          => App\Models\Award::class,
        'award_category_id' => App\Models\AwardCategory::class,
        'author_id'         => App\Models\Author::class,
        'author2_id'        => App\Models\Author::class,
        'author3_id'        => App\Models\Author::class,
        'signature_id'      => App\Models\Author::class,
        'title_id'          => App\Models\Title::class,
        'publication_id'    => App\Models\Publication::class,
        'website_type_id'   => App\Models\WebsiteType::class,
        'first_edition_id'  => App\Models\Publication::class,
        'merged_into_id'    => App\Models\Title::class,
        'author1_id'        => App\Models\Author::class,
        'relationship_type_id' => App\Models\RelationshipType::class,
        'event_id'          => App\Models\Event::class,
        'parent_id'         => 'meme_type',
    ],

    /*
    |--------------------------------------------------------------------------
    | Dates au format BDFI
    |--------------------------------------------------------------------------
    |
    | Champs affichés via StrDateformat (format choisi par l'utilisateur).
    |
    */
    'dates' => [
        'birth_date', 'date_death', 'approximate_parution', 'copyright', 'copyright_fr',
        'start_date', 'end_date', 'publication_date', 'dl', 'ai', 'date',
    ],

    // Champs oui/non (en plus des champs "is_..." et "has_..." non typés en enum)
    'booleens' => [],
    'oui' => 'oui',
    'non' => 'non',
    'vide' => 'vide',

];
