<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\EquipeTechnique;
use App\Support\Lists;

final class EquipeController extends ResourceController
{
    protected string $model = EquipeTechnique::class;
    protected string $views = 'admin/equipes';
    protected string $permission = 'equipes';
    protected string $base = '/admin/equipes';
    protected string $label = "L'équipe technique";
    protected ?string $notifyType = 'equipe';
    protected bool $feminine = true;
    protected array $filters = ['departement' => 't.departement'];

    protected function rules(?array $item = null): array
    {
        return [
            'nom_equipe'  => 'required|string|max:120',
            'departement' => 'required|in:' . implode(',', Lists::DEPARTEMENTS),
            'description' => 'nullable|string|max:2000',
        ];
    }

    protected function labels(): array
    {
        return ['nom_equipe' => "Nom de l'équipe", 'departement' => 'Département'];
    }

    protected function shared(): array
    {
        return ['departements' => Lists::DEPARTEMENTS];
    }

    protected function beforeDelete(array $item): ?string
    {
        return (int) ($item['nb_techniciens'] ?? 0) > 0
            ? "Cette équipe compte encore {$item['nb_techniciens']} technicien(s) : réaffectez-les d'abord."
            : null;
    }

    protected function title(array $item): string
    {
        return (string) ($item['nom_equipe'] ?? '#' . $item['id']);
    }

    protected function showData(array $item): array
    {
        return [
            'techniciens' => EquipeTechnique::techniciens((int) $item['id']),
            'films'       => EquipeTechnique::films((int) $item['id']),
        ];
    }
}
