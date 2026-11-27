<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Models\Acteur;
use App\Support\Upload;

final class ActeurController extends ResourceController
{
    protected string $model = Acteur::class;
    protected string $views = 'admin/acteurs';
    protected string $permission = 'acteurs';
    protected string $base = '/admin/acteurs';
    protected string $label = "L'acteur";
    protected ?string $notifyType = 'personne';
    protected array $filters = ['nationalite' => 't.nationalite'];

    protected function rules(?array $item = null): array
    {
        return [
            'nom'            => 'required|string|max:100',
            'prenoms'        => 'required|string|max:150',
            'date_naissance' => 'nullable|date',
            'nationalite'    => 'nullable|string|max:80',
            'biographie'     => 'nullable|string|max:5000',
        ];
    }

    protected function labels(): array
    {
        return ['prenoms' => 'Prénoms', 'date_naissance' => 'Date de naissance', 'nationalite' => 'Nationalité'];
    }

    protected function shared(): array
    {
        return ['nationalites' => Acteur::nationalites()];
    }

    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        if ($path = Upload::image($request->file('photo'), 'photo', 'acteurs')) {
            Upload::delete($item['photo'] ?? null);
            $data['photo'] = $path;
        } elseif ($item && $request->boolean('remove_photo')) {
            Upload::delete($item['photo']);
            $data['photo'] = null;
        }
        $data['nom'] = mb_strtoupper($data['nom']);
        return $data;
    }

    protected function title(array $item): string
    {
        return trim(($item['prenoms'] ?? '') . ' ' . ($item['nom'] ?? '')) ?: '#' . $item['id'];
    }

    protected function afterDelete(array $item): void
    {
        Upload::delete($item['photo'] ?? null);
    }

    protected function showData(array $item): array
    {
        return ['films' => Acteur::films((int) $item['id'])];
    }
}
