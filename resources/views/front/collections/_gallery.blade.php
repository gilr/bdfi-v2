@push('styles')
    @include('front.partials.zoom-styles')
@endpush
@push('scripts')
    @include('front.partials.zoom-scripts')
@endpush

@if ($has_new_editions === true)
<style>
input.swap ~ div .reed { display: none; }
input.swap:checked ~ div .reed { display: block; }
</style>
<input class='swap mx-4 my-1 accent-purple-200' type="checkbox" checked>Afficher les nouvelles éditions dans la collection<br />
@endif

<div class="flex flex-wrap">
    @foreach ($results->publications as $publication)
        <x-front.couv-galerie :publication="$publication" :reed="$publication->first_edition_id !== null" />
    @endforeach
</div>
