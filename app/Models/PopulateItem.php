<?php

namespace App\Models;

use App\Enums\PopulateScope;
use App\Enums\PopulateStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Wildside\Userstamps\Userstamps;

/**
 * Ligne du suivi des données V2 : une collection (ou un ensemble, avec ses sous-collections), ou un éditeur.
 * Volontairement sans historique des modifications (pas de RevisionableTrait).
 */
class PopulateItem extends Model
{
    use Userstamps;

    /** États de détail : champ => libellé, dans l'ordre d'affichage */
    public const STATUSES = [
        'control_status'      => 'Contrôle ctr_tit',
        'check_status'        => 'Contrôle CM-GR',
        'import_status'       => 'Import en base',
        'publications_status' => 'Contrôle après import',
        'cover_scans_status'  => 'Scans couvertures',
        'contents_status'     => 'Sommaires (recueils, anthos)',
        'infos_status'        => 'Infos collection',
        'price_status'        => 'Renseignement des prix',
        'cover_1000px_status' => 'Couvertures 1000 px',
        'cover_3d_status'     => '3D',
        'paratexts_status'    => 'Paratextes',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'publisher_scope'     => PopulateScope::class,
        'is_active'           => 'boolean',
        'global_status'       => PopulateStatus::class,
        'global_year'         => 'integer',
        'import_status'       => PopulateStatus::class,
        'control_status'      => PopulateStatus::class,
        'check_status'        => PopulateStatus::class,
        'publications_status' => PopulateStatus::class,
        'price_status'        => PopulateStatus::class,
        'contents_status'     => PopulateStatus::class,
        'infos_status'        => PopulateStatus::class,
        'cover_scans_status'  => PopulateStatus::class,
        'cover_1000px_status' => PopulateStatus::class,
        'cover_3d_status'     => PopulateStatus::class,
        'paratexts_status'    => PopulateStatus::class,
        'v1_status'           => PopulateStatus::class,
        'v1_year'             => 'integer',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    /** Éditeur d'une ligne d'éditeur. Pour une ligne de collection : collection->publisher (voir publisherName) */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PopulateComment::class)->orderBy('created_at')->orderBy('id');
    }

    public function openComments(): HasMany
    {
        return $this->hasMany(PopulateComment::class)->where('is_settled', false);
    }

    public function publisherName(): string
    {
        return $this->publisher?->name ?? $this->collection?->publisher?->name ?? 'sans éditeur';
    }

    /** Collection, ou ce que couvre la ligne d'éditeur */
    public function subjectName(): string
    {
        return $this->collection?->name ?? $this->publisher_scope?->getLabel() ?? 'fiche supprimée';
    }

    public function fullName(): string
    {
        return $this->publisherName() . ', ' . $this->subjectName();
    }

    /** "OK 2025", "En cours", ou null si le statut n'est pas renseigné */
    public function globalLabel(): ?string
    {
        return self::label($this->global_status, $this->global_year);
    }

    public function v1Label(): ?string
    {
        return self::label($this->v1_status, $this->v1_year);
    }

    private static function label(?PopulateStatus $status, ?int $year): ?string
    {
        return trim($status?->getLabel() . ' ' . $year) ?: null;
    }

    /** Collection toujours active, traitée jusqu'à une année passée : à mettre à jour */
    public function needsUpdate(): bool
    {
        return $this->is_active === true && $this->global_year !== null && $this->global_year < (int) now()->year;
    }

    /** Personne en action : "inconnu" si le compte n'existe pas dans cette base (copie de la production) */
    public function assignedName(): ?string
    {
        return $this->assigned_user_id === null ? null : ($this->assignedUser?->name ?? 'inconnu');
    }

    /** Page publique de la collection ou de l'éditeur */
    public function pageUrl(): ?string
    {
        if ($this->collection) {
            return '/collections/' . $this->collection->slug;
        }

        return $this->publisher
            ? '/editeurs/' . $this->publisher->slug . ($this->publisher_scope === PopulateScope::OUTSIDE ? '/hc' : '')
            : null;
    }

    /** Nombre de lignes où l'utilisateur est la personne en action (accueil de l'administration) */
    public static function pendingCountFor(User $user): int
    {
        // Sans erreur si les tables ne sont pas (encore) créées sur ce site : l'accueil doit s'afficher
        return rescue(fn () => self::where('assigned_user_id', $user->id)->count(), 0, false);
    }

    public function filamentUrl(): string
    {
        return $this->collection_id ? "/filament/collections/{$this->collection_id}" : "/filament/publishers/{$this->publisher_id}";
    }

    /**
     * Ouvrages parus couverts par la ligne. Une collection qui a sa propre ligne est suivie là : ses ouvrages sont
     * retirés de la ligne d'éditeur ou d'ensemble qui la contient.
     */
    public function publicationsQuery(): Builder
    {
        $query = Publication::query()->where('status', 'paru');
        $links = fn ($ids) => DB::table('collection_publication')->select('publication_id')
            ->whereNull('deleted_at')->whereIn('collection_id', $ids);

        if ($this->collection_id) {
            $children = Collection::where('parent_id', $this->collection_id)->pluck('id');
            $tracked = self::whereIn('collection_id', $children)->pluck('collection_id');

            return $query->whereIn('id', $links($children->push($this->collection_id)))
                ->when($tracked->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $links($tracked)));
        }

        $query->where('publisher_id', $this->publisher_id);
        if ($this->publisher_scope === PopulateScope::OUTSIDE) {
            return $query->whereNotIn('id', DB::table('collection_publication')->select('publication_id')->whereNull('deleted_at'));
        }

        return $query->whereNotIn('id', $links(self::whereNotNull('collection_id')->select('collection_id')));
    }
}
