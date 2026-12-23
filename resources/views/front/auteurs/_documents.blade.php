{{-- Documents stockés sur BDFI : de l'auteur, ou à son sujet --}}
@if ($results->writtenDocuments->count() > 0)
    <div class="mt-2">
        <span class='font-semibold'>Documents de l'auteur stockés sur BDFI :</span>
        @foreach ($results->writtenDocuments as $doc)
            <a class="block underline ml-2 md:ml-8" href="/{{ $doc->file }}" target="_blank">{{ $doc->name }}</a>
        @endforeach
    </div>
@endif

@if ($results->aboutDocument)
    <div class="mt-2">
        <span class='font-semibold'>Document concernant l'auteur stocké sur BDFI :</span>
        <a class="block underline ml-2 md:ml-8" href="/{{ $results->aboutDocument->file }}" target="_blank">{{ $results->aboutDocument->name }}</a>
    </div>
@endif
