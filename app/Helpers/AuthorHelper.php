<?php


/**
 * Formatage noms et autres formes
 *
 * @return string
 */
function sanitizeFirstName ($firstname)
{
   $pattern = "/\.[A-Z]/i";
   // Si besoin, pour les majuscules accentuées : $pattern = "/\.[\p{Lu}]/u";
   if (preg_match($pattern, $firstname))
   {
      return str_replace('.', '. ', $firstname);
   }
   else
   {
      return $firstname;
   }
}


function displayAuthorBiblio ($analyse, $results, $title)
{

   $authorCount = $title->authors->count();

   if ($authorCount == 0)
   {
      // Cas spécial : pas d'auteur référencé sur cette oeuvre/variante
      if ($analyse == 0)
      {
         return "<span class='bg-lime-400 font-normal text-xs italic'>K.0 </span>";
      }
      else
      {
         return "<span class='font-semibold text-red-500'> Non crédité ou inconnu</span>";
      }
   }

   if ($authorCount == 1)
   {
      if ($results->id == $title->authors[0]->id)
      {
         // Cas 1 : une seule signature, et identique
         if ($analyse == 0)
         {
            return "<span class='bg-lime-400 font-normal text-xs italic'>K.1 </span>";
         }
         else
         {
            return "";
         }
      }
      else
      {
         if ($analyse == 0)
         {
            return "<span class='bg-lime-400 font-normal text-xs italic'>K.2 </span>";
         }
         else
         {
            // Cas 2 : une seule signature, mais différente
            $slug = $title->authors[0]->slug;
            $nom = $title->authors[0]->firstNameFirst;
            $credit = " signé <a class='text-red-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/auteurs/$slug'>$nom</a>";
            return "$credit";
         }
      }
   }

      // Si l'auteur est dans la liste
      $trouve = 0;
      foreach($title->authors as $author)
      {
         if ($author->id == $results->id)
         {
            $trouve = 1;
         }
      }

      if ($trouve == 1)
      {
         if ($analyse == 0)
         {
            return "<span class='bg-lime-400 font-normal text-xs italic'>K.3 </span>";
         }
         else
         {
            $credit = " avec ";
            foreach($title->authors as $author)
            {
               if ($author->id != $results->id)
               {
                  $credit = $credit . " <a class='text-red-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/auteurs/$author->slug'>$author->firstNameFirst</a>";
               }
            }
            return "$credit";
         }
      }
      else
      {
         if ($analyse == 0)
         {
            return "<span class='bg-lime-400 font-normal text-xs italic'>K.4 </span>";
         }
         else
         {
            // Liste d'auteurs/anthologistes sans le nom initial
            $credit = "";
            foreach($title->authors as $author)
            {
               $credit = $credit . " <a class='text-red-800 border-b border-dotted border-purple-700 hover:text-purple-700' href='/auteurs/$author->slug'>$author->firstNameFirst</a>";
            }
            return "$credit";
         }
      }
}

function check_page($name)
{
   // TO DO !!!!!
   return "https://wwww.bdfi.net/";
}

/**
 * Formatage noms et autres formes
 *
 * @return string
 */
