<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    /** Données flash reçues de la requête précédente. */
    private static array $flash = [];

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name((string) Config::get('security.session_name', 'cinegest_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        self::enforceLifetime();
        self::$flash = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
    }

    /**
     * Durée de vie de la session :
     * - expiration après inactivité (SESSION_IDLE_TIMEOUT) ;
     * - durée maximale d'une connexion, même active (SESSION_MAX_LIFETIME) ;
     * - les requêtes automatiques (en-tête « X-Background: 1 », ex. relève des notifications)
     *   ne comptent pas comme une activité ;
     * - session liée au navigateur et identifiant renouvelé régulièrement.
     */
    private static function enforceLifetime(): void
    {
        $now = time();
        $idle = (int) Config::get('security.session_idle_timeout', 1800);
        $max = (int) Config::get('security.session_max_lifetime', 28800);
        $background = ($_SERVER['HTTP_X_BACKGROUND'] ?? '') === '1';
        $agent = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));

        $reason = null;
        if (isset($_SESSION['_agent']) && !hash_equals((string) $_SESSION['_agent'], $agent)) {
            $reason = 'Votre session a été fermée par sécurité. Merci de vous reconnecter.';
        } elseif (isset($_SESSION['_last_activity']) && $now - (int) $_SESSION['_last_activity'] > $idle) {
            $reason = 'Vous avez été déconnecté après ' . self::duration($idle) . ' sans activité.';
        } elseif (isset($_SESSION['auth_at']) && $now - (int) $_SESSION['auth_at'] > $max) {
            $reason = 'Par sécurité, une connexion ne dure pas plus de ' . self::duration($max) . '. Merci de vous reconnecter.';
        }

        if ($reason !== null) {
            $userId = isset($_SESSION['auth_id']) ? (int) $_SESSION['auth_id'] : null;
            session_unset();
            session_regenerate_id(true);
            if ($userId !== null) {
                $_SESSION['_flash'] = ['warning' => $reason];
                try {
                    \App\Models\ActivityLog::record('logout', 'Déconnexion automatique : ' . lcfirst(strtok($reason, '.')), null, null, $userId);
                } catch (\Throwable) {
                    // la journalisation ne doit jamais empêcher la requête
                }
            }
        }

        $_SESSION['_agent'] = $agent;
        if (!$background) {
            $_SESSION['_last_activity'] = $now;
            // Renouvellement de l'identifiant toutes les 15 minutes (navigation classique uniquement)
            $isGet = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
            if ($isGet && $now - (int) ($_SESSION['_rotated_at'] ?? $now) > 900) {
                session_regenerate_id(true);
                $_SESSION['_rotated_at'] = $now;
            }
            $_SESSION['_rotated_at'] ??= $now;
        }
    }

    /** Secondes restantes avant expiration [inactivité, durée maximale] (null si non connecté). */
    public static function remaining(): ?array
    {
        if (!isset($_SESSION['auth_id'])) {
            return null;
        }
        $now = time();
        $idle = (int) Config::get('security.session_idle_timeout', 1800);
        $max = (int) Config::get('security.session_max_lifetime', 28800);
        return [
            max(0, $idle - ($now - (int) ($_SESSION['_last_activity'] ?? $now))),
            max(0, $max - ($now - (int) ($_SESSION['auth_at'] ?? $now))),
        ];
    }

    private static function duration(int $seconds): string
    {
        if ($seconds % 3600 === 0) {
            $h = intdiv($seconds, 3600);
            return $h . ' heure' . ($h > 1 ? 's' : '');
        }
        $m = (int) round($seconds / 60);
        return $m . ' minute' . ($m > 1 ? 's' : '');
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function forget(string ...$keys): void
    {
        foreach ($keys as $key) {
            unset($_SESSION[$key]);
        }
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);
        return $value;
    }

    /** Valeur disponible uniquement à la prochaine requête. */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        return self::$flash[$key] ?? $default;
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function invalidate(): void
    {
        $_SESSION = [];
        self::regenerate();
    }
}
