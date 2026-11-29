<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Film extends Model
{
    protected static string $table = 'films';
    protected static array $fillable = [
        'titre', 'slug', 'genre', 'type_production', 'synopsis', 'themes', 'duree', 'budget', 'date_debut_tournage', 'date_sortie',
        'statut', 'affiche', 'bande_annonce_url', 'is_published', 'is_featured',
    ];
    protected static array $searchable = ['t.titre', 't.genre', 't.synopsis'];
    protected static string $defaultOrder = 't.created_at DESC, t.id DESC';

    protected static function selectSql(): string
    {
        return 'SELECT t.*,
                    (SELECT COUNT(*) FROM scenes s WHERE s.film_id = t.id) AS nb_scenes,
                    (SELECT COUNT(*) FROM jouer j WHERE j.film_id = t.id) AS nb_acteurs,
                    (SELECT ROUND(AVG(n.note), 1) FROM notes n WHERE n.film_id = t.id) AS note_moyenne,
                    (SELECT COUNT(*) FROM notes n WHERE n.film_id = t.id) AS nb_notes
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
            "SELECT a.*, CONCAT(a.prenoms, ' ', a.nom) AS nom_complet, j.nom_personnage, j.type_role, j.description_personnage,
                    (SELECT COUNT(*) FROM apparaitre ap JOIN scenes sc ON sc.id = ap.scene_id
                      WHERE ap.acteur_id = a.id AND sc.film_id = j.film_id) AS nb_scenes
             FROM jouer j JOIN acteurs a ON a.id = j.acteur_id
             WHERE j.film_id = ?
             ORDER BY FIELD(j.type_role, 'principal', 'secondaire', 'voix', 'cameo', 'figuration'), a.nom",
            [$id]
        );
    }

    public static function addCasting(int $filmId, int $acteurId, string $personnage, string $typeRole, ?string $description = null): void
    {
        Database::execute(
            'INSERT INTO jouer (film_id, acteur_id, nom_personnage, type_role, description_personnage) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE nom_personnage = VALUES(nom_personnage), type_role = VALUES(type_role), description_personnage = VALUES(description_personnage)',
            [$filmId, $acteurId, $personnage, $typeRole, $description]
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

    /** Acteurs présents dans chaque scène du film : [scene_id => [acteurs…]] (avec le personnage joué). */
    public static function sceneActors(int $id): array
    {
        $out = [];
        foreach (Database::select(
            'SELECT ap.scene_id, a.id, a.prenoms, a.nom, a.photo, j.nom_personnage
             FROM apparaitre ap
             JOIN scenes s ON s.id = ap.scene_id
             JOIN acteurs a ON a.id = ap.acteur_id
             LEFT JOIN jouer j ON j.acteur_id = a.id AND j.film_id = s.film_id
             WHERE s.film_id = ?
             ORDER BY a.nom',
            [$id]
        ) as $row) {
            $out[(int) $row['scene_id']][] = $row;
        }
        return $out;
    }

    /** Générique technique : techniciens des équipes affectées au film, par département. */
    public static function crew(int $id): array
    {
        $out = [];
        foreach (Database::select(
            'SELECT e.id AS equipe_id, e.nom_equipe, e.departement, t.prenoms, t.nom, t.specialite
             FROM travailler_sur ts
             JOIN equipes_techniques e ON e.id = ts.equipe_id
             LEFT JOIN techniciens t ON t.equipe_id = e.id
             WHERE ts.film_id = ?
             ORDER BY e.departement, e.nom_equipe, t.nom',
            [$id]
        ) as $row) {
            $key = (int) $row['equipe_id'];
            $out[$key] ??= ['nom_equipe' => $row['nom_equipe'], 'departement' => $row['departement'], 'membres' => []];
            if ($row['nom'] !== null) {
                $out[$key]['membres'][] = $row;
            }
        }
        return array_values($out);
    }

    /**
     * Saisons d'une série avec leurs épisodes et les personnages présents dans chaque épisode.
     * @return array<int, array> saisons, chacune avec une clé « episodes »
     */
    public static function saisons(int $id): array
    {
        $saisons = Database::select('SELECT * FROM saisons WHERE film_id = ? ORDER BY numero', [$id]);
        if (!$saisons) {
            return [];
        }
        $episodes = Database::select(
            'SELECT e.* FROM episodes e JOIN saisons s ON s.id = e.saison_id WHERE s.film_id = ? ORDER BY s.numero, e.numero',
            [$id]
        );
        $people = [];
        foreach (Database::select(
            'SELECT ea.episode_id, a.id, a.prenoms, a.nom, j.nom_personnage
             FROM episode_acteur ea
             JOIN episodes e ON e.id = ea.episode_id
             JOIN saisons s ON s.id = e.saison_id
             JOIN acteurs a ON a.id = ea.acteur_id
             LEFT JOIN jouer j ON j.acteur_id = a.id AND j.film_id = s.film_id
             WHERE s.film_id = ?
             ORDER BY FIELD(j.type_role, \'principal\', \'secondaire\', \'voix\', \'cameo\', \'figuration\'), a.nom',
            [$id]
        ) as $row) {
            $people[(int) $row['episode_id']][] = $row;
        }
        $bySaison = [];
        foreach ($episodes as $e) {
            $e['acteurs'] = $people[(int) $e['id']] ?? [];
            $bySaison[(int) $e['saison_id']][] = $e;
        }
        foreach ($saisons as &$sa) {
            $sa['episodes'] = $bySaison[(int) $sa['id']] ?? [];
        }
        return $saisons;
    }

    public static function addSaison(int $filmId, int $numero, ?string $titre, ?int $annee, ?string $synopsis): void
    {
        Database::execute(
            'INSERT INTO saisons (film_id, numero, titre, annee, synopsis) VALUES (?, ?, ?, ?, ?)',
            [$filmId, $numero, $titre, $annee, $synopsis]
        );
    }

    public static function addEpisode(int $saisonId, array $data, array $acteurIds): void
    {
        $id = Database::insert('episodes', [
            'saison_id'      => $saisonId,
            'numero'         => $data['numero'],
            'titre'          => $data['titre'],
            'resume'         => $data['resume'] ?: null,
            'duree'          => $data['duree'] ?: null,
            'date_diffusion' => $data['date_diffusion'] ?: null,
            'realisateur'    => $data['realisateur'] ?: null,
            'statut'         => $data['statut'],
        ]);
        foreach ($acteurIds as $a) {
            Database::execute('INSERT IGNORE INTO episode_acteur (episode_id, acteur_id) VALUES (?, ?)', [$id, (int) $a]);
        }
    }

    public static function production(array $film): string
    {
        return url(($film['type_production'] ?? 'film') === 'serie' ? '/series/' . $film['slug'] : '/films/' . $film['slug']);
    }
    /** Note du public : moyenne, nombre d'avis et répartition par nombre d'étoiles. */
    public static function rating(int $id): array
    {
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach (Database::select('SELECT note, COUNT(*) AS n FROM notes WHERE film_id = ? GROUP BY note', [$id]) as $row) {
            $dist[(int) $row['note']] = (int) $row['n'];
        }
        $count = array_sum($dist);
        $avg = $count ? round(array_sum(array_map(static fn ($k, $v) => $k * $v, array_keys($dist), $dist)) / $count, 1) : null;
        return ['avg' => $avg, 'count' => $count, 'dist' => $dist];
    }

    public static function userRating(int $userId, int $id): ?int
    {
        $note = Database::scalar('SELECT note FROM notes WHERE user_id = ? AND film_id = ?', [$userId, $id]);
        return $note === null || $note === false ? null : (int) $note;
    }

    /** Enregistre (1 à 5), modifie ou retire (0) la note d'un utilisateur. */
    public static function rate(int $userId, int $id, int $note): void
    {
        if ($note === 0) {
            Database::execute('DELETE FROM notes WHERE user_id = ? AND film_id = ?', [$userId, $id]);
            return;
        }
        Database::execute(
            'INSERT INTO notes (user_id, film_id, note) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE note = VALUES(note), updated_at = NOW()',
            [$userId, $id, $note]
        );
    }

    /**
     * Aperçu (teaser) généré à partir de la fiche : photos des lieux de tournage, accroche,
     * têtes d'affiche, quelques scènes et carton final.
     */
    public static function teaser(array $film, array $casting, array $scenes, array $lieux, array $saisons = []): array
    {
        // Série : les épisodes tiennent lieu de scènes
        $label = 'Scène';
        if (!$scenes && $saisons) {
            $label = 'Épisode';
            foreach ($saisons as $sa) {
                foreach ($sa['episodes'] as $ep) {
                    $scenes[] = ['numero' => (count($saisons) > 1 ? 'S' . $sa['numero'] . ' · ' : '') . $ep['numero'], 'intitule' => $ep['titre'], 'description' => $ep['resume']];
                }
            }
        }
        $photos = [];
        $fond = 'uploads/films/fonds/' . $film['slug'] . '.jpg';
        if (is_file(BASE_PATH . '/public/' . $fond)) {
            $photos[] = ['src' => url($fond), 'lieu' => ''];
        }
        foreach ($lieux as $l) {
            $src = !empty($l['image']) ? url($l['image']) : \App\Support\PlaceImage::cached($l);
            if ($src) {
                $photos[] = ['src' => $src, 'lieu' => $l['nom_lieu'] . ', ' . $l['ville']];
            }
        }
        $synopsis = trim((string) strtok((string) $film['synopsis'], "\n"));
        preg_match('/^.+?[.!?…](?=\s|$)/u', $synopsis, $m);
        $accroche = $m[0] ?? str_limit($synopsis, 160);

        $cast = array_slice(array_values(array_filter($casting, static fn ($a) => $a['type_role'] === 'principal')), 0, 3);
        if (!$cast) {
            $cast = array_slice($casting, 0, 3);
        }
        $picked = [];
        if ($scenes) {
            $n = count($scenes);
            foreach (array_unique([0, intdiv($n, 2), $n - 1]) as $i) {
                $picked[] = $scenes[$i];
            }
        }

        $serie = ($film['type_production'] ?? 'film') === 'serie';
        $date = $film['date_sortie'] ? date_fr($film['date_sortie']) : null;
        $final = match ($film['statut']) {
            'sorti'           => $serie ? 'Disponible' . ($date ? ' depuis le ' . $date : '') : 'Sorti le ' . $date,
            'en_tournage'     => 'Actuellement en tournage' . ($date ? ' · ' . ($serie ? 'diffusion prévue le ' : 'sortie prévue le ') . $date : ''),
            'post_production' => 'En post-production' . ($date ? ' · ' . ($serie ? 'diffusion le ' : 'sortie le ') . $date : ''),
            'en_preparation'  => 'Prochainement' . ($date ? ' · ' . $date : ''),
            default           => \App\Support\Lists::label(\App\Support\Lists::FILM_STATUTS, $film['statut']),
        };

        return [
            'photos'   => $photos,
            'accroche' => $accroche,
            'cast'     => $cast,
            'scenes'   => $picked,
            'final'    => $final,
            'type'     => \App\Support\Lists::label(\App\Support\Lists::TYPE_PRODUCTIONS, $film['type_production'] ?? 'film'),
            'label'    => $label,
        ];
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
        // Les actualités déjà consultées (sur ce navigateur ou sur le compte) ne sont plus proposées
        $seenKeys = \App\Support\NewsSeen::keys();
        foreach (static::published('t.created_at >= ?', [date('Y-m-d', strtotime('-60 days'))], 't.created_at DESC', 4) as $f) {
            $news[] = ['key' => 'new-' . $f['id'], 'kind' => (($f['type_production'] ?? 'film') === 'serie' ? 'Nouvelle série' : 'Nouveau au catalogue'), 'title' => $f['titre'], 'text' => $f['genre'] . ($f['date_sortie'] ? ' · ' . date('Y', strtotime($f['date_sortie'])) : ''), 'at' => $f['created_at'], 'film' => $f];
        }
        foreach (static::published('t.date_sortie BETWEEN CURDATE() AND ?', [date('Y-m-d', strtotime('+120 days'))], 't.date_sortie ASC', 3) as $f) {
            $news[] = ['key' => 'release-' . $f['id'], 'kind' => 'Sortie prochaine', 'title' => $f['titre'], 'text' => (($f['type_production'] ?? 'film') === 'serie' ? 'Première diffusion le ' : 'En salles le ') . date_fr($f['date_sortie']), 'at' => (string) $f['updated_at'], 'film' => $f];
        }
        foreach (static::published("t.statut = 'en_tournage'", [], 't.date_debut_tournage DESC', 3) as $f) {
            $news[] = ['key' => 'shoot-' . $f['id'], 'kind' => 'Tournage en cours', 'title' => $f['titre'], 'text' => 'Depuis le ' . date_fr($f['date_debut_tournage']), 'at' => (string) ($f['date_debut_tournage'] . ' 08:00:00'), 'film' => $f];
        }
        $seen = [];
        $news = array_values(array_filter($news, static function ($n) use (&$seen) {
            $key = $n['kind'] . $n['film']['id'];
            if (isset($seen[$key])) {
                return false;
            }
            return $seen[$key] = true;
        }));
        $news = array_values(array_filter($news, static fn ($n) => !in_array($n['key'], $seenKeys, true)));
        usort($news, static fn ($a, $b) => strcmp($b['at'], $a['at']));
        foreach ($news as &$n) {
            $n['url'] = static::production($n['film']);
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