function formatAuthorNames ($nbrefs, $nom_bdfi, $prenom, $nom, $pseu, $legal, $formes)
{
   $tip = ($nbrefs == 1 ? '' : '&nbsp;&rarr;&nbsp;'); 

   $pattern = "";

  // Les autres données ne doivent pas être remplies -> A FAIRE, outils de vérif

   // A FAIRE : si nbrefs > 2 : format avec lien sur l'URL de la page auteur ici
   $bdfi = "$nom $prenom";

   $normal = str_replace(["' ", " $"], ["'", ""], "$prenom $nom");

   if (($nbrefs > 2) && (($link = check_page($nom_bdfi)) != false))
   {
      $pattern .= "<em>$tip ";
      $pattern .= '<a href="' . $link . '">' . $normal . '</a>';
      $pattern .= "</em>";
   }
   else
   {
      $pattern .= "<em><strong>$tip $normal</strong></em>";
   }  
   $pattern .= ($nbrefs > 2 ? ' - ' : "<br />\n"); 

   // #------------------------------------------------------------
   // # Pseudonyme, indiquer le vrai nom
   // #------------------------------------------------------------
   if ($pseu == 1)
   {
      $pattern .= "Pseudonyme";
      // TBD : mettre les 'et' en non gras
      // Indiquer les liens si ils existent
      if (($legal != '') && ($legal != '?'))
      {
         $pattern .= " de <b>$legal</b>";
      }
      $pattern .= ($nbrefs > 2 ? ' - ' : "<br><br />\n"); 
   }
   else
   {
      if (($legal != '') && ($legal != $normal))
      {
         $pattern .= "Nom légal : $legal";
         $pattern .= ($nbrefs > 2 ? ' - ' : "<br />\n"); 
      }
   }

   // #------------------------------------------------------------
   // # Ici, on pourrait mettre le lien sur le vrai nom, si la page existe
   // #------------------------------------------------------------
   if (($formes != '') && ($nbrefs < 3))
   {
      $pattern .= "Autre(s) forme(s) : $formes<br />";
   }

   return $pattern;
}

/**
 * Formatage des lignes naissance / décès d'une fiche auteur
 *
 *   "Né le 13 nov. 1850 à Edimbourg"
 *   "Décédé le 3 déc. 1894 à Upolu, îles Samoa"
 *
 * - accord selon le genre : Né / Née, et Né(e) si le genre est inconnu
 * - date précise : "le ...", mois ou année seuls : "en ...", date approximative : "vers ..."
 * - les dates précises suivent le format choisi par l'utilisateur (StrDateformat)
 * - un lieu sans date est affiché seul ("Née à Bath")
 * - les lieux sont échappés (le résultat est affiché avec {!! !!})
 *
 * @param mixed   $gender     App\Enums\AuthorGender (ou sa valeur)
 * @param ?string $birth_date date BDFI : aaaa-mm-jj, aaaa-mm-00, aaaa-00-00, aaaa-circa, -aaa-circa ; vide ou 0000-00-00 si inconnue
 * @param bool    $compact    false : une ligne par information (précédée de <br />) ; true : à la suite (précédée de " - ")
 * @return string HTML
 */
function formatAuthorDates ($gender, $birth_date, $date_death, $birthplace, $deathplace, $compact = false)
{
   $gender = $gender instanceof App\Enums\AuthorGender ? $gender : App\Enums\AuthorGender::tryFrom((string) $gender);
   $accord = match ($gender) {
      App\Enums\AuthorGender::F => 'e',
      App\Enums\AuthorGender::H => '',
      default => '(e)',
   };

   // Âge : actuel entre parenthèses si l'auteur n'est pas connu comme décédé (ni date ni lieu de décès),
   // au décès sinon ("à 70 ans")
   $deathPlace = trim((string) $deathplace);
   $isDead = (formatAuthorDate($date_death) !== null) || (($deathPlace !== '') && ($deathPlace !== '?'));
   $currentAge = $isDead ? null : formatAuthorAge($birth_date, null);
   $deathAge = (formatAuthorDate($date_death) !== null) ? formatAuthorAge($birth_date, $date_death) : null;

   $lines = array_filter([
      formatAuthorEvent("Né$accord", $birth_date, $birthplace) . ($currentAge ? " ($currentAge)" : ''),
      formatAuthorEvent("Décédé$accord", $date_death, $deathplace) . ($deathAge ? " à $deathAge" : ''),
   ]);

   $pattern = "";
   foreach ($lines as $line)
   {
      $pattern .= ($compact ? " - " : "<br />") . $line . "\n";
   }
   return $pattern;
}

/**
 * Une ligne "Né le ... à ...", "Décédée en ...", "Né à ..." ; chaîne vide si ni date ni lieu
 *
 * @return string HTML
 */
function formatAuthorEvent (string $verb, ?string $date, ?string $place): string
{
   $date = formatAuthorDate($date);
   $place = trim((string) $place);
   $place = ($place != '?') ? $place : '';

   if (($date === null) && ($place === ''))
   {
      return '';
   }

   return $verb
      . ($date !== null ? ' ' . $date : '')
      . ($place !== '' ? ' à ' . e($place) : '');
}

