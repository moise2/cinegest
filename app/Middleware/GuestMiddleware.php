<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use Closure;

final class GuestMiddleware implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (Auth::check()) {
            return Response::redirect(url(Auth::can('dashboard.view') ? '/admin' : '/'));
        }
        return $next($request);
    }
}
