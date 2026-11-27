<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\ActivityLog;
use App\Models\Notification;
use PDOException;

/**
 * CRUD générique du back-office.
 *
 * Pour ajouter un module : créer le modèle, étendre cette classe, déclarer rules(),
 * créer les vues index/form (+ show optionnelle) et une ligne $router->resource().
 */
abstract class ResourceController extends Controller
{
    /** @var class-string<\App\Core\Model> */
    protected string $model;
    /** Dossier de vues, ex. « admin/films ». */
    protected string $views;
    /** Préfixe de permission, ex. « films ». */
    protected string $permission;
    /** URL de base, ex. « /admin/films ». */
    protected string $base;
    /** Libellé singulier (avec article) pour les messages, ex. « Le film ». */
    protected string $label = "L'élément";
    /** Accord des messages (« créée », « supprimée »). */
    protected bool $feminine = false;
    /** Filtres de liste autorisés : paramètre GET => colonne qualifiée. */
    protected array $filters = [];
    protected ?string $order = null;
    /** Type de notification (voir Notification::TYPES) ; null = pas de notification. */
    protected ?string $notifyType = null;
    /** Notifier aussi les modifications (utile pour les contrats). */
    protected bool $notifyUpdates = false;

    abstract protected function rules(?array $item = null): array;

    /** Détail ajouté sous le titre d'une notification de modification. */
    protected function updateDetail(array $before, array $after): ?string
    {
        return null;
    }

    /** Prévient les utilisateurs autorisés à consulter ce module. */
    protected function notify(string $verb, array $item, ?int $id, ?string $detail = null): void
    {
        if ($this->notifyType === null) {
            return;
        }
        $e = $this->feminine ? 'e' : '';
        $actor = (string) (auth()['name'] ?? 'Un utilisateur');
        $title = $this->label . ' « ' . $this->title($item) . ' » a été ' . $verb . $e;
        $body = ($detail ? $detail . ' · ' : '') . 'par ' . $actor;
        $link = $id !== null ? (View::exists($this->views . '/show') ? "{$this->base}/{$id}" : "{$this->base}/{$id}/edit") : $this->base;
        Notification::toPermission($this->permission . '.view', $this->notifyType, $title, $body, $link);
    }

    protected function labels(): array
    {
        return [];
    }

    /** Données partagées par les vues (listes de sélection…). */
    protected function shared(): array
    {
        return [];
    }

    /** Transformation des données validées avant enregistrement. */
    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        return $data;
    }

    protected function afterSave(int $id, Request $request, bool $created): void
    {
    }

    protected function beforeDelete(array $item): ?string
    {
        return null;
    }

    protected function afterDelete(array $item): void
    {
    }

    protected function title(array $item): string
    {
        return '#' . $item['id'];
    }

    protected function showData(array $item): array
    {
        return [];
    }

    public function index(Request $request): Response
    {
        $filters = [];
        foreach ($this->filters as $param => $column) {
            $value = $request->query($param);
            if ($value !== null && $value !== '') {
                $filters[$column] = $value;
            }
        }

        $items = ($this->model)::paginate(
            (int) config('app.admin_per_page', 10),
            (int) $request->query('page', 1),
            trim((string) $request->query('q', '')),
            $filters,
            $this->order
        );

        return $this->view($this->views . '/index', ['items' => $items, 'base' => $this->base] + $this->shared());
    }

    public function create(Request $request): Response
    {
        return $this->view($this->views . '/form', ['item' => null, 'base' => $this->base] + $this->shared());
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, $this->rules(), $this->labels());
        $data = $this->prepare($data, $request);
        $id = ($this->model)::create($data);
        $this->afterSave($id, $request, true);

        $item = ($this->model)::find($id) ?? ['id' => $id];
        ActivityLog::record('create', $this->label . ' « ' . $this->title($item) . ' » a été créé' . ($this->feminine ? 'e' : ''), $this->permission, $id);
        $this->notify('ajouté', $item, $id);
        $this->success($this->label . ' a été créé' . ($this->feminine ? 'e' : '') . ' avec succès.');

        return $this->redirect(View::exists($this->views . '/show') ? "{$this->base}/{$id}" : $this->base);
    }

    public function show(Request $request, int $id): Response
    {
        $item = ($this->model)::findOrFail($id);
        if (!View::exists($this->views . '/show')) {
            return $this->redirect("{$this->base}/{$id}/edit");
        }
        return $this->view($this->views . '/show', ['item' => $item, 'base' => $this->base] + $this->showData($item) + $this->shared());
    }

    public function edit(Request $request, int $id): Response
    {
        $item = ($this->model)::findOrFail($id);
        return $this->view($this->views . '/form', ['item' => $item, 'base' => $this->base] + $this->shared());
    }

    public function update(Request $request, int $id): Response
    {
        $item = ($this->model)::findOrFail($id);
        $data = $this->validate($request, $this->rules($item), $this->labels());
        $data = $this->prepare($data, $request, $item);
        ($this->model)::update($id, $data);
        $this->afterSave($id, $request, false);

        ActivityLog::record('update', $this->label . ' « ' . $this->title($item) . ' » a été modifié' . ($this->feminine ? 'e' : ''), $this->permission, $id);
        if ($this->notifyUpdates) {
            $after = ($this->model)::find($id) ?? $item;
            $this->notify('modifié', $after, $id, $this->updateDetail($item, $after));
        }
        $this->success('Les modifications ont été enregistrées.');

        return $this->redirect(View::exists($this->views . '/show') ? "{$this->base}/{$id}" : $this->base);
    }

    public function destroy(Request $request, int $id): Response
    {
        $item = ($this->model)::findOrFail($id);

        if (($reason = $this->beforeDelete($item)) !== null) {
            $this->error($reason);
            return $this->back($this->base);
        }

        try {
            ($this->model)::delete($id);
        } catch (PDOException $e) {
            if (($e->errorInfo[0] ?? '') === '23000') {
                $this->error('Suppression impossible : cet élément est encore utilisé ailleurs (scènes, contrats…).');
                return $this->back($this->base);
            }
            throw $e;
        }

        $this->afterDelete($item);
        ActivityLog::record('delete', $this->label . ' « ' . $this->title($item) . ' » a été supprimé' . ($this->feminine ? 'e' : ''), $this->permission, $id);
        $this->notify('supprimé', $item, null);
        $this->success($this->label . ' a été supprimé' . ($this->feminine ? 'e' : '') . '.');

        return $this->redirect($this->base);
    }
}
