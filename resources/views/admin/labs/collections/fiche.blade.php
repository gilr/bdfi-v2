@extends('front.layout')

{{-- Labs : page collection avec un modèle au choix (même structure que front._generic.fiche) --}}
@section('content')

    <div class='my-2 p-2 rounded border border-yellow-800 bg-yellow-100 text-sm'>
        <b>Labs</b> — essai de mise en forme
        (<a class='text-blue-800 hover:underline' href='/admin/labs/collections'>autres collections</a>,
        <a class='text-blue-800 hover:underline' href='/collections/{{ $results->slug }}'>page publique</a>).
        Modèle :
        @foreach ($forms as $f)
            @if ($f === $form)
                <b class='px-1 bg-yellow-300 rounded-sm'>{{ $f }}</b>
            @else
                <a class='px-1 text-blue-800 hover:underline' href='?forme={{ $f }}'>{{ $f }}</a>
            @endif
        @endforeach
        <br />
        Attention, tous les liens (hors liens de ce bloc et les onglets, s'il y a) ramènent sur les pages officielles du site v2.
    </div>

    <x-front.menu-index tab='{{ strtolower(substr($results->name, 0, 1)) }}' zone='{{ $area }}' digit='{{ $digit }}' searcharea='1'/>

    <div class='text-2xl my-4 self-center'>
        <b>{!! ($results->full_name ?: $results->name) !!}</b>
    <span class='text-lg mb-8 self-center'>
        - Fiche <i>{{ $title }}</i>
    @auth
    @if (auth()->user()->hasGuestRole())
        <span class='text-blue-900 bg-sky-200 shadow-sm shadow-blue-600 rounded-sm px-1'>n° {{ $results->id }}</span>
    @endif
    @endauth
    </span>
    </div>

    @include('admin.labs.collections.formes.' . $form)

    <div class='text-sm py-1 mt-5 bold self-center border-t-2 border-yellow-600'>
        Dernière mise à jour : {{ $results->updated_at }}
    </div>

    <x-front.info-fiche :results='$results' :content='$info'/>

@endsection
