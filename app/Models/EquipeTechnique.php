<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class EquipeTechnique extends Model
{
    protected static string $table = 'equipes_techniques';
    protected static array $fillable = ['nom_equipe', 'departement', 'description'];
    protected static array $searchable = ['t.nom_equipe', 't.departement'];
    protected static string $defaultOrder = 't.departement ASC, t.nom_equipe ASC';

    protected static function selectSql(): string
    {
        return 'SELECT t.*,
                    (SELECT COUNT(*) FROM techniciens te WHERE te.equipe_id = t.id) AS nb_techniciens,
                    (SELECT COUNT(*) FROM travailler_sur ts WHERE ts.equipe_id = t.id) AS nb_films
                FROM equipes_techniques t';
    }

    public static function techniciens(int $id): array
    {
        return Database::select(
            "SELECT *, CONCAT(prenoms, ' ', nom) AS nom_complet FROM techniciens WHERE equipe_id = ? ORDER BY nom, prenoms",
            [$id]
        );
    }

    public static function films(int $id): array
    {
        return Database::select(
            'SELECT f.* FROM travailler_sur ts JOIN films f ON f.id = ts.film_id WHERE ts.equipe_id = ? ORDER BY f.date_sortie DESC',
            [$id]
        );
    }
}
