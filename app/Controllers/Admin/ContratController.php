<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Acteur;
use App\Models\Contrat;
use App\Models\Film;
use App\Models\Technicien;
use App\Support\Lists;
use DateTime;

final class ContratController extends ResourceController
{
    /** Document imprimable (A4) du contrat, prêt à être signé ou enregistré en PDF. */
    public function print(Request $request, int $id): Response
    {
        $c = Contrat::findOrFail($id);
        $party = $c['acteur_id']
            ? \App\Core\Database::first('SELECT *, NULL AS specialite, NULL AS telephone, NULL AS email FROM acteurs WHERE id = ?', [(int) $c['acteur_id']])
            : \App\Core\Database::first(
                'SELECT t.*, e.nom_equipe FROM techniciens t LEFT JOIN equipes_techniques e ON e.id = t.equipe_id WHERE t.id = ?',
                [(int) $c['technicien_id']]
            );
        $film = Film::findOrFail((int) $c['film_id']);
        $role = $c['acteur_id']
            ? \App\Core\Database::first('SELECT nom_personnage, type_role FROM jouer WHERE film_id = ? AND acteur_id = ?', [(int) $c['film_id'], (int) $c['acteur_id']])
            : null;
        \App\Models\ActivityLog::record('view', 'Impression du contrat ' . $c['reference'], 'contrats', $id);

        return Response::html(\App\Core\View::make('admin/contrats/print', [
            'c' => $c, 'party' => $party ?? [], 'film' => $film, 'role' => $role, 'autoprint' => $request->query('auto', '1') !== '0',
        ]));
    }

    protected string $model = Contrat::class;
    protected string $views = 'admin/contrats';
    protected string $permission = 'contrats';
    protected string $base = '/admin/contrats';
    protected string $label = 'Le contrat';
    protected ?string $notifyType = 'contrat';
    protected bool $notifyUpdates = true;
    protected array $filters = ['statut' => 't.statut', 'film' => 't.film_id', 'type' => 't.type_contrat'];

    protected function rules(?array $item = null): array
    {
        return [
            'film_id'         => 'required|integer|exists:films,id',
            'signataire_type' => 'required|in:acteur,technicien',
            'acteur_id'       => 'nullable|integer|exists:acteurs,id',
            'technicien_id'   => 'nullable|integer|exists:techniciens,id',
            'type_contrat'    => 'required|in:' . implode(',', array_keys(Lists::CONTRAT_TYPES)),
            'date_debut'      => 'required|date',
            'date_fin'        => 'nullable|date|after_or_equal:date_debut',
            'remuneration'    => 'nullable|numeric|min:0',
            'statut'          => 'required|in:' . implode(',', array_keys(Lists::CONTRAT_STATUTS)),
            'notes'           => 'nullable|string|max:5000',
        ];
    }

    protected function labels(): array
    {
        return [
            'film_id' => 'Film', 'signataire_type' => 'Type de signataire', 'acteur_id' => 'Acteur',
            'technicien_id' => 'Technicien', 'type_contrat' => 'Type de contrat', 'date_debut' => 'Date de début',
            'date_fin' => 'Date de fin', 'remuneration' => 'Rémunération',
        ];
    }

    protected function shared(): array
    {
        return [
            'films'       => Film::options('t.titre'),
            'acteurs'     => Acteur::optionsList(),
            'techniciens' => Technicien::optionsList(),
            'types'       => Lists::CONTRAT_TYPES,
            'statuts'     => Lists::CONTRAT_STATUTS,
        ];
    }

    /** Un contrat est signé soit par un acteur, soit par un technicien (jamais les deux). */
    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        if ($data['signataire_type'] === 'acteur') {
            if (empty($data['acteur_id'])) {
                throw ValidationException::withMessage('acteur_id', "Sélectionnez l'acteur signataire.", $request->all());
            }
            $data['technicien_id'] = null;
        } else {
            if (empty($data['technicien_id'])) {
                throw ValidationException::withMessage('technicien_id', 'Sélectionnez le technicien engagé.', $request->all());
            }
            $data['acteur_id'] = null;
        }
        unset($data['signataire_type']);

        $data['duree_jours'] = null;
        if (!empty($data['date_fin'])) {
            $data['duree_jours'] = (new DateTime($data['date_debut']))->diff(new DateTime($data['date_fin']))->days + 1;
        }
        if ($item === null) {
            $data['reference'] = Contrat::nextReference();
        }
        return $data;
    }

    protected function updateDetail(array $before, array $after): ?string
    {
        if (($before['statut'] ?? null) !== ($after['statut'] ?? null)) {
            return 'Statut : ' . Lists::label(Lists::CONTRAT_STATUTS, $before['statut'])
                . ' → ' . Lists::label(Lists::CONTRAT_STATUTS, $after['statut']);
        }
        return isset($after['signataire_nom']) ? 'Signataire : ' . $after['signataire_nom'] : null;
    }

    protected function title(array $item): string
    {
        return (string) ($item['reference'] ?? '#' . $item['id']);
    }

    public function create(Request $request): Response
    {
        $preset = array_filter([
            'film_id'         => $request->query('film'),
            'acteur_id'       => $request->query('acteur'),
            'technicien_id'   => $request->query('technicien'),
            'signataire_type' => $request->query('technicien') ? 'technicien' : null,
        ]);
        return $this->view($this->views . '/form', ['item' => null, 'base' => $this->base, 'preset' => $preset] + $this->shared());
    }
}
