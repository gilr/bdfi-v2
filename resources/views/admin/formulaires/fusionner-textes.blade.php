<x-app-layout>
    <!-- Fusion de textes en doublon -->
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="/admin">Administration BDFI</a> &rarr;
            <a href="/admin/formulaires">Formulaires</a> &rarr;
            Fusion de textes en doublon
        </h2>
    </x-slot>

    <x-admin.discovery-notice :allowed="auth()->user()->hasAdminRole()" />

    <div>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="border border-blue-800 rounded-md p-1 m-1">
                Choisissez le texte à conserver, puis, pour les informations qui diffèrent, la valeur à garder.
                La fusion rattache tout au texte conservé et supprime les autres. Réservée aux administrateurs.<br />
                La liste des textes à fusionner peut être ajustée avant la fusion (rien n'est enregistré avant le bouton « Fusionner ») :
                <ul class="list-disc pl-6">
                    <li><b>retirer</b> enlève un texte de la liste (pas de la base) : il ne sera pas touché par la fusion.
                        Utile quand le rapport regroupe à tort un texte qui n'est pas un doublon (une nouvelle traduction, par exemple).</li>
                    <li><b>Ajouter un texte</b> ajoute à la liste un doublon que le rapport n'a pas détecté (texte sans auteur, titre mal orthographié...),
                        par son numéro de fiche (le « #12345 » affiché à côté des titres).</li>
                </ul>
            </div>
            <div class="bg-white shadow-xl rounded p-4 m-1">
                <livewire:title-merge />
            </div>
        </div>
    </div>
</x-app-layout>
