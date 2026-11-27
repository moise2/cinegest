<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use App\Support\Lists;

final class Permission extends Model
{
    protected static string $table = 'permissions';
    protected static array $fillable = ['name', 'slug', 'module'];
    protected static bool $timestamps = false;
    protected static string $defaultOrder = 't.module ASC, t.id ASC';

    /**
     * Permissions groupées par module, indexées par action :
     *   ['films' => ['view' => [...], 'create' => [...]], ...]
     */
    public static function matrix(): array
    {
        $matrix = [];
        foreach (array_keys(Lists::MODULES) as $module) {
            $matrix[$module] = [];
        }
        foreach (Database::select('SELECT * FROM permissions ORDER BY id') as $p) {
            $action = substr($p['slug'], strrpos($p['slug'], '.') + 1);
            $matrix[$p['module']][$action] = $p;
        }
        return array_filter($matrix);
    }

    /** Synchronise le catalogue (modules × actions) — idempotent. */
    public static function syncCatalog(): void
    {
        foreach (Lists::MODULES as $module => $moduleLabel) {
            $actions = match ($module) {
                'dashboard' => ['view' => 'Consulter'],
                'logs'      => ['view' => 'Consulter'],
                default     => Lists::ACTIONS,
            };
            foreach ($actions as $action => $actionLabel) {
                Database::execute(
                    'INSERT INTO permissions (name, slug, module, created_at) VALUES (?, ?, ?, NOW())
                     ON DUPLICATE KEY UPDATE name = VALUES(name), module = VALUES(module)',
                    [$actionLabel . ' — ' . $moduleLabel, $module . '.' . $action, $module]
                );
            }
        }
    }
}
