<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\ActivityLog;
use App\Support\Export\DocxWriter;
use App\Support\Export\GuideDocument;
use App\Support\Export\PdfWriter;
use App\Support\Guide;

/**
 * Guides d'utilisation intégrés.
 * - Le super administrateur dispose du guide complet de l'administrateur et du guide de l'utilisateur,
 *   et peut consulter le guide de n'importe quel profil.
 * - Chaque autre profil obtient le guide correspondant à ses droits.
 * Tous les guides sont téléchargeables en Word (.docx) et en PDF.
 */
final class GuideController extends Controller
{
    private const MODULES = [
        'films' => 'Films', 'scenes' => 'Scènes', 'lieux' => 'Lieux de tournage', 'acteurs' => 'Acteurs',
        'techniciens' => 'Techniciens', 'equipes' => 'Équipes techniques', 'contrats' => 'Contrats',
        'users' => 'Utilisateurs', 'roles' => 'Rôles & permissions',
    ];

    public function index(Request $request): Response
    {
        return $this->view('admin/guide/index', $this->context($request));
    }

    public function download(Request $request): Response
    {
        $c = $this->context($request);
        $kind = $c['member'] ? 'member' : ($c['super'] ? 'admin' : 'role');
        $doc = GuideDocument::make($kind, $c['sections'], $c['matrix'], $c['super'], $c['label'], $c['description']);
        ActivityLog::record('view', 'Téléchargement du guide : ' . $doc->title . ' (' . strtoupper((string) $request->query('format', 'pdf')) . ')');
        return self::deliver($doc, (string) $request->query('format', 'pdf'));
    }

    /** Génère (ou reprend du cache) le fichier demandé et le renvoie en téléchargement. */
    public static function deliver(GuideDocument $doc, string $format): Response
    {
        $format = $format === 'docx' ? 'docx' : 'pdf';
        $dir = BASE_PATH . '/storage/cache/guides';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/' . $doc->hash($format, md5_file(BASE_PATH . '/app/Support/Export/' . ($format === 'docx' ? 'DocxWriter' : 'PdfWriter') . '.php') ?: '') . '.' . $format;
        if (is_file($file)) {
            $content = (string) file_get_contents($file);
        } else {
            $content = $format === 'docx' ? (new DocxWriter($doc))->render() : (new PdfWriter($doc))->render();
            @file_put_contents($file, $content);
        }
        $mime = $format === 'docx' ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/pdf';
        return (new Response($content, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'attachment; filename="' . $doc->filename . '.' . $format . '"',
            'Content-Length'      => (string) strlen($content),
            'Cache-Control'       => 'private, no-store',
        ]));
    }

    /** Guide demandé, selon le profil connecté et le paramètre « profil ». */
    private function context(Request $request): array
    {
        $isSuper = Auth::isSuperAdmin();
        $superRole = (string) Config::get('security.super_role', 'super-admin');
        $memberRoles = (array) Config::get('security.member_roles', ['lecteur']);
        $roles = Database::select('SELECT id, name, slug, description FROM roles ORDER BY id');

        $profile = $isSuper ? (string) $request->query('profil', 'mine') : 'mine';
        $known = array_column($roles, 'slug');
        if ($profile !== 'mine' && $profile !== 'membre' && !in_array($profile, $known, true)) {
            $profile = 'mine';
        }
        if ($isSuper && $profile === $superRole) {
            $profile = 'mine';
        }

        if ($profile === 'mine') {
            $perms = Auth::permissions();
            $super = $isSuper;
            $myRoles = Auth::roles();
            $label = $myRoles ? implode(' · ', array_column($myRoles, 'name')) : 'Utilisateur';
            $roleRow = $myRoles ? Database::first('SELECT description FROM roles WHERE id = ?', [(int) $myRoles[0]['id']]) : null;
            $description = (string) ($roleRow['description'] ?? '');
            $member = false;
        } elseif ($profile === 'membre' || in_array($profile, $memberRoles, true)) {
            $perms = [];
            $super = false;
            $label = 'Membre du site';
            $description = 'Accès libre au site public, espace personnel et favoris.';
            $member = true;
        } else {
            $row = Database::first('SELECT name, description FROM roles WHERE slug = ?', [$profile]);
            $perms = Database::column(
                'SELECT p.slug FROM permissions p JOIN role_permission rp ON rp.permission_id = p.id JOIN roles r ON r.id = rp.role_id WHERE r.slug = ?',
                [$profile]
            );
            $super = false;
            $label = (string) ($row['name'] ?? $profile);
            $description = (string) ($row['description'] ?? '');
            $member = false;
        }

        $sections = $member ? Guide::member() : Guide::forPermissions(Guide::staff(), $perms, $super);

        $matrix = [];
        if (!$member) {
            foreach (self::MODULES as $mod => $name) {
                $row = [];
                foreach (['view', 'create', 'edit', 'delete'] as $act) {
                    $row[$act] = $super || in_array("$mod.$act", $perms, true);
                }
                if (in_array(true, $row, true)) {
                    $matrix[$name] = $row;
                }
            }
        }

        return [
            'sections'    => $sections,
            'matrix'      => $matrix,
            'label'       => $label,
            'description' => $description,
            'member'      => $member,
            'super'       => $super,
            'profile'     => $profile,
            'isSuper'     => $isSuper,
            'roles'       => array_values(array_filter($roles, static fn ($r) => !in_array($r['slug'], $memberRoles, true) && $r['slug'] !== $superRole)),
        ];
    }
}
