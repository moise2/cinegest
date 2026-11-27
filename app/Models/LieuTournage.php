<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class LieuTournage extends Model
{
    protected static string $table = 'lieux_tournage';
    protected static array $fillable = ['nom_lieu', 'adresse', 'ville', 'pays', 'type_lieu', 'description', 'image'];
    protected static array $searchable = ['t.nom_lieu', 't.ville', 't.pays', 't.adresse'];
    protected static string $defaultOrder = 't.nom_lieu ASC';

    protected static function selectSql(): string
    {
        return 'SELECT t.*,
                    (SELECT COUNT(*) FROM scenes s WHERE s.lieu_tournage_id = t.id) AS nb_scenes,
                    (SELECT COUNT(DISTINCT s.film_id) FROM scenes s WHERE s.lieu_tournage_id = t.id) AS nb_films
                FROM lieux_tournage t';
    }

    /** Scènes tournées sur ce lieu (association « se_derouler »). */
    public static function scenes(int $id, bool $publishedOnly = false): array
    {
        return Database::select(
            'SELECT s.*, f.titre AS film_titre, f.slug AS film_slug, f.genre, f.affiche
             FROM scenes s JOIN films f ON f.id = s.film_id
             WHERE s.lieu_tournage_id = ?' . ($publishedOnly ? ' AND f.is_published = 1' : '') . '
             ORDER BY f.titre, s.numero',
            [$id]
        );
    }

    public static function villes(): array
    {
        return Database::column('SELECT DISTINCT ville FROM lieux_tournage ORDER BY ville');
    }
}
