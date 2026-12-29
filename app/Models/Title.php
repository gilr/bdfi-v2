<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Venturecraft\Revisionable\RevisionableTrait;
use Wildside\Userstamps\Userstamps;
use Cviebrock\EloquentSluggable\Sluggable;
use App\Bdfi\AuthorCounters;
use App\Support\PublicVisibility;
use App\Bdfi\Translators\TranslatorLinker;
use App\Enums\TitleType;
use App\Enums\GenreAppartenance;
use App\Enums\GenreStat;
use App\Enums\IsNovelization;
use App\Enums\AudienceTarget;
use App\Enums\TitleVariantType;

class Title extends Model
{
    use HasFactory;
    use Userstamps;
    use SoftDeletes;
    use RevisionableTrait;
    use Sluggable;

    protected $casts = [
        'type' => TitleType::class,
        'is_genre' => GenreAppartenance::class,
        'is_novelization' => IsNovelization::class,
        'genre_stat' => GenreStat::class,
        'target_audience' => AudienceTarget::class,
    ];

    protected $revisionEnabled = true;

    //Remove old revisions (works only when used with $historyLimit)
    protected $revisionCleanup = true;
    //Stop tracking revisions after 'N' changes have been made.
    protected $historyLimit = 10000;

    protected $revisionForceDeleteEnabled = true;
    protected $revisionCreationsEnabled = true;

    protected $dontKeepRevisionOf = ['deleted_by'];

    /**
     * Libellé des traducteurs modifié (formulaires qui le saisissent encore) : les liaisons suivent.
     * Une œuvre supprimée ne compte plus pour ses auteurs et traducteurs ; restaurée, elle recompte.
     */
    protected static function booted(): void
    {
        // Pages publiques seulement : voir PublicVisibility
        static::addGlobalScope('visible', PublicVisibility::scope('id', fn () => PublicVisibility::hiddenTitleIds()));

        static::created(fn (Title $title) => TranslatorLinker::syncTitle($title));
        static::updated(function (Title $title) {
            if ($title->wasChanged('translators')) {
                TranslatorLinker::syncTitle($title);
            }
        });
        static::deleted(fn (Title $title) => AuthorCounters::refreshTitle($title->id));
        static::restored(fn (Title $title) => AuthorCounters::refreshTitle($title->id));
    }

    /** Dates internes au format AAAA-MM-JJ : une année seule (import, Filament...) est complétée en AAAA-00-00 */
    private static function fullDate(?string $date): ?string
    {
        return preg_match('/^\d{4}$/', trim((string) $date)) ? trim($date) . '-00-00' : $date;
    }

    public function setCopyrightAttribute(?string $value): void
    {
        $this->attributes['copyright'] = self::fullDate($value);
    }

    public function setCopyrightFrAttribute(?string $value): void
    {
        $this->attributes['copyright_fr'] = self::fullDate($value);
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
                'source' => 'name'
            ]
        ];
    }

    public function publications(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Publication', 'table_of_content')
                    ->withTimestamps()
                    ->withPivot(['level', 'order', 'start_page', 'end_page', 'deleted_at'])
                    ->using('App\Models\TableOfContent')
                    ->wherePivot('deleted_at', null)
                    ->orderBy('approximate_parution', 'asc');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo('App\Models\Title');
    }

    public function variants(): HasMany
    {
        return $this->hasMany('App\Models\Title', 'parent_id')
            ->where('variant_type', '!=', 'feuilleton')
            ->orderBy('copyright_fr', 'asc');
    }

    public function episodes(): HasMany
    {
        return $this->hasMany('App\Models\Title', 'parent_id')
            ->where('variant_type', 'feuilleton')
            ->orderBy('copyright_fr', 'asc');
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Author')
                    ->withTimestamps();
    }

    /** Traducteurs, dans l'ordre : la traduction (stage 1), puis chaque révision */
    public function translatorAuthors(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Author', 'title_translator')
                    ->withPivot(['id', 'stage', 'order'])
                    ->wherePivotNull('deleted_at')
                    ->orderByPivot('stage')
                    ->orderByPivot('order')
                    ->withTimestamps();
    }

    public function cycles(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Cycle')
                    ->withTimestamps()
                    ->withPivot('number', 'order', 'deleted_at')
                    ->wherePivot('deleted_at', null);
    }

    /*
     * Type de variante : lecture tolérante (null si la valeur en base est hors enum, valeur brute via
     * getRawOriginal(), signalée par le rapport des variantes), écriture stricte (enum ou valeur valide).
     */
    public function variantType(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : TitleVariantType::tryFrom($value),
            set: fn ($value) => $value instanceof TitleVariantType ? $value->value : TitleVariantType::from($value)->value,
        );
    }

    /*
     * Accesseurs supplémentaires
    */
    public function fullName(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $this->name,
        );
    }

    public function recordName(): Attribute
    {
        return Attribute::make(
            get: fn($value) => 'titre "' . $this->name . '"',
        );
    }

}
