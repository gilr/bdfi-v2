{{-- Anniversaires du jour : naissances et décès côte à côte (mêmes blocs qu'en page d'accueil du site) --}}
<div class='grid grid-cols-1 md:grid-cols-2 gap-1 text-sm px-2 mx-2 md:mx-12 lg:mx-24 mt-8 mb-4 self-center sm:w-10/12'>
    <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4 pb-1'>
        <div class='text-center font-bold mb-2'>Anniversaires de naissance le {{ \App\Models\Author::anniversaryDay()->format('d/m') }}</div>
        @forelse($births as $auteur)
            <div>{{ substr($auteur->birth_date, 0, 4) }} :
                <x-front.lien-auteur link='/auteurs/{{ $auteur->slug }}'>{{ $auteur->first_name }} {{ $auteur->name }}</x-front.lien-auteur>
                @if (substr($auteur->date_death, 0, 4) !== '0000')
                    (&dagger; {{ substr($auteur->date_death, 0, 4) }})
                @endif
            </div>
        @empty
            <div class='text-center italic'>Aucun anniversaire de naissance ce jour.</div>
        @endforelse
    </div>
    <div class='border border-orange-400 px-2 sm:pl-5 sm:pr-2 md:pl-4 md:pr-4 pb-1'>
        <div class='text-center font-bold mb-2'>Auteurs décédés un {{ \App\Models\Author::anniversaryDay()->day === 1 ? '1er' : \App\Models\Author::anniversaryDay()->day }} {{ \App\Models\Author::anniversaryDay()->translatedFormat('F') }}</div>
        @forelse($deaths as $auteur)
            <div>{{ substr($auteur->birth_date, 0, 4) }}-{{ substr($auteur->date_death, 0, 4) }} :
                <x-front.lien-auteur link='/auteurs/{{ $auteur->slug }}'>{{ $auteur->first_name }} {{ $auteur->name }}</x-front.lien-auteur>
            </div>
        @empty
            <div class='text-center italic'>Aucun anniversaire de décès ce jour.</div>
        @endforelse
    </div>
</div>
