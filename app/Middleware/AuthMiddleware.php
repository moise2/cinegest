<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use Closure;

final class AuthMiddleware implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (!Auth::check()) {
            // Requête automatique ou JSON : réponse 401 que le navigateur sait traiter
            if ($request->wantsJson() || $request->header('X-Background') === '1') {
                return Response::json(['expired' => true, 'redirect' => url('/connexion')], 401);
            }
            if ($request->isGet()) {
                Session::set('url.intended', $request->fullUrl());
            }
            Session::flash('warning', 'Veuillez vous connecter pour accéder à cet espace.');
            return Response::redirect(url('/connexion'));
        }

        // Double authentification imposée par la politique de sécurité
        $user = Auth::user();
        // (s'applique à l'équipe du back-office ; les membres du site public n'y sont pas soumis)
        if (Config::get('security.force_2fa') && !(int) $user['two_factor_enabled'] && Auth::isStaff()
            && !str_starts_with($request->path, '/admin/profil')) {
            Session::flash('warning', 'La double authentification est obligatoire. Activez-la pour continuer.');
            return Response::redirect(url('/admin/profil?tab=securite'));
        }

        return $next($request);
    }
}
