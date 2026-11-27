<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Acteur;
use App\Models\Film;
use App\Models\LieuTournage;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $featured = Film::published('t.is_featured = 1', [], 't.date_sortie DESC', 5);
        if ($featured === []) {
            $featured = Film::published('1=1', [], 't.created_at DESC', 3);
        }

        // Section « Comédie & Drame » : deux films par genre
        $totals = array_column(Film::genres(), 'total', 'genre');
        $genreRows = [];
        foreach (['Comédie', 'Drame'] as $genre) {
            $films = Film::published('t.genre = ?', [$genre], 't.date_sortie DESC', 2);
            if ($films !== []) {
                $genreRows[$genre] = ['films' => $films, 'total' => (int) ($totals[$genre] ?? count($films))];
            }
        }

        return $this->view('front/home', [
            'genreRows' => $genreRows,
            'featured'  => $featured,
            'affiche'   => Film::published("t.statut = 'sorti'", [], 't.date_sortie DESC', 12),
            'afficheTotal' => Film::count(['t.statut' => 'sorti', 't.is_published' => 1]),
            'upcoming'  => Film::published(
                "t.statut IN ('en_preparation','en_tournage','post_production') OR t.date_sortie > CURDATE()",
                [],
                'COALESCE(t.date_sortie, t.date_debut_tournage) ASC',
                10
            ),
            'acteurs'   => Acteur::popular(12),
            'lieux'     => Database::select(
                'SELECT t.*, (SELECT COUNT(*) FROM scenes s WHERE s.lieu_tournage_id = t.id) AS nb_scenes
                 FROM lieux_tournage t ORDER BY nb_scenes DESC LIMIT 6'
            ),
            'genres'    => Film::genres(),
            'stats'     => [
                'films'   => Film::count(['t.is_published' => 1]),
                'acteurs' => Acteur::count(),
                'lieux'   => LieuTournage::count(),
                'scenes'  => (int) Database::scalar(
                    'SELECT COUNT(*) FROM scenes s JOIN films f ON f.id = s.film_id WHERE f.is_published = 1'
                ),
            ],
        ]);
    }

    public function search(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $raw = $request->query('genres', []);
        $selected = array_values(array_unique(array_filter(array_map(static fn ($v) => trim((string) $v), is_array($raw) ? $raw : explode(',', (string) $raw)))));
        $results = ['films' => [], 'acteurs' => [], 'lieux' => []];

        // Films : texte saisi et/ou catégories choisies
        if (mb_strlen($q) >= 2 || $selected !== []) {
            $where = [];
            $params = [];
            if (mb_strlen($q) >= 2) {
                $like = '%' . $q . '%';
                $where[] = '(t.titre LIKE ? OR t.genre LIKE ? OR t.synopsis LIKE ?)';
                array_push($params, $like, $like, $like);
            }
            if ($selected !== []) {
                $where[] = 't.genre IN (' . implode(', ', array_fill(0, count($selected), '?')) . ')';
                array_push($params, ...$selected);
            }
            $results['films'] = Film::published(implode(' AND ', $where), $params, 't.date_sortie DESC', 24);
        }

        if (mb_strlen($q) >= 2) {
            $like = '%' . $q . '%';
            $results['acteurs'] = Database::select(
                "SELECT t.*, CONCAT(t.prenoms, ' ', t.nom) AS nom_complet,
                        (SELECT COUNT(*) FROM jouer j WHERE j.acteur_id = t.id) AS nb_films
                 FROM acteurs t WHERE CONCAT(t.prenoms, ' ', t.nom) LIKE ? OR t.nationalite LIKE ?
                 ORDER BY t.nom LIMIT 12",
                [$like, $like]
            );
            $results['lieux'] = Database::select(
                'SELECT * FROM lieux_tournage WHERE nom_lieu LIKE ? OR ville LIKE ? OR pays LIKE ? ORDER BY nom_lieu LIMIT 8',
                [$like, $like, $like]
            );
        }

        return $this->view('front/search', [
            'q'       => $q,
            'selectedGenres' => $selected,
            'results' => $results,
            'total'   => count($results['films']) + count($results['acteurs']) + count($results['lieux']),
            'genres'  => Film::genres(),
        ]);
    }

    public function offline(Request $request): Response
    {
        return $this->view('front/offline');
    }

    /** Page « À propos » : ce que présente le site, illustrée par nos lieux et nos films. */
    public function about(Request $request): Response
    {
        // Les lieux qui ont une photo (téléversée ou déjà trouvée) passent en premier pour illustrer la page
        $lieux = Database::select(
            'SELECT t.*, (SELECT COUNT(*) FROM scenes s WHERE s.lieu_tournage_id = t.id) AS nb_scenes
             FROM lieux_tournage t ORDER BY nb_scenes DESC'
        );
        foreach ($lieux as &$lieu) {
            $lieu['photo'] = !empty($lieu['image']) ? $lieu['image'] : \App\Support\PlaceImage::cached($lieu);
        }
        unset($lieu);
        // Chaque photo n'apparaît qu'une fois (plusieurs lieux d'une même ville partagent la photo de la ville)
        $unique = $others = $seen = [];
        foreach ($lieux as $lieu) {
            if (!empty($lieu['photo']) && !isset($seen[$lieu['photo']])) {
                $seen[$lieu['photo']] = true;
                $unique[] = $lieu;
            } else {
                $others[] = $lieu;
            }
        }
        $lieux = array_merge($unique, $others);

        return $this->view('front/about', [
            'lieux'  => array_slice($lieux, 0, 9),
            'films'  => Film::published('1=1', [], 't.date_sortie DESC', 6),
            'stats'  => [
                'films'   => Film::count(['t.is_published' => 1]),
                'acteurs' => Acteur::count(),
                'lieux'   => LieuTournage::count(),
                'scenes'  => (int) Database::scalar(
                    'SELECT COUNT(*) FROM scenes s JOIN films f ON f.id = s.film_id WHERE f.is_published = 1'
                ),
            ],
        ]);
    }
}
