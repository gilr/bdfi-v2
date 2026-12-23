<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\Request;

/**
 * Zone traducteurs : index, recherche et fiches des seules personnes qui ont des traductions.
 * Les fiches sont celles de la zone auteurs ; seule la zone (fil d'Ariane, barre d'index, recherche) change.
 */
class TranslatorController extends AuthorController
{
    public $context = [
        'area'     => 'traducteurs',
        'title'    => 'Traducteurs',
        'extended' => 'au nom légal et variantes de nom',
        'icon'     => 'auteur2.png',
        'filament' => 'authors',
        'page'     => '',
        'digit'    => 0
    ];

    protected function zoneAuthors()
    {
        return Author::translators();
    }

    protected function searchScopes(Request $request): array
    {
        return [false, true];
    }

    public function welcome()
    {
        $results = $this->zoneAuthors()->where('is_visible', 1)->orderBy('updated_at', 'desc')->limit(25)->get();

        return view('front._generic.welcome', compact('results'), $this->context);
    }
}
