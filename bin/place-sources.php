<?php

/**
 * Photos libres (Wikimedia Commons) pour les lieux de tournage qui n'en ont pas de propre.
 * Usage : php bin/place-sources.php
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/bootstrap.php';
restore_error_handler();

use App\Core\Database;

$queries = [
    "Plage d'Assinie"       => 'Assinie plage',
    'Marché de Treichville' => 'marché Treichville',
    'Studios Riviera'       => 'Riviera Abidjan',
    'Villa Akwaba'          => 'Cocody Abidjan villa',
];
$dir = BASE_PATH . '/public/uploads/lieux';
@mkdir($dir, 0775, true);

function fetch(string $url): ?string
{
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => 'CinegestPosterBuilder/1.0 (demo)']);
    $b = curl_exec($c);
    $ok = curl_getinfo($c, CURLINFO_HTTP_CODE) === 200;
    curl_close($c);
    return $ok && is_string($b) ? $b : null;
}

foreach ($queries as $nom => $q) {
    $lieu = Database::first('SELECT id FROM lieux_tournage WHERE nom_lieu = ?', [$nom]);
    if (!$lieu) {
        continue;
    }
    $json = json_decode((string) fetch('https://commons.wikimedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrnamespace' => 6, 'gsrsearch' => $q . ' filetype:bitmap',
        'gsrlimit' => 10, 'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1200,
    ])), true);
    $pages = $json['query']['pages'] ?? [];
    uasort($pages, static fn ($a, $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));
    foreach ($pages as $p) {
        $ii = $p['imageinfo'][0] ?? null;
        if (!$ii || ($ii['mime'] ?? '') !== 'image/jpeg' || ($ii['width'] ?? 0) < 900 || ($ii['height'] ?? 0) > ($ii['width'] ?? 0)) {
            continue;
        }
        $img = fetch($ii['thumburl']);
        if (!$img) {
            continue;
        }
        $path = 'uploads/lieux/lieu-' . $lieu['id'] . '.jpg';
        file_put_contents(BASE_PATH . '/public/' . $path, $img);
        $meta = $ii['extmetadata'] ?? [];
        $artist = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) ($meta['Artist']['value'] ?? 'Auteur inconnu'))))), 0, 80);
        $credit = 'Photo : ' . $artist . ' (' . ($meta['LicenseShortName']['value'] ?? 'licence libre') . '), Wikimedia Commons';
        Database::execute('UPDATE lieux_tournage SET image = ?, image_credit = ? WHERE id = ?', [$path, $credit, (int) $lieu['id']]);
        echo "  $nom ← " . basename(urldecode(strtok((string) $ii['url'], '?'))) . "\n";
        break;
    }
    usleep(400000);
}
