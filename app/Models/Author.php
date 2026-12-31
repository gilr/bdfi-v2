<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Venturecraft\Revisionable\RevisionableTrait;
use Wildside\Userstamps\Userstamps;
use Cviebrock\EloquentSluggable\Sluggable;
use App\Bdfi\Translators\TranslatorEditor;
use App\Enums\AuthorGender;
use App\Enums\QualityStatus;
use App\Enums\TitleType;
use DB;
use Illuminate\Database\Eloquent\Relations\MorphOne;


class Author extends Model
{
    use HasFactory;
    use Userstamps;
    use SoftDeletes;
    use RevisionableTrait;
    use Sluggable;

    protected $casts = [
        'gender' => AuthorGender::class,
        'quality' => QualityStatus::class,
        'is_author' => 'boolean',
    ];

    protected $revisionEnabled = true;
     
    //Remove old revisions (works only when used with $historyLimit)
    protected $revisionCleanup = true;
    //Stop tracking revisions after 'N' changes have been made.
    protected $historyLimit = 10000;

	protected $revisionForceDeleteEnabled = true;
	protected $revisionCreationsEnabled = true;

    // Les compteurs sont recalculés, pas saisis : pas d'historique
    protected $dontKeepRevisionOf = ['deleted_by', 'titles_count', 'translations_count'];

    /** Une fiche renommée : son nom suit dans les libellés des œuvres qu'elle a traduites */
    protected static function booted(): void
    {
        static::updated(function (Author $author) {
            $before = (object) array_merge(['nom_bdfi' => null, 'name' => null, 'first_name' => null], $author->getRawOriginal());
            if (TranslatorEditor::labelName($before) !== TranslatorEditor::labelName($author)) {
                TranslatorEditor::relabel($author);
            }
        });
    }

    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'fullname'
            ]
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo('App\Models\Country');
    }
    public function country2(): BelongsTo
    {
        return $this->belongsTo('App\Models\Country', 'country2_id');
    }

    public function winners(): HasMany
    {
        return $this->hasMany('App\Models\AwardWinner', 'author_id');
    }
    public function winners2(): HasMany
    {
        return $this->hasMany('App\Models\AwardWinner', 'author2_id');
    }
    public function winners3(): HasMany
    {
        return $this->hasMany('App\Models\AwardWinner', 'author3_id');
    }

    public function websites(): HasMany
    {
        return $this->hasMany('App\Models\Website');
    }

    public function signatures(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Author', 'signatures', 'author_id', 'signature_id')
                    ->using('App\Models\Signature')
                    ->wherePivotNull('deleted_at')
                    ->withTimestamps();
    }

    public function references(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Author', 'signatures', 'signature_id', 'author_id')
                    ->using('App\Models\Signature')
                    ->wherePivotNull('deleted_at')
                    ->withTimestamps();
    }

    public function relations(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Author', 'relationships', 'author1_id', 'author2_id')
                    ->using('App\Models\Relationship')
                    ->withPivot(['relationship_type_id'])
                    ->wherePivotNull('deleted_at')
                    ->withTimestamps();
    }
    public function inverserelations(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Author', 'relationships', 'author2_id', 'author1_id')
                    ->using('App\Models\Relationship')
                    ->withPivot(['relationship_type_id'])
                    ->wherePivotNull('deleted_at')
                    ->withTimestamps();
    }

    public function publications(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Publication')
                    ->where('status', 'paru')
                    ->withPivot(['id', 'role'])
                    ->wherePivotNull('deleted_at')
                    ->withTimestamps()
                    ->using('App\Models\AuthorPublication');
    }

    /** Toutes les publications de l'auteur, quel que soit leur statut (administration Filament) */
    public function allPublications(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Publication')
                    ->withPivot(['id', 'role'])
                    ->wherePivotNull('deleted_at')
                    ->withTimestamps()
                    ->using('App\Models\AuthorPublication');
    }

    public function titles(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Title')
                    ->wherePivotNull('deleted_at')
                    ->orderBy('copyright', 'asc')
                    ->withTimestamps();
    }

    /** Fiches d'auteur : toutes les fiches existantes, et les traducteurs qui ont au moins une œuvre */
    public function scopeAuthors($query)
    {
        return $query->where('authors.is_author', true);
    }

    /** Fiches de traducteur : au moins une traduction ou révision */
    public function scopeTranslators($query)
    {
        return $query->where('authors.translations_count', '>', 0);
    }

    /** Œuvres traduites ou révisées (stage 1 = traduction, 2+ = révision) */
    public function translations(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Title', 'title_translator')
                    ->withPivot(['id', 'stage', 'order'])
                    ->wherePivotNull('deleted_at')
                    ->withTimestamps();
    }

    public function writtenDocuments(): HasMany
    {
        return $this->hasMany('App\Models\Document');
    }


    /**
     * Get the collection's documents.
     */
    public function aboutDocument(): MorphOne
    {
        return $this->morphOne(Document::class, 'item');
    }

    /**
     * Get the cycles of the author
     */
    public function getCycles()
    {
        return Cycle::whereHas('titles', function ($query) {
            $query->whereHas('authors', function ($q) {
                $q->where('authors.id', $this->id); // Ajout du préfixe authors.id pour éviter l’ambiguïté
            });
        })->distinct()->get();
    }

