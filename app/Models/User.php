<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = [
        'name', 'email', 'role_id', 'password', 'phone', 'avatar', 'is_active',
        'two_factor_enabled', 'two_factor_secret', 'two_factor_recovery_codes',
        'two_factor_last_slice', 'two_factor_confirmed_at',
    ];
    protected static array $searchable = ['t.name', 't.email', 't.phone', 'r.name'];
    protected static string $defaultOrder = 't.created_at DESC';

    protected static function selectSql(): string
    {
        return 'SELECT t.*, r.name AS roles_list, r.color AS roles_colors, r.slug AS role_slug
                FROM users t LEFT JOIN roles r ON r.id = t.role_id';
    }

    /** Rôle du compte (liste d'un élément, ou vide). @return int[] */
    public static function roleIds(int $id): array
    {
        $roleId = (int) Database::scalar('SELECT role_id FROM users WHERE id = ?', [$id]);
        return $roleId > 0 ? [$roleId] : [];
    }

    /** Attribue le rôle choisi (un seul rôle par compte). */
    public static function syncRoles(int $userId, array $roleIds): void
    {
        $roleId = (int) (array_values(array_filter(array_map('intval', $roleIds)))[0] ?? 0);
        Database::update('users', ['role_id' => $roleId > 0 ? $roleId : null], ['id' => $userId]);
    }

    /** Nombre de super-administrateurs actifs (protection contre le verrouillage). */
    public static function countSuperAdmins(string $slug): int
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = ? AND u.is_active = 1',
            [$slug]
        );
    }

    public static function isSuperAdmin(int $userId, string $slug): bool
    {
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.slug = ?',
            [$userId, $slug]
        ) > 0;
    }
}
