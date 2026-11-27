<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Scene extends Model
{
    protected static string $table = 'scenes';
    protected static array $fillable = [
        'film_id', 'lieu_tournage_id', 'numero', 'intitule', 'description', 'duree_prevue', 'date_tournage', 'statut',
    ];
    protected static array $searchable = ['t.intitule', 'f.titre', 'l.nom_lieu'];
    protected static string $defaultOrder = 'f.titre ASC, t.numero ASC';

    protected static function selectSql(): string
    {
        return 'SELECT t.*, f.titre AS film_titre, f.slug AS film_slug, l.nom_lieu, l.ville,
                    (SELECT COUNT(*) FROM apparaitre ap WHERE ap.scene_id = t.id) AS nb_acteurs
                FROM scenes t
                JOIN films f ON f.id = t.film_id
                JOIN lieux_tournage l ON l.id = t.lieu_tournage_id';
    }

    /** Acteurs apparaissant dans la scène (association « apparaitre »). */
    public static function acteurs(int $id): array
    {
        return Database::select(
            "SELECT a.*, CONCAT(a.prenoms, ' ', a.nom) AS nom_complet, j.nom_personnage
             FROM apparaitre ap
             JOIN acteurs a ON a.id = ap.acteur_id
             JOIN scenes s ON s.id = ap.scene_id
             LEFT JOIN jouer j ON j.acteur_id = a.id AND j.film_id = s.film_id
             WHERE ap.scene_id = ? ORDER BY a.nom",
            [$id]
        );
    }

    public static function acteurIds(int $id): array
    {
        return array_map('intval', Database::column('SELECT acteur_id FROM apparaitre WHERE scene_id = ?', [$id]));
    }

    public static function syncActeurs(int $sceneId, array $acteurIds): void
    {
        Database::transaction(static function () use ($sceneId, $acteurIds): void {
            Database::execute('DELETE FROM apparaitre WHERE scene_id = ?', [$sceneId]);
            foreach (array_unique(array_map('intval', $acteurIds)) as $acteurId) {
                if ($acteurId > 0) {
                    Database::execute('INSERT INTO apparaitre (scene_id, acteur_id) VALUES (?, ?)', [$sceneId, $acteurId]);
                }
            }
        });
    }

    public static function nextNumero(int $filmId): int
    {
        return (int) Database::scalar('SELECT COALESCE(MAX(numero), 0) + 1 FROM scenes WHERE film_id = ?', [$filmId]);
    }
}
