<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Authentification par session + RBAC (rôles → permissions).
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;
    private static ?array $roles = null;
    private static ?array $permissions = null;

    /** Hash factice pour égaliser le temps de réponse quand l'e-mail n'existe pas. */
    private const DUMMY_HASH = '$2y$10$JJbW2MH8x5W77rmqaqXzGu8zkQltjFf8qxiIW.fpV/FaG.zWh41Sq';

    /** Vérifie les identifiants sans ouvrir de session. */
    public static function validateCredentials(string $email, string $password): ?array
    {
        $user = Database::first('SELECT * FROM users WHERE email = ? LIMIT 1', [mb_strtolower(trim($email))]);
        if ($user === null) {
            password_verify($password, self::DUMMY_HASH);
            return null;
        }
        if (!password_verify($password, $user['password'])) {
            return null;
        }
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            Database::update('users', ['password' => password_hash($password, PASSWORD_DEFAULT)], ['id' => $user['id']]);
        }
        return $user;
    }

    public static function login(array $user, string $ip = ''): void
    {
        Session::regenerate();
        Csrf::refresh();
        $_SESSION['auth_id'] = (int) $user['id'];
        $_SESSION['auth_at'] = time();
        self::$loaded = false;
        \App\Support\NewsSeen::syncToAccount();

        // Alerte de sécurité : connexion depuis une adresse différente de la précédente
        $local = static fn (string $a) => in_array($a, ['127.0.0.1', '::1'], true);
        if (!empty($user['last_login_ip']) && $ip !== '' && $user['last_login_ip'] !== $ip
            && !($local($ip) && $local((string) $user['last_login_ip']))) {
            \App\Models\Notification::toUser((int) $user['id'], 'securite', 'Nouvelle connexion à votre compte',
                'Depuis l\'adresse ' . $ip . ' (précédente : ' . $user['last_login_ip'] . '). Si ce n\'était pas vous, changez votre mot de passe.',
                '/admin/profil?tab=securite');
        }
        Database::update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip ?: null,
        ], ['id' => (int) $user['id']]);
        self::flush();
    }

    public static function logout(): void
    {
        unset($_SESSION['auth_id'], $_SESSION['auth_at'], $_SESSION['2fa']);
        Session::regenerate();
        Csrf::refresh();
        self::flush();
    }

    public static function flush(): void
    {
        self::$user = null;
        self::$loaded = false;
        self::$roles = null;
        self::$permissions = null;
    }

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['auth_id'] ?? null;
            if ($id !== null) {
                $user = Database::first('SELECT * FROM users WHERE id = ? LIMIT 1', [(int) $id]);
                if ($user !== null && (int) $user['is_active'] === 1) {
                    self::$user = $user;
                } else {
                    unset($_SESSION['auth_id']);
                }
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /** @return array<int,array{id:int,name:string,slug:string,color:string}> */
    public static function roles(): array
    {
        if (self::$roles === null) {
            self::$roles = self::check()
                ? Database::select(
                    'SELECT r.id, r.name, r.slug, r.color FROM roles r
                     JOIN user_role ur ON ur.role_id = r.id WHERE ur.user_id = ? ORDER BY r.id',
                    [self::id()]
                )
                : [];
        }
        return self::$roles;
    }

    public static function hasRole(string $slug): bool
    {
        return in_array($slug, array_column(self::roles(), 'slug'), true);
    }

    /**
     * Membre de l'équipe (accès au back-office) : au moins un rôle qui n'est pas un rôle « membre ».
     * Les rôles membres (ex. Lecteur) utilisent uniquement l'espace utilisateur du site public.
     */
    public static function isStaff(): bool
    {
        if (!self::check()) {
            return false;
        }
        $members = (array) Config::get('security.member_roles', ['lecteur']);
        foreach (self::roles() as $role) {
            if (!in_array($role['slug'], $members, true)) {
                return true;
            }
        }
        return false;
    }

    public static function isSuperAdmin(): bool
    {
        return self::hasRole((string) Config::get('security.super_role', 'super-admin'));
    }

    /** @return string[] */
    public static function permissions(): array
    {
        if (self::$permissions === null) {
            self::$permissions = self::check()
                ? Database::column(
                    'SELECT DISTINCT p.slug FROM permissions p
                     JOIN role_permission rp ON rp.permission_id = p.id
                     JOIN user_role ur ON ur.role_id = rp.role_id
                     WHERE ur.user_id = ?',
                    [self::id()]
                )
                : [];
        }
        return self::$permissions;
    }

    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        return self::isSuperAdmin() || in_array($permission, self::permissions(), true);
    }

    public static function canAny(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::can($permission)) {
                return true;
            }
        }
        return false;
    }
}
