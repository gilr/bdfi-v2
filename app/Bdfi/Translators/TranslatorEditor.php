<?php

namespace App\Bdfi\Translators;

use App\Enums\QualityStatus;
use App\Models\Author;
use App\Models\Country;
use App\Models\Title;
use Cviebrock\EloquentSluggable\Services\SlugService;
use Illuminate\Support\Facades\DB;

/**
 * Choix des traducteurs d'une œuvre, personne par personne (onglet « Traducteurs » de l'administration).
 *
 * Les choix font foi : ils sont enregistrés dans title_translator, et le libellé titles.translators en est
 * déduit. Tant que d'autres formulaires écrivent encore le libellé, celui-ci continue de mettre à jour les
 * liaisons (TranslatorLinker), qui garde la personne déjà choisie quand son nom n'a pas changé.
 */
final class TranslatorEditor
{
    /** Taille de titles.translators */
    private const LABEL_MAX = 512;

    /**
     * Traducteurs de l'œuvre, dans l'ordre du libellé.
     *
     * @return array<int, array{author_id: ?int, text: ?string, stage: int}>
     *         author_id null : inconnu (text null), ou nom sans fiche (text : tel qu'écrit).
     */
    public static function entries(Title $title): array
    {
        $linked = [];
        foreach ($title->translatorAuthors()->get() as $author) {
            $linked[$author->pivot->stage . '.' . $author->pivot->order] = $author->id;
        }

        $entries = [];
        foreach (TranslatorLabel::parse($title->translators) as $s => $names) {
            foreach ($names as $n => $name) {
                $id = $linked[($s + 1) . '.' . ($n + 1)] ?? null;
                $entries[] = [
                    'author_id' => $id,
                    'text' => $id || $name['unknown'] ? null : ($name['inherited'] ?? $name['raw']),
                    'stage' => $s + 1,
                ];
            }
        }
        // « ? » seul : le découpage le rend vide
        if ($entries === [] && TranslatorLabel::isUnknown(TranslatorLabel::clean((string) $title->translators))) {
            $entries[] = ['author_id' => null, 'text' => null, 'stage' => 1];
        }

        return $entries;
    }

    /**
     * Enregistre les traducteurs : liaisons, puis libellé.
     *
     * @param array<int, array{author_id?: int|string|null, text?: ?string, stage?: int|string|null}> $entries
     * @throws \InvalidArgumentException message destiné à l'utilisateur, si un choix ne peut pas être enregistré
     */
    public static function save(Title $title, array $entries): void
    {
        [$label, $links] = self::compose($entries);
        if (mb_strlen($label) > self::LABEL_MAX) {
            throw new \InvalidArgumentException('Trop de traducteurs : le libellé dépasserait ' . self::LABEL_MAX . ' caractères.');
        }

        DB::transaction(function () use ($title, $label, $links) {
            // Les liaisons d'abord : le libellé, enregistré ensuite, les retrouve en place
            TranslatorLinker::setLinks($title->id, $links);
            if ($label !== (string) $title->translators) {
                $title->update(['translators' => $label !== '' ? $label : null]);
            }
        });
        $title->unsetRelation('translatorAuthors');
    }

    /** Nom d'une fiche dans un libellé : son nom BDFI, sinon « NOM Prénom » */
    public static function labelName(object $author): string
    {
        return TranslatorLabel::clean(filled($author->nom_bdfi)
            ? $author->nom_bdfi
            : mb_strtoupper($author->name ?? '') . ' ' . ($author->first_name ?? ''));
    }

    /** Une fiche renommée : son nom suit dans les libellés des œuvres traduites (sans historique) */
    public static function relabel(Author $author): void
    {
        if (! self::isWritable(self::labelName($author))) {
            return;
        }
        foreach ($author->translations()->get()->unique('id') as $title) {
            [$label] = self::compose(self::entries($title));
            if (mb_strlen($label) <= self::LABEL_MAX) {
                DB::table('titles')->where('id', $title->id)->update(['translators' => $label]);
            }
        }
    }

    /**
     * Fiche « non auteur » pour un nouveau traducteur ; si une fiche porte déjà exactement ce nom, c'est elle.
     *
     * @return array{0: Author, 1: bool} la fiche, et si elle vient d'être créée
     */
    public static function person(string $name, ?string $firstName): array
    {
        $name = TranslatorLabel::clean($name);
        $firstName = TranslatorLabel::clean((string) $firstName);
        $label = trim(mb_strtoupper($name) . ' ' . $firstName);

        $match = (new TranslatorMatcher([$label]))->find($label);
        if (count($match['ids']) === 1) {
            return [Author::findOrFail($match['ids'][0]), false];
        }

        $author = new Author([
            'name' => $name, 'first_name' => $firstName !== '' ? $firstName : null, 'nom_bdfi' => $label,
            'slug' => SlugService::createSlug(Author::class, 'slug', trim("$firstName $name")),
            'is_pseudonym' => false, 'is_visible' => true, 'quality' => QualityStatus::VIDE->value,
            'country_id' => Country::unknownId(),
        ]);
        $author->is_author = false;
        $author->save();

        return [$author, true];
    }

    /** @return array{0: string, 1: array<int, array{author: int, stage: int, order: int}>} libellé et liaisons */
    private static function compose(array $entries): array
    {
        $authors = Author::whereIn('id', array_filter(array_column($entries, 'author_id')))->get()->keyBy('id');

        $stages = [];
        foreach ($entries as $entry) {
            $stage = max(1, (int) ($entry['stage'] ?? 1));
            $author = $authors[$entry['author_id'] ?? 0] ?? null;
            $name = $author ? self::labelName($author) : (trim((string) ($entry['text'] ?? '')) ?: TranslatorLabel::UNKNOWN);
            if ($author && ! self::isWritable($name)) {
                throw new \InvalidArgumentException("« $name » est un nom collectif : choisissez plutôt chaque personne.");
            }
            $stages[$stage][$name] ??= $author?->id;   // une personne ne compte qu'une fois par étape
        }
        if ($stages === []) {
            return ['', []];
        }

        // Une révision sans traduction : le traducteur d'origine est inconnu. Étapes ensuite sans trou.
        $stages[1] ??= [TranslatorLabel::UNKNOWN => null];
        ksort($stages);

        $links = [];
        foreach (array_values($stages) as $s => $names) {
            foreach (array_values($names) as $n => $authorId) {
                if ($authorId !== null) {
                    $links[] = ['author' => $authorId, 'stage' => $s + 1, 'order' => $n + 1];
                }
            }
        }

        return [implode(' + ', array_map(fn ($names) => implode(' & ', array_keys($names)), $stages)), $links];
    }

    /** Le nom se relit tel quel dans un libellé (« ODIN Dana & Eric » donnerait deux personnes) */
    private static function isWritable(string $name): bool
    {
        $stages = TranslatorLabel::parse($name);

        return count($stages) === 1 && count($stages[0]) === 1 && $stages[0][0]['raw'] === $name;
    }
}
