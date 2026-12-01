<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/**
 * Limitation des tentatives de connexion (anti brute-force) par e-mail et par IP.
 * Les échecs sont enregistrés dans le journal d'activité (action « login_failed ») :
 * pas besoin d'une table dédiée. Seuls les échecs postérieurs à la dernière
 * connexion réussie du compte sont comptés.
 */
final class LoginAttempt
{
    private const PREFIX = 'Échec de connexion pour ';

    public static function tooMany(string $email, string $ip): bool
    {
        $max = (int) Config::get('security.login_max_attempts', 5);
        $since = date('Y-m-d H:i:s', time() - 60 * (int) Config::get('security.login_decay_minutes', 15));

        $lastSuccess = (string) (Database::scalar(
            "SELECT MAX(l.created_at) FROM activity_logs l JOIN users u ON u.id = l.user_id
             WHERE l.action = 'login' AND u.email = ?",
            [$email]
        ) ?? '');
        $from = $lastSuccess !== '' && $lastSuccess > $since ? $lastSuccess : $since;

        $byEmail = (int) Database::scalar(
            "SELECT COUNT(*) FROM activity_logs WHERE action = 'login_failed' AND description = ? AND created_at >= ?",
            [self::PREFIX . $email, $from]
        );
        $byIp = (int) Database::scalar(
            "SELECT COUNT(*) FROM activity_logs WHERE action = 'login_failed' AND ip = ? AND created_at >= ?",
            [$ip, $since]
        );

        return $byEmail >= $max || $byIp >= $max * 4;
    }

    /** Enregistre un échec dans le journal d'activité. */
    public static function hit(string $email, string $ip): void
    {
        ActivityLog::record('login_failed', self::PREFIX . $email);
    }

    /** Rien à effacer : la connexion réussie (journalisée) remet le compteur à zéro. */
    public static function clear(string $email): void
    {
    }
}
