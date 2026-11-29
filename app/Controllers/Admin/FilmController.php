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
            'type_production'     => 'required|in:' . implode(',', array_keys(Lists::TYPE_PRODUCTIONS)),
            'synopsis'            => 'nullable|string|max:5000',
            'themes'              => 'nullable|string|max:255',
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
            'saisons'  => Film::saisons($id),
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
            'description_personnage' => 'nullable|string|max:1000',
        ], ['acteur_id' => 'Acteur', 'nom_personnage' => 'Personnage', 'type_role' => 'Type de rôle', 'description_personnage' => 'Description du personnage']);

        Film::addCasting($id, $data['acteur_id'], $data['nom_personnage'], $data['type_role'], ($data['description_personnage'] ?? '') !== '' ? $data['description_personnage'] : null);
        $acteur = Acteur::find($data['acteur_id']);
        Notification::toPermission('films.view', 'casting',
            'Casting de « ' . $film['titre'] . ' » : ' . ($acteur['nom_complet'] ?? 'un acteur') . ' rejoint la distribution',
            'Rôle : ' . $data['nom_personnage'] . ' (' . Lists::label(Lists::TYPE_ROLES, $data['type_role']) . ') · par ' . auth()['name'],
            "/admin/films/{$id}?tab=casting");
        ActivityLog::record('update', "Casting de « {$film['titre']} » : ajout de {$data['nom_personnage']}", 'films', $id);
        $this->success('Le casting a été mis à jour.');
        return $this->redirect("/admin/films/{$id}?tab=casting");
    }

    /** Ajoute une saison à une série. */
    public function addSaison(Request $request, int $id): Response
    {
        $film = Film::findOrFail($id);
        $data = $this->validate($request, [
            'numero'   => 'required|integer|min:1|max:99',
            'titre'    => 'nullable|string|max:190',
            'annee'    => 'nullable|integer|min:1950|max:2100',
            'synopsis' => 'nullable|string|max:2000',
        ], ['numero' => 'Numéro de saison', 'titre' => 'Titre', 'annee' => 'Année', 'synopsis' => 'Résumé de la saison']);
        if (\App\Core\Database::scalar('SELECT COUNT(*) FROM saisons WHERE film_id = ? AND numero = ?', [$id, $data['numero']])) {
            throw \App\Core\Exceptions\ValidationException::withMessage('numero', 'Cette saison existe déjà.', $request->all());
        }
        Film::addSaison($id, (int) $data['numero'], $data['titre'] ?: null, $data['annee'] ? (int) $data['annee'] : null, $data['synopsis'] ?: null);
        ActivityLog::record('create', "Saison {$data['numero']} ajoutée à « {$film['titre']} »", 'films', $id);
        $this->success("La saison {$data['numero']} a été ajoutée.");
        return $this->redirect("/admin/films/{$id}?tab=saisons");
    }

    public function deleteSaison(Request $request, int $id, int $saisonId): Response
    {
        $film = Film::findOrFail($id);
        \App\Core\Database::execute('DELETE FROM saisons WHERE id = ? AND film_id = ?', [$saisonId, $id]);
        ActivityLog::record('delete', "Saison supprimée de « {$film['titre']} »", 'films', $id);
        $this->success('La saison et ses épisodes ont été supprimés.');
        return $this->redirect("/admin/films/{$id}?tab=saisons");
    }

    /** Ajoute un épisode à une saison, avec les acteurs présents. */
    public function addEpisode(Request $request, int $id): Response
    {
        $film = Film::findOrFail($id);
        $data = $this->validate($request, [
            'saison_id'      => 'required|integer',
            'numero'         => 'required|integer|min:1|max:999',
            'titre'          => 'required|string|max:190',
            'resume'         => 'nullable|string|max:3000',
            'duree'          => 'nullable|integer|min:1|max:600',
            'date_diffusion' => 'nullable|date',
            'realisateur'    => 'nullable|string|max:150',
            'statut'         => 'required|in:' . implode(',', array_keys(Lists::EPISODE_STATUTS)),
        ], ['saison_id' => 'Saison', 'numero' => 'Numéro', 'titre' => 'Titre', 'resume' => 'Résumé', 'duree' => 'Durée', 'date_diffusion' => 'Date de diffusion', 'realisateur' => 'Réalisation', 'statut' => 'Statut']);
        $saison = \App\Core\Database::first('SELECT * FROM saisons WHERE id = ? AND film_id = ?', [(int) $data['saison_id'], $id]);
        if (!$saison) {
            throw \App\Core\Exceptions\ValidationException::withMessage('saison_id', 'Choisissez une saison de cette série.', $request->all());
        }
        if (\App\Core\Database::scalar('SELECT COUNT(*) FROM episodes WHERE saison_id = ? AND numero = ?', [(int) $saison['id'], $data['numero']])) {
            throw \App\Core\Exceptions\ValidationException::withMessage('numero', 'Ce numéro d\'épisode existe déjà dans cette saison.', $request->all());
        }
        $cast = array_map('intval', array_column(Film::casting($id), 'id'));
        $acteurs = array_values(array_intersect(array_map('intval', (array) $request->input('acteurs', [])), $cast));
        Film::addEpisode((int) $saison['id'], $data, $acteurs);
        ActivityLog::record('create', "Épisode S{$saison['numero']}E{$data['numero']} « {$data['titre']} » ajouté à « {$film['titre']} »", 'films', $id);
        $this->success("L'épisode « {$data['titre']} » a été ajouté.");
        return $this->redirect("/admin/films/{$id}?tab=saisons");
    }

    public function deleteEpisode(Request $request, int $id, int $episodeId): Response
    {
        $film = Film::findOrFail($id);
        \App\Core\Database::execute('DELETE e FROM episodes e JOIN saisons s ON s.id = e.saison_id WHERE e.id = ? AND s.film_id = ?', [$episodeId, $id]);
        ActivityLog::record('delete', "Épisode supprimé de « {$film['titre']} »", 'films', $id);
        $this->success("L'épisode a été supprimé.");
        return $this->redirect("/admin/films/{$id}?tab=saisons");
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
