<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Exceptions\ValidationException;

/**
 * Téléversement sécurisé d'images (vérification du contenu réel, nom aléatoire).
 */
final class Upload
{
    private const MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    public static function image(?array $file, string $field, string $folder, int $maxKb = 4096): ?string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw ValidationException::withMessage($field, "Le téléversement de l'image a échoué.");
        }
        if ($file['size'] > $maxKb * 1024) {
            throw ValidationException::withMessage($field, "L'image ne doit pas dépasser " . round($maxKb / 1024, 1) . ' Mo.');
        }
        $info = @getimagesize($file['tmp_name']);
        $mime = $info['mime'] ?? '';
        if (!isset(self::MIMES[$mime])) {
            throw ValidationException::withMessage($field, 'Formats acceptés : JPG, PNG, WEBP ou GIF.');
        }

        $folder = trim(preg_replace('/[^a-z0-9_-]/i', '', $folder) ?? 'misc', '/');
        $dir = BASE_PATH . '/public/uploads/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw ValidationException::withMessage($field, "Impossible d'enregistrer l'image.");
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::MIMES[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw ValidationException::withMessage($field, "Impossible d'enregistrer l'image.");
        }
        return 'uploads/' . $folder . '/' . $name;
    }

    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && !str_contains($path, '..')) {
            $file = BASE_PATH . '/public/' . $path;
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
