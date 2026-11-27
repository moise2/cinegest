<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Models\EquipeTechnique;
use App\Models\Technicien;

final class TechnicienController extends ResourceController
{
    protected string $model = Technicien::class;
    protected string $views = 'admin/techniciens';
    protected string $permission = 'techniciens';
    protected string $base = '/admin/techniciens';
    protected string $label = 'Le technicien';
    protected ?string $notifyType = 'personne';
    protected array $filters = ['equipe' => 't.equipe_id'];

    protected function rules(?array $item = null): array
    {
        return [
            'equipe_id'  => 'required|integer|exists:equipes_techniques,id',
            'nom'        => 'required|string|max:100',
            'prenoms'    => 'required|string|max:150',
            'specialite' => 'nullable|string|max:120',
            'telephone'  => 'nullable|string|max:40',
            'email'      => 'nullable|email|max:190',
        ];
    }

    protected function labels(): array
    {
        return ['equipe_id' => 'Équipe technique', 'prenoms' => 'Prénoms', 'specialite' => 'Spécialité', 'telephone' => 'Téléphone'];
    }

    protected function shared(): array
    {
        return ['equipes' => EquipeTechnique::options("CONCAT(t.nom_equipe, ' — ', t.departement)")];
    }

    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        $data['nom'] = mb_strtoupper($data['nom']);
        return $data;
    }

    protected function beforeDelete(array $item): ?string
    {
        return (int) ($item['nb_contrats'] ?? 0) > 0
            ? 'Ce technicien est lié à ' . $item['nb_contrats'] . ' contrat(s) : impossible de le supprimer.'
            : null;
    }

    protected function title(array $item): string
    {
        return trim(($item['prenoms'] ?? '') . ' ' . ($item['nom'] ?? '')) ?: '#' . $item['id'];
    }

    protected function showData(array $item): array
    {
        return ['contrats' => Technicien::contrats((int) $item['id'])];
    }
}
