<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Controller;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Film;
use App\Support\Lists;

final class FilmController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->catalog($request, 'film');
    }

    /** Catalogue des séries (saisons et épisodes). */
    public function series(Request $request): Response
    {
        return $this->catalog($request, 'serie');
    }

    private function catalog(Request $request, string $kind): Response
    {
        $filters = ['t.is_published' => 1, 't.type_production' => $kind === 'serie' ? 'serie' : ['film', 'documentaire']];
        $genre = (string) $request->query('genre', '');
        $statut = (string) $request->query('statut', '');
        // Sélection multiple : ?genres=Comédie,Drame (depuis la barre des catégories)
        $raw = $request->query('genres', []);
        $list = is_array($raw) ? $raw : explode(',', (string) $raw);
        $selected = array_values(array_unique(array_filter(array_map(static fn ($v) => trim((string) $v), $list))));
        if ($genre !== '') { // un genre choisi explicitement remplace la sélection multiple
            $selected = [];
        }
        if (count($selected) === 1) {
            $genre = $selected[0];
            $selected = [];
        }
        if ($selected !== []) {
            $filters['t.genre'] = $selected;
            $genre = '';
        } elseif ($genre !== '') {
            $filters['t.genre'] = $genre;
        }
        if ($statut !== '' && isset(Lists::FILM_STATUTS[$statut])) {
            $filters['t.statut'] = $statut;
        }

        $sort = (string) $request->query('tri', 'recent');
        $order = match ($sort) {
            'titre'  => 't.titre ASC',
            'budget' => 't.budget DESC',
            'duree'  => 't.duree DESC',
            default  => 't.date_sortie DESC, t.id DESC',
        };

        $films = Film::paginate(
            (int) config('app.per_page', 12),
            (int) $request->query('page', 1),
            trim((string) $request->query('q', '')),
            $filters,
            $order
        );

        return $this->view('front/films/index', [
            'films'  => $films,
            'genres' => Film::genres(),
            'genre'  => $genre,
            'selectedGenres' => $selected,
            'statut' => $statut,
            'sort'   => $sort,
            'q'      => trim((string) $request->query('q', '')),
            'kind'   => $kind,
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $film = Film::findPublishedBySlug($slug) ?? throw new HttpException(404, "Ce film n'existe pas ou n'est pas encore publié.");
        $id = (int) $film['id'];
        \App\Support\NewsSeen::mark(\App\Support\NewsSeen::forFilm($id));
        $casting = Film::casting($id);
        $scenes = Film::scenes($id);
        $lieux = Film::lieux($id);

        return $this->view('front/films/show', [
            'film'    => $film,
            'casting' => $casting,
            'scenes'  => $scenes,
            'lieux'   => $lieux,
            'teaser'  => Film::teaser($film, $casting, $scenes, $lieux, $saisons = Film::saisons($id)),
            'equipes' => Film::equipes($id),
            'sceneActors' => Film::sceneActors($id),
            'saisons' => $saisons,
            'rating'  => Film::rating($id),
            'myRating' => \App\Core\Auth::id() ? Film::userRating((int) \App\Core\Auth::id(), $id) : null,
            'crew'    => Film::crew($id),
            'similar' => Film::similar($film),
        ]);
    }
}
