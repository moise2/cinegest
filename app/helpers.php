<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Env;
use App\Core\Request;
use App\Core\Security;
use App\Core\Session;
use App\Core\View;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return Request::basePath() . '/' . ltrim($path, '/');
}

/** URL d'un fichier statique avec empreinte pour l'invalidation de cache. */
function asset(string $path): string
{
    static $versions = [];
    $path = ltrim($path, '/');
    if (!isset($versions[$path])) {
        $file = BASE_PATH . '/public/assets/' . $path;
        $versions[$path] = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '1';
    }
    return url('assets/' . $path) . '?v=' . $versions[$path];
}

function e(mixed $value): string
{
    if (is_array($value) || is_object($value) && !method_exists($value, '__toString')) {
        return ''; // valeur inattendue (ex. envoi malformé) : rien à afficher
    }
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function view(string $view, array $data = []): string
{
    return View::make($view, $data);
}

function request(): ?Request
{
    return App::instance()->request();
}

function current_path(): string
{
    return request()?->path ?? '/';
}

/** Vrai si le chemin courant correspond (ou commence par) le chemin donné. */
function is_active(string $path, bool $exact = false): bool
{
    $current = current_path();
    $path = '/' . trim($path, '/');
    return $exact || $path === '/' || $path === '/admin'
        ? $current === $path
        : ($current === $path || str_starts_with($current, $path . '/'));
}

function previous_url(string $fallback = '/'): string
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST)) {
        return $referer;
    }
    return url($fallback);
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

function nonce(): string
{
    return Security::nonce();
}

function old(string $key, mixed $default = ''): mixed
{
    $old = Session::getFlash('_old', []);
    $value = is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
    // Une valeur simple est attendue sauf si la valeur par défaut est une liste
    return is_array($value) && !is_array($default) ? $default : $value;
}

function errors(): array
{
    return (array) Session::getFlash('_errors', []);
}

function error(string $key): ?string
{
    return errors()[$key] ?? null;
}

function flash(string $key): mixed
{
    return Session::getFlash($key);
}

function auth(): ?array
{
    return Auth::user();
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

/**
 * Icône Phosphor (duotone, licence MIT) insérée en ligne : hérite de la couleur du texte.
 */
function ph_icon(string $name): string
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $file = BASE_PATH . '/resources/icons/phosphor/' . basename($name) . '.svg';
        $svg = is_file($file) ? (string) file_get_contents($file) : '';
        $cache[$name] = str_replace('<svg ', '<svg class="ph" aria-hidden="true" ', $svg);
    }
    return $cache[$name];
}

/**
 * Éléments d'un fil d'Ariane : ['Films' => '/films', 'Titre du film' => null] (null = page courante).
 */
function crumbs(array $items): string
{
    $html = '';
    $last = array_key_last($items);
    foreach ($items as $label => $href) {
        $html .= ($href !== null && $label !== $last)
            ? '<li><a href="' . e(url($href)) . '">' . e((string) $label) . '</a></li>'
            : '<li aria-current="page"><span>' . e((string) $label) . '</span></li>';
    }
    return $html;
}

/** Icône associée à un genre de film. */
function genre_icon(string $genre): string
{
    return [
        'Action' => 'activity', 'Animation' => 'play', 'Aventure' => 'map-pin', 'Biopic' => 'user', 'Comédie' => 'heart',
        'Documentaire' => 'video', 'Drame' => 'film', 'Fantastique' => 'star', 'Historique' => 'award', 'Horreur' => 'alert-triangle',
        'Musical' => 'volume', 'Policier' => 'shield', 'Romance' => 'heart', 'Science-fiction' => 'globe', 'Thriller' => 'eye',
    ][$genre] ?? 'film';
}

/** Options du menu « Catégories » (genres publiés avec leur nombre de films). */
function genre_options(): array
{
    static $options = null;
    return $options ??= array_map(
        static fn ($g) => ['value' => $g['genre'], 'label' => $g['genre'], 'count' => (int) $g['total'], 'icon' => genre_icon($g['genre'])],
        \App\Models\Film::genres()
    );
}

/** Logo du site (clap de cinéma), inséré en ligne pour rester net à toutes les tailles. */
function logo_mark(): string
{
    static $svg = null;
    $svg ??= (string) @file_get_contents(BASE_PATH . '/resources/brand/mark.svg');
    return $svg;
}

function icon(string $name, string $class = ''): string
{
    static $sprite = null;
    $sprite ??= asset('img/icons.svg');
    return '<svg class="icon' . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true"><use href="'
        . e($sprite) . '#i-' . e($name) . '"></use></svg>';
}

function money(mixed $amount, bool $short = false): string
{
    if ($amount === null || $amount === '') {
        return '—';
    }
    $amount = (float) $amount;
    $currency = (string) config('app.currency', 'FCFA');
    if ($short) {
        foreach ([1e9 => ' Md', 1e6 => ' M', 1e3 => ' k'] as $divider => $suffix) {
            if (abs($amount) >= $divider) {
                return rtrim(rtrim(number_format($amount / $divider, 1, ',', ' '), '0'), ',') . $suffix . ' ' . $currency;
            }
        }
    }
    return number_format($amount, 0, ',', ' ') . ' ' . $currency;
}

