<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;

/**
 * Modèle de base « table gateway » : les enregistrements sont des tableaux associatifs.
 * La table principale est toujours aliasée « t » dans selectSql().
 */
abstract class Model
{
    protected static string $table;
    protected static array $fillable = [];
    /** Colonnes (qualifiées) utilisées par la recherche plein texte simple. */
    protected static array $searchable = [];
    protected static string $defaultOrder = 't.id DESC';
    protected static bool $timestamps = true;

    public static function table(): string
    {
        return static::$table;
    }

    /** Requête de sélection de base (peut être enrichie par jointures/sous-requêtes). */
    protected static function selectSql(): string
    {
        return 'SELECT t.* FROM `' . static::$table . '` t';
    }

    public static function find(int $id): ?array
    {
        return Database::first(static::selectSql() . ' WHERE t.id = ? LIMIT 1', [$id]);
    }

    public static function findOrFail(int $id): array
    {
        return static::find($id) ?? throw new HttpException(404);
    }

    public static function findBy(string $column, mixed $value): ?array
    {
        return Database::first(static::selectSql() . " WHERE t.`$column` = ? LIMIT 1", [$value]);
    }

    public static function all(?string $order = null): array
    {
        return Database::select(static::selectSql() . ' ORDER BY ' . ($order ?? static::$defaultOrder));
    }

    /** @param array<string,mixed> $where colonnes qualifiées => valeur */
    public static function where(array $where, ?string $order = null, ?int $limit = null): array
    {
        [$sql, $params] = static::buildWhere($where);
        $sql = static::selectSql() . $sql . ' ORDER BY ' . ($order ?? static::$defaultOrder);
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }
        return Database::select($sql, $params);
    }

    public static function count(array $where = []): int
    {
        [$sql, $params] = static::buildWhere($where);
        return (int) Database::scalar('SELECT COUNT(*) FROM `' . static::$table . '` t' . $sql, $params);
    }

    public static function paginate(
        int $perPage = 10,
        int $page = 1,
        string $search = '',
        array $filters = [],
        ?string $order = null,
    ): Paginator {
        $where = [];
        $params = [];

        if ($search !== '' && static::$searchable !== []) {
            $parts = [];
            foreach (static::$searchable as $i => $column) {
                $parts[] = "$column LIKE :s$i";
                $params["s$i"] = '%' . $search . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }

        foreach ($filters as $column => $value) {
            if ($value === null) {
                $where[] = "$column IS NULL";
                continue;
            }
            // Comparaison explicite dans la clé : ['t.created_at >=' => '2026-01-01']
            if (preg_match('/^([a-z_.]+)\s*(>=|<=|>|<|<>)$/i', (string) $column, $m)) {
                $key = 'f' . count($params);
                $where[] = "{$m[1]} {$m[2]} :$key";
                $params[$key] = $value;
                continue;
            }
            if (is_array($value)) { // plusieurs valeurs acceptées : colonne IN (…)
                $keys = [];
                foreach (array_values($value) as $v) {
                    $k = 'f' . count($params);
                    $keys[] = ':' . $k;
                    $params[$k] = $v;
                }
                $where[] = $keys ? "$column IN (" . implode(', ', $keys) . ')' : '1 = 0';
                continue;
            }
            $key = 'f' . count($params);
            $where[] = "$column = :$key";
            $params[$key] = $value;
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $base = static::selectSql() . $whereSql;
        $total = (int) Database::scalar("SELECT COUNT(*) FROM ($base) AS agg", $params);

        $perPage = max(1, $perPage);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $lastPage);
        $offset = ($page - 1) * $perPage;

        $rows = Database::select(
            $base . ' ORDER BY ' . ($order ?? static::$defaultOrder) . " LIMIT $perPage OFFSET $offset",
            $params
        );

        return new Paginator($rows, $total, $perPage, $page);
    }

    public static function create(array $data): int
    {
        $data = static::onlyFillable($data);
        if (static::$timestamps) {
            $now = date('Y-m-d H:i:s');
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
        }
        return Database::insert(static::$table, $data);
    }

    public static function update(int $id, array $data): void
    {
        $data = static::onlyFillable($data);
        if (static::$timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        Database::update(static::$table, $data, ['id' => $id]);
    }

    public static function delete(int $id): void
    {
        Database::delete(static::$table, ['id' => $id]);
    }

    /** Liste id => libellé pour les <select>. */
    public static function options(string $labelSql, ?string $order = null): array
    {
        $rows = Database::select(
            "SELECT t.id, $labelSql AS label FROM `" . static::$table . '` t ORDER BY ' . ($order ?? 'label')
        );
        return array_column($rows, 'label', 'id');
    }

    protected static function onlyFillable(array $data): array
    {
        return array_intersect_key($data, array_flip(static::$fillable));
    }

    protected static function buildWhere(array $where): array
    {
        if ($where === []) {
            return ['', []];
        }
        $parts = [];
        $params = [];
        $i = 0;
        foreach ($where as $column => $value) {
            $key = 'w' . $i++;
            if ($value === null) {
                $parts[] = "$column IS NULL";
            } else {
                $parts[] = "$column = :$key";
                $params[$key] = $value;
            }
        }
        return [' WHERE ' . implode(' AND ', $parts), $params];
    }
}
