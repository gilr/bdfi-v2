{{-- Recherche auteur : auteurs d'œuvres et / ou traducteurs (sans aucune case, la recherche porte sur les œuvres) --}}
<label title="Auteurs d'œuvres" class='border-b border-green-500 pl-1' for='opt-oeuvres'>Œuvres</label>
<input title="Auteurs d'œuvres" class="appearance-none checked:bg-emerald-200 px-2.5 py-1.5 border-2 border-green-500 rounded" id='opt-oeuvres' name="o" @checked($works ?? true) type="checkbox"/>
<label title="Auteurs de traductions ou de révisions" class='border-b border-green-500 pl-1' for='opt-traductions'>Traductions</label>
<input title="Auteurs de traductions ou de révisions" class="appearance-none checked:bg-emerald-200 px-2.5 py-1.5 border-2 border-green-500 rounded" id='opt-traductions' name="t" @checked($translations ?? false) type="checkbox"/>
