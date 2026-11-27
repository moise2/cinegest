<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = [
        'name', 'email', 'password', 'phone', 'avatar', 'is_active',
        'two_factor_enabled', 'two_factor_secret', 'two_factor_recovery_codes',
        'two_factor_last_slice', 'two_factor_confirmed_at',
    ];
    protected static array $searchable = ['t.name', 't.email', 't.phone'];
    protected static string $defaultOrder = 't.created_at DESC';

    protected static function selectSql(): string
    {
        return "SELECT t.*,
                    (SELECT GROUP_CONCAT(r.name ORDER BY r.id SEPARATOR ', ')
                       FROM user_role ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = t.id) AS roles_list,
                    (SELECT GROUP_CONCAT(r.color ORDER BY r.id SEPARATOR ',')
                       FROM user_role ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = t.id) AS roles_colors
                FROM users t";
    }

    public static function roleIds(int $id): array
    {
        return array_map('intval', Database::column('SELECT role_id FROM user_role WHERE user_id = ?', [$id]));
    }

    public static function syncRoles(int $userId, array $roleIds): void
    {
        Database::transaction(static function () use ($userId, $roleIds): void {
            Database::execute('DELETE FROM user_role WHERE user_id = ?', [$userId]);
            foreach (array_unique(array_map('intval', $roleIds)) as $roleId) {
                if ($roleId > 0) {
                    Database::execute('INSERT INTO user_role (user_id, role_id) VALUES (?, ?)', [$userId, $roleId]);
                }
            }
        });
    }

    /** Nombre de super-administrateurs actifs (protection contre le verrouillage). */
    public static function countSuperAdmins(string $slug): int
    {
        return (int) Database::scalar(
            'SELECT COUNT(DISTINCT u.id) FROM users u
             JOIN user_role ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id
             WHERE r.slug = ? AND u.is_active = 1',
            [$slug]
        );
    }

    public static function isSuperAdmin(int $userId, string $slug): bool
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM user_role ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? AND r.slug = ?',
            [$userId, $slug]
        ) > 0;
    }
}
