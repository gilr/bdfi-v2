@push('styles')
    @include('front.partials.zoom-styles')
@endpush
@push('scripts')
    @include('front.partials.zoom-scripts')
@endpush

<div class='grid grid-cols-1 mx-2 sm:ml-5 sm:mr-2 md:ml-10 md:mr-4 px-2 sm:pl-5 sm:pr-2 md:pl-10 md:pr-4'>
    @if($pubs && (count($pubs) !== 0))
        <div class='text-base pt-4'>
            <span class='font-semibold'>Galerie :</span>
            <div class="flex flex-wrap">
            @foreach ($pubs as $pub)
                <x-front.couv-galerie :publication="$pub" taille="medium" />
            @endforeach
            </div>
        </div>
    @endif
</div>
