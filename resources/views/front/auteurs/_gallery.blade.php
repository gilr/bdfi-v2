@push('styles')
    @include('front.partials.zoom-styles')
@endpush
@push('scripts')
    @include('front.partials.zoom-scripts')
@endpush

<div class="flex flex-wrap text-sm">
    @foreach ($results->publications as $publication)
        <x-front.couv-galerie :publication="$publication">
            <div class='text-center'>
                @if(isset($publication->publisher))
                    {{ $publication->publisher->name }}
                @else
                    @if (auth()->user()?->hasGuestRole())
                        <span class='text-blue-900 bg-sky-200 shadow-sm shadow-blue-600 rounded-sm px-1'>Editeur inconnu</span>
                    @endif
                @endif
                <br />
                {{ StrDateformat($publication->approximate_parution) }}
            </div>
        </x-front.couv-galerie>
    @endforeach
</div>
