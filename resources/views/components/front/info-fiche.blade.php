@auth
    {{--
        Bloc "Informations fiche", pour tout utilisateur connecté :
        - simple inscrit : dates, et historique sans noms ni champs privés ;
        - contributeur : avec les noms ;
        - invité et plus : en plus, le contenu de travail ($content : lien Filament, nom BDFI, avancement, notes privées...).
    --}}
    <div class='text-sm p-2 my-2 rounded-sm lg:mx-40 self-center border border-blue-400 w-11/12 bg-sky-100 text-blue-900 shadow-md shadow-sm shadow-blue-600'>

@php
$user = Auth::user();
$authent = e($user->name);
$role = $user->role->getLabel();
$vrole = $user->role->value;

if ($user->hasProponentRole()) {
    // Null-safe : created_by/updated_by peut être vide, ou pointer vers un compte qui n'existe plus
    // (référence orpheline), auquel cas la relation est elle-même null.
    $creator = e($results->creator->name ?? 'compte inconnu');
    $editor = e($results->editor->name ?? 'compte inconnu');
    $intro = "Fiche racine créée le $results->created_at par $creator, et mise à jour le $results->updated_at par $editor";
} else {
    $intro = "Fiche racine créée le $results->created_at, et mise à jour le $results->updated_at";
}

$blockTitle = "Informations fiche - <span class='text-sm'>$role BDFI <b>$authent</b> (role <i>'$vrole'</i>)</span>";
$blockIntro = "<span class='text-sm'>$intro.</span>";
$blockContent = ($user->hasGuestRole() ? "<span class='text-sm'>$content</span>" : '')
    . view('front._generic.historique', ['record' => $results])->render();
@endphp

        <livewire:collapsible-block
            :title="$blockTitle"
            :intro="$blockIntro"
            :content="$blockContent"
        />
    </div>
@endauth
