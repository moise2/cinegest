<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\ActivityLog;
use App\Models\Contrat;
use App\Support\Lists;

final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $kpis = Database::first(
            "SELECT
                (SELECT COUNT(*) FROM films) AS films,
                (SELECT COUNT(*) FROM films WHERE statut = 'en_tournage') AS films_tournage,
                (SELECT COUNT(*) FROM acteurs) AS acteurs,
                (SELECT COUNT(*) FROM techniciens) AS techniciens,
                (SELECT COUNT(*) FROM equipes_techniques) AS equipes,
                (SELECT COUNT(*) FROM scenes) AS scenes,
                (SELECT COUNT(*) FROM scenes WHERE statut = 'a_tourner') AS scenes_a_tourner,
                (SELECT COUNT(*) FROM lieux_tournage) AS lieux,
                (SELECT COUNT(*) FROM contrats WHERE statut IN ('signe','en_cours')) AS contrats_actifs,
                (SELECT COUNT(*) FROM contrats) AS contrats,
                (SELECT COALESCE(SUM(budget), 0) FROM films WHERE statut <> 'annule') AS budget_total,
                (SELECT COUNT(*) FROM users WHERE is_active = 1) AS users"
        ) ?? [];

        // Contrats par mois (12 derniers mois)
        $start = date('Y-m-01', strtotime('-11 months'));
        $rows = Database::select(
            "SELECT DATE_FORMAT(date_debut, '%Y-%m') AS mois,
                    SUM(acteur_id IS NOT NULL) AS acteurs, SUM(technicien_id IS NOT NULL) AS techniciens
             FROM contrats WHERE date_debut >= ? GROUP BY mois",
            [$start]
        );
        $byMonth = array_column($rows, null, 'mois');
        $months = ['labels' => [], 'acteurs' => [], 'techniciens' => []];
        for ($i = 11; $i >= 0; $i--) {
            $key = date('Y-m', strtotime("-$i months", strtotime(date('Y-m-01'))));
            $months['labels'][] = MOIS_COURTS_FR[(int) substr($key, 5, 2)] . ' ' . substr($key, 2, 2);
            $months['acteurs'][] = (int) ($byMonth[$key]['acteurs'] ?? 0);
            $months['techniciens'][] = (int) ($byMonth[$key]['techniciens'] ?? 0);
        }

        $genres = Database::select('SELECT genre, COUNT(*) AS total FROM films GROUP BY genre ORDER BY total DESC LIMIT 6');
        $budgets = Database::select(
            "SELECT titre, budget FROM films WHERE budget IS NOT NULL AND statut <> 'annule' ORDER BY budget DESC LIMIT 7"
        );
        $statuts = Database::select('SELECT statut, COUNT(*) AS total FROM films GROUP BY statut');
        $statutsData = [];
        foreach ($statuts as $s) {
            $statutsData[] = ['label' => Lists::label(Lists::FILM_STATUTS, $s['statut']), 'total' => (int) $s['total']];
        }

        $scenesProgress = Database::first(
            "SELECT COUNT(*) AS total, SUM(statut <> 'a_tourner') AS faites FROM scenes"
        ) ?? ['total' => 0, 'faites' => 0];

        return $this->view('admin/dashboard', [
            'kpis'       => $kpis,
            'masse'      => Contrat::masseSalariale(),
            'progress'   => (int) $scenesProgress['total'] > 0
                ? (int) round(100 * (int) $scenesProgress['faites'] / (int) $scenesProgress['total'])
                : 0,
            'charts'     => [
                'months'  => $months,
                'genres'  => ['labels' => array_column($genres, 'genre'), 'series' => array_map('intval', array_column($genres, 'total'))],
                'budgets' => ['labels' => array_column($budgets, 'titre'), 'series' => array_map('floatval', array_column($budgets, 'budget'))],
                'statuts' => ['labels' => array_column($statutsData, 'label'), 'series' => array_column($statutsData, 'total')],
                'currency' => (string) config('app.currency'),
            ],
            'recentFilms' => Database::select(
                'SELECT f.*, (SELECT COUNT(*) FROM jouer j WHERE j.film_id = f.id) AS nb_acteurs
                 FROM films f ORDER BY f.created_at DESC, f.id DESC LIMIT 6'
            ),
            'upcomingScenes' => Database::select(
                "SELECT s.*, f.titre AS film_titre, l.nom_lieu, l.ville FROM scenes s
                 JOIN films f ON f.id = s.film_id JOIN lieux_tournage l ON l.id = s.lieu_tournage_id
                 WHERE s.statut = 'a_tourner' AND s.date_tournage >= CURDATE()
                 ORDER BY s.date_tournage ASC LIMIT 6"
            ),
            'topActeurs' => Database::select(
                "SELECT a.id, a.nom, a.prenoms, a.photo, a.nationalite, COUNT(j.film_id) AS nb_films
                 FROM acteurs a JOIN jouer j ON j.acteur_id = a.id
                 GROUP BY a.id, a.nom, a.prenoms, a.photo, a.nationalite ORDER BY nb_films DESC LIMIT 5"
            ),
            'activity'   => can('logs.view') ? ActivityLog::latest(7) : [],
        ]);
    }
}
