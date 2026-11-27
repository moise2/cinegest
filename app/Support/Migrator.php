<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Database;

/**
 * Exécute les fichiers SQL de database/migrations non encore appliqués (ordre alphabétique).
 * Pour faire évoluer le schéma : ajouter un fichier AAAA_MM_JJ_HHMMSS_description.sql.
 */
final class Migrator
{
    public function __construct(private string $dir)
    {
    }

    public function run(?callable $output = null): int
    {
        $output ??= static fn (string $m) => null;
        Database::pdo()->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(190) NOT NULL UNIQUE,
                batch INT NOT NULL,
                ran_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $done = Database::column('SELECT migration FROM migrations');
        $batch = (int) Database::scalar('SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations');
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files);

        $count = 0;
        foreach ($files as $file) {
            $name = basename($file, '.sql');
            if (in_array($name, $done, true)) {
                continue;
            }
            foreach (self::statements((string) file_get_contents($file)) as $sql) {
                Database::pdo()->exec($sql);
            }
            Database::insert('migrations', ['migration' => $name, 'batch' => $batch]);
            $output("  OK  {$name}");
            $count++;
        }
        return $count;
    }

    /** Découpe un script SQL en requêtes (commentaires « -- » ignorés). */
    public static function statements(string $sql): array
    {
        $lines = array_filter(
            preg_split('/\R/', $sql) ?: [],
            static fn (string $l) => !str_starts_with(ltrim($l), '--')
        );
        $parts = preg_split('/;\s*(?:\R|$)/', implode("\n", $lines)) ?: [];
        return array_values(array_filter(array_map('trim', $parts), static fn (string $s) => $s !== ''));
    }

    public function dropAll(): void
    {
        $pdo = Database::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (Database::column('SHOW TABLES') as $table) {
            $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', (string) $table) . '`');
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
