{{-- Publications $ids : les premières avec leur formulaire, les suivantes par leur seul numéro, à déplier ($names : id => titre) --}}
@php
    $form = '/admin/formulaires/modifier-publication?id=';
    $first = array_slice($ids, 0, 3);
    $others = array_slice($ids, 3);
@endphp
@foreach ($first as $id)
    <x-admin.link-ext lien="{{ $form . $id }}">{{ $names[$id] ?? "#$id" }}</x-admin.link-ext>@if (! $loop->last), @endif
@endforeach
@if ($others)
    <details>
        <summary class="cursor-pointer text-xs text-gray-500">et {{ count($others) }} autre(s)</summary>
        @foreach ($others as $id)
            <x-admin.link-ext lien="{{ $form . $id }}">#{{ $id }}</x-admin.link-ext>
        @endforeach
    </details>
@endif
