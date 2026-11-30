<?php

declare(strict_types=1);

namespace App\Support\Export;

use App\Support\Guide;

/**
 * Modèle d'un guide prêt à être exporté (Word ou PDF) : page de garde, sommaire, droits et chapitres.
 */
final class GuideDocument
{
    public const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public function __construct(
        public readonly string $kind,          // admin | role | member
        public readonly string $title,
        public readonly string $subtitle,
        public readonly string $description,
        public readonly string $profile,
        public readonly array $sections,       // sections avec captures déjà filtrées
        public readonly array $matrix,         // [module => [view, create, edit, delete]]
        public readonly bool $super,
        public readonly string $cover,         // capture de la page de garde
        public readonly string $filename,      // nom de fichier sans extension
    ) {
    }

    public static function make(string $kind, array $sections, array $matrix, bool $super, string $profile, string $description): self
    {
        $prepared = [];
        foreach (array_values($sections) as $s) {
            $s['shots'] = array_values(array_filter(Guide::shots($s, $super), static fn ($shot) => is_file(self::imagePath($shot[0]))));
            $prepared[] = $s;
        }
        return match ($kind) {
            'complet' => new self('complet', 'Manuel utilisateur', 'Cinégest — gestion de production cinématographique', 'Installation, site public, espace membre et espace de gestion : films, séries, acteurs, scènes, lieux de tournage, équipes techniques, contrats, comptes et droits.', 'Toute l\'équipe et les membres', $prepared, [], true, 'site-home', 'manuel_utilisateur'),
            'member' => new self('member', 'Guide de l\'utilisateur', 'Le site Cinégest et votre espace membre', 'Découvrez le site, recherchez vos films, suivez nos productions et gérez votre compte et vos favoris.', 'Membre du site', $prepared, [], false, 'site-home', 'Guide-utilisateur-Cinegest'),
            'admin'  => new self('admin', 'Guide de l\'administrateur', 'Manuel complet de l\'espace pro', 'Toutes les fonctionnalités de Cinégest : production, casting, contrats, comptes, droits, traçabilité et administration technique.', $profile, $prepared, $matrix, true, 'dashboard', 'Guide-administrateur-Cinegest'),
            default  => new self('role', 'Guide de l\'espace pro', 'Profil ' . $profile, $description !== '' ? $description : 'Les fonctionnalités de l\'espace pro accessibles à votre profil.', $profile, $prepared, $matrix, $super, $super ? 'dashboard' : 'dashboard-prod', 'Guide-' . self::slug($profile) . '-Cinegest'),
        };
    }

    public static function imagePath(string $file): string
    {
        $dir = str_starts_with($file, 'art/') ? 'guide/art/' : 'guide/';
        return BASE_PATH . '/public/assets/img/' . $dir . basename($file) . '.jpg';
    }

    public function date(): string
    {
        return self::MOIS[(int) date('n') - 1] . ' ' . date('Y');
    }

    public function shotCount(): int
    {
        return array_sum(array_map(static fn ($s) => count($s['shots']), $this->sections));
    }

    public function audience(): string
    {
        return match ($this->kind) {
            'member' => 'Membres du site',
            'admin'  => 'Super administrateur',
            default  => $this->profile,
        };
    }

    /** Signature du contenu, pour le cache des fichiers générés. */
    public function hash(string $format, string $engine): string
    {
        return md5(json_encode([$format, $engine, Guide::VERSION, $this->kind, $this->title, $this->subtitle, $this->sections, $this->matrix, date('Y-m'), filemtime(__FILE__), self::shotsStamp()]) ?: '');
    }

    /** Date de la capture d'écran la plus récente : une capture refaite régénère les documents. */
    private static function shotsStamp(): int
    {
        $latest = 0;
        foreach (glob(BASE_PATH . '/public/assets/img/guide/*.jpg') ?: [] as $img) {
            $latest = max($latest, (int) filemtime($img));
        }
        return $latest;
    }

    private static function slug(string $text): string
    {
        $t = strtr($text, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c', 'É' => 'E', 'È' => 'E', 'À' => 'A', 'Ç' => 'C', '&' => 'et']);
        return trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $t), '-') ?: 'profil';
    }
}
