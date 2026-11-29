<?php

/**
 * Génère les affiches de toutes les productions et les enregistre en base.
 *  1. php bin/poster-sources.php   (photos libres Wikimedia Commons, une fois)
 *  2. php bin/posters.php          (manifeste → composition par bin/posters.ps1 → mise à jour de la base)
 * Nécessite Windows PowerShell (System.Drawing).
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/bootstrap.php';
restore_error_handler();

use App\Core\Database;

$sources = BASE_PATH . '/storage/posters/sources';
$credits = is_file("$sources/credits.json") ? (json_decode((string) file_get_contents("$sources/credits.json"), true) ?: []) : [];

// Accroches d'affiche
$taglines = [
    'les-lumieres-d-abidjan'     => 'On ne rase pas une mémoire.',
    'nuit-blanche-a-treichville' => 'Une course. Un témoin. Une nuit pour survivre.',
    'le-dernier-griot'           => 'Tant qu\'il chante, son peuple existe.',
    'horizon-lagune'             => 'Tout les sépare. Sauf ce pont.',
    'koro'                       => 'Un mois au village. Aucun réseau. Toute la famille.',
    'saison-des-pluies'          => 'Certains secrets ne sèchent jamais.',
    'maree-haute'                => 'La plus grosse vague de sa vie.',
    'le-silence-des-collines'    => 'Ici, tout le monde sait. Personne ne parle.',
    'les-enfants-du-plateau'     => 'Dix jours pour faire danser le quartier des affaires.',
    'cacao-l-or-brun'            => 'Qui gagne quoi dans une tablette de chocolat ?',
    'etoile-de-bassam'           => 'Une carte. Une étoile. Un secret de cent ans.',
    'l-ombre-du-baobab'          => 'Chaque vœu a son prix.',
    'code-akwaba'                => 'La ville est intelligente. Elle ment.',
    'les-masques-de-man'         => 'Ils n\'auraient jamais dû allumer la caméra.',
    'les-jardins-de-cocody'      => 'Ce qui pousse le mieux ici, ce sont les racines.',
    'brigade-lagune'             => 'Sur la lagune, tout finit par remonter.',
    'akwaba-hotel'               => 'Bienvenue. Enfin… on fait de notre mieux.',
];
// Étalonnage par genre et cadrage horizontal de la photo (0 = gauche, 1 = droite)
$tints = [
    'Drame' => '#e0a46a', 'Thriller' => '#3fb4c7', 'Historique' => '#cfa66b', 'Romance' => '#e88ea4', 'Comédie' => '#f2c14e',
    'Action' => '#ff9348', 'Policier' => '#5aa3a4', 'Documentaire' => '#9cbf62', 'Aventure' => '#33c0ad', 'Fantastique' => '#9b7be0',
    'Science-fiction' => '#4c8dff', 'Horreur' => '#c2352b', 'Animation' => '#f08bd0', 'Biopic' => '#d8b27a', 'Musical' => '#ff6fa3',
];
$focus = ['le-dernier-griot' => 0.35, 'l-ombre-du-baobab' => 0.5, 'les-masques-de-man' => 0.5, 'cacao-l-or-brun' => 0.45];

$items = [];
foreach (Database::select('SELECT * FROM films ORDER BY id') as $f) {
    $slug = $f['slug'];
    if (!is_file("$sources/$slug.jpg") && !isset($taglines[$slug])) {
        continue;
    }
    $cast = Database::column(
        "SELECT CONCAT(a.prenoms, ' ', a.nom) FROM jouer j JOIN acteurs a ON a.id = j.acteur_id WHERE j.film_id = ?
         ORDER BY FIELD(j.type_role, 'principal', 'secondaire', 'voix', 'cameo', 'figuration'), a.nom LIMIT 3",
        [(int) $f['id']]
    );
    $crew = Database::select(
        'SELECT e.departement, e.nom_equipe FROM travailler_sur t JOIN equipes_techniques e ON e.id = t.equipe_id WHERE t.film_id = ? ORDER BY e.departement',
        [(int) $f['id']]
    );
    $allCast = Database::column("SELECT CONCAT(a.prenoms, ' ', a.nom) FROM jouer j JOIN acteurs a ON a.id = j.acteur_id WHERE j.film_id = ? ORDER BY a.nom", [(int) $f['id']]);
    $serie = $f['type_production'] === 'serie';
    $date = $f['date_sortie'] ? date_fr($f['date_sortie']) : null;
    $when = match (true) {
        $f['statut'] === 'sorti' && $serie => 'La série · disponible',
        $f['statut'] === 'sorti'           => 'Actuellement au cinéma',
        $serie                             => 'La série' . ($date ? ' · le ' . $date : ' · bientôt'),
        default                            => $date ? 'Au cinéma le ' . $date : 'Prochainement',
    };
    $billing = 'Cinégest présente ' . ($serie ? 'une série' : ($f['type_production'] === 'documentaire' ? 'un documentaire' : 'un film')) . ' · avec ' . implode(', ', $allCast);
    foreach ($crew as $c) {
        $billing .= ' · ' . $c['departement'] . ' ' . $c['nom_equipe'];
    }
    $items[] = [
        'slug'    => $slug,
        'titre'   => $f['titre'],
        'tagline' => $taglines[$slug] ?? '',
        'cast'    => $cast,
        'when'    => $when,
        'billing' => $billing,
        'tint'    => $tints[$f['genre']] ?? '#e0a46a',
        'focusX'  => $focus[$slug] ?? 0.5,
        'photo'   => is_file("$sources/$slug.jpg") ? realpath("$sources/$slug.jpg") : null,
    ];
}

$manifest = BASE_PATH . '/storage/posters/manifest.json';
file_put_contents($manifest, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
echo "Composition de " . count($items) . " affiches…\n";
passthru('powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg(BASE_PATH . '/bin/posters.ps1') . ' -Manifest ' . escapeshellarg($manifest));

// Photo de fond seule (sans texte), utilisée par l'aperçu vidéo
@mkdir(BASE_PATH . '/public/uploads/films/fonds', 0775, true);
foreach ($items as $it) {
    if ($it['photo']) {
        copy($it['photo'], BASE_PATH . '/public/uploads/films/fonds/' . $it['slug'] . '.jpg');
    }
}

$n = 0;
foreach ($items as $it) {
    $path = 'uploads/films/affiches/' . $it['slug'] . '.jpg';
    if (!is_file(BASE_PATH . '/public/' . $path)) {
        continue;
    }
    $c = $credits[$it['slug']] ?? null;
    $credit = $c ? 'Photo : ' . $c['artist'] . ' (' . $c['license'] . '), Wikimedia Commons' : null;
    $n += Database::execute('UPDATE films SET affiche = ?, affiche_credit = ?, accroche = ? WHERE slug = ?', [$path, $credit, $it['tagline'] ?: null, $it['slug']]);
}
echo "OK  $n affiche(s) enregistrée(s).\n";
