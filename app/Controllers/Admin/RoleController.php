<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Lists;

final class RoleController extends ResourceController
{
    protected string $model = Role::class;
    protected string $views = 'admin/roles';
    protected string $permission = 'roles';
    protected string $base = '/admin/roles';
    protected string $label = 'Le rôle';
    protected ?string $notifyType = 'securite';

    protected function rules(?array $item = null): array
    {
        return [
            'name'           => 'required|string|max:80',
            'description'    => 'nullable|string|max:255',
            'color'          => 'required|in:' . implode(',', Lists::ROLE_COLORS),
            'permission_ids' => 'nullable|array',
        ];
    }

    protected function labels(): array
    {
        return ['name' => 'Nom du rôle', 'color' => 'Couleur'];
    }

    protected function shared(): array
    {
        return ['matrix' => Permission::matrix(), 'colors' => Lists::ROLE_COLORS];
    }

    private function isSuper(array $role): bool
    {
        return $role['slug'] === Config::get('security.super_role', 'super-admin');
    }

    public function edit(Request $request, int $id): Response
    {
        $item = Role::findOrFail($id);
        if ($this->isSuper($item) && !Auth::isSuperAdmin()) {
            throw new HttpException(403);
        }
        return $this->view($this->views . '/form', [
            'item' => $item, 'base' => $this->base, 'selected' => Role::permissionIds($id),
        ] + $this->shared());
    }

    public function update(Request $request, int $id): Response
    {
        $item = Role::findOrFail($id);
        if ($this->isSuper($item) && !Auth::isSuperAdmin()) {
            throw new HttpException(403);
        }
        return parent::update($request, $id);
    }

    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        $slug = $item && (int) $item['is_system'] ? $item['slug'] : str_slug($data['name']);
        $exists = (int) Database::scalar('SELECT COUNT(*) FROM roles WHERE slug = ? AND id <> ?', [$slug, $item ? (int) $item['id'] : 0]);
        if ($exists > 0) {
            throw ValidationException::withMessage('name', 'Un rôle portant ce nom existe déjà.', $request->all());
        }
        $data['slug'] = $slug;
        return $data;
    }

    protected function afterSave(int $id, Request $request, bool $created): void
    {
        Role::syncPermissions($id, (array) $request->input('permission_ids', []));
        Auth::flush();
    }

    protected function beforeDelete(array $item): ?string
    {
        if ((int) $item['is_system']) {
            return 'Les rôles système ne peuvent pas être supprimés.';
        }
        if ((int) $item['nb_users'] > 0) {
            return "Ce rôle est attribué à {$item['nb_users']} utilisateur(s). Retirez-le d'abord.";
        }
        return null;
    }

    protected function title(array $item): string
    {
        return (string) ($item['name'] ?? '#' . $item['id']);
    }

    protected function showData(array $item): array
    {
        return ['users' => Role::users((int) $item['id']), 'selected' => Role::permissionIds((int) $item['id'])];
    }
}
