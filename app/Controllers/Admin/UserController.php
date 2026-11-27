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
use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Support\Upload;

final class UserController extends ResourceController
{
    protected string $model = User::class;
    protected string $views = 'admin/users';
    protected string $permission = 'users';
    protected string $base = '/admin/users';
    protected string $label = "L'utilisateur";
    protected ?string $notifyType = 'compte';
    protected array $filters = ['actif' => 't.is_active'];

    private function superRole(): string
    {
        return (string) Config::get('security.super_role', 'super-admin');
    }

    protected function rules(?array $item = null): array
    {
        $id = $item ? (int) $item['id'] : '';
        return [
            'name'      => 'required|string|max:120',
            'email'     => "required|email|max:190|unique:users,email,{$id}",
            'phone'     => 'nullable|string|max:40',
            'password'  => ($item ? 'nullable' : 'required') . '|strong_password|confirmed',
            'is_active' => 'boolean',
            'role_ids'  => 'nullable|array',
        ];
    }

    protected function labels(): array
    {
        return ['name' => 'Nom complet', 'email' => 'Adresse e-mail', 'phone' => 'Téléphone', 'password' => 'Mot de passe'];
    }

    protected function shared(): array
    {
        $roles = Role::all('t.id ASC');
        if (!Auth::isSuperAdmin()) {
            $roles = array_values(array_filter($roles, fn ($r) => $r['slug'] !== $this->superRole()));
        }
        return ['roles' => $roles];
    }

    /** Un non super-admin ne peut pas modifier un super-admin. */
    private function guard(array $item): void
    {
        if (!Auth::isSuperAdmin() && User::isSuperAdmin((int) $item['id'], $this->superRole())) {
            throw new HttpException(403, 'Seul un super-administrateur peut modifier ce compte.');
        }
    }

    public function edit(Request $request, int $id): Response
    {
        $item = User::findOrFail($id);
        $this->guard($item);
        return $this->view($this->views . '/form', [
            'item' => $item, 'base' => $this->base, 'selectedRoles' => User::roleIds($id),
        ] + $this->shared());
    }

    public function update(Request $request, int $id): Response
    {
        $this->guard(User::findOrFail($id));
        return parent::update($request, $id);
    }

    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        $data['email'] = mb_strtolower($data['email']);

        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']);
        }

        if ($item && (int) $item['id'] === Auth::id() && !(int) $data['is_active']) {
            throw ValidationException::withMessage('is_active', 'Vous ne pouvez pas désactiver votre propre compte.', $request->all());
        }

        if ($path = Upload::image($request->file('avatar'), 'avatar', 'avatars', 2048)) {
            Upload::delete($item['avatar'] ?? null);
            $data['avatar'] = $path;
        }

        // Protection : il doit toujours rester au moins un super-administrateur actif
        if ($item && User::isSuperAdmin((int) $item['id'], $this->superRole())) {
            $superId = (int) Database::scalar('SELECT id FROM roles WHERE slug = ?', [$this->superRole()]);
            $keepsRole = in_array($superId, array_map('intval', (array) ($data['role_ids'] ?? [])), true);
            if ((!$keepsRole || !(int) $data['is_active']) && User::countSuperAdmins($this->superRole()) <= 1) {
                throw ValidationException::withMessage('role_ids', 'Impossible : ce compte est le dernier super-administrateur actif.', $request->all());
            }
        }

        return $data;
    }

    protected function afterSave(int $id, Request $request, bool $created): void
    {
        $requested = array_map('intval', (array) $request->input('role_ids', []));
        $superId = (int) Database::scalar('SELECT id FROM roles WHERE slug = ?', [$this->superRole()]);

        if (!Auth::isSuperAdmin()) {
            // Un non super-admin ne peut ni attribuer ni retirer le rôle super-admin
            $requested = array_diff($requested, [$superId]);
            if (!$created && User::isSuperAdmin($id, $this->superRole())) {
                $requested[] = $superId;
            }
        }
        User::syncRoles($id, $requested);
        Auth::flush();

        if ($created) {
            Notification::toUser($id, 'compte', 'Bienvenue sur ' . config('app.name'),
                'Votre compte a été créé. Pensez à changer votre mot de passe et à activer la double authentification.',
                '/admin/profil?tab=securite');
        }
    }

    protected function beforeDelete(array $item): ?string
    {
        if ((int) $item['id'] === Auth::id()) {
            return 'Vous ne pouvez pas supprimer votre propre compte.';
        }
        if (User::isSuperAdmin((int) $item['id'], $this->superRole())) {
            if (!Auth::isSuperAdmin()) {
                return 'Seul un super-administrateur peut supprimer ce compte.';
            }
            if (User::countSuperAdmins($this->superRole()) <= 1) {
                return 'Impossible de supprimer le dernier super-administrateur.';
            }
        }
        return null;
    }

    protected function afterDelete(array $item): void
    {
        Upload::delete($item['avatar'] ?? null);
    }

    protected function title(array $item): string
    {
        return (string) ($item['name'] ?? '#' . $item['id']);
    }

    /** Réinitialise la double authentification d'un utilisateur (perte de téléphone…). */
    public function resetTwoFactor(Request $request, int $id): Response
    {
        $item = User::findOrFail($id);
        $this->guard($item);
        User::update($id, [
            'two_factor_enabled'        => 0,
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
            'two_factor_last_slice'     => null,
        ]);
        ActivityLog::record('security', "Double authentification réinitialisée pour {$item['name']}", 'users', $id);
        Notification::toUser($id, 'securite', 'Votre double authentification a été réinitialisée',
            'Par ' . auth()['name'] . '. Reconfigurez-la depuis votre profil.', '/admin/profil?tab=securite');
        $this->success('La double authentification de ' . $item['name'] . ' a été réinitialisée.');
        return $this->redirect("/admin/users/{$id}/edit");
    }
}
