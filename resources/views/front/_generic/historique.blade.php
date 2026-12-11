{{--
    Historique d'une fiche web (bas du bloc "Informations fiche", connectés seulement).
    Paramètre : $record (la fiche).
    - Contributeur et plus : avec le nom de l'auteur de la modification.
    - Invité et plus : avec les champs privés (config revisions.champs_prives).
--}}
@php
    $user = auth()->user();
    $showNames = $user?->hasProponentRole() ?? false;
    $max = config('revisions.fiche_web_max', 10);
    $entries = $user ? \App\Support\RevisionPresenter::forModel($record, $max, withPrivate: $user->hasGuestRole()) : collect();
@endphp
@if ($user)
    <div class='text-sm mt-3 pt-2 border-t border-blue-300'>
        <div class='font-semibold'>
            Historique de la fiche{{ $entries->count() >= $max ? " ($max dernières modifications)" : '' }}
        </div>
        @if ($entries->isEmpty())
            <div class='italic'>Aucune modification enregistrée.</div>
        @else
            <table class='w-full'>
                @foreach ($entries as $entry)
                    <tr class='border-t border-blue-200' style='vertical-align: top'>
                        <td class='py-0.5' style='white-space: nowrap; padding-right: 0.75rem'>{{ $entry->date ? \App\Filament\Support\RecordHistory::date($entry->date) : '?' }}</td>
                        @if ($showNames)
                            <td class='py-0.5' style='white-space: nowrap; padding-right: 0.75rem'>{{ \App\Filament\Support\RecordHistory::userName($entry->userId) }}</td>
                        @endif
                        <td class='py-0.5'><x-revision-change :entry='$entry' /></td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endif
