@extends('front.layout')

@section('content')

    <x-front.menu-index tab='9' zone='{{ $area }}' digit='{{ $digit }}' searcharea='1'/>

    <div class='text-2xl my-2 md:mt-8 bold self-center'>
        @if ((!auth()->user()) || (auth()->user() && auth()->user()->with_icons))
            <img sb-icon src="/img/{{ $icon }}" class="w-4 md:w-8 inline" title="{{ $title }}"/>
        @endif
        <b>Liste des référencements de la version V2 Bêta</b>
    </div>

    <div class='text-base p-4 m-4 bg-sky-100 self-center border border-blue-400'>
        Cette page présente la liste des collections et groupements de publications inclus dans la version courante V2 bêta ({{ $taux_remplissage }}% de la V1)</b>
    </div>

    <div class=' columns-1 md:columns-2 xl:columns-3 text-base px-2 mx-2 md:mx-12 lg:mx-24 self-center sm:w-10/12'>
        @foreach($results as $result)
            @if (!$result->parent_id)
                <div class='hover:bg-orange-100 border-b hover:border-purple-600'>
                    <x-front.display-icon-v2beta-if value='{{ $result->is_in_v2beta }}' />
                    <a class='sm:p-0.5 md:px-0.5' title='{{ $result->full_name ?: $result->name }}' href='/{{ $area }}/{{ $result->slug }}'>{{ $result->full_name ? Str::limit($result->full_name, 50) : Str::limit($result->name, 50) }}</a>
                </div>
            @endif
        @endforeach
    </div>

@endsection
