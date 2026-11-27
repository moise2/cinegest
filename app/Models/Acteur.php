<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Acteur extends Model
{
    protected static string $table = 'acteurs';
    protected static array $fillable = ['nom', 'prenoms', 'date_naissance', 'nationalite', 'biographie', 'photo'];
    protected static array $searchable = ['t.nom', 't.prenoms', 't.nationalite'];
    protected static string $defaultOrder = 't.nom ASC, t.prenoms ASC';

    protected static function selectSql(): string
    {
        return "SELECT t.*, CONCAT(t.prenoms, ' ', t.nom) AS nom_complet,
                    (SELECT COUNT(*) FROM jouer j WHERE j.acteur_id = t.id) AS nb_films
                FROM acteurs t";
    }

    /** Filmographie (association « jouer »). */
    public static function films(int $id, bool $publishedOnly = false): array
    {
        return Database::select(
            'SELECT f.*, j.nom_personnage, j.type_role FROM jouer j
             JOIN films f ON f.id = j.film_id
             WHERE j.acteur_id = ?' . ($publishedOnly ? ' AND f.is_published = 1' : '') . '
             ORDER BY f.date_sortie DESC',
            [$id]
        );
    }

    public static function popular(int $limit = 12): array
    {
        return Database::select(static::selectSql() . ' ORDER BY nb_films DESC, t.nom ASC LIMIT ' . $limit);
    }

    public static function nationalites(): array
    {
        return Database::column(
            "SELECT DISTINCT nationalite FROM acteurs WHERE nationalite IS NOT NULL AND nationalite <> '' ORDER BY nationalite"
        );
    }

    public static function optionsList(): array
    {
        $rows = Database::select("SELECT id, CONCAT(nom, ' ', prenoms) AS label FROM acteurs ORDER BY nom, prenoms");
        return array_column($rows, 'label', 'id');
    }
}
