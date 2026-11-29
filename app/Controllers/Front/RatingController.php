<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Film;

/** Notes du public : un utilisateur connecté note une production sortie (1 à 5 étoiles). */
final class RatingController extends Controller
{
    public function rate(Request $request, int $id): Response
    {
        $film = Database::first('SELECT id, slug, statut, type_production FROM films WHERE id = ? AND is_published = 1', [$id])
            ?? throw new HttpException(404, "Cette production n'existe pas.");
        if ($film['statut'] !== 'sorti') {
            throw new HttpException(403, 'Les notes ouvrent à la sortie.');
        }
        $note = (int) $request->input('note', 0);
        if ($note < 0 || $note > 5) {
            throw new HttpException(422, 'La note doit être comprise entre 1 et 5.');
        }
        Film::rate((int) Auth::id(), $id, $note);

        if ($request->wantsJson()) {
            return Response::json(['ok' => true, 'mine' => $note ?: null] + Film::rating($id));
        }
        $this->success($note ? 'Merci, votre note a été enregistrée.' : 'Votre note a été retirée.');
        return Response::redirect(Film::production($film) . '#avis');
    }
}