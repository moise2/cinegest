<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Lists;

/**
 * Catalogue des permissions : il est défini dans le code (modules × actions),
 * il n'a donc pas besoin de table. Un rôle stocke la liste de ses droits
 * dans sa colonne JSON « roles.permissions » (ex. ["films.view","films.edit"]).
 */
final class Permission
{
    /** Toutes les permissions : slug => ['slug', 'name', 'module', 'action']. */
    public static function all(): array
    {
        $all = [];
        foreach (Lists::MODULES as $module => $moduleLabel) {
            $actions = match ($module) {
                'dashboard', 'logs' => ['view' => 'Consulter'],
                default => Lists::ACTIONS,
            };
            foreach ($actions as $action => $actionLabel) {
                $slug = $module . '.' . $action;
                $all[$slug] = ['id' => $slug, 'slug' => $slug, 'name' => $actionLabel . ' — ' . $moduleLabel, 'module' => $module, 'action' => $action];
            }
        }
        return $all;
    }

    /** @return string[] */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    /**
     * Permissions groupées par module, indexées par action :
     *   ['films' => ['view' => [...], 'create' => [...]], ...]
     */
    public static function matrix(): array
    {
        $matrix = [];
        foreach (self::all() as $p) {
            $matrix[$p['module']][$p['action']] = $p;
        }
        return $matrix;
    }

    /** Ne garde que des droits existants, sans doublon. @param mixed $slugs @return string[] */
    public static function clean(mixed $slugs): array
    {
        $known = self::all();
        return array_values(array_unique(array_filter(array_map('strval', (array) $slugs), static fn ($s) => isset($known[$s]))));
    }

    /** Décode la colonne JSON d'un rôle. @return string[] */
    public static function decode(mixed $json): array
    {
        $list = json_decode((string) $json, true);
        return is_array($list) ? array_values(array_map('strval', $list)) : [];
    }
}
