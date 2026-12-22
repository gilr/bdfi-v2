@extends('front.layout')

@section('content')

    <x-front.menu-index tab='welcome' zone='{{ $area }}' digit='{{ $digit }}' searcharea='0'/>
    <div class='text-sm -my-1 p-0 bold self-center hidden sm:inline'>
        La barre d'initiales ci-dessus donne accès aux index paginés.
    </div>
    @includeIf('front.'. $area. '._welcome-submenu')

    <div class='text-2xl my-2 md:mt-8 bold self-center'>
        @if ((!auth()->user()) || (auth()->user() && auth()->user()->with_icons))
            <img sb-icon src="/img/{{ $icon }}" class="w-4 md:w-8 inline" title="{{ $title }}"/>
        @endif
        <b>{{ $title }}</b>
    </div>

    @includeIf('front.'. $area. '._welcome-message')

    <div class='text-lg mx-2 my-1 md:my-2 bold self-center'>
        <form action="{{ route($area . '.search') }}" method="GET">
            Recherche
            <input class="px-2 border-2 border-green-500 rounded" type="text" name="s" placeholder='votre recherche...' autofocus required/>
            <label title="{{ $extended }}" class='border-b border-green-500 pl-1' for='large'>Recherche étendue</label>
            <input title="{{ $extended }}" class="appearance-none checked:bg-emerald-200 px-2.5 py-1.5 border-2 border-green-500 rounded" id='large' name="m" type="checkbox"/>
            @includeIf('front.' . $area . '._recherche-options')
            <button class="px-2 bg-emerald-200 border-2 border-green-500 rounded" type="submit">Chercher</button>
        </form>
    </div>

    @includeIf('front.'. $area. '._welcome-debut')

    <div class='text-base my-4 bold self-center'>
        Les dernières fiches modifiées :
    </div>

    <div class='grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 text-base px-2 mx-2 md:mx-12 lg:mx-24 self-center sm:w-10/12'>
        @foreach($results as $result)
            <div class='hover:bg-orange-100 border-b hover:border-purple-600'>
                <a class='sm:p-0.5 md:px-0.5' title='{{ $result->full_name ?: $result->name }}' href='/{{ $area }}/{{ $result->slug }}'>{{ $result->full_name ? Str::limit($result->full_name, 50) : Str::limit($result->name, 50) }}</a>
            </div>
        @endforeach
    </div>

    @includeIf('front.'. $area. '._welcome-fin')

@endsection
