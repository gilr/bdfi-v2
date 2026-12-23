<?php

namespace App\Models;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Venturecraft\Revisionable\RevisionableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Wildside\Userstamps\Userstamps;
use App\Enums\UserRole;
use App\Enums\DateFormat;
use App\Enums\BiblioCollectionStatus;
use App\Enums\BiblioPublicationStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable  implements FilamentUser
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;
    use Userstamps;
    use SoftDeletes;
    use RevisionableTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'role' => UserRole::class,
        'format_date' => DateFormat::class,
        'with_translators' => 'boolean',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Préférence : zone Traducteurs au menu. Lue sur toutes les pages : non si la colonne n'est pas (encore) là,
     * plutôt qu'une erreur en mode strict.
     */
    public function wantsTranslatorsZone(): bool
    {
        return (bool) ($this->getAttributes()['with_translators'] ?? false);
    }

    protected $revisionEnabled = true;

    //Remove old revisions (works only when used with $historyLimit)
    protected $revisionCleanup = true;
    //Stop tracking revisions after 'N' changes have been made.
    protected $historyLimit = 100;

    protected $revisionForceDeleteEnabled = true;
    protected $revisionCreationsEnabled = true;

    protected $dontKeepRevisionOf = ['deleted_by'];

    public function canAccessPanel(Panel $panel): bool
    {
        // Au moins invité : les invités consultent (lecture seule), les droits de
        // création/modification/suppression sont portés par les policies.
        // Les contributeurs n'y ont pas accès (zone de contribution seulement).
        return $this->hasGuestRole();
    }

    public function revisionable_type() {
        return "Utilisateur";
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Collection', 'user_collection', 'user_id', 'collection_id')
                    ->withPivot(['status'])
                    ->withTimestamps();
    }
    public function collections_en_cours(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Collection', 'user_collection', 'user_id', 'collection_id')
                    ->withPivot(['status'])
                    ->wherePivot('status', BiblioCollectionStatus::EN_COURS->value);
    }
    public function collections_quasi_ok(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Collection', 'user_collection', 'user_id', 'collection_id')
                    ->withPivot(['status'])
                    ->wherePivot('status', BiblioCollectionStatus::QUASI_OK->value);
    }
    public function collections_terminees(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Collection', 'user_collection', 'user_id', 'collection_id')
                    ->withPivot(['status'])
                    ->wherePivot('status', BiblioCollectionStatus::TERMINEE->value);
    }
    public function collections_en_pause(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Collection', 'user_collection', 'user_id', 'collection_id')
                    ->withPivot(['status'])
                    ->wherePivot('status', BiblioCollectionStatus::EN_PAUSE->value);
    }
    public function collections_cachees(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Collection', 'user_collection', 'user_id', 'collection_id')
                    ->withPivot(['status'])
                    ->wherePivot('status', BiblioCollectionStatus::CACHEE->value);
    }
    public function publications(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Publication', 'user_publication', 'user_id', 'publication_id')
                    ->withTimestamps();
    }

    // Test des rôles exacts
    public function isSysAdmin() {
        return $this->role === UserRole::SYSADMIN;
    }
    public function isAdmin() {
        return ($this->role === UserRole::ADMIN);
    }
    public function isMember() {
        return ($this->role === UserRole::MEMBER);
    }
    public function isGuest() {
        return ($this->role === UserRole::GUEST);
    }
    public function isProponent() {
        return ($this->role === UserRole::PROPONENT);
    }
    public function isUser() {
        return ($this->role === UserRole::USER);
    }

    // Test des droits de chaque rôle (droits cumulatifs)
    public function hasSysAdminRole() {
        return $this->role === UserRole::SYSADMIN;
    }
    public function hasAdminRole() {
        return (($this->role === UserRole::ADMIN) || ($this->role === UserRole::SYSADMIN));
    }
    public function hasMemberRole() {
        return (($this->role === UserRole::ADMIN) || ($this->role === UserRole::SYSADMIN) || ($this->role === UserRole::MEMBER));
    }
    public function hasGuestRole() {
        return (($this->role === UserRole::SYSADMIN) || ($this->role === UserRole::ADMIN) || ($this->role === UserRole::MEMBER) || ($this->role === UserRole::GUEST));
    }
    public function hasProponentRole() {
        return (($this->role === UserRole::ADMIN) || ($this->role === UserRole::SYSADMIN) || ($this->role === UserRole::MEMBER) || ($this->role === UserRole::GUEST) || ($this->role === UserRole::PROPONENT));
    }

    /**
     * Un lien de la zone admin est-il ouvrable par cet utilisateur ?
     * Invité et plus : tout. Contributeur : zone de contribution seulement
     * (accueil admin, page formulaires, proposition, rapports) - ni Filament, ni autres
     * formulaires, outils, labs ou téléchargements. Les liens hors admin restent ouvrables.
     */
    public function canOpenAdminLink(string $url): bool
    {
        if ($this->hasGuestRole()) {
            return true;
        }
        $path = ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/');
        $path = preg_replace('#^admin/#', '', $path);

        return ! preg_match('#^(filament|outils|labs|telechargements)(/|$)|^formulaires/(?!proposer-publication|mes-propositions)#', $path);
    }


    /*
     * Accesseurs supplémentaires
    */
    public function recordName(): Attribute
    {
        return Attribute::make(
            get: fn($value) => 'User "' . $this->name . '"',
        );
    }


    public function statusCollection($id)
    {
        $user = Auth::user();

        if (isset($user))
        {
            $status = DB::table('user_collection')
                    ->where('user_id', $user->id)
                    ->where('collection_id', $id)
                    ->select('status')
                    ->value('status');
            return $status;
        }

        return false;
    }

    // Ouvrages possédés (bibliothèque) : [publication_id => état], chargés une seule fois par requête
    protected $ownedPublicationIds = null;

    protected function ownedPublications(): array
    {
        if ($this->ownedPublicationIds === null) {
            $this->ownedPublicationIds = DB::table('user_publication')
                    ->where('user_id', $this->id)
                    ->pluck('status', 'publication_id')
                    ->all();
        }
        return $this->ownedPublicationIds;
    }

    // Ouvrage possédé ? (sans requête par ouvrage : la liste est chargée une seule fois)
    public function ownsPublication($id): bool
    {
        return isset($this->ownedPublications()[$id]);
    }

    // Ouvrage possédé mais abîmé ?
    public function ownsDamagedPublication($id): bool
    {
        return ($this->ownedPublications()[$id] ?? null) === BiblioPublicationStatus::ABIME->value;
    }

    // Collections suivies par statut, déjà lues dans cette requête HTTP : [statut => collections]
    protected $biblioCollectionsByStatus = [];

    /**
     * Collections suivies d'un statut donné, prêtes pour l'affichage "possédés / total" sans charger leurs
     * ouvrages : éditeur préchargé, publications_count (ouvrages parus de la collection) et owned_count
     * (ouvrages possédés, abîmés compris) calculés par la base, en une requête par statut.
     */
    public function biblioCollections(BiblioCollectionStatus $status): EloquentCollection
    {
        return $this->biblioCollectionsByStatus[$status->value] ??= $this->collections()
                ->wherePivot('status', $status->value)
                ->with('publisher')
                ->withCount([
                    'publications',
                    'publications as owned_count' => fn ($q) => $q
                        ->select(DB::raw('count(distinct publications.id)'))
                        ->whereIn('publications.id', DB::table('user_publication')
                            ->where('user_id', $this->id)
                            ->select('publication_id')),
                ])
                ->get();
    }

    // Nombre d'ouvrages possédés parmi ceux de la collection (ouvrages déjà chargés)
    public function countOwnedInCollection($collection): int
    {
        return $collection->publications
                    ->pluck('id')
                    ->unique()
                    ->filter(fn ($id) => $this->ownsPublication($id))
                    ->count();
    }

    /**
     * Après l'ajout d'un ouvrage (ou son retour en bon état) : les collections suivies qui le contiennent, et dont
     * tous les ouvrages sont désormais possédés en bon état (aucun abîmé), passent automatiquement à l'état
     * "Complète". Seules les collections recherchées, quasi complètes ou en pause sont concernées (une
     * collection cachée le reste). Renvoie les collections passées complètes : [['id' => …, 'name' => …], …].
     */
    public function completeCollectionsWith($publicationId): array
    {
        $candidates = $this->collections()
                ->wherePivotIn('status', [
                    \App\Enums\BiblioCollectionStatus::EN_COURS->value,
                    \App\Enums\BiblioCollectionStatus::QUASI_OK->value,
                    \App\Enums\BiblioCollectionStatus::EN_PAUSE->value,
                ])
                ->whereHas('publications', fn ($q) => $q->where('publications.id', $publicationId))
                ->with('publications')
                ->get();

        $this->ownedPublicationIds = null; // l'ouvrage vient d'être ajouté ou modifié
        $completed = [];
        foreach ($candidates as $collection) {
            $ids = $collection->publications->pluck('id')->unique();
            $allGood = $ids->isNotEmpty() && $ids->every(fn ($id) => $this->ownsPublication($id) && !$this->ownsDamagedPublication($id));
            if ($allGood) {
                $this->collections()->updateExistingPivot($collection->id, ['status' => \App\Enums\BiblioCollectionStatus::TERMINEE->value]);
                $completed[] = ['id' => $collection->id, 'name' => $collection->name];
            }
        }

        return $completed;
    }

    // Ouvrages de la collection non possédés (mancoliste), et optionnellement ceux possédés mais abîmés
    public function missingInCollection($collection, bool $withDamaged = false)
    {
        return $collection->publications
                    ->filter(fn ($publication) => !$this->ownsPublication($publication->id)
                        || ($withDamaged && $this->ownsDamagedPublication($publication->id)));
    }

    public function statusPublication($id)
    {
        $user = Auth::user();

        if (isset($user))
        {
            return DB::table('user_publication')
                    ->where('user_id', $user->id)
                    ->where('publication_id', $id)
                    ->exists();
        }
        return false;
    }
}
