<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/**
 * Limitation des tentatives de connexion (anti brute-force) par e-mail et par IP.
 */
final class LoginAttempt
{
    public static function tooMany(string $email, string $ip): bool
    {
        $max = (int) Config::get('security.login_max_attempts', 5);
        $since = date('Y-m-d H:i:s', time() - 60 * (int) Config::get('security.login_decay_minutes', 15));

        $byEmail = (int) Database::scalar('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at >= ?', [$email, $since]);
        $byIp = (int) Database::scalar('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at >= ?', [$ip, $since]);

        return $byEmail >= $max || $byIp >= $max * 4;
    }

    public static function hit(string $email, string $ip): void
    {
        Database::insert('login_attempts', ['email' => $email, 'ip' => $ip, 'created_at' => date('Y-m-d H:i:s')]);
    }

    public static function clear(string $email): void
    {
        Database::execute('DELETE FROM login_attempts WHERE email = ?', [$email]);
        // Purge opportuniste des anciennes entrées
        Database::execute('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}
