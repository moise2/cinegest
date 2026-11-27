<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\ActivityLog;
use App\Models\Favori;
use App\Models\User;
use App\Support\Upload;

/**
 * Espace personnel sur le site public : profil, favoris (films, acteurs), sécurité.
 * Ouvert à tout compte connecté ; c'est l'espace principal des membres (rôle Lecteur).
 */
final class AccountController extends Controller
{
    /** Guide de l'utilisateur, en Word ou en PDF. */
    public function guide(Request $request): Response
    {
        $doc = \App\Support\Export\GuideDocument::make('member', \App\Support\Guide::member(), [], false, 'Membre du site', '');
        return \App\Controllers\Admin\GuideController::deliver($doc, (string) $request->query('format', 'pdf'));
    }

    public function show(Request $request): Response
    {
        $user = Auth::user();
        $id = (int) $user['id'];
        $tab = (string) $request->query('onglet', 'apercu');

        $films = Favori::films($id);
        $favIds = array_map(static fn ($f) => (int) $f['id'], $films);

        // Avancement des tournages de mes films (scènes tournées ou montées / total)
        $progress = [];
        if ($favIds) {
            foreach (\App\Core\Database::select(
                'SELECT film_id, COUNT(*) AS total, SUM(statut IN (\'tournee\', \'montee\')) AS faites FROM scenes WHERE film_id IN (' . implode(',', $favIds) . ') GROUP BY film_id'
            ) as $row) {
                $progress[(int) $row['film_id']] = [(int) $row['faites'], (int) $row['total']];
            }
        }

        // Suggestions : mêmes genres que mes favoris, films que je n'ai pas encore ajoutés
        $genres = array_values(array_unique(array_column($films, 'genre')));
        $where = $favIds ? 't.id NOT IN (' . implode(',', $favIds) . ')' : '1 = 1';
        $params = [];
        if ($genres) {
            $where .= ' AND t.genre IN (' . implode(',', array_fill(0, count($genres), '?')) . ')';
            $params = $genres;
        }
        $suggestions = \App\Models\Film::published($where, $params, 't.is_featured DESC, t.date_sortie DESC', 4);
        if (count($suggestions) < 4) {
            $more = \App\Models\Film::published($favIds ? 't.id NOT IN (' . implode(',', $favIds) . ')' : '1 = 1', [], 't.is_featured DESC, t.date_sortie DESC', 8);
            foreach ($more as $m) {
                if (count($suggestions) >= 4) {
                    break;
                }
                if (!in_array((int) $m['id'], array_map(static fn ($x) => (int) $x['id'], $suggestions), true)) {
                    $suggestions[] = $m;
                }
            }
        }

        return $this->view('front/account/show', [
            'user'        => $user,
            'roles'       => Auth::roles(),
            'staff'       => Auth::isStaff(),
            'tab'         => in_array($tab, ['apercu', 'films', 'acteurs', 'profil', 'securite', 'guide'], true) ? $tab : 'apercu',
            'films'       => $films,
            'acteurs'     => Favori::acteurs($id),
            'progress'    => $progress,
            'suggestions' => $suggestions,
        ]);
    }

    public function update(Request $request): Response
    {
        $user = Auth::user();
        $data = $this->validate($request, [
            'name'  => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email,' . $user['id'],
            'phone' => 'nullable|string|max:40',
        ], ['name' => 'Nom complet', 'email' => 'Adresse e-mail', 'phone' => 'Téléphone']);

        $data['email'] = mb_strtolower($data['email']);
        if ($path = Upload::image($request->file('avatar'), 'avatar', 'avatars', 2048)) {
            Upload::delete($user['avatar']);
            $data['avatar'] = $path;
        }
        User::update((int) $user['id'], $data);
        ActivityLog::record('update', 'Mise à jour du profil (espace membre)', 'users', (int) $user['id']);
        $this->success('Votre profil a été mis à jour.');
        return $this->redirect('/mon-compte?onglet=profil');
    }

    public function password(Request $request): Response
    {
        $user = Auth::user();
        $data = $this->validate($request, [
            'current_password' => 'required|string',
            'password'         => 'required|strong_password|confirmed',
        ], ['current_password' => 'Mot de passe actuel', 'password' => 'Nouveau mot de passe']);

        if (!password_verify($data['current_password'], $user['password'])) {
            throw ValidationException::withMessage('current_password', 'Le mot de passe actuel est incorrect.');
        }
        User::update((int) $user['id'], ['password' => password_hash($data['password'], PASSWORD_DEFAULT)]);
        Session::regenerate();
        ActivityLog::record('security', 'Mot de passe modifié (espace membre)', 'users', (int) $user['id']);
        $this->success('Votre mot de passe a été modifié.');
        return $this->redirect('/mon-compte?onglet=securite');
    }

    /** Ajoute / retire un film ou un acteur des favoris (formulaire classique ou appel en arrière-plan). */
    public function favorite(Request $request): Response
    {
        $type = (string) $request->input('type', '');
        $itemId = (int) $request->input('id', 0);
        if (!in_array($type, Favori::TYPES, true) || $itemId <= 0) {
            throw new HttpException(400);
        }
        // L'élément doit exister (film publié ou acteur)
        $exists = $type === 'film'
            ? \App\Core\Database::scalar('SELECT COUNT(*) FROM films WHERE id = ? AND is_published = 1', [$itemId])
            : \App\Core\Database::scalar('SELECT COUNT(*) FROM acteurs WHERE id = ?', [$itemId]);
        if (!(int) $exists) {
            throw new HttpException(404, 'Cet élément est introuvable.');
        }
        $on = Favori::toggle((int) Auth::id(), $type, $itemId);

        if ($request->wantsJson()) {
            return Response::json(['favorite' => $on]);
        }
        $this->success($on ? 'Ajouté à vos favoris.' : 'Retiré de vos favoris.');
        return Response::redirect(previous_url());
    }
}
