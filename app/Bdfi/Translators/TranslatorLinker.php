<?php

namespace App\Bdfi\Translators;

use App\Bdfi\AuthorCounters;
use App\Enums\QualityStatus;
use App\Models\Author;
use App\Models\Country;
use App\Models\Title;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rattachement des traducteurs : remplit title_translator à partir du champ texte titles.translators.
 *
 * Les personnes choisies dans l'administration font foi, et le libellé en est déduit (TranslatorEditor). Ici, à
 * l'inverse, un libellé écrit en texte (import, création d'une œuvre dans Filament, fusion) met à jour les liaisons :
 * une liaison absente du libellé est mise à la corbeille, une liaison manquante est ajoutée, une liaison juste n'est
 * pas touchée. L'opération peut donc être relancée sans risque.
 *
 *  - run() : toutes les œuvres, en créant une fiche « non auteur » pour chaque nom sans fiche
 *    (outil d'administration « Rattacher les traducteurs ») ;
 *  - linkExisting() et createPerson() : corrections du rapport de contrôle, sans création ou nom par nom ;
 *  - syncTitle() : une œuvre, après modification de son libellé ; ne crée aucune fiche, pour qu'une
 *    faute de frappe n'en produise pas. Le nom reste en texte jusqu'au prochain passage de l'outil.
 */
final class TranslatorLinker
{
    /** Taille des colonnes authors.name et authors.first_name */
    private const NAME_MAX = 32;

    /**
     * Ce que ferait run(), sans rien écrire.
     *
     * @return array{
     *   create: array<string, array{name: string, first_name: ?string, nom_bdfi: string, titles: int}>,
     *   add: array<int, array{title_id: int, author: int|string, stage: int, order: int}>,
     *   remove: array<int, object>, kept: int, unresolved: array<string, int[]>
     * }
     *   create : par clé de regroupement ; add.author : id d'une fiche, ou clé d'une fiche à créer ;
     *   remove : liaisons à retirer ; unresolved : noms sans rattachement possible => ids des œuvres.
     */
    public static function plan(): array
    {
        $titles = DB::table('titles')->whereNull('deleted_at')
            ->whereNotNull('translators')->where('translators', '<>', '')
            ->orderBy('id')->pluck('translators', 'id')->all();
        $links = self::links()->join('titles AS t', 't.id', '=', 'l.title_id')->whereNull('t.deleted_at')->get()->all();

        return self::compare(new TranslatorResolver(new TranslatorMatcher()), $titles, $links);
    }

    /**
     * Crée les fiches et les liaisons manquantes, retire les liaisons périmées, recalcule les compteurs.
     * Tout ou rien : en cas d'erreur, rien n'est enregistré.
     *
     * @return array{created: int, added: int, removed: int, unresolved: int}
     */
    public static function run(): array
    {
        return DB::transaction(function () {
            $plan = self::plan();

            $ids = self::createAuthors($plan['create']);
            foreach ($plan['add'] as &$link) {
                $link['author'] = is_string($link['author']) ? $ids[$link['author']] : $link['author'];
            }
            unset($link);

            self::write($plan['add'], $plan['remove']);

            return [
                'created' => count($ids), 'added' => count($plan['add']),
                'removed' => count($plan['remove']), 'unresolved' => count($plan['unresolved']),
            ];
        });
    }

    /**
     * Rattache les noms qui ont déjà une fiche et retire les liaisons périmées, sans créer de fiche.
     *
     * @return array{added: int, removed: int}
     */
    public static function linkExisting(): array
    {
        return DB::transaction(function () {
            $plan = self::plan();
            $add = array_values(array_filter($plan['add'], fn ($link) => is_int($link['author'])));
            self::write($add, $plan['remove']);

            return ['added' => count($add), 'removed' => count($plan['remove'])];
        });
    }

    /**
     * Crée la fiche d'un seul nom (clé de plan()['create']) et la rattache à ses œuvres.
     *
     * @return array{nom_bdfi: string, added: int}|null null si ce nom n'est plus à créer
     */
    public static function createPerson(string $key): ?array
    {
        return DB::transaction(function () use ($key) {
            $plan = self::plan();
            if (! isset($plan['create'][$key])) {
                return null;
            }

            $id = self::createAuthors([$key => $plan['create'][$key]])[$key];
            $add = [];
            foreach ($plan['add'] as $link) {
                if ($link['author'] === $key) {
                    $add[] = ['author' => $id] + $link;
                }
            }
            self::write($add, []);

            return ['nom_bdfi' => $plan['create'][$key]['nom_bdfi'], 'added' => count(array_unique(array_column($add, 'title_id')))];
        });
    }

    /**
     * Fiches minimales « non auteur », insérées par lots : un millier de fiches une à une prendrait plus
     * d'une minute, trop pour une page. L'historique et l'adresse, d'ordinaire remplis par le modèle,
     * le sont donc ici.
     *
     * @return array<string, int> clé de la fiche à créer => id
     */
    private static function createAuthors(array $create): array
    {
        if ($create === []) {
            return [];
        }

        $userId = auth()->id();
        $now = now();
        $common = [
            'is_pseudonym' => false, 'is_visible' => true, 'is_author' => false,
            'quality' => QualityStatus::VIDE->value, 'country_id' => Country::unknownId(),
            'created_at' => $now, 'updated_at' => $now, 'created_by' => $userId, 'updated_by' => $userId,
        ];

        // Adresse « prenom-nom », comme les fiches existantes ; fiches supprimées comprises (index unique)
        $taken = DB::table('authors')->whereNotNull('slug')->pluck('slug')->flip()->all();
        $slugs = [];
        $rows = [];
        foreach ($create as $key => $new) {
            $base = $slug = Str::limit(Str::slug(str_replace(["'", '’'], ' ', $new['first_name'] . ' ' . $new['name'])), 58, '');
            for ($i = 2; isset($taken[$slug]); $i++) {
                $slug = "$base-$i";
            }
            $taken[$slug] = true;
            $slugs[$key] = $slug;
            $rows[] = [
                'name' => $new['name'], 'first_name' => $new['first_name'], 'nom_bdfi' => $new['nom_bdfi'], 'slug' => $slug,
            ] + $common;
        }

        $idOf = [];
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('authors')->insert($chunk);
            $new = DB::table('authors')->whereIn('slug', array_column($chunk, 'slug'))->pluck('id', 'slug')->all();
            $idOf += $new;
            // Même ligne que RevisionableTrait::postCreate()
            DB::table('revisions')->insert(array_map(fn ($id) => [
                'revisionable_type' => (new Author())->getMorphClass(), 'revisionable_id' => $id,
                'key' => 'created_at', 'old_value' => null, 'new_value' => $now,
                'user_id' => $userId, 'created_at' => $now, 'updated_at' => $now,
            ], array_values($new)));
        }

        return array_map(fn ($slug) => $idOf[$slug], $slugs);
    }

    /** Liaisons en place, avec les noms de la fiche (vides si elle est supprimée) */
    private static function links(): \Illuminate\Database\Query\Builder
    {
        return DB::table('title_translator AS l')
            ->leftJoin('authors AS a', fn ($join) => $join->on('a.id', '=', 'l.author_id')->whereNull('a.deleted_at'))
            ->whereNull('l.deleted_at')
            ->select(['l.id', 'l.title_id', 'l.author_id', 'l.stage', 'l.order', 'a.nom_bdfi', 'a.name', 'a.first_name']);
    }

    /**
     * Impose les liaisons d'une œuvre (personnes choisies dans l'administration).
     *
     * @param array<int, array{author: int, stage: int, order: int}> $wanted
     */
    public static function setLinks(int $titleId, array $wanted): void
    {
        $key = fn ($author, $stage, $order) => "$author|$stage|$order";
        $add = [];
        foreach ($wanted as $link) {
            $add[$key($link['author'], $link['stage'], $link['order'])] = ['title_id' => $titleId] + $link;
        }

        $remove = [];
        foreach (self::links()->where('l.title_id', $titleId)->get() as $link) {
            $k = $key($link->author_id, $link->stage, $link->order);
            if (isset($add[$k])) {
                unset($add[$k]);
            } else {
                $remove[] = $link;
            }
        }

        self::write(array_values($add), $remove);
    }

    /** Aligne les liaisons d'une œuvre sur son libellé, sans créer de fiche */
    public static function syncTitle(Title $title): void
    {
        $links = self::links()->where('l.title_id', $title->id)->get()->all();
        $stages = TranslatorLabel::parse($title->translators);
        if ($stages === [] && $links === []) {
            return;
        }

        $names = collect($stages)->flatten(1)->flatMap(fn ($name) => [$name['raw'], $name['inherited']])->filter()->all();
        $plan = self::compare(
            new TranslatorResolver(new TranslatorMatcher($names)),
            [$title->id => (string) $title->translators],
            $links
        );

        self::write(array_filter($plan['add'], fn ($link) => is_int($link['author'])), $plan['remove']);
    }

    /**
     * @param array<int, string> $titles id de l'œuvre => libellé
     * @param object[] $links liaisons actuelles de ces œuvres
     */
    private static function compare(TranslatorResolver $resolver, array $titles, array $links): array
    {
        $wanted = [];       // « œuvre|personne|étape » => liaison voulue
        $spellings = [];    // clé de fiche à créer => écritures (nom => nombre)
        $titlesOf = [];     // clé de fiche à créer => œuvres
        $unresolved = [];

        // Personne déjà rattachée sous ce nom : gardée, même si une autre fiche porte le même (homonymes)
        $linked = [];
        foreach ($links as $link) {
            if ($link->name !== null) {
                $linked["$link->title_id|" . TranslatorMatcher::key(TranslatorEditor::labelName($link))] ??= (int) $link->author_id;
            }
        }

        foreach ($titles as $titleId => $label) {
            foreach (TranslatorLabel::parse($label) as $index => $names) {
                $order = 0;
                foreach ($names as $name) {
                    $order++;   // un « ? » garde sa place dans l'étape
                    if ($name['unknown']) {
                        continue;
                    }
                    $known = $linked["$titleId|" . TranslatorMatcher::key($name['raw'])]
                        ?? $linked["$titleId|" . TranslatorMatcher::key((string) $name['inherited'])] ?? null;
                    [$status, $display, $ids] = $known !== null
                        ? [TranslatorResolver::FOUND, $name['raw'], [$known]]
                        : $resolver->resolve($name);
                    if ($status === TranslatorResolver::CREATE && self::attributes([$display => 1]) !== null) {
                        $author = 'new:' . TranslatorResolver::spellingKey($display);
                        $spellings[$author][$display] = ($spellings[$author][$display] ?? 0) + 1;
                        $titlesOf[$author][$titleId] = true;
                    } elseif (in_array($status, [TranslatorResolver::FOUND, TranslatorResolver::APPROX], true)) {
                        $author = (int) $ids[0];
                    } else {
                        $unresolved[$display][] = $titleId;
                        continue;
                    }
                    // Une même personne écrite deux fois dans une étape : une seule liaison
                    $wanted["$titleId|$author|" . ($index + 1)] ??= [
                        'title_id' => $titleId, 'author' => $author, 'stage' => $index + 1, 'order' => $order,
                    ];
                }
            }
        }

        $kept = 0;
        $remove = [];
        foreach ($links as $link) {
            $key = "{$link->title_id}|{$link->author_id}|{$link->stage}";
            if (isset($wanted[$key]) && $wanted[$key]['order'] === (int) $link->order) {
                unset($wanted[$key]);
                $kept++;
            } else {
                $remove[] = $link;
            }
        }

        $create = [];
        foreach ($spellings as $key => $names) {
            $create[$key] = self::attributes($names) + ['titles' => count($titlesOf[$key])];
        }

        return ['create' => $create, 'add' => array_values($wanted), 'remove' => $remove, 'kept' => $kept, 'unresolved' => $unresolved];
    }

    private static function write(array $add, array $remove): void
    {
        $userId = auth()->id();
        $now = now();

        foreach (array_chunk(array_column($remove, 'id'), 500) as $ids) {
            DB::table('title_translator')->whereIn('id', $ids)->update(['deleted_at' => $now, 'deleted_by' => $userId]);
        }
        foreach (array_chunk($add, 500) as $links) {
            DB::table('title_translator')->insert(array_map(fn ($link) => [
                'title_id' => $link['title_id'], 'author_id' => $link['author'],
                'stage' => $link['stage'], 'order' => $link['order'],
                'created_at' => $now, 'updated_at' => $now, 'created_by' => $userId, 'updated_by' => $userId,
            ], $links));
        }

        AuthorCounters::refresh(array_merge(array_column($add, 'author'), array_column($remove, 'author_id')));
    }

    /**
     * Nom, prénom et nom_bdfi d'une fiche à créer, d'après les écritures rencontrées.
     * Le nom_bdfi est l'écriture la plus fréquente ; nom et prénom viennent de la plus accentuée
     * (« RANVOISE » et « RANVOISé » : Ranvoisé). Null si le nom ne tient pas dans la table.
     *
     * @param array<string, int> $spellings « NOM Prénom » => nombre
     * @return array{name: string, first_name: ?string, nom_bdfi: string}|null
     */
    public static function attributes(array $spellings): ?array
    {
        arsort($spellings);
        $mostUsed = (string) array_key_first($spellings);

        $accents = fn ($name) => preg_match_all('/[^\x00-\x7F]/u', $name);
        $best = $mostUsed;
        foreach (array_keys($spellings) as $spelling) {
            if ($accents($spelling) > $accents($best)) {
                $best = (string) $spelling;
            }
        }

        $surname = TranslatorLabel::surname($best) ?? $best;
        $firstName = trim(mb_substr($best, mb_strlen($surname)));
        $name = self::capitalize(rtrim($surname, '.'));
        $firstName = self::firstName($firstName);
        if (mb_strlen($name) > self::NAME_MAX || mb_strlen($firstName) > self::NAME_MAX) {
            return null;
        }

        return ['name' => $name, 'first_name' => $firstName !== '' ? $firstName : null, 'nom_bdfi' => $mostUsed];
    }

    /** « LE BERRE » → « Le Berre », « D'HOOGHE » → « D'Hooghe », « McGREGOR » → « McGregor » */
    private static function capitalize(string $surname): string
    {
        return implode(' ', array_map(function ($word) {
            $prefix = preg_match('/^Mac(?=[A-Z])|^Mc(?=[A-Z])/', $word, $m) ? $m[0] : '';

            return $prefix . preg_replace_callback(
                '/(^|[\-\'’])(\p{L})/u',
                fn ($m) => $m[1] . mb_strtoupper($m[2]),
                mb_strtolower(mb_substr($word, mb_strlen($prefix)))
            );
        }, explode(' ', $surname)));
    }

    /** Fautes de casse du prénom (« Jean-pierre », « MArtine ») ; les particules (« Marie de ») restent */
    private static function firstName(string $firstName): string
    {
        return preg_replace_callback('/\p{L}+[\'’]?/u', function ($m) {
            $word = $m[0];
            $particle = in_array($word, ['de', 'du', 'des', 'la', 'le', 'les', 'van', 'von', 'der', 'den', 'y', 'et'], true)
                || preg_match('/^[dl][\'’]$/u', $word) === 1;
            if (! $particle && preg_match('/^(\p{Ll}+|\p{Lu}{2,}\p{Ll}+)$/u', $word) === 1) {
                return mb_strtoupper(mb_substr($word, 0, 1)) . mb_strtolower(mb_substr($word, 1));
            }

            return $word;
        }, $firstName);
    }
}
