{{-- Œuvres $ids, avec un lien vers leur formulaire de modification ($titles : œuvres chargées ; $samples : nombre cité) --}}
@foreach (array_slice($ids, 0, $samples) as $id)
    @if ($titles->has($id))
        <x-admin.link-ext lien="/admin/formulaires/modifier-oeuvre?id={{ $id }}">{{ $titles[$id]->name }}</x-admin.link-ext>@if (! $loop->last), @endif
    @endif
@endforeach
@if (count($ids) > $samples) … ({{ count($ids) }} œuvres) @endif
