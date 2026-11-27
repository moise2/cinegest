<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Film extends Model
{
    protected static string $table = 'films';
    protected static array $fillable = [
        'titre', 'slug', 'genre', 'synopsis', 'duree', 'budget', 'date_debut_tournage', 'date_sortie',
        'statut', 'affiche', 'bande_annonce_url', 'is_published', 'is_featured',
    ];
    protected static array $searchable = ['t.titre', 't.genre', 't.synopsis'];
    protected static string $defaultOrder = 't.created_at DESC, t.id DESC';

    protected static function selectSql(): string
    {
        return 'SELECT t.*,
                    (SELECT COUNT(*) FROM scenes s WHERE s.film_id = t.id) AS nb_scenes,
                    (SELECT COUNT(*) FROM jouer j WHERE j.film_id = t.id) AS nb_acteurs
                FROM films t';
    }

    public static function findPublishedBySlug(string $slug): ?array
    {
        return Database::first(static::selectSql() . ' WHERE t.slug = ? AND t.is_published = 1 LIMIT 1', [$slug]);
    }

    public static function uniqueSlug(string $titre, ?int $ignoreId = null): string
    {
        $base = str_slug($titre);
        $slug = $base;
        $i = 2;
        while ((int) Database::scalar('SELECT COUNT(*) FROM films WHERE slug = ? AND id <> ?', [$slug, $ignoreId ?? 0]) > 0) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    /** Distribution (association « jouer »). */
    public static function casting(int $id): array
    {
        return Database::select(
            "SELECT a.*, CONCAT(a.prenoms, ' ', a.nom) AS nom_complet, j.nom_personnage, j.type_role
             FROM jouer j JOIN acteurs a ON a.id = j.acteur_id
             WHERE j.film_id = ?
             ORDER BY FIELD(j.type_role, 'principal', 'secondaire', 'voix', 'cameo', 'figuration'), a.nom",
            [$id]
        );
    }

    public static function addCasting(int $filmId, int $acteurId, string $personnage, string $typeRole): void
    {
        Database::execute(
            'INSERT INTO jouer (film_id, acteur_id, nom_personnage, type_role) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE nom_personnage = VALUES(nom_personnage), type_role = VALUES(type_role)',
            [$filmId, $acteurId, $personnage, $typeRole]
        );
    }

    public static function removeCasting(int $filmId, int $acteurId): void
    {
        Database::transaction(static function () use ($filmId, $acteurId): void {
            Database::execute('DELETE FROM jouer WHERE film_id = ? AND acteur_id = ?', [$filmId, $acteurId]);
            Database::execute(
                'DELETE ap FROM apparaitre ap JOIN scenes s ON s.id = ap.scene_id WHERE s.film_id = ? AND ap.acteur_id = ?',
                [$filmId, $acteurId]
            );
        });
    }

    public static function scenes(int $id): array
    {
        return Database::select(
            'SELECT s.*, l.nom_lieu, l.ville,
                    (SELECT COUNT(*) FROM apparaitre ap WHERE ap.scene_id = s.id) AS nb_acteurs
             FROM scenes s JOIN lieux_tournage l ON l.id = s.lieu_tournage_id
             WHERE s.film_id = ? ORDER BY s.numero',
            [$id]
        );
    }

    public static function lieux(int $id): array
    {
        return Database::select(
            'SELECT l.id, l.nom_lieu, l.ville, l.pays, l.type_lieu, l.image, COUNT(s.id) AS nb_scenes
             FROM lieux_tournage l JOIN scenes s ON s.lieu_tournage_id = l.id
             WHERE s.film_id = ?
             GROUP BY l.id, l.nom_lieu, l.ville, l.pays, l.type_lieu, l.image
             ORDER BY nb_scenes DESC',
            [$id]
        );
    }

    /** Équipes (association « travailler_sur »). */
    public static function equipes(int $id): array
    {
        return Database::select(
            'SELECT e.*, (SELECT COUNT(*) FROM techniciens te WHERE te.equipe_id = e.id) AS nb_techniciens
             FROM travailler_sur ts JOIN equipes_techniques e ON e.id = ts.equipe_id
             WHERE ts.film_id = ? ORDER BY e.departement, e.nom_equipe',
            [$id]
        );
    }

    public static function attachEquipe(int $filmId, int $equipeId): void
    {
        Database::execute('INSERT IGNORE INTO travailler_sur (equipe_id, film_id) VALUES (?, ?)', [$equipeId, $filmId]);
    }

    public static function detachEquipe(int $filmId, int $equipeId): void
    {
        Database::execute('DELETE FROM travailler_sur WHERE equipe_id = ? AND film_id = ?', [$equipeId, $filmId]);
    }

    public static function contrats(int $id): array
    {
        return Contrat::where(['t.film_id' => $id], 't.date_debut DESC');
    }

    public static function genres(bool $publishedOnly = true): array
    {
        return Database::select(
            'SELECT genre, COUNT(*) AS total FROM films' . ($publishedOnly ? ' WHERE is_published = 1' : '')
            . ' GROUP BY genre ORDER BY total DESC, genre'
        );
    }

    public static function similar(array $film, int $limit = 6): array
    {
        return Database::select(
            static::selectSql() . ' WHERE t.genre = ? AND t.id <> ? AND t.is_published = 1 ORDER BY t.date_sortie DESC LIMIT ' . $limit,
            [$film['genre'], (int) $film['id']]
        );
    }

    /**
     * Actualités du site public (cloche de notifications) : nouveautés, sorties proches, tournages en cours.
     * @return array<int,array{kind:string,title:string,text:string,url:string,at:string,film:array}>
     */
    public static function news(int $limit = 8): array
    {
        $news = [];
        foreach (static::published('t.created_at >= ?', [date('Y-m-d', strtotime('-60 days'))], 't.created_at DESC', 4) as $f) {
            $news[] = ['kind' => 'Nouveau au catalogue', 'title' => $f['titre'], 'text' => $f['genre'] . ($f['date_sortie'] ? ' · ' . date('Y', strtotime($f['date_sortie'])) : ''), 'at' => $f['created_at'], 'film' => $f];
        }
        foreach (static::published('t.date_sortie BETWEEN CURDATE() AND ?', [date('Y-m-d', strtotime('+120 days'))], 't.date_sortie ASC', 3) as $f) {
            $news[] = ['kind' => 'Sortie prochaine', 'title' => $f['titre'], 'text' => 'En salles le ' . date_fr($f['date_sortie']), 'at' => (string) $f['updated_at'], 'film' => $f];
        }
        foreach (static::published("t.statut = 'en_tournage'", [], 't.date_debut_tournage DESC', 3) as $f) {
            $news[] = ['kind' => 'Tournage en cours', 'title' => $f['titre'], 'text' => 'Depuis le ' . date_fr($f['date_debut_tournage']), 'at' => (string) ($f['date_debut_tournage'] . ' 08:00:00'), 'film' => $f];
        }
        $seen = [];
        $news = array_values(array_filter($news, static function ($n) use (&$seen) {
            $key = $n['kind'] . $n['film']['id'];
            if (isset($seen[$key])) {
                return false;
            }
            return $seen[$key] = true;
        }));
        usort($news, static fn ($a, $b) => strcmp($b['at'], $a['at']));
        foreach ($news as &$n) {
            $n['url'] = url('/films/' . $n['film']['slug']);
        }
        return array_slice($news, 0, $limit);
    }

    /** Films publiés selon un critère libre (paramétré). */
    public static function published(string $where = '1=1', array $params = [], string $order = 't.date_sortie DESC', int $limit = 10): array
    {
        return Database::select(
            static::selectSql() . " WHERE t.is_published = 1 AND ($where) ORDER BY $order LIMIT $limit",
            $params
        );
    }
}
