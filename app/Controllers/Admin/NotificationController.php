<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Notification;

/**
 * Centre de notifications de l'utilisateur connecté.
 */
final class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $uid = (int) Auth::id();
        $filter = (string) $request->query('filtre', 'toutes');
        $type = (string) $request->query('type', '');

        $filters = ['t.user_id' => $uid];
        if ($filter === 'non-lues') {
            $filters['t.read_at'] = null;
        }
        if ($type !== '' && isset(Notification::TYPES[$type])) {
            $filters['t.type'] = $type;
        }

        return $this->view('admin/notifications/index', [
            'items'  => Notification::paginate(15, (int) $request->query('page', 1), '', $filters),
            'filter' => $filter,
            'type'   => $type,
            'unread' => Notification::unreadCount($uid),
            'types'  => Notification::TYPES,
        ]);
    }

    /** Ouvre une notification : la marque comme lue puis redirige vers l'élément concerné. */
    public function open(Request $request, int $id): Response
    {
        $notification = Notification::find($id);
        if ($notification === null || (int) $notification['user_id'] !== Auth::id()) {
            throw new HttpException(404);
        }
        Notification::markRead($id, (int) Auth::id());
        return $this->redirect(Notification::safeUrl($notification['url']));
    }

    public function readAll(Request $request): Response
    {
        $n = Notification::markAllRead((int) Auth::id());
        if ($request->wantsJson()) {
            return $this->json(['unread' => 0, 'updated' => $n]);
        }
        $this->success($n > 0 ? 'Toutes les notifications ont été marquées comme lues.' : 'Aucune notification non lue.');
        return $this->back('/admin/notifications');
    }

    public function clear(Request $request): Response
    {
        $n = Notification::deleteRead((int) Auth::id());
        $this->success($n > 0 ? "{$n} notification(s) lue(s) supprimée(s)." : 'Aucune notification lue à supprimer.');
        return $this->redirect('/admin/notifications');
    }

    /** Interrogation périodique (JSON) : compteur + nouvelles notifications depuis le dernier identifiant connu. */
    public function poll(Request $request): Response
    {
        $uid = (int) Auth::id();
        $after = max(0, (int) $request->query('after', 0));
        $items = array_map(static fn (array $n) => [
            'id'    => (int) $n['id'],
            'title' => $n['title'],
            'body'  => $n['body'],
            'icon'  => $n['icon'],
            'color' => $n['color'],
            'time'  => time_ago($n['created_at']),
            'url'   => url('/admin/notifications/' . $n['id']),
        ], $after > 0 ? Notification::newerThan($uid, $after) : []);

        return $this->json([
            'unread' => Notification::unreadCount($uid),
            'items'  => $items,
        ])->withHeader('Cache-Control', 'no-store');
    }
}
