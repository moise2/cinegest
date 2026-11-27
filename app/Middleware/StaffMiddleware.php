<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use Closure;

/**
 * Réserve le back-office à l'équipe : les comptes « membres » (ex. Lecteur)
 * sont redirigés vers leur espace sur le site public.
 */
final class StaffMiddleware implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (Auth::check() && !Auth::isStaff()) {
            if ($request->wantsJson()) {
                return Response::json(['message' => 'Accès réservé à l\'équipe de production.'], 403);
            }
            Session::flash('warning', 'Le back-office est réservé à l\'équipe de production. Voici votre espace personnel.');
            return Response::redirect(url('/mon-compte'));
        }
        return $next($request);
    }
}