/*
    public function title_novels()
    {
        return $this->belongsToMany('App\Models\Title')
                    ->where('is_serial', 0)
                    ->where(function ($query) {
                        $query
                        ->where('type', TitleType::ROMAN)
                        ->orWhere('type', TitleType::FIXUP)
                        ->orWhere('type', TitleType::NOVELLA);
                    })
                    ->orderBy('copyright', 'asc')
                    ->withTimestamps();
    }
    public function title_collections()
    {
        return $this->belongsToMany('App\Models\Title')
                    ->where(function ($query) {
                        $query
                        ->where('type', TitleType::RECUEIL)
                        ->orWhere('type', TitleType::ANTHO)
                        ->orWhere('type', TitleType::OMNIBUS)
                        ->orWhere('type', TitleType::CHRONIQUES);
                    })
                    ->orderBy('copyright', 'asc')
                    ->withTimestamps();
    }

    public function title_shorts()
    {
        return $this->belongsToMany('App\Models\Title')
                    ->where('is_serial', 0)
                    ->where(function ($query) {
                        $query
                        ->where('type', TitleType::NOUVELLE)
                        ->orWhere('type', TitleType::SHORTSHORT);
                    })
                    ->orderBy('copyright', 'asc')
                    ->withTimestamps();
    }

    public function title_others()
    {
        return $this->belongsToMany('App\Models\Title')
                    ->where(function ($query) {
                        $query
                        ->where('type', TitleType::POEME)
                        ->orWhere('type', TitleType::CHANSON)
                        ->orWhere('type', TitleType::THEATRE)
                        ->orWhere('type', TitleType::SCENARIO)
                        ->orWhere('type', TitleType::RADIO);
                    })
                    ->orderBy('copyright', 'asc')
                    ->withTimestamps();
    }

    public function title_nonfictions()
    {
        return $this->belongsToMany('App\Models\Title')
                    ->where(function ($query) {
                        $query
                        ->where('type', TitleType::LETTRE)
                        ->orWhere('type', TitleType::PREFACE)
                        ->orWhere('type', TitleType::POSTFACE)
                        ->orWhere('type', TitleType::BIBLIO)
                        ->orWhere('type', TitleType::BIO)
                        ->orWhere('type', TitleType::ESSAI)
                        ->orWhere('type', TitleType::GUIDE)
                        ->orWhere('type', TitleType::ARTICLE)
                        ->orWhere('type', TitleType::LIVREJEU)
                        ->orWhere('type', TitleType::JEU);
                    })
                    ->orderBy('copyright', 'asc')
                    ->withTimestamps();
    }
*/
    /*
     * Accesseurs supplémentaires
    */
    public function recordName(): Attribute
    {
        return Attribute::make(
            get: fn($value) => 'auteur "' . $this->fullName . '"'
        );
    }

    public function fullName(): Attribute
    {
        // Nom, Prénom
        return Attribute::make(
            get: fn($value) => ($this->first_name == "" ? $this->name :
              ($this->name == "" ? sanitizeFirstName($this->first_name) : $this->name . ", " . sanitizeFirstName($this->first_name))
             )
        );
    }
    public function firstNameFirst(): Attribute
    {
        // Prénom Nom
        return Attribute::make(
             get: fn($value) => ($this->first_name == "" ? $this->name : sanitizeFirstName($this->first_name) . " " . $this->name)
        );
    }

    /*
     * Nombres de liens : websitesCount, referencesCount, signaturesCount, relationsCount, inverserelationsCount
     * (attributs websites_count... : mêmes noms que ceux de withCount('websites')...).
     * Sans requête si le nombre est déjà connu : withCount() ou relation déjà chargée.
     */
    public function websitesCount(): Attribute
    {
        return Attribute::make(get: fn ($value) => $this->linkCount('websites', $value));
    }

    public function referencesCount(): Attribute
    {
        return Attribute::make(get: fn ($value) => $this->linkCount('references', $value));
    }

    public function signaturesCount(): Attribute
    {
        return Attribute::make(get: fn ($value) => $this->linkCount('signatures', $value));
    }

    public function relationsCount(): Attribute
    {
        return Attribute::make(get: fn ($value) => $this->linkCount('relations', $value));
    }

    public function inverserelationsCount(): Attribute
    {
        return Attribute::make(get: fn ($value) => $this->linkCount('inverserelations', $value));
    }

    private function linkCount(string $relation, $value): int
    {
        // Lu en camelCase ($author->relationsCount), $value est vide : le nombre de withCount() est sous "relations_count"
        $value ??= $this->getAttributes()["{$relation}_count"] ?? null;
        if ($value !== null) {
            return (int) $value;
        }

        return $this->relationLoaded($relation) ? $this->getRelation($relation)->count() : $this->$relation()->count();
    }

    /*
     * autres Fonctions publices
    */
    /** Jour des anniversaires, en heure de Paris : le site tourne en UTC et changerait de jour avec une ou deux heures de retard */
    public static function anniversaryDay(): \Illuminate\Support\Carbon
    {
        return now("Europe/Paris");
    }

    public static function getBirthsOfDay()
    {
        $today = self::anniversaryDay()->format("-m-d");

        $auteurs = DB::select ("SELECT id, slug, nom_bdfi, name, first_name, birth_date, date_death FROM authors WHERE
            SUBSTR(birth_date,5,6) = '$today'
            AND deleted_at IS NULL AND is_author = 1
            ORDER BY birth_date");

        return $auteurs;;
    }
    public static function getDeathsOfDay()
    {
        $today = self::anniversaryDay()->format("-m-d");

        $auteurs = DB::select ("SELECT id, slug, nom_bdfi, name, first_name, birth_date, date_death FROM authors WHERE
            SUBSTR(date_death,5,6) = '$today'
            AND deleted_at IS NULL AND is_author = 1
            ORDER BY date_death");

        return $auteurs;;
    }


}
