<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * Couche d'accès aux données (PDO, requêtes préparées uniquement).
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = Config::get('database');
            self::$pdo = self::connect($c, true);
        }
        return self::$pdo;
    }

    public static function connect(array $c, bool $withDatabase = true): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;%scharset=%s',
            $c['host'],
            (int) $c['port'],
            $withDatabase ? 'dbname=' . $c['database'] . ';' : '',
            $c['charset'] ?? 'utf8mb4'
        );
        $pdo = new PDO($dsn, $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        return $pdo;
    }

    public static function setPdo(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function statement(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : (str_starts_with($key, ':') ? $key : ':' . $key);
            $type = match (true) {
                is_int($value), is_bool($value) => PDO::PARAM_INT,
                $value === null                 => PDO::PARAM_NULL,
                default                         => PDO::PARAM_STR,
            };
            $stmt->bindValue($name, is_bool($value) ? (int) $value : $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    public static function select(string $sql, array $params = []): array
    {
        return self::statement($sql, $params)->fetchAll();
    }

    public static function first(string $sql, array $params = []): ?array
    {
        $row = self::statement($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function scalar(string $sql, array $params = []): mixed
    {
        $value = self::statement($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public static function column(string $sql, array $params = []): array
    {
        return self::statement($sql, $params)->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function execute(string $sql, array $params = []): int
    {
        return self::statement($sql, $params)->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $table,
            implode(', ', array_map(static fn ($c) => "`$c`", $cols)),
            implode(', ', array_map(static fn ($c) => ':' . $c, $cols))
        );
        self::statement($sql, $data);
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, array $where): int
    {
        if ($data === []) {
            return 0;
        }
        $set = [];
        $params = [];
        foreach ($data as $col => $value) {
            $set[] = "`$col` = :set_$col";
            $params["set_$col"] = $value;
        }
        [$whereSql, $whereParams] = self::buildWhere($where);
        return self::execute(sprintf('UPDATE `%s` SET %s WHERE %s', $table, implode(', ', $set), $whereSql), $params + $whereParams);
    }

    public static function delete(string $table, array $where): int
    {
        [$whereSql, $params] = self::buildWhere($where);
        return self::execute(sprintf('DELETE FROM `%s` WHERE %s', $table, $whereSql), $params);
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function buildWhere(array $where): array
    {
        $parts = [];
        $params = [];
        foreach ($where as $col => $value) {
            $parts[] = "`$col` = :w_$col";
            $params["w_$col"] = $value;
        }
        return [implode(' AND ', $parts) ?: '1=1', $params];
    }
}
