<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Models\ActivityLog;
use App\Models\Film;
use App\Models\LieuTournage;
use App\Models\Scene;
use App\Support\Lists;

final class SceneController extends ResourceController
{
    protected string $model = Scene::class;
    protected string $views = 'admin/scenes';
    protected string $permission = 'scenes';
    protected string $base = '/admin/scenes';
    protected string $label = 'La scène';
    protected ?string $notifyType = 'scene';
    protected bool $feminine = true;
    protected array $filters = ['film' => 't.film_id', 'lieu' => 't.lieu_tournage_id', 'statut' => 't.statut'];

    protected function rules(?array $item = null): array
    {
        return [
            'film_id'          => 'required|integer|exists:films,id',
            'lieu_tournage_id' => 'required|integer|exists:lieux_tournage,id',
            'numero'           => 'required|integer|min:1|max:9999',
            'intitule'         => 'required|string|max:190',
            'description'      => 'nullable|string|max:5000',
            'duree_prevue'     => 'nullable|integer|min:1|max:600',
            'date_tournage'    => 'nullable|date',
            'statut'           => 'required|in:' . implode(',', array_keys(Lists::SCENE_STATUTS)),
            'acteur_ids'       => 'nullable|array',
        ];
    }

    protected function labels(): array
    {
        return [
            'film_id' => 'Film', 'lieu_tournage_id' => 'Lieu de tournage', 'numero' => 'Numéro',
            'intitule' => 'Intitulé', 'duree_prevue' => 'Durée prévue', 'date_tournage' => 'Date de tournage',
        ];
    }

    protected function shared(): array
    {
        return [
            'films'   => Film::options('t.titre'),
            'lieux'   => LieuTournage::options("CONCAT(t.nom_lieu, ' (', t.ville, ')')"),
            'statuts' => Lists::SCENE_STATUTS,
        ];
    }

    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        $exists = (int) Database::scalar(
            'SELECT COUNT(*) FROM scenes WHERE film_id = ? AND numero = ? AND id <> ?',
            [$data['film_id'], $data['numero'], $item ? (int) $item['id'] : 0]
        );
        if ($exists > 0) {
            throw ValidationException::withMessage('numero', 'Ce numéro de scène existe déjà pour ce film.', $request->all());
        }
        return $data;
    }

    protected function afterSave(int $id, Request $request, bool $created): void
    {
        if ($request->has('acteurs_submitted')) {
            Scene::syncActeurs($id, (array) $request->input('acteur_ids', []));
        }
    }

    protected function title(array $item): string
    {
        return isset($item['intitule']) ? 'Scène ' . $item['numero'] . ' — ' . $item['intitule'] : '#' . $item['id'];
    }

    protected function showData(array $item): array
    {
        return [
            'acteurs'   => Scene::acteurs((int) $item['id']),
            'casting'   => Film::casting((int) $item['film_id']),
            'selected'  => Scene::acteurIds((int) $item['id']),
        ];
    }

    public function create(Request $request): Response
    {
        $filmId = (int) $request->query('film', 0);
        return $this->view($this->views . '/form', [
            'item'     => null,
            'base'     => $this->base,
            'preset'   => $filmId > 0 ? ['film_id' => $filmId, 'numero' => Scene::nextNumero($filmId)] : [],
        ] + $this->shared());
    }

    /** Association « apparaitre » : acteurs présents dans la scène. */
    public function syncActeurs(Request $request, int $id): Response
    {
        $scene = Scene::findOrFail($id);
        $castingIds = array_map('intval', array_column(Film::casting((int) $scene['film_id']), 'id'));
        $ids = array_values(array_intersect(array_map('intval', (array) $request->input('acteur_ids', [])), $castingIds));
        Scene::syncActeurs($id, $ids);
        ActivityLog::record('update', 'Acteurs de la scène « ' . $scene['intitule'] . ' » mis à jour', 'scenes', $id);
        $this->success('Les acteurs de la scène ont été mis à jour.');
        return $this->redirect("/admin/scenes/{$id}");
    }
}
