@extends('front.layout')
@section('content')

<x-front.menu-site tab='contact' />

<div class='text-2xl my-2 md:mt-8 bold self-center'>
    <img sb-icon src="/img/{{ $icon }}" class="w-4 md:w-8 inline" title="{{ $title }}"/> <b>Contacter le site ou ses membres</b>
</div>

<div class='grid grid-cols-1 pb-12 mx-2 sm:ml-5 sm:mr-2 md:ml-10 md:mr-4 px-2 sm:pl-5 sm:pr-2 md:pl-10 md:pr-4'>

    <div class='hidden md:flex text-base p-2 m-5 mx:4 md:mx-12 lg:mx-40 bg-yellow-200 border-l-4 border-red-600'>
        Vous pouvez entrer en contact avec les administrateurs ou l'équipe, que ce soit pour des questions, des corrections de pages ou des propositions d'améliorations grâce à notre forum ou directement par e-mail. Des réflexions sont en cours pour l'ajout d'autres moyens de contact, médias, formulaire ou système de tickets.
    </div>

    <div class='text-lg font-bold text-purple-900'>
        Forum de discussions
    </div>
    <div class='text-base px-2 mx-2 md:mx-12 self-center'>
        Vous pourrez discuter avec l'ensemble des membres en rejoignant notre
        <a class='font-semibold text-purple-800 border-b border-purple-400 hover:bg-orange-100 hover:text-purple-600 hover:border-purple-600' href='https://forums.bdfi.net'>Forum</a> (il faudra vous inscrire ou ré-inscrire sur le forum lui-même, qui ne partage pas le même système de comptes).
    </div>

    <div class='text-lg font-bold text-purple-900 pt-6'>
        Messagerie
    </div>
    <div class='text-base px-2 mx-2 md:mx-12 self-center'>
        Adresses e-mail des administrateurs :
        <br />
        christian --- point --- moulin (@) orange --- point --- fr
        <br />
        gilles --- point --- richardot (@) free --- point --- fr
    </div>

</div>
@endsection