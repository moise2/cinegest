<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use Closure;

final class CsrfMiddleware implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (!$request->isGet()) {
            $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
            if (!Csrf::verify($token)) {
                throw new HttpException(419);
            }
        }
        return $next($request);
    }
}