/**
 * Date d'un auteur, précédée de sa préposition : "le 13 nov. 1850", "en 1850", "vers 1100", "vers 293 av. J.-C." ;
 * null si la date est inconnue
 */
function formatAuthorDate (?string $date): ?string
{
   $date = trim((string) $date);
   if (($date === '') || ($date === '0000-00-00'))
   {
      return null;
   }

   // Avant J.-C. : "-293-circa", "-050-00-00"
   $avjc = '';
   if ($date[0] == '-')
   {
      $avjc = ' av. J.-C.';
      $date = substr($date, 1);
   }

   $parts = explode('-', $date);
   $an = ltrim($parts[0], '0') ?: '0';

   if (($parts[1] ?? '') == 'circa')
   {
      return "vers $an$avjc";
   }
   if ($avjc !== '')
   {
      return "en $an$avjc";
   }

   // Date mal saisie (ex. "1880-07-1O") : affichée telle quelle
   if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date))
   {
      return 'le ' . e($date);
   }

   // Année seule : "en 1850" (sans les zéros de tête des années anciennes : "en 17")
   if (substr($date, 5) == '00-00')
   {
      return "en $an";
   }

   // Date précise au jour : "le", mois et année seuls : "en"
   return ((substr($date, 8) != '00') ? 'le ' : 'en ') . StrDateformat($date);
}


// Au-delà, un auteur sans décès renseigné est sans doute décédé (date inconnue) : âge actuel non affiché
const AUTHOR_MAX_LIVING_AGE = 100;

/**
 * Âge entre deux dates BDFI : "63 ans", ou "62 ou 63 ans" si une date n'est connue qu'au mois ou à l'année ;
 * null si l'âge ne peut être calculé (date inconnue, approximative, avant J.-C., mal saisie, écart de plus d'un an)
 * ou s'il est invraisemblable.
 *
 * @param ?string $from date de naissance
 * @param ?string $to   date de décès ; null : aujourd'hui (âge actuel, seulement jusqu'à AUTHOR_MAX_LIVING_AGE)
 */
function formatAuthorAge (?string $from, ?string $to): ?string
{
   $birth = authorDateBounds($from);
   $end = ($to === null) ? [now()->startOfDay(), now()->startOfDay()] : authorDateBounds($to);
   if (!$birth || !$end)
   {
      return null;
   }

   // Âge le plus petit possible : naissance au plus tard, fin au plus tôt ; et inversement
   // (Carbon 3 : diffInYears signé et décimal, arrondi à l'année révolue)
   $min = (int) floor($birth[1]->diffInYears($end[0], false));
   $max = (int) floor($birth[0]->diffInYears($end[1], false));
   $limit = ($to === null) ? AUTHOR_MAX_LIVING_AGE : 130;
   if (($min < 0) || ($max > $limit) || ($max - $min > 1))
   {
      return null;
   }

   return ($min === $max ? $min : "$min ou $max") . ($max > 1 ? ' ans' : ' an');
}

/**
 * Bornes [plus tôt, plus tard] d'une date BDFI aaaa-mm-jj (mois ou jour à 00 si inconnus) ; null si non exploitable
 *
 * @return ?array{0: \Illuminate\Support\Carbon, 1: \Illuminate\Support\Carbon}
 */
function authorDateBounds (?string $date): ?array
{
   $date = trim((string) $date);
   if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || ($m[1] === '0000'))
   {
      return null;
   }
   [, $y, $mo, $d] = array_map('intval', $m);

   try
   {
      if ($mo === 0)
      {
         return [\Illuminate\Support\Carbon::create($y, 1, 1), \Illuminate\Support\Carbon::create($y, 12, 31)];
      }
      $first = \Illuminate\Support\Carbon::create($y, $mo, 1);
      if ($d === 0)
      {
         return [$first, $first->copy()->endOfMonth()->startOfDay()];
      }
      if (!checkdate($mo, $d, $y))
      {
         return null;
      }
      $day = \Illuminate\Support\Carbon::create($y, $mo, $d);
      return [$day, $day->copy()];
   }
   catch (\Throwable)
   {
      return null;
   }
}


