<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Model;
use Throwable;

/**
 * Notifications internes : chaque utilisateur reçoit uniquement ce qui concerne
 * les modules qu'il a le droit de consulter, ou son propre compte.
 */
final class Notification extends Model
{
    protected static string $table = 'notifications';
    protected static array $fillable = ['user_id', 'actor_id', 'type', 'title', 'body', 'url', 'icon', 'color', 'read_at'];
    protected static array $searchable = ['t.title', 't.body'];
    protected static string $defaultOrder = 't.created_at DESC, t.id DESC';
    protected static bool $timestamps = false;

    /** Présentation par type : icône + couleur. */
    public const TYPES = [
        'film'      => ['label' => 'Films', 'icon' => 'film', 'color' => 'primary'],
        'scene'     => ['label' => 'Scènes', 'icon' => 'video', 'color' => 'info'],
        'casting'   => ['label' => 'Casting', 'icon' => 'star', 'color' => 'warning'],
        'contrat'   => ['label' => 'Contrats', 'icon' => 'file-text', 'color' => 'success'],
        'equipe'    => ['label' => 'Équipes', 'icon' => 'layers', 'color' => 'secondary'],
        'personne'  => ['label' => 'Acteurs & techniciens', 'icon' => 'users', 'color' => 'info'],
        'lieu'      => ['label' => 'Lieux', 'icon' => 'map-pin', 'color' => 'secondary'],
        'compte'    => ['label' => 'Comptes', 'icon' => 'user', 'color' => 'primary'],
        'securite'  => ['label' => 'Sécurité', 'icon' => 'shield', 'color' => 'danger'],
    ];

    protected static function selectSql(): string
    {
        return 'SELECT t.*, a.name AS actor_name, a.avatar AS actor_avatar
                FROM notifications t LEFT JOIN users a ON a.id = t.actor_id';
    }

    /**
     * Envoie une notification à une liste d'utilisateurs.
     * @param int[] $userIds
     */
    public static function send(array $userIds, string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        $meta = self::TYPES[$type] ?? ['icon' => 'bell', 'color' => 'primary'];
        $actor = Auth::id();
        $now = date('Y-m-d H:i:s');
        try {
            foreach (array_unique(array_map('intval', $userIds)) as $uid) {
                if ($uid <= 0) {
                    continue;
                }
                Database::insert('notifications', [
                    'user_id' => $uid, 'actor_id' => $actor, 'type' => $type,
                    'title' => mb_substr($title, 0, 190), 'body' => $body !== null ? mb_substr($body, 0, 255) : null,
                    'url' => $url, 'icon' => $meta['icon'], 'color' => $meta['color'], 'created_at' => $now,
                ]);
            }
        } catch (Throwable) {
            // Une notification ne doit jamais faire échouer l'action principale.
        }
    }

    /** Notifie tous les utilisateurs actifs disposant d'une permission (sauf l'auteur de l'action). */
    public static function toPermission(string $permission, string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        try {
            $ids = Database::column(
                'SELECT DISTINCT u.id FROM users u
                 JOIN user_role ur ON ur.user_id = u.id
                 JOIN roles r ON r.id = ur.role_id
                 LEFT JOIN role_permission rp ON rp.role_id = r.id
                 LEFT JOIN permissions p ON p.id = rp.permission_id
                 WHERE u.is_active = 1 AND (p.slug = ? OR r.slug = ?)',
                [$permission, (string) Config::get('security.super_role', 'super-admin')]
            );
        } catch (Throwable) {
            return;
        }
        $actor = Auth::id();
        $ids = array_values(array_filter(array_map('intval', $ids), static fn ($id) => $id !== $actor));
        self::send($ids, $type, $title, $body, $url);
    }

    /** Notification personnelle (sécurité, compte). */
    public static function toUser(int $userId, string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        self::send([$userId], $type, $title, $body, $url);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function latestFor(int $userId, int $limit = 8): array
    {
        return Database::select(static::selectSql() . ' WHERE t.user_id = ? ORDER BY t.created_at DESC, t.id DESC LIMIT ' . $limit, [$userId]);
    }

    public static function newerThan(int $userId, int $lastId): array
    {
        return Database::select(
            static::selectSql() . ' WHERE t.user_id = ? AND t.id > ? AND t.read_at IS NULL ORDER BY t.id DESC LIMIT 5',
            [$userId, $lastId]
        );
    }

    public static function markRead(int $id, int $userId): void
    {
        Database::execute('UPDATE notifications SET read_at = NOW() WHERE id = ? AND user_id = ? AND read_at IS NULL', [$id, $userId]);
    }

    public static function markAllRead(int $userId): int
    {
        return Database::execute('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function deleteRead(int $userId): int
    {
        return Database::execute('DELETE FROM notifications WHERE user_id = ? AND read_at IS NOT NULL', [$userId]);
    }

    /** Vérifie qu'une URL de redirection reste interne à l'application. */
    public static function safeUrl(?string $url): string
    {
        return ($url && str_starts_with($url, '/') && !str_starts_with($url, '//')) ? $url : '/admin/notifications';
    }
}
