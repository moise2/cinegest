<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use Closure;

/**
 * Usage : ->middleware('can:films.edit') ou 'can:films.edit,films.create' (au moins une).
 */
final class PermissionMiddleware implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (!Auth::check()) {
            return Response::redirect(url('/connexion'));
        }
        if ($params !== [] && !Auth::canAny(...$params)) {
            throw new HttpException(403);
        }
        return $next($request);
    }
}
