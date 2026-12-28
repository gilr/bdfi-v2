<?php

namespace App\Support;

use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Venturecraft\Revisionable\Revision;

/**
 * Transforme les révisions brutes (package venturecraft/revisionable) en phrases lisibles.
 * Tout le paramétrage (phrases, libellés, filtrage...) est dans config/revisions.php.
 *
 * Utilisation :
 *   RevisionPresenter::recent(25)              dernières modifications de la base
 *   RevisionPresenter::forModel($publication)  historique d'une fiche
 *   (new RevisionPresenter)->present($revs)    mise en forme de révisions obtenues autrement
 *                                              (par ex. RevisionPresenter::query()->where(...)->paginate())
 */
class RevisionPresenter
{
    /** @var array<string, array<int, Model>> fiches chargées, par classe puis id */
    private array $records = [];

    /** @var array<string, array> casts des modèles, par classe */
    private array $casts = [];

    /**
     * Requête de base : révisions affichables (types et champs exclus retirés), plus récentes d'abord.
     */
    public static function query(): Builder
    {
        return Revision::query()
            ->whereNotIn('revisionable_type', config('revisions.types_exclus', []))
            ->whereNotIn('key', config('revisions.champs_exclus', []))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Dernières modifications de la base.
     * Sans $withPrivate (par défaut), les champs privés (config 'champs_prives') sont retirés.
     *
     * @return Collection<int, RevisionEntry>
     */
    public static function recent(int $limit = 25, bool $withPrivate = false): Collection
    {
        $query = static::query();
        if (!$withPrivate) {
            $query->whereNotIn('key', config('revisions.champs_prives', []));
        }
        // Page publique : rien sur les publications masquées
        foreach (PublicVisibility::active() ? PublicVisibility::hiddenRecords() : [] as $class => $ids) {
            $query->whereNot(fn ($q) => $q->where('revisionable_type', $class)->whereIn('revisionable_id', $ids));
        }

        return (new static)->present($query->limit($limit)->get());
    }

    /**
     * Historique d'une fiche (champs exclus retirés).
     *
     * @return Collection<int, RevisionEntry>
     */
    public static function forModel(Model $model, ?int $limit = null, bool $withPrivate = true): Collection
    {
        $query = static::queryForModel($model, $withPrivate);

        return (new static)->present($limit ? $query->limit($limit)->get() : $query->get());
    }

    /**
     * Requête des révisions affichables d'une fiche, plus récentes d'abord (pour paginer par ex.).
     * Sans $withPrivate, les champs privés (config 'champs_prives') sont retirés aussi.
     */
    public static function queryForModel(Model $model, bool $withPrivate = true): Builder
    {
        $excluded = config('revisions.champs_exclus', []);
        if (!$withPrivate) {
            $excluded = array_merge($excluded, config('revisions.champs_prives', []));
        }

        return Revision::query()
            ->where('revisionable_type', $model->getMorphClass())
            ->where('revisionable_id', $model->getKey())
            ->whereNotIn('key', $excluded)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @param iterable<Revision> $revisions
     * @return Collection<int, RevisionEntry>
     */
    public function present(iterable $revisions): Collection
    {
        $revisions = collect($revisions);
        $this->preload($revisions);

        return $revisions->map(fn (Revision $revision) => $this->entry($revision))->values();
    }

    /**
     * Charge en une requête par modèle les fiches modifiées et les fiches visées par les clés étrangères.
     */
    private function preload(Collection $revisions): void
    {
        $ids = [];
        $foreignKeys = config('revisions.cles_etrangeres', []);

        foreach ($revisions as $revision) {
            $class = $revision->revisionable_type;
            $ids[$class][] = $revision->revisionable_id;

            if (isset($foreignKeys[$revision->key])) {
                $target = $foreignKeys[$revision->key] === 'meme_type' ? $class : $foreignKeys[$revision->key];
                foreach ([$revision->old_value, $revision->new_value] as $value) {
                    if (is_numeric($value) && $value > 0) {
                        $ids[$target][] = (int) $value;
                    }
                }
            }
        }

        foreach ($ids as $class => $classIds) {
            $this->load($class, $classIds);
        }
    }

    private function load(string $class, array $ids): void
    {
        $ids = array_values(array_diff(array_unique($ids), array_keys($this->records[$class] ?? [])));
        if (!$ids || !class_exists($class) || !is_subclass_of($class, Model::class)) {
            return;
        }

        $query = in_array(SoftDeletes::class, class_uses_recursive($class)) ? $class::withTrashed() : $class::query();
        foreach ($query->whereIn('id', $ids)->get() as $record) {
            $this->records[$class][$record->getKey()] = $record;
        }
    }

    private function record(string $class, $id): ?Model
    {
        if (!isset($this->records[$class][$id])) {
            $this->load($class, [$id]);
        }
        return $this->records[$class][$id] ?? null;
    }

    private function entry(Revision $revision): RevisionEntry
    {
        $class  = $revision->revisionable_type;
        $type   = $this->typeConfig($class);
        $record = $this->record($class, $revision->revisionable_id);

        $nom = $record ? $this->recordName($record) : config('revisions.fiche_disparue', '(fiche supprimée)');
        // Pas de lien vers une fiche supprimée : le slug pourrait mener à une autre fiche, re-créée depuis
        $isDeleted = $record && method_exists($record, 'trashed') && $record->trashed();
        $url = $record && !$isDeleted && !empty($type['url']) ? $this->fill($type['url'], $record) : null;

        $action = $this->action($revision);
        $isField = in_array($action, ['modification', 'ajout_valeur', 'effacement']);

        $champ   = $isField ? ($type['champs'][$revision->key] ?? config("revisions.champs.{$revision->key}") ?? $revision->key) : null;
        $ancien  = $isField ? $this->formatValue($class, $revision->key, $revision->old_value) : null;
        $nouveau = $isField ? $this->formatValue($class, $revision->key, $revision->new_value) : null;

        $template = config("revisions.phrases.$action", '{Type} {nom}');
        $values = [
            '{type}'    => $type['type'],
            '{Type}'    => Str::ucfirst($type['type']),
            '{le_type}' => $type['le'],
            '{du_type}' => $type['du'],
            '{champ}'   => (string) $champ,
            '{ancien}'  => (string) $ancien,
            '{nouveau}' => (string) $nouveau,
        ];

        $texte = strtr($template, $values + ['{nom}' => $nom]);

        $nomHtml = $url
            ? "<a class='font-semibold border-b border-dotted border-purple-700 hover:text-purple-700' href='" . e($url) . "'>" . e($nom) . '</a>'
            : "<span class='font-semibold'>" . e($nom) . '</span>';
        $html = strtr(e($template), array_map('e', $values) + ['{nom}' => $nomHtml]);

        return new RevisionEntry(
            id: $revision->id,
            date: $revision->created_at,
            userId: $revision->user_id,
            action: $action,
            modelClass: $class,
            modelId: (int) $revision->revisionable_id,
            type: $type['type'],
            nom: $nom,
            url: $url,
            champ: $champ,
            ancien: $ancien,
            nouveau: $nouveau,
            texte: $texte,
            html: new HtmlString($html),
        );
    }

    /**
     * Conventions du package : création = champ created_at sans ancienne valeur ;
     * suppression (logique) = deleted_at renseigné ; restauration = deleted_at vidé.
     */
    private function action(Revision $revision): string
    {
        $old = $revision->old_value;
        $new = $revision->new_value;

        if ($revision->key === 'created_at' && $this->isEmpty($old)) {
            return 'creation';
        }
        if ($revision->key === 'deleted_at') {
            return $this->isEmpty($new) ? 'restauration' : 'suppression';
        }
        if ($this->isEmpty($old)) {
            return 'ajout_valeur';
        }
        if ($this->isEmpty($new)) {
            return 'effacement';
        }
        return 'modification';
    }

    private function typeConfig(string $class): array
    {
        $base = class_basename($class);
        return config("revisions.types.$class", []) + [
            'type' => $base,
            'le'   => $base,
            'du'   => "de $base",
        ];
    }

    private function recordName(Model $record): string
    {
        $template = config('revisions.types.' . get_class($record) . '.nom');
        // Sans modèle de nom configuré : colonne "name" si la table en a une (lecture directe, car le mode strict
        // lève une exception sur un attribut absent, ex. occurrence d'évènement, sommaire), sinon "#id"
        $name = $template ? $this->fill($template, $record) : (string) ($record->getAttributes()['name'] ?? '');
        $name = trim(preg_replace('/\s+/', ' ', strip_tags($name)));

        return $name !== '' ? $name : '#' . $record->getKey();
    }

    /**
     * Remplace les {attribut} (ou {relation.attribut}) d'un modèle de texte.
     */
    private function fill(string $template, Model $record): string
    {
        return preg_replace_callback('/\{([\w.]+)\}/', fn ($m) => (string) data_get($record, $m[1]), $template);
    }

    private function formatValue(string $class, string $key, $value): string
    {
        if ($this->isEmpty($value)) {
            return config('revisions.vide', 'vide');
        }

        // Clé étrangère : nom de la fiche visée
        $target = config("revisions.cles_etrangeres.$key");
        if ($target && is_numeric($value)) {
            $target = $target === 'meme_type' ? $class : $target;
            $record = $this->record($target, (int) $value);
            return $record ? $this->recordName($record) : "#$value";
        }

        // Enum : libellé
        $cast = $this->castOf($class, $key);
        if ($cast && enum_exists($cast) && is_subclass_of($cast, BackedEnum::class)) {
            $case = $cast::tryFrom($value);
            if ($case) {
                return method_exists($case, 'getLabel') ? (string) $case->getLabel() : $case->name;
            }
        }

        // Oui / non
        $isBooleanCast = in_array($cast, ['bool', 'boolean']);
        $isBooleanName = in_array($key, config('revisions.booleens', [])) || preg_match('/^(is|has)_/', $key);
        if (($isBooleanCast || $isBooleanName) && in_array((string) $value, ['0', '1'], true)) {
            return $value ? config('revisions.oui', 'oui') : config('revisions.non', 'non');
        }

        // Dates BDFI
        if (in_array($key, config('revisions.dates', []))) {
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d/', $value)) {
                $value = substr($value, 0, 10);
            }
            return StrDateformat($value);
        }

        // Texte : sans balises, tronqué
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $value))));
        return Str::limit($text, config('revisions.longueur_valeur', 40), '...');
    }

    private function castOf(string $class, string $key): ?string
    {
        if (!array_key_exists($class, $this->casts)) {
            $this->casts[$class] = class_exists($class) && is_subclass_of($class, Model::class) ? (new $class)->getCasts() : [];
        }
        return $this->casts[$class][$key] ?? null;
    }

    private function isEmpty($value): bool
    {
        return $value === null || $value === '';
    }
}
