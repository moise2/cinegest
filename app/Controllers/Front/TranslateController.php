<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Support\Translator;

final class TranslateController extends Controller
{
    /** Traduit un lot de textes de la page (appelé en arrière-plan par le sélecteur de langue). */
    public function translate(Request $request): Response
    {
        $lang = (string) $request->input('lang', '');
        $texts = $request->input('texts', []);
        if (!isset(Translator::LANGS[$lang]) || !is_array($texts)) {
            return Response::json(['message' => 'Langue ou textes invalides.'], 422);
        }
        $texts = array_slice(array_map(static fn ($t) => mb_substr((string) $t, 0, 2000), array_values($texts)), 0, 150);

        [$translations, $ok] = Translator::translate($texts, $lang);
        return Response::json(['translations' => $translations, 'complete' => $ok], $ok ? 200 : 207);
    }
}
