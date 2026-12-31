@php
    $kinds = App\Bdfi\Reports\PublicationTextDateErrors::class;
    $untranslated = $byKind->get($kinds::UNTRANSLATED, collect());
    $translated = $byKind->get($kinds::TRANSLATED, collect());
    $translatedCopyright = $byKind->get($kinds::TRANSLATED_COPYRIGHT, collect());
    $fixable = count($plan['dates']);
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Dates de textes incohérentes avec leurs publications
        </h2>
    </x-slot>

    <x-admin.discovery-notice :allowed="auth()->user()->hasMemberRole()" />

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">

                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Publications dont la date est antérieure à celle d'un texte qu'elles contiennent (première parution française ou copyright) :
                    {{ count($rows) }} cas.<br />
                    Soit la date de la publication est trop ancienne, soit celle du texte est trop récente (ou le texte n'est pas le bon).
                    Seules les antériorités certaines sont listées (les dates inconnues ou « circa » ne sont pas comparées, ni les ouvrages
                    « jamais parus »). Les noms mènent aux pages du site ; en dernière colonne, « publication » ouvre le formulaire de modification de la publication, « texte » celui du texte.
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                @if (session('status'))
                    <div class="p-2 mb-2 border border-green-800 bg-green-100 rounded">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="p-2 mb-2 border border-red-800 bg-red-100 rounded">{{ session('error') }}</div>
                @endif

                @if (count($rows) === 0)
                    <div class="p-2 bg-green-100 border border-green-800 rounded">Aucune incohérence détectée.</div>
                @endif

                @if ($untranslated->isNotEmpty())
                    <div class="text-xl font-semibold">Textes non traduits : {{ $untranslated->count() }} cas</div>
                    <div class="py-2">
                        À examiner un par un : la date fausse peut être celle de la publication. Si c'est bien celle du texte, le bouton
                        lui donne la date de la publication (première parution française et copyright).
                    </div>
                    @include('admin.rapports._publications-dates-lignes', ['list' => $untranslated])
                @endif

                @if ($translatedCopyright->isNotEmpty())
                    <div class="mt-6 text-xl font-semibold">Textes traduits, copyright VO postérieur à la publication : {{ $translatedCopyright->count() }} cas</div>
                    <div class="py-2">
                        À examiner un par un : copyright VO faux, publication mal datée, ou mauvais texte au sommaire.
                    </div>
                    @include('admin.rapports._publications-dates-lignes', ['list' => $translatedCopyright])
                @endif

                @if ($translated->isNotEmpty())
                    <div class="mt-6 text-xl font-semibold">Textes traduits, date française trop récente : {{ $translated->count() }} cas,
                        {{ $translated->pluck('title_id')->unique()->count() }} texte(s)</div>
                    <div class="py-2">
                        La date de première parution française n'existait pas dans les fichiers d'origine : elle a été reprise de la première
                        publication insérée en base. La correction en bloc lui donne la date de la plus ancienne publication connue du texte.
                    </div>
                    @if ($fixable)
                        <form method="POST" action="/admin/rapports/publications-dates-textes/corriger-traduits" class="pb-2"
                              onsubmit="return confirm({{ Js::from("Corriger la date de première parution française de {$fixable} texte(s) traduit(s) ?") }})">
                            @csrf
                            <button type="submit" @disabled(!auth()->user()->hasMemberRole())
                                    class="bg-red-100 border border-red-800 rounded px-2 py-1 font-semibold disabled:opacity-50 disabled:cursor-not-allowed">
                                Corriger les {{ $fixable }} texte(s) traduit(s)
                            </button>
                        </form>
                    @endif
                    @include('admin.rapports._publications-dates-lignes', ['list' => $translated])
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
