<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Role extends Model
{
    protected static string $table = 'roles';
    protected static array $fillable = ['name', 'slug', 'description', 'color', 'permissions', 'is_system'];
    protected static array $searchable = ['t.name', 't.slug', 't.description'];
    protected static string $defaultOrder = 't.id ASC';

    protected static function selectSql(): string
    {
        return 'SELECT t.*,
                    (SELECT COUNT(*) FROM users u WHERE u.role_id = t.id) AS nb_users,
                    COALESCE(JSON_LENGTH(t.permissions), 0) AS nb_permissions
                FROM roles t';
    }

    /** Droits du rôle (slugs). @return string[] */
    public static function permissionIds(int $id): array
    {
        return Permission::decode(Database::scalar('SELECT permissions FROM roles WHERE id = ?', [$id]));
    }

    public static function syncPermissions(int $roleId, array $permissions): void
    {
        Database::update('roles', ['permissions' => json_encode(Permission::clean($permissions))], ['id' => $roleId]);
    }

    public static function users(int $id): array
    {
        return Database::select(
            'SELECT u.id, u.name, u.email, u.avatar, u.is_active FROM users u WHERE u.role_id = ? ORDER BY u.name',
            [$id]
        );
    }
}
