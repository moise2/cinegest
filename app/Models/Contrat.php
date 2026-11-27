<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Contrat extends Model
{
    protected static string $table = 'contrats';
    protected static array $fillable = [
        'reference', 'film_id', 'acteur_id', 'technicien_id', 'type_contrat', 'date_debut', 'date_fin',
        'duree_jours', 'remuneration', 'statut', 'notes',
    ];
    protected static array $searchable = ['t.reference', 'f.titre', 'a.nom', 'a.prenoms', 'te.nom', 'te.prenoms'];
    protected static string $defaultOrder = 't.date_debut DESC, t.id DESC';

    protected static function selectSql(): string
    {
        return "SELECT t.*, f.titre AS film_titre,
                    CASE WHEN t.acteur_id IS NOT NULL THEN 'acteur' ELSE 'technicien' END AS signataire_type,
                    COALESCE(CONCAT(a.prenoms, ' ', a.nom), CONCAT(te.prenoms, ' ', te.nom)) AS signataire_nom
                FROM contrats t
                JOIN films f ON f.id = t.film_id
                LEFT JOIN acteurs a ON a.id = t.acteur_id
                LEFT JOIN techniciens te ON te.id = t.technicien_id";
    }

    public static function nextReference(): string
    {
        $prefix = 'CTR-' . date('Y') . '-';
        $last = (string) Database::scalar(
            'SELECT reference FROM contrats WHERE reference LIKE ? ORDER BY reference DESC LIMIT 1',
            [$prefix . '%']
        );
        $n = $last !== '' ? (int) substr($last, strlen($prefix)) + 1 : 1;
        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public static function masseSalariale(): float
    {
        return (float) Database::scalar(
            "SELECT COALESCE(SUM(remuneration), 0) FROM contrats WHERE statut IN ('signe', 'en_cours')"
        );
    }
}
