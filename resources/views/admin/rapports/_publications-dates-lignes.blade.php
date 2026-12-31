{{-- Lignes publication / texte du rapport publications-dates-textes ($list ; $plan : corrections en bloc prévues) --}}
<table class="table-auto border-collapse border border-blue-800 w-full text-sm">
    <thead>
        <tr class="bg-blue-50">
            <th class="p-1">Publication</th>
            <th class="p-1">Texte</th>
            <th class="p-1">Incohérence</th>
            <th class="p-1">Correction</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($list as $r)
            <tr class="border border-blue-500">
                <td class="py-1 px-2 border border-blue-500">
                    <span class="font-semibold"><x-admin.link-ext lien='/publications/{{ $r->publication_slug }}'>{{ $r->publication }}</x-admin.link-ext></span>
                    <span class="text-xs text-gray-500">#{{ $r->publication_id }}</span><br />
                    <span class="text-xs italic text-red-700">{{ $r->publisher }}</span>
                    <span class="font-mono text-xs">{{ $r->pub_date }}</span>
                </td>
                <td class="py-1 px-2 border border-blue-500">
                    <span class="font-semibold"><x-admin.link-ext lien='/oeuvres/{{ $r->title_slug }}'>{{ $r->title }}</x-admin.link-ext></span>
                    <span class="text-xs text-gray-500">#{{ $r->title_id }}</span><br />
                    <span class="font-mono text-xs">fr {{ $r->copyright_fr ?: '?' }} · VO {{ $r->copyright ?: '?' }}</span>
                </td>
                <td class="py-1 px-2 border border-blue-500">
                    @foreach ($r->problems as $problem)
                        <div>{{ $problem }}</div>
                    @endforeach
                    @if ($r->kind === App\Bdfi\Reports\PublicationTextDateErrors::TRANSLATED)
                        @isset ($plan['dates'][$r->title_id])
                            <div class="text-xs text-gray-600">Date proposée : <span class="font-mono">{{ $plan['dates'][$r->title_id] }}</span></div>
                        @else
                            <div class="text-xs font-semibold text-red-700">Non corrigé en bloc : {{ $plan['skipped'][$r->title_id] ?? '?' }}</div>
                        @endisset
                    @endif
                </td>
                <td class="py-1 px-2 border border-blue-500" style="white-space: nowrap">
                    <x-admin.link lien='/admin/formulaires/modifier-publication?id={{ $r->publication_id }}'>publication</x-admin.link>
                    · <x-admin.link lien='/admin/formulaires/modifier-oeuvre?id={{ $r->title_id }}'>texte</x-admin.link>
                    · <x-admin.link lien='/admin/formulaires/modifier-sommaire?id={{ $r->publication_id }}'>sommaire</x-admin.link>
                    @if (App\Bdfi\TitleFrenchDateFixer::isForcible($r))
                        <form method="POST" action="/admin/rapports/publications-dates-textes/dater-texte" class="mt-1"
                              onsubmit="return confirm({{ Js::from('Donner au texte « ' . $r->title . ' » la date de cette publication (' . $r->pub_date . ') ?') }})">
                            @csrf
                            <input type="hidden" name="title" value="{{ $r->title_id }}" />
                            <input type="hidden" name="publication" value="{{ $r->publication_id }}" />
                            <button type="submit" @disabled(!auth()->user()->hasMemberRole())
                                    class="bg-red-100 border border-red-800 rounded px-2 disabled:opacity-50 disabled:cursor-not-allowed">
                                dater le texte de {{ $r->pub_date }}
                            </button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
