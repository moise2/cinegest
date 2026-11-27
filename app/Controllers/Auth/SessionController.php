<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Session;

/**
 * Maintien de la session : appelé par le navigateur lorsque l'utilisateur est réellement actif
 * sur la page (frappe, clics) ou lorsqu'il choisit « Rester connecté ».
 */
final class SessionController extends Controller
{
    public function ping(): Response
    {
        [$idle, $max] = Session::remaining() ?? [0, 0];
        return Response::json(['ok' => true, 'idle' => $idle, 'max' => $max]);
    }
}
