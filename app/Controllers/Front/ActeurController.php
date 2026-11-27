<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Acteur;

final class ActeurController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [];
        // Nationalités : choix multiple (?nat[]=…) ou ancienne forme (?nationalite=…)
        $raw = $request->query('nat', $request->query('nationalite', []));
        $selected = array_values(array_unique(array_filter(array_map(static fn ($v) => trim((string) $v), (array) $raw))));
        if ($selected !== []) {
            $filters['t.nationalite'] = $selected;
        }

        return $this->view('front/acteurs/index', [
            'acteurs'      => Acteur::paginate(
                18,
                (int) $request->query('page', 1),
                trim((string) $request->query('q', '')),
                $filters,
                'nb_films DESC, t.nom ASC'
            ),
            'nationalites' => Acteur::nationalites(),
            'selected'     => $selected,
            'nationalite'  => implode(', ', $selected),
            'q'            => trim((string) $request->query('q', '')),
        ]);
    }

    public function show(Request $request, int $id): Response
    {
        $acteur = Acteur::findOrFail($id);
        return $this->view('front/acteurs/show', [
            'acteur' => $acteur,
            'films'  => Acteur::films($id, true),
        ]);
    }
}
