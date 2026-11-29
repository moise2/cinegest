<?php

/**
 * Récupère sur Wikimedia Commons une photo libre par production (fond des affiches générées),
 * avec son auteur et sa licence. Usage : php bin/poster-sources.php [slug…]
 * Les photos sont enregistrées dans storage/posters/sources ; les crédits dans credits.json.
 */

declare(strict_types=1);

$dir = dirname(__DIR__) . '/storage/posters/sources';
@mkdir($dir, 0775, true);
$creditsFile = $dir . '/credits.json';
$credits = is_file($creditsFile) ? (json_decode((string) file_get_contents($creditsFile), true) ?: []) : [];

// Recherche Commons par production (thème visuel de l'histoire)
$queries = [
    'les-lumieres-d-abidjan'     => 'Abidjan Plateau night',
    'nuit-blanche-a-treichville' => 'Treichville Abidjan',
    'le-dernier-griot'           => 'kora instrument',
    'horizon-lagune'             => 'lagune Ebrié',
    'koro'                       => 'village Côte d\'Ivoire',
    'saison-des-pluies'          => 'Mont Tonkpi',
    'maree-haute'                => 'Assinie',
    'le-silence-des-collines'    => 'Dent de Man',
    'les-enfants-du-plateau'     => 'Plateau Abidjan',
    'cacao-l-or-brun'            => 'cacao cabosses',
    'etoile-de-bassam'           => 'Grand-Bassam maison coloniale',
    'l-ombre-du-baobab'          => 'baobab tree',
    'code-akwaba'                => 'Abidjan skyline',
    'les-masques-de-man'         => 'Dan mask',
    'les-jardins-de-cocody'      => 'jardin botanique Bingerville',
    'brigade-lagune'             => 'Abidjan lagoon',
    'akwaba-hotel'               => 'Grand-Bassam plage',
];
$only = array_slice($argv, 1);
// Rang du résultat à retenir (pour changer de photo si la première ne convient pas) : slug=rang
$ranks = [];
foreach ($only as $i => $arg) {
    if (str_contains($arg, '=')) {
        [$s, $r] = explode('=', $arg, 2);
        $ranks[$s] = (int) $r;
        $only[$i] = $s;
    }
}

function http(string $url): ?string
{
    $c = curl_init($url);
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 40,
        CURLOPT_USERAGENT => 'CinegestPosterBuilder/1.0 (demo poster generator)',
    ]);
    $body = curl_exec($c);
    $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    return $code === 200 && is_string($body) ? $body : null;
}

foreach ($queries as $slug => $q) {
    if ($only && !in_array($slug, $only, true)) {
        continue;
    }
    $api = 'https://commons.wikimedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrnamespace' => 6,
        'gsrsearch' => $q . ' filetype:bitmap', 'gsrlimit' => 12, 'prop' => 'imageinfo',
        'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1000,
    ]);
    $json = json_decode((string) http($api), true);
    $pages = $json['query']['pages'] ?? [];
    uasort($pages, static fn ($a, $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));
    $candidates = [];
    foreach ($pages as $p) {
        $ii = $p['imageinfo'][0] ?? null;
        if (!$ii || ($ii['mime'] ?? '') !== 'image/jpeg' || ($ii['width'] ?? 0) < 800 || empty($ii['thumburl'])) {
            continue;
        }
        $candidates[] = $ii;
    }
    $pick = $candidates[$ranks[$slug] ?? 0] ?? null;
    if (!$pick) {
        echo "  aucune photo pour $slug\n";
        continue;
    }
    $img = http($pick['thumburl']);
    if ($img === null) {
        echo "  téléchargement impossible pour $slug\n";
        continue;
    }
    file_put_contents("$dir/$slug.jpg", $img);
    $meta = $pick['extmetadata'] ?? [];
    $artist = trim(strip_tags(html_entity_decode((string) ($meta['Artist']['value'] ?? 'Auteur inconnu'))));
    $credits[$slug] = [
        'artist'  => mb_substr(preg_replace('/\s+/', ' ', $artist) ?: 'Auteur inconnu', 0, 80),
        'license' => (string) ($meta['LicenseShortName']['value'] ?? 'Licence libre'),
        'page'    => (string) ($pick['descriptionurl'] ?? ''),
    ];
    echo "  $slug ← " . basename(urldecode((string) $pick['url'])) . " ({$credits[$slug]['license']})\n";
    usleep(400000);
}
file_put_contents($creditsFile, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
