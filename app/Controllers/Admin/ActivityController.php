<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\ActivityLog;
use App\Models\User;

final class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [];
        $action = (string) $request->query('action', '');
        $user = (int) $request->query('user', 0);
        if ($action !== '' && isset(ActivityLog::ACTIONS[$action])) {
            $filters['t.action'] = $action;
        }
        if ($user > 0) {
            $filters['t.user_id'] = $user;
        }

        return $this->view('admin/logs/index', [
            'items'   => ActivityLog::paginate(20, (int) $request->query('page', 1), trim((string) $request->query('q', '')), $filters),
            'users'   => User::options('t.name'),
            'actions' => ActivityLog::ACTIONS,
        ]);
    }

    /** Historique complet d'un utilisateur (réservé au super administrateur). */
    public function user(Request $request, int $id): Response
    {
        $account = User::findOrFail($id);
        $filters = ['t.user_id' => $id];

        $action = (string) $request->query('action', '');
        if ($action !== '' && isset(ActivityLog::ACTIONS[$action])) {
            $filters['t.action'] = $action;
        }
        $periods = ['7' => '7 derniers jours', '30' => '30 derniers jours', '90' => '3 derniers mois', '365' => '12 derniers mois'];
        $period = (string) $request->query('periode', '');
        if (isset($periods[$period])) {
            $filters['t.created_at >='] = date('Y-m-d 00:00:00', strtotime('-' . (int) $period . ' days'));
        }

        // Synthèse : actions par type, première / dernière activité, adresses IP utilisées
        $byAction = [];
        foreach (Database::select('SELECT action, COUNT(*) AS n FROM activity_logs WHERE user_id = ? GROUP BY action', [$id]) as $row) {
            $byAction[$row['action']] = (int) $row['n'];
        }
        $span = Database::first('SELECT MIN(created_at) AS first_at, MAX(created_at) AS last_at, COUNT(DISTINCT ip) AS ips FROM activity_logs WHERE user_id = ?', [$id]);
        $roles = Database::select('SELECT r.name, r.color FROM roles r JOIN user_role ur ON ur.role_id = r.id WHERE ur.user_id = ?', [$id]);

        return $this->view('admin/logs/user', [
            'account'  => $account,
            'roles'    => $roles,
            'items'    => ActivityLog::paginate(25, (int) $request->query('page', 1), trim((string) $request->query('q', '')), $filters),
            'actions'  => ActivityLog::ACTIONS,
            'byAction' => $byAction,
            'total'    => array_sum($byAction),
            'span'     => $span ?? [],
            'periods'  => $periods,
            'action'   => $action,
            'period'   => $period,
            'q'        => trim((string) $request->query('q', '')),
        ]);
    }
}
