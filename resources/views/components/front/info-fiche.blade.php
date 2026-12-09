@auth
    @if (auth()->user()->hasGuestRole())
        <div class='text-sm p-2 my-2 rounded-sm lg:mx-40 self-center border border-blue-400 w-11/12 bg-sky-100 text-blue-900 shadow-md shadow-sm shadow-blue-600'>

@php
$authent = Auth::user()->name;
$role = Auth::user()->role->getLabel();
$vrole = Auth::user()->role->value;
// Null-safe : created_by/updated_by peut être vide, ou pointer vers un compte qui n'existe plus
// (référence orpheline), auquel cas la relation est elle-même null.
$creator = $results->creator->name ?? 'compte inconnu';
$editor = $results->editor->name ?? 'compte inconnu';
$intro = "Fiche racine créée le $results->created_at par ". $creator . ", et mise à jour le $results->updated_at par " . $editor;

$blockTitle = <<< END
Informations fiche - $role BDFI <b>$authent</b> (role <i>'$vrole'</i>)
END;

$blockIntro = <<< END
    <span class='text-sm pt-2'>$intro.</span>
END;
@endphp

            <livewire:collapsible-block
                title="{!! $blockTitle !!}"
                intro="{!! $blockIntro !!}"
                content="{!! $content !!}"
            />
        </div>
    @endif
@endauth