function awardAuthors2 ($name, $a1, $a2, $a3)
{
   $result="";

   $nom1 = $nom2 = $nom3 = "";
   $noms = explode(" et ", $name, 2);

   $noms2 = explode(", ", $noms[0], 2);
   $nom1 = $noms2[0];

   if (isset($noms2[1])) {
      $nom2 = $noms2[1];
      $nom3 = $noms[1];
   }
   else if (isset($noms[1])) {
      $nom2 = $noms[1];
   }

   if ($nom1 != "") {
      $result = formatAuthor ($nom1, $a1);
   }
   if ($nom3 != "") {
      $result = $result . ", " . formatAuthor ($nom2, $a2);
      $result = $result . " et " . formatAuthor ($nom3, $a3);
   }
   else if ($nom2 != "") {
      $result = $result . " et " . formatAuthor ($nom2, $a2);
   }
   return $result;
}

/**
 * Génère une chaîne de texte contenant les noms des auteurs formatés, en utilisant un format spécifique pour chaque auteur.
 *
 * @param string $name  Les noms des auteurs sous forme de chaîne (séparés par des virgules et/ou "et").
 * @param object|null $a1  L'objet auteur correspondant au premier nom (ou NULL si non disponible).
 * @param object|null $a2  L'objet auteur correspondant au deuxième nom (ou NULL si non disponible).
 * @param object|null $a3  L'objet auteur correspondant au troisième nom (ou NULL si non disponible).
 * @return string  Les noms des auteurs formatés et concaténés selon leur présence.
 */
function awardAuthors ($name, $a1, $a2, $a3)
{
    $result = "";

    // Initialisation des noms des auteurs
    $nom1 = $nom2 = $nom3 = "";

    // Divise la chaîne des noms pour extraire le premier bloc avant "et"
    $noms = explode(" et ", $name, 2);

    // Divise le premier bloc par des virgules pour séparer les noms multiples
    $noms2 = explode(", ", $noms[0], 2);
    $nom1 = $noms2[0]; // Premier nom trouvé

    // Si un deuxième nom est trouvé après la virgule, l'assigne à $nom2 et le reste de la chaîne à $nom3
    if (isset($noms2[1]))
    {
        $nom2 = $noms2[1];
        $nom3 = $noms[1] ?? ""; // Utilise le reste de la chaîne après "et" comme $nom3 s'il existe
    }
    // Sinon, s'il y a seulement un nom séparé par "et", on l'assigne à $nom2
    else if (isset($noms[1]))
    {
        $nom2 = $noms[1];
    }

    // Formatage du premier auteur, s'il existe
    if ($nom1 != "")
    {
        $result = formatAuthor ($nom1, $a1);
    }

    // Si trois auteurs sont présents, les formater et les concaténer
    if ($nom3 != "")
    {
        $result .= ", " . formatAuthor ($nom2, $a2);
        $result .= " et " . formatAuthor ($nom3, $a3);
    }
    // Sinon, s'il y a seulement deux auteurs, les formater et les concaténer
    else if ($nom2 != "")
    {
        $result .= " et " . formatAuthor ($nom2, $a2);
    }

    // Retourne la chaîne finale avec les auteurs formatés
    return $result;
}


/**
 * Formatage du nom de l'auteur avec un lien hypertexte si l'auteur est disponible, sinon affiche le nom en italique.
 *
 * @param string $name   Le nom de l'auteur à afficher.
 * @param object|null $author   L'objet auteur (ou NULL si non disponible), qui contient les informations comme le 'slug'.
 * @return string   Le nom de l'auteur formaté, soit comme lien hypertexte, soit comme texte en italique.
 */
function formatAuthor($name, $author)
{
    // Vérifie si l'objet $author n'est pas nul (indiquant que l'auteur existe)
    if ($author != NULL) {
        // Retourne le nom de l'auteur comme lien cliquable, stylé avec des classes CSS
        return "<a class='text-red-800 border-b border-dotted border-purple-700 hover:text-purple-700 focus:text-purple-900' href='/auteurs/$author->slug'>$name</a>";
    }
    else
    {
        // Si l'auteur n'est nul, retourne simplement le nom en texte stylé en italique
        return "<span class='text-red-950 italic'>$name</span>";
    }
}

