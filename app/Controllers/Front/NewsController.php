<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Support\NewsSeen;

/** Actualités de la cloche : enregistre celles que le visiteur a consultées. */
final class NewsController extends Controller
{
    public function seen(Request $request): Response
    {
        $keys = $request->input('keys', []);
        NewsSeen::mark(is_array($keys) ? array_map('strval', $keys) : explode(',', (string) $keys));
        return Response::json(['ok' => true]);
    }
}