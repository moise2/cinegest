<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Technicien extends Model
{
    protected static string $table = 'techniciens';
    protected static array $fillable = ['equipe_id', 'nom', 'prenoms', 'specialite', 'telephone', 'email'];
    protected static array $searchable = ['t.nom', 't.prenoms', 't.specialite', 'e.nom_equipe'];
    protected static string $defaultOrder = 't.nom ASC, t.prenoms ASC';

    protected static function selectSql(): string
    {
        return "SELECT t.*, CONCAT(t.prenoms, ' ', t.nom) AS nom_complet, e.nom_equipe, e.departement,
                    (SELECT COUNT(*) FROM contrats c WHERE c.technicien_id = t.id) AS nb_contrats
                FROM techniciens t JOIN equipes_techniques e ON e.id = t.equipe_id";
    }

    public static function contrats(int $id): array
    {
        return Contrat::where(['t.technicien_id' => $id], 't.date_debut DESC');
    }

    public static function optionsList(): array
    {
        $rows = Database::select("SELECT id, CONCAT(nom, ' ', prenoms) AS label FROM techniciens ORDER BY nom, prenoms");
        return array_column($rows, 'label', 'id');
    }
}