function StrConvTrad($name)
{

   $morceaux = explode(" ", $name);
   if (count($morceaux) == 1)
   {
      return ucfirst(strtolower($name));
   }

   // TODO : simpliste pour l'instant
   $morceaux = explode(" ", $name, 2);

   return $morceaux[1] . " " . ucfirst(strtolower($morceaux[0]));

}

/**
 * Remplacement des signes copyright
 */
function normalizeCopyright($info) {
    $info = str_replace('(c) ', '© ', $info);
    $info = str_replace('(c)', '© ', $info);
    return $info;
}

function normalizeTraducteurs($info) {
    $info = preg_replace('/ \+ /', ', ', $info);
    $info = preg_replace('/ & /', ', ', $info);
    $info = preg_replace('/ et /', ', ', $info);
//   $info = str_replace(' + ', ', ', $info);
//   $info = str_replace(' & ', ', ', $info);
//   $info = str_replace(' et ', ', ', $info);

    $trads = explode(', ', $info);
    $new_trads = array();
    foreach ($trads as $trad) {
        $new_trad = reverseName($trad);
        array_push($new_trads, $new_trad);
    }
    $result = implode(', ', $new_trads);

    // non utile car déjà en amont
    // return oem2utf($result);
    return $result;
}

// Note: The function reverse_name and oem2utf ne
function oem2utf($chaine) {
    $win = iconv('CP437', 'UTF-8', $chaine);
    return $win;
}

function reverseName($info)
{
    // Trim the string to remove spaces from the beginning and end
   $info = trim($info);
   $info = preg_replace('/ +$/', '', $info);
   $info = preg_replace('/^ +/', '', $info);

   $mots = explode(' ', $info);
   $count = count($mots);
   if ($count == 1)
   {
      $result = ucfirst(strtolower($info));
   }
   else
   {
      //TODO
      // On répète 4 fois (le max de "nom" actuel dans ma base) / ou pour chaque morceau de nom pour simplifier :
      // Si le premier morceau de nom fait partie du nom, le décaler en fin
      for ($i=0 ; $i<$count ; $i++) {
         if (isName($morceau = array_shift($mots)) == 0)
         {
            array_unshift($mots, ucfirst(strtolower($morceau)));
         }
         else
         {
            array_push($mots, ucfirst(strtolower($morceau)));
         }
      }
      $result = implode(' ', $mots);
   }

   // ... Et mettre en majuscule toute lettre qui suit un "-".
   return capitalizeAfterDash($result);
}

function capitalizeAfterDash($string) {
    // Utilisation de la fonction preg_replace_callback pour trouver les tirets et la lettre suivante
    return preg_replace_callback('/-(.)/', function($matches) {
        // strtoupper convertit la lettre en majuscule
        return '-' . strtoupper($matches[1]);
    }, $string);
}

function isName($info)
{
    // Si le nom fait deux lettres, toutes deux majuscules
    // ... ou si le nom fait plus de deux, avec la première et la troisième majuscule
    if ((strlen($info) == 2) &&
        ($info[0] >= 'A') && ($info[0] <= 'Z') &&
        ($info[1] >= 'A') && ($info[1] <= 'Z')) {
        return 1;
    } elseif ((strlen($info) > 2) &&
        ($info[0] >= 'A') && ($info[0] <= 'Z') &&
        ($info[2] >= 'A') && ($info[2] <= 'Z')) {
        return 1;
    }
    return 0;
}

/*
   Fonction de formatage traducteurs pour V1 (fichiers COL)
   --- A supprimer à terme
*/
function StrTraducteursToCol($name)
{

   // Faire : spliter d'abord les "morceaux" (voir plus haut)


   $morceaux = explode(" ", $name);
   if (count($morceaux) == 1)
   {
      return strtoupper($name);
   }

   // TODO : simpliste pour l'instant
   $morceaux = explode(" ", $name, 2);

   return strtoupper(Str::ascii($morceaux[1])) . " " . ucfirst(strtolower($morceaux[0]));

}
