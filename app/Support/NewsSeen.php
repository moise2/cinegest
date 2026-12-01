<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Auth;
use App\Core\Database;

/**
 * Actualités (cloche du site public) déjà consultées.
 *
 * Une actualité consultée (ouverte, ou dont la fiche a été visitée) ne réapparaît plus :
 * - pour un utilisateur connecté, elle est enregistrée sur son compte, colonne users.news_seen (valable sur tous ses appareils) ;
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
                $stored = (string) Database::scalar('SELECT news_seen FROM users WHERE id = ?', [$id]);
                $keys = array_merge($keys, array_filter(explode('.', $stored)));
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
            try {
                $stored = array_filter(explode('.', (string) Database::scalar('SELECT news_seen FROM users WHERE id = ?', [$id])));
                $merged = array_slice(array_values(array_unique(array_merge($stored, $keys))), -self::MAX);
                Database::execute('UPDATE users SET news_seen = ? WHERE id = ?', [implode('.', $merged), $id]);
            } catch (\Throwable) {
                // colonne absente : on se contente du cookie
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
