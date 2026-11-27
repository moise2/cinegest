<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Models\LieuTournage;
use App\Support\Lists;
use App\Support\Upload;

final class LieuController extends ResourceController
{
    protected string $model = LieuTournage::class;
    protected string $views = 'admin/lieux';
    protected string $permission = 'lieux';
    protected string $base = '/admin/lieux';
    protected string $label = 'Le lieu de tournage';
    protected ?string $notifyType = 'lieu';
    protected array $filters = ['type' => 't.type_lieu', 'ville' => 't.ville'];

    protected function rules(?array $item = null): array
    {
        return [
            'nom_lieu'    => 'required|string|max:150',
            'adresse'     => 'nullable|string|max:255',
            'ville'       => 'required|string|max:100',
            'pays'        => 'required|string|max:100',
            'type_lieu'   => 'required|in:' . implode(',', array_keys(Lists::TYPE_LIEUX)),
            'description' => 'nullable|string|max:5000',
        ];
    }

    protected function labels(): array
    {
        return ['nom_lieu' => 'Nom du lieu', 'type_lieu' => 'Type de lieu'];
    }

    protected function shared(): array
    {
        return ['types' => Lists::TYPE_LIEUX, 'villes' => LieuTournage::villes()];
    }

    protected function prepare(array $data, Request $request, ?array $item = null): array
    {
        if ($path = Upload::image($request->file('image'), 'image', 'lieux')) {
            Upload::delete($item['image'] ?? null);
            $data['image'] = $path;
        } elseif ($item && $request->boolean('remove_image')) {
            Upload::delete($item['image']);
            $data['image'] = null;
        }
        return $data;
    }

    protected function beforeDelete(array $item): ?string
    {
        return (int) ($item['nb_scenes'] ?? 0) > 0
            ? 'Ce lieu est utilisé par ' . $item['nb_scenes'] . ' scène(s) : réaffectez-les avant de le supprimer.'
            : null;
    }

    protected function title(array $item): string
    {
        return (string) ($item['nom_lieu'] ?? '#' . $item['id']);
    }

    protected function afterDelete(array $item): void
    {
        Upload::delete($item['image'] ?? null);
    }
}
