<?php

namespace App\Enums;
use Filament\Support\Contracts\HasLabel;

enum PublicationContent: string implements HasLabel {
    case ROMAN       = 'roman';
    case FICTION     = 'fiction';
    case RECUEIL     = 'compilation';
    case OMNIBUS     = 'omnibus';
    case PERIODIQUE  = 'periodique';
    case NON_FICTION = 'non-fiction';

    /**
     * Types de texte admis pour le contenu principal d'une publication de ce type (le premier est le défaut).
     * Une publication "fiction courte" ne peut pas avoir un roman, un recueil ou une anthologie pour contenu principal, etc.
     * "inconnu" est toujours admis : type de texte non déterminé.
     *
     * @return TitleType[]
     */
    public function mainContentTypes(): array
    {
        $types = match ($this) {
            self::ROMAN       => [TitleType::ROMAN, TitleType::FIXUP, TitleType::THEATRE],
            self::FICTION     => [TitleType::NOUVELLE, TitleType::NOVELLA, TitleType::SHORTSHORT, TitleType::POEME, TitleType::CHANSON,
                                  TitleType::THEATRE, TitleType::SCENARIO, TitleType::RADIO],
            self::RECUEIL     => [TitleType::RECUEIL, TitleType::ANTHO, TitleType::CHRONIQUES],
            self::OMNIBUS     => [TitleType::OMNIBUS],
            self::PERIODIQUE  => [TitleType::MAGAZINE],
            self::NON_FICTION => [TitleType::ESSAI, TitleType::GUIDE, TitleType::BIO, TitleType::BIBLIO, TitleType::ARTICLE, TitleType::LETTRE, TitleType::LIVREJEU, TitleType::BD, TitleType::JEU, TitleType::OMNIBUS],
        };

        return [...$types, TitleType::INCONNU];
    }

    /**
     * Un extrait (texte de variante "extrait", quel que soit son type) peut être le contenu principal : fiction courte.
     * Le texte complet dont il est tiré se rattache ensuite dans le formulaire des variantes.
     */
    public function allowsExtract(): bool
    {
        return $this === self::FICTION;
    }

    /**
     * Le sommaire peut-il avoir, au niveau 0, d'autres textes que le contenu principal (des paratextes : préface,
     * postface...) ? Oui pour une publication à une œuvre (roman, fiction courte, non-fiction) et pour un recueil
     * republié avec un paratexte d'éditeur, qui est à côté du recueil et non dedans. Non pour un omnibus ou un
     * périodique : un seul texte au niveau 0, le conteneur.
     */
    public function allowsLevelZeroSiblings(): bool
    {
        return in_array($this, [self::ROMAN, self::FICTION, self::NON_FICTION, self::RECUEIL], true);
    }

    /**
     * Types de texte reconnus comme paratextes (frères du contenu principal au niveau 0). Liste non figée : une
     * biographie peut être une œuvre entière, et un type "paratexte" pourra venir.
     *
     * @return TitleType[]
     */
    public static function paratextTypes(): array
    {
        return [TitleType::PREFACE, TitleType::POSTFACE, TitleType::BIO, TitleType::BIBLIO, TitleType::LETTRE,
                TitleType::ARTICLE, TitleType::CHANSON, TitleType::POEME];
    }

    public function getLabel(): ?string
    {
        return match ($this) {
            self::ROMAN       => 'Roman',
            self::FICTION     => 'Fiction courte',
            self::RECUEIL     => 'Compilation de textes',
            self::OMNIBUS     => 'Omnibus',
            self::PERIODIQUE  => 'Périodique',
            self::NON_FICTION => 'Non-fiction',
        };
    }
}
