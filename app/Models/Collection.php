<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Venturecraft\Revisionable\RevisionableTrait;
use Wildside\Userstamps\Userstamps;
use Cviebrock\EloquentSluggable\Sluggable;
use App\Enums\CollectionSupport;
use App\Enums\CollectionFormat;
use App\Enums\CollectionCible;
use App\Enums\CollectionGenre;
use App\Enums\CollectionType;
use App\Enums\CollectionPeriodicity;
use App\Enums\QualityStatus;

class Collection extends Model
{
    use HasFactory;
    use Userstamps;
    use SoftDeletes;
    use RevisionableTrait;
    use Sluggable;

    protected $casts = [
        'support' => CollectionSupport::class,
        'format' => CollectionFormat::class,
        'cible' => CollectionCible::class,
        'genre' => CollectionGenre::class,
        'type' => CollectionType::class,
        'periodicity' => CollectionPeriodicity::class,
        'quality' => QualityStatus::class,
    ];

    // Colonne sans valeur par défaut en base (héritée de la v2 beta) : créations Filament, notamment
    protected $attributes = [
        'is_in_v2beta' => false,
    ];

    protected $revisionEnabled = true;

    //Remove old revisions (works only when used with $historyLimit)
    protected $revisionCleanup = true;
    //Stop tracking revisions after 'N' changes have been made.
    protected $historyLimit = 1000;

    protected $revisionForceDeleteEnabled = true;
    protected $revisionCreationsEnabled = true;

    protected $dontKeepRevisionOf = ['deleted_by'];

    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'name'
            ]
        ];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo('App\Models\Publisher');
    }
    public function publisher2(): BelongsTo
    {
        return $this->belongsTo('App\Models\Publisher', 'publisher2_id');
    }
    public function publisher3(): BelongsTo
    {
        return $this->belongsTo('App\Models\Publisher', 'publisher3_id');
    }
    public function parent(): BelongsTo
    {
        return $this->belongsTo('App\Models\Collection');
    }
    public function subcollections(): HasMany
    {
        return $this->hasMany('App\Models\Collection', 'parent_id');
    }
    public function publications(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Publication')
                ->where('status', 'paru')
                ->withTimestamps()
                ->withPivot('id', 'order','number', 'deleted_at')
                ->wherePivot('deleted_at', null)
                ->orderByPivot('order', 'asc');
    }
    /** Toutes les publications de la collection, quel que soit leur statut (administration Filament) */
    public function allPublications(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Publication')
                ->withTimestamps()
                ->withPivot('id', 'order','number', 'deleted_at')
                ->wherePivot('deleted_at', null)
                ->orderByPivot('order', 'asc');
    }
    public function publication_announced(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Publication')
                ->where('status', 'annonce')
                ->withTimestamps()
                ->withPivot('id', 'order','number', 'deleted_at')
                ->wherePivot('deleted_at', null)
                ->orderByPivot('order', 'asc');
    }
    public function publication_abandonned(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Publication')
                ->where('status', 'abandon')
                ->withTimestamps()
                ->withPivot('id', 'order','number', 'deleted_at')
                ->wherePivot('deleted_at', null)
                ->orderByPivot('order', 'asc');
    }

    /**
     * Get the collection's article.
     */
    public function article(): MorphOne
    {
        return $this->morphOne(Article::class, 'item');
    }

    /*
     * Accesseurs supplémentaires
    */
    public function qualifiedName(): Attribute
    {
        return Attribute::make(
            get: fn($value) =>
            $this->format === CollectionFormat::GF ?
                $this->name . ", grand format" :
            ($this->support === CollectionSupport::NUMERIQUE ?
                $this->name . ", numérique" :
                $this->name),
        );
    }

    public function fullName(): Attribute
    {
       //get: fn($value) => Str::limit($this->name . " (" . $this->publisher->name . ")", 50),
        return Attribute::make(
            get: fn($value) => $this->qualifiedName . " (" . $this->publishersLabel() . ")",
        );
    }
    public function fullShortName(): Attribute
    {
       //get: fn($value) => Str::limit($this->name . " (" . $this->publisher->name . ")", 50),
        return Attribute::make(
            get: fn($value) => $this->shortname . " (" . $this->publishersLabel() . ")",
        );
    }

    /**
     * Nom à afficher parmi d'autres collections (celles d'une publication) : si une autre porte le même nom,
     * l'éditeur est ajouté, ou "tous éditeurs" s'il y en a plusieurs. "Hélios (tous éditeurs)" et "Hélios (Mnémos)".
     */
    public function nameAmong(iterable $collections): string
    {
        $homonym = collect($collections)->contains(fn($other) => $other->id !== $this->id
            && Str::slug($other->name) === Str::slug($this->name));
        $names = array_values(array_filter([$this->publisher?->name, $this->publisher2?->name, $this->publisher3?->name]));
        if (! $homonym || $names === []) {
            return $this->name;
        }

        return $this->name . ' (' . (count($names) > 1 ? 'tous éditeurs' : $names[0]) . ')';
    }

    /**
     * Navigation (première, précédente, suivante, dernière) à proposer pour cette collection, parmi celles d'une
     * publication : seulement pour les collections de plus haut niveau (sans parent). Si aucune ne l'est, toutes l'ont.
     */
    public function isNavigableAmong(iterable $collections): bool
    {
        return $this->parent_id === null
            || collect($collections)->every(fn($other) => $other->parent_id !== null);
    }

    /** Libellé de la liste des sous-collections, selon leur nombre et leurs types */
    public function subcollectionsLabel(): string
    {
        $plural = $this->subcollections->count() > 1 ? 's' : '';
        $types = $this->subcollections->pluck('type')->unique();

        return match ($types->count() === 1 ? $types->first() : null) {
            CollectionType::COLLECTION => "Sous-collection$plural",
            CollectionType::ENSEMBLE => "Sous-ensemble$plural",
            default => 'Sous-collections, ensembles',
        };
    }

    /** Éditeur(s) de la collection : "A", "A et B" ou "A, B et C" ; "sans éditeur" si aucun n'est renseigné */
    private function publishersLabel(): string
    {
        $names = array_values(array_filter([$this->publisher?->name, $this->publisher2?->name, $this->publisher3?->name]));
        if ($names === []) {
            return 'sans éditeur';
        }
        $last = array_pop($names);

        return $names === [] ? $last : implode(', ', $names) . ' et ' . $last;
    }

    public function recordName(): Attribute
    {
        return Attribute::make(
            get: fn($value) => 'collection "' . $this->name . '"',
        );
    }

}
