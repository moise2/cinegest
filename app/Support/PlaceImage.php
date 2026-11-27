<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Visuel automatique d'un lieu de tournage, trouvé sur Wikipédia / Wikimedia Commons
 * à partir du nom du lieu puis de la ville. Rien n'est stocké en base : le résultat
 * est mis en cache dans storage/cache/places (30 jours, 1 jour si rien n'est trouvé).
 */
final class PlaceImage
{
    private const API = 'https://fr.wikipedia.org/w/api.php';
    private const TTL_FOUND = 2592000;   // 30 jours
    private const TTL_MISSING = 86400;   // 1 jour
    private static bool $networkError = false;
    private const USER_AGENT = 'CineGest/1.0 (application de gestion cinematographique)';

    /** Visuel déjà en cache uniquement (aucun appel réseau) : pour un affichage immédiat. */
    public static function cached(array $lieu): ?string
    {
        $file = BASE_PATH . '/storage/cache/places/' . md5(($lieu['nom_lieu'] ?? '') . '|' . ($lieu['ville'] ?? '') . '|' . ($lieu['pays'] ?? '')) . '.json';
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) && !empty($data['url']) ? (string) $data['url'] : null;
    }

    /** @return array{url:string,title:string,page:string}|null */
    public static function find(array $lieu): ?array
    {
        $key = md5(($lieu['nom_lieu'] ?? '') . '|' . ($lieu['ville'] ?? '') . '|' . ($lieu['pays'] ?? ''));
        $file = BASE_PATH . '/storage/cache/places/' . $key . '.json';

        if (is_file($file)) {
            $cached = json_decode((string) file_get_contents($file), true);
            $ttl = !empty($cached['url']) ? self::TTL_FOUND : self::TTL_MISSING;
            if (is_array($cached) && filemtime($file) > time() - $ttl) {
                return !empty($cached['url']) ? $cached : null;
            }
        }

        self::$networkError = false;
        $result = self::lookup((string) ($lieu['nom_lieu'] ?? ''), (string) ($lieu['ville'] ?? ''), (string) ($lieu['pays'] ?? ''));

        if (!is_dir(dirname($file))) {
            @mkdir(dirname($file), 0775, true);
        }
        if (self::$networkError && $result === null) {
            return null; // échec réseau passager : on ne mémorise pas l'absence d'image
        }
        @file_put_contents($file, json_encode($result ?? ['url' => null], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);

        return $result;
    }

    private static function lookup(string $name, string $city, string $country): ?array
    {
        $stem = static fn (string $w): string => substr($w, 0, 6); // tolère pluriels et variantes (cascades / cascade)
        $nameWords = array_map($stem, self::words($name, true));
        // 1. Le lieu lui-même : le titre doit contenir le type de lieu (premier mot : pont, parc, basilique…)
        //    et la majorité des mots du nom — on évite ainsi « Henri Konan Bédié » pour « Pont Henri-Konan-Bédié »
        $need = max(1, (int) ceil(count($nameWords) * .6));
        $hit = $nameWords === [] ? null : self::search(
            trim($name . ' ' . $city),
            static function (string $title) use ($nameWords, $need, $stem): bool {
                $titleWords = array_map($stem, self::words($title, true));
                return in_array($nameWords[0], $titleWords, true) && count(array_intersect($titleWords, $nameWords)) >= $need;
            }
        );
        if ($hit !== null || $city === '') {
            return $hit;
        }
        // 2. À défaut, la ville : le titre doit commencer par le nom de la ville (« Man (Côte d'Ivoire) », pas « Spider-Man »)
        $cityKey = implode(' ', self::words($city, true));
        return self::search(
            trim($city . ' ' . $country),
            static fn (string $title): bool => $cityKey !== '' && str_starts_with(implode(' ', self::words($title, true)), $cityKey)
        );
    }

    private static function search(string $query, callable $accept): ?array
    {
        $pause = BASE_PATH . '/storage/cache/places/_pause';
        if (is_file($pause) && filemtime($pause) > time() - 600) {
            self::$networkError = true; // Wikipédia a demandé de ralentir : on patiente 10 minutes
            return null;
        }
        if ($query === '' || !function_exists('curl_init')) {
            return null;
        }
        $url = self::API . '?' . http_build_query([
            'action' => 'query', 'generator' => 'search', 'gsrsearch' => $query, 'gsrlimit' => 5,
            'prop' => 'pageimages', 'piprop' => 'thumbnail', 'pithumbsize' => 960, 'format' => 'json', 'formatversion' => 2,
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_USERAGENT => self::USER_AGENT,
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false || $code !== 200) {
            self::$networkError = true;
            if ($code === 429) {
                @mkdir(dirname($pause), 0775, true);
                @touch($pause);
            }
        }
        curl_close($ch);

        $pages = json_decode(is_string($body) ? $body : '', true)['query']['pages'] ?? [];
        usort($pages, static fn ($a, $b) => ($a['index'] ?? 99) <=> ($b['index'] ?? 99));

        foreach ($pages as $page) {
            $src = $page['thumbnail']['source'] ?? '';
            $path = (string) parse_url($src, PHP_URL_PATH);
            if ($src === '' || !str_starts_with($src, 'https://') || preg_match('/\.svg(\.png)?$/i', $path) || preg_match('/(carte|map|flag|drapeau|logo|blason|locator)/i', $path)) {
                continue; // on écarte cartes, logos, drapeaux et blasons
            }
            if (!$accept((string) $page['title'])) {
                continue;
            }
            return [
                'url'   => $src,
                'title' => (string) $page['title'],
                'page'  => 'https://fr.wikipedia.org/wiki/' . rawurlencode(str_replace(' ', '_', (string) $page['title'])),
            ];
        }
        return null;
    }

    /** Mots significatifs, sans accents ni mots outils (ordre conservé). */
    private static function words(string $text, bool $keepShort = false): array
    {
        $text = strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text));
        $words = preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stop = ['de', 'du', 'des', 'la', 'le', 'les', 'l', 'd', 'et', 'en', 'au', 'aux', 'a', 'sur'];
        return array_values(array_filter($words, static fn ($w) => !in_array($w, $stop, true) && ($keepShort || strlen($w) > 2)));
    }
}