function number(mixed $value): string
{
    return number_format((float) $value, 0, ',', ' ');
}

const MOIS_FR = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const MOIS_COURTS_FR = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

/** Date en français : « 12 mars 2026 » (ou format court « 12 mars »). */
function date_fr(?string $date, bool $withYear = true, bool $short = false): string
{
    if ($date === null || $date === '' || str_starts_with($date, '0000')) {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '—';
    }
    $months = $short ? MOIS_COURTS_FR : MOIS_FR;
    return (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ($withYear ? ' ' . date('Y', $ts) : '');
}

function datetime_fr(?string $date): string
{
    if (!$date) {
        return '—';
    }
    return date_fr($date, true, true) . ' à ' . date('H:i', (int) strtotime($date));
}

/** « il y a 5 min », « il y a 2 j »… */
function time_ago(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $diff = time() - (int) strtotime($date);
    return match (true) {
        $diff < 60     => "à l'instant",
        $diff < 3600   => 'il y a ' . intdiv($diff, 60) . ' min',
        $diff < 86400  => 'il y a ' . intdiv($diff, 3600) . ' h',
        $diff < 604800 => 'il y a ' . intdiv($diff, 86400) . ' j',
        default        => date_fr($date, true, true),
    };
}

function duration(?int $minutes): string
{
    if (!$minutes) {
        return '—';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h > 0 ? $h . 'h' . ($m > 0 ? str_pad((string) $m, 2, '0', STR_PAD_LEFT) : '') : $m . ' min';
}

function age(?string $birthdate): ?int
{
    if (!$birthdate) {
        return null;
    }
    try {
        return (new DateTime($birthdate))->diff(new DateTime())->y;
    } catch (Throwable) {
        return null;
    }
}

function initials(?string $name): string
{
    $parts = preg_split('/[\s-]+/u', trim((string) $name)) ?: [];
    $letters = '';
    foreach (array_slice(array_filter($parts), 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters !== '' ? $letters : '?';
}

/** Teinte (0-359) déterministe à partir d'une chaîne : couleurs d'avatars et d'affiches. */
function hue(mixed $seed): int
{
    return (int) (crc32((string) $seed) % 360);
}

/** Teinte limitée à la gamme bleue (cyan → indigo) : couleurs cohérentes du site public. */
function tone(mixed $seed): int
{
    $c = crc32((string) $seed);
    // Deux affiches sur trois dans les bleus, une sur trois dans les rouges
    return $c % 3 === 0 ? 344 + (int) ($c % 18) : 196 + (int) ($c % 46);
}

function str_limit(?string $text, int $limit = 120): string
{
    $text = trim(strip_tags((string) $text));
    return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit)) . '…' : $text;
}

function str_slug(string $text): string
{
    $map = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e',
        'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ó' => 'o', 'ò' => 'o',
        'ô' => 'o', 'ö' => 'o', 'õ' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y',
        'œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss',
    ];
    $text = strtr(mb_strtolower($text), $map);
    $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'element';
}

/** Extrait l'URL d'intégration (YouTube / Vimeo) d'une bande-annonce. */
function video_embed(?string $url): ?string
{
    if (!$url) {
        return null;
    }
    if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    }
    if (preg_match('~vimeo\.com/(\d+)~', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    return null;
}

/** Image d'un enregistrement ou null. */
function media(?string $path): ?string
{
    return $path ? url($path) : null;
}

/** Balises de gestion de la session (avertissement d'expiration, maintien si l'utilisateur est actif). */
function session_tags(): string
{
    $left = \App\Core\Session::remaining();
    if ($left === null) {
        return '';
    }
    return '<meta name="cg-session" data-idle="' . $left[0] . '" data-max="' . $left[1] . '"'
        . ' data-timeout="' . (int) \App\Core\Config::get('security.session_idle_timeout', 1800) . '"'
        . ' data-ping="' . e(url('/session/ping')) . '" data-login="' . e(url('/connexion')) . '" data-logout="' . e(url('/deconnexion')) . '">'
        . '<link rel="stylesheet" href="' . e(asset('css/session.css')) . '">'
        . '<script src="' . e(asset('js/session.js')) . '" defer></script>';
}

/** Étoile vectorielle (pleine ou contour). */
function star_svg(): string
{
    return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 16.8l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>';
}

/** Rangée de 5 étoiles remplie selon une moyenne (ex. 4,3 → 86 %). */
function stars(?float $avg, string $class = ''): string
{
    $pct = $avg ? max(0, min(100, $avg / 5 * 100)) : 0;
    $row = str_repeat(star_svg(), 5);
    $label = $avg ? number_format($avg, 1, ',', ' ') . ' sur 5' : 'Pas encore noté';
    return '<span class="stars ' . e($class) . '" role="img" aria-label="' . e($label) . '"><span class="stars-bg">' . $row . '</span>'
        . '<span class="stars-fg" style="width:' . round($pct, 1) . '%">' . $row . '</span></span>';
}