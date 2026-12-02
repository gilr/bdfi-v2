<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/rapports">Rapports</a> &rarr;
            Type de publication et contenu
        </h2>
    </x-slot>

    <div class="pb-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                <div class="border border-yellow-800 bg-yellow-100 rounded-lg p-2">
                    Cohérence entre le type d'une publication et les textes de <span class="font-semibold">niveau 0</span> de son sommaire.<br />
                    <span class="font-semibold">Erreurs ({{ count($errors) }})</span> : un omnibus ou un périodique n'a pas exactement un texte au niveau 0 (le conteneur),
                    ou aucun texte de niveau 0 n'est d'un type compatible avec la publication (par exemple un roman dans un « recueil »).<br />
                    <span class="font-semibold">À examiner ({{ count($review) }})</span> : pour un roman, une fiction courte, une non-fiction ou une compilation,
                    un texte de niveau 0 qui n'est ni le contenu principal ni un paratexte connu (préface, postface, biographie, bibliographie,
                    lettre, article, chanson, poème) : œuvre mal classée, ou paratexte à reconnaître. Non compté en erreur critique.
                </div>
            </div>

            @foreach ([['Erreurs', $errors, 'bg-red-100 border-red-300'], ['À examiner', $review, 'bg-yellow-100 border-yellow-600']] as [$title, $rows, $style])
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-4">
                    <div class="text-xl border-b border-yellow-800 mb-2">{{ $title }} ({{ count($rows) }})</div>
                    @if (count($rows) === 0)
                        <div class="p-2 bg-green-100 border border-green-800 rounded">Aucun cas.</div>
                    @else
                        <table class="table-auto border-collapse border border-blue-800 w-full text-sm">
                            <thead>
                                <tr class="bg-blue-50">
                                    <th class="p-1">Publication</th>
                                    <th class="p-1">Textes de niveau 0</th>
                                    <th class="p-1">Incohérence</th>
                                    <th class="p-1">Correction</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $r)
                                    <tr class="border border-blue-500">
                                        <td class="py-1 px-2 border border-blue-500">
                                            <span class="font-semibold">{{ $r->publication }}</span>
                                            <span class="text-xs text-gray-500">#{{ $r->publication_id }}</span><br />
                                            <span class="text-xs">{{ \App\Enums\PublicationContent::tryFrom($r->pub_type)?->getLabel() ?? $r->pub_type }}</span>
                                            <span class="text-xs italic text-red-700">{{ $r->publisher }}</span>
                                            <span class="font-mono text-xs">{{ $r->pub_date }}</span>
                                        </td>
                                        <td class="py-1 px-2 border border-blue-500">
                                            @forelse ($r->level0 as $t)
                                                <div>{{ $t->title }} <span class="text-xs text-gray-500">({{ \App\Enums\TitleType::tryFrom($t->type)?->getLabel() ?? $t->type }}, #{{ $t->title_id }})</span></div>
                                            @empty
                                                <span class="italic">aucun</span>
                                            @endforelse
                                        </td>
                                        <td class="py-1 px-2 border border-blue-500 {{ $style }}">
                                            @foreach ($r->problems as $problem)
                                                <div>{{ $problem }}</div>
                                            @endforeach
                                        </td>
                                        <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap">
                                            <x-admin.link lien='/admin/formulaires/modifier-sommaire?id={{ $r->publication_id }}'>sommaire</x-admin.link>
                                            · <x-admin.link lien='/admin/formulaires/modifier-publication?id={{ $r->publication_id }}'>publication</x-admin.link>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
