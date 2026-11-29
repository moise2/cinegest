<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Auth;
use App\Core\Database;

/**
 * Actualités (cloche du site public) déjà consultées.
 *
 * Une actualité consultée (ouverte, ou dont la fiche a été visitée) ne réapparaît plus :
 * - pour un utilisateur connecté, elle est enregistrée sur son compte (valable sur tous ses appareils) ;
 * - dans tous les cas, elle est aussi mémorisée dans un cookie du navigateur, pour les visiteurs non connectés.
 */
final class NewsSeen
{
    private const COOKIE = 'cg_news_seen';
    private const MAX = 80;

    /** @var string[]|null */
    private static ?array $cache = null;

    /** Clés déjà consultées (cookie + compte). @return string[] */
    public static function keys(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $keys = self::fromCookie();
        if ($id = Auth::id()) {
            try {
                $keys = array_merge($keys, Database::column('SELECT item_key FROM news_seen WHERE user_id = ?', [$id]));
            } catch (\Throwable) {
                // table absente : on se contente du cookie
            }
        }
        return self::$cache = array_values(array_unique($keys));
    }

    /** Marque des actualités comme consultées. @param string[] $keys */
    public static function mark(array $keys): void
    {
        $keys = array_values(array_unique(array_filter($keys, static fn ($k) => is_string($k) && preg_match('/^[a-z]+-\d+$/', $k))));
        if (!$keys) {
            return;
        }
        $all = array_values(array_unique(array_merge(self::fromCookie(), $keys)));
        $all = array_slice($all, -self::MAX);
        if (!headers_sent()) {
            $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            setcookie(self::COOKIE, implode('.', $all), [
                'expires' => time() + 365 * 86400, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax',
            ]);
            $_COOKIE[self::COOKIE] = implode('.', $all);
        }
        if ($id = Auth::id()) {
            foreach ($keys as $k) {
                try {
                    Database::execute('INSERT IGNORE INTO news_seen (user_id, item_key) VALUES (?, ?)', [$id, $k]);
                } catch (\Throwable) {
                    break;
                }
            }
        }
        self::$cache = null;
    }

    /** Clés des actualités qui concernent une production (pour les marquer à la visite de sa fiche). */
    public static function forFilm(int $filmId): array
    {
        return ['new-' . $filmId, 'release-' . $filmId, 'shoot-' . $filmId];
    }

    /** Au moment de la connexion : ce qui a été vu dans le navigateur est rattaché au compte. */
    public static function syncToAccount(): void
    {
        $keys = self::fromCookie();
        if ($keys && Auth::id()) {
            self::mark($keys);
        }
    }

    /** @return string[] */
    private static function fromCookie(): array
    {
        $raw = (string) ($_COOKIE[self::COOKIE] ?? '');
        return array_values(array_filter(explode('.', $raw), static fn ($k) => (bool) preg_match('/^[a-z]+-\d+$/', $k)));
    }
}
