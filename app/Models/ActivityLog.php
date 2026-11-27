<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\App;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Model;
use Throwable;

final class ActivityLog extends Model
{
    protected static string $table = 'activity_logs';
    protected static array $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description', 'ip', 'user_agent'];
    protected static array $searchable = ['t.description', 'u.name', 't.ip'];
    protected static string $defaultOrder = 't.created_at DESC, t.id DESC';
    protected static bool $timestamps = false;

    public const ACTIONS = [
        'login'        => ['label' => 'Connexion', 'color' => 'success', 'icon' => 'log-in'],
        'logout'       => ['label' => 'Déconnexion', 'color' => 'secondary', 'icon' => 'log-out'],
        'login_failed' => ['label' => 'Échec connexion', 'color' => 'danger', 'icon' => 'alert-triangle'],
        'create'       => ['label' => 'Création', 'color' => 'primary', 'icon' => 'plus'],
        'update'       => ['label' => 'Modification', 'color' => 'info', 'icon' => 'edit'],
        'delete'       => ['label' => 'Suppression', 'color' => 'danger', 'icon' => 'trash'],
        'security'     => ['label' => 'Sécurité', 'color' => 'warning', 'icon' => 'shield'],
        'view'         => ['label' => 'Consultation / impression', 'color' => 'secondary', 'icon' => 'printer'],
    ];

    protected static function selectSql(): string
    {
        return 'SELECT t.*, u.name AS user_name, u.email AS user_email, u.avatar AS user_avatar
                FROM activity_logs t LEFT JOIN users u ON u.id = t.user_id';
    }

    /** Enregistre une action — ne doit jamais faire échouer la requête. */
    public static function record(string $action, string $description, ?string $subjectType = null, ?int $subjectId = null, ?int $userId = null): void
    {
        try {
            $request = App::instance()->request();
            Database::insert('activity_logs', [
                'user_id'      => $userId ?? Auth::id(),
                'action'       => $action,
                'subject_type' => $subjectType,
                'subject_id'   => $subjectId,
                'description'  => mb_substr($description, 0, 255),
                'ip'           => $request?->ip(),
                'user_agent'   => $request?->userAgent(),
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable) {
            // silencieux
        }
    }

    public static function latest(int $limit = 8): array
    {
        return Database::select(static::selectSql() . ' ORDER BY t.created_at DESC, t.id DESC LIMIT ' . $limit);
    }
}
