<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Role extends Model
{
    protected static string $table = 'roles';
    protected static array $fillable = ['name', 'slug', 'description', 'color', 'is_system'];
    protected static array $searchable = ['t.name', 't.slug', 't.description'];
    protected static string $defaultOrder = 't.id ASC';

    protected static function selectSql(): string
    {
        return 'SELECT t.*,
                    (SELECT COUNT(*) FROM user_role ur WHERE ur.role_id = t.id) AS nb_users,
                    (SELECT COUNT(*) FROM role_permission rp WHERE rp.role_id = t.id) AS nb_permissions
                FROM roles t';
    }

    public static function permissionIds(int $id): array
    {
        return array_map('intval', Database::column('SELECT permission_id FROM role_permission WHERE role_id = ?', [$id]));
    }

    public static function syncPermissions(int $roleId, array $permissionIds): void
    {
        Database::transaction(static function () use ($roleId, $permissionIds): void {
            Database::execute('DELETE FROM role_permission WHERE role_id = ?', [$roleId]);
            foreach (array_unique(array_map('intval', $permissionIds)) as $pid) {
                if ($pid > 0) {
                    Database::execute('INSERT INTO role_permission (role_id, permission_id) VALUES (?, ?)', [$roleId, $pid]);
                }
            }
        });
    }

    public static function users(int $id): array
    {
        return Database::select(
            'SELECT u.id, u.name, u.email, u.avatar, u.is_active FROM user_role ur
             JOIN users u ON u.id = ur.user_id WHERE ur.role_id = ? ORDER BY u.name',
            [$id]
        );
    }
}
