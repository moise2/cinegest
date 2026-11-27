<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\Acteur;
use App\Models\ActivityLog;
use App\Models\EquipeTechnique;
use App\Models\Film;
use App\Models\Notification;
use App\Support\Lists;
use App\Support\Upload;

final class FilmController extends ResourceController
{
    protected string $model = Film::class;
    protected string $views = 'admin/films';
    protected string $permission = 'films';
    protected string $base = '/admin/films';
    protected string $label = 'Le film';
    protected ?string $notifyType = 'film';
    protected array $filters = ['genre' => 't.genre', 'statut' => 't.statut'];

    protected function rules(?array $item = null): array
    {
        return [
            'titre'               => 'required|string|max:190',
            'genre'               => 'required|in:' . implode(',', Lists::GENRES),
            'synopsis'            => 'nullable|string|max:5000',
            'duree'               => 'nullable|integer|min:1|max:1000',
            'budget'              => 'nullable|numeric|min:0',
            'date_debut_tournage' => 'nullable|date',
            'date_sortie'         => 'nullable|date|after_or_equal:date_debut_tournage',
            'statut'              => 'required|in:' . implode(',', array_keys(Lists::FILM_STATUTS)),
            'bande_annonce_url'   => 'nullable|url|max:255',
            'is_published'        => 'boolean',
            'is_featured'         => 'boolean',
        ];
    }

    protected function labels(): array
    {
        return [
            'titre' => 'Titre', 'duree' => 'Durée', 'date_debut_tournage' => 'Début du tournage',
            'date_sortie' => 'Date de sortie', 'bande_annonce_url' => 'Bande-annonce',
        ];
    }

    protected function shared(): array
    {
        return ['genres' => Lists::GENRES, 'statuts' => Lists::FILM_STATUTS];
    }

    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        $data['slug'] = Film::uniqueSlug($data['titre'], $item ? (int) $item['id'] : null);
        if ($path = Upload::image($request->file('affiche'), 'affiche', 'films')) {
            Upload::delete($item['affiche'] ?? null);
            $data['affiche'] = $path;
        } elseif ($item && $request->boolean('remove_affiche')) {
            Upload::delete($item['affiche']);
            $data['affiche'] = null;
        }
        return $data;
    }

    protected function title(array $item): string
    {
        return (string) ($item['titre'] ?? '#' . $item['id']);
    }

    protected function afterDelete(array $item): void
    {
        Upload::delete($item['affiche'] ?? null);
    }

    protected function showData(array $item): array
    {
        $id = (int) $item['id'];
        return [
            'casting'  => Film::casting($id),
            'scenes'   => Film::scenes($id),
            'equipes'  => Film::equipes($id),
            'contrats' => Film::contrats($id),
            'acteurs'  => Acteur::optionsList(),
            'allEquipes' => EquipeTechnique::options("CONCAT(t.nom_equipe, ' — ', t.departement)"),
        ];
    }

    // ---- Association « jouer » -------------------------------------------

    public function addCasting(Request $request, int $id): Response
    {
        $film = Film::findOrFail($id);
        $data = $this->validate($request, [
            'acteur_id'      => 'required|integer|exists:acteurs,id',
            'nom_personnage' => 'required|string|max:150',
            'type_role'      => 'required|in:' . implode(',', array_keys(Lists::TYPE_ROLES)),
        ], ['acteur_id' => 'Acteur', 'nom_personnage' => 'Personnage', 'type_role' => 'Type de rôle']);

        Film::addCasting($id, $data['acteur_id'], $data['nom_personnage'], $data['type_role']);
        $acteur = Acteur::find($data['acteur_id']);
        Notification::toPermission('films.view', 'casting',
            'Casting de « ' . $film['titre'] . ' » : ' . ($acteur['nom_complet'] ?? 'un acteur') . ' rejoint la distribution',
            'Rôle : ' . $data['nom_personnage'] . ' (' . Lists::label(Lists::TYPE_ROLES, $data['type_role']) . ') · par ' . auth()['name'],
            "/admin/films/{$id}?tab=casting");
        ActivityLog::record('update', "Casting de « {$film['titre']} » : ajout de {$data['nom_personnage']}", 'films', $id);
        $this->success('Le casting a été mis à jour.');
        return $this->redirect("/admin/films/{$id}?tab=casting");
    }

    public function removeCasting(Request $request, int $id, int $acteurId): Response
    {
        $film = Film::findOrFail($id);
        Film::removeCasting($id, $acteurId);
        ActivityLog::record('update', "Casting de « {$film['titre']} » : retrait d'un acteur", 'films', $id);
        $this->success("L'acteur a été retiré du casting.");
        return $this->redirect("/admin/films/{$id}?tab=casting");
    }

    // ---- Association « travailler_sur » ------------------------------------

    public function attachEquipe(Request $request, int $id): Response
    {
        $film = Film::findOrFail($id);
        $data = $this->validate($request, ['equipe_id' => 'required|integer|exists:equipes_techniques,id'], ['equipe_id' => 'Équipe']);
        Film::attachEquipe($id, $data['equipe_id']);
        ActivityLog::record('update', "Équipe affectée au film « {$film['titre']} »", 'films', $id);
        $this->success("L'équipe a été affectée au film.");
        return $this->redirect("/admin/films/{$id}?tab=equipes");
    }

    public function detachEquipe(Request $request, int $id, int $equipeId): Response
    {
        Film::findOrFail($id);
        Film::detachEquipe($id, $equipeId);
        $this->success("L'équipe a été retirée du film.");
        return $this->redirect("/admin/films/{$id}?tab=equipes");
    }
}
