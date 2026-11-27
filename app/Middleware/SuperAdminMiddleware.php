<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use Closure;

/** Réserve une page au super administrateur (journal d'activité, historique des utilisateurs). */
final class SuperAdminMiddleware implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (!Auth::isSuperAdmin()) {
            throw new HttpException(403, "L'historique des utilisateurs est réservé à l'administrateur de la plateforme.");
        }
        return $next($request);
    }
}
