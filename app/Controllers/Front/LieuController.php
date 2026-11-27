<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\LieuTournage;
use App\Support\Lists;
use App\Support\PlaceImage;

final class LieuController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [];
        // Types de lieux : choix multiple (?types[]=…) ou ancienne forme (?type=…)
        $raw = $request->query('types', $request->query('type', []));
        $types = array_values(array_filter((array) $raw, static fn ($t) => isset(Lists::TYPE_LIEUX[(string) $t])));
        if ($types !== []) {
            $filters['t.type_lieu'] = $types;
        }
        $type = count($types) === 1 ? (string) $types[0] : '';

        return $this->view('front/lieux/index', [
            'lieux' => LieuTournage::paginate(
                12,
                (int) $request->query('page', 1),
                trim((string) $request->query('q', '')),
                $filters,
                'nb_scenes DESC, t.nom_lieu ASC'
            ),
            'type'  => $type,
            'types' => $types,
            'q'     => trim((string) $request->query('q', '')),
        ]);
    }

    /** Visuel automatique du lieu (Wikipédia / Wikimedia), chargé en arrière-plan par la page. */
    public function visual(Request $request, int $id): Response
    {
        $lieu = LieuTournage::findOrFail($id);
        if (!empty($lieu['image'])) {
            return Response::json(['url' => url($lieu['image']), 'title' => $lieu['nom_lieu'], 'page' => null])
                ->withHeader('Cache-Control', 'public, max-age=86400');
        }
        $hit = PlaceImage::find($lieu);
        return Response::json($hit ?? ['url' => null], $hit ? 200 : 404)
            ->withHeader('Cache-Control', 'public, max-age=' . ($hit ? 86400 : 3600));
    }

    public function show(Request $request, int $id): Response
    {
        $lieu = LieuTournage::findOrFail($id);
        $scenes = LieuTournage::scenes($id, true);

        // Regroupement des scènes par film
        $films = [];
        foreach ($scenes as $scene) {
            $films[$scene['film_slug']] ??= [
                'titre'  => $scene['film_titre'],
                'slug'   => $scene['film_slug'],
                'genre'  => $scene['genre'],
                'affiche'=> $scene['affiche'],
                'scenes' => [],
            ];
            $films[$scene['film_slug']]['scenes'][] = $scene;
        }

        return $this->view('front/lieux/show', ['lieu' => $lieu, 'films' => $films]);
    }
}
