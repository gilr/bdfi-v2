{{-- Recherche auteur : auteur.e.s d'œuvres et / ou traducteurs-rices (sans aucune case, la recherche porte sur les œuvres) --}}
<label title="Auteur·e·s d'œuvres" class='border-b border-green-500 pl-1 text-sm' for='opt-oeuvres'>Auteur·e</label>
<input title="Auteur·e·s d'œuvres" class="rounded-sm" id='opt-oeuvres' name="o" @checked($works ?? true) type="checkbox"/>
<label title="Auteur·e·s de traductions ou de révisions" class='border-b border-green-500 pl-1 text-sm' for='opt-traductions'>Traducteur·rice</label>
<input title="Auteur·e·s de traductions ou de révisions" class="rounded-sm" id='opt-traductions' name="t" @checked($translations ?? false) type="checkbox"/>
