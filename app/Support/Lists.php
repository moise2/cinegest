<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Référentiels métier (valeurs autorisées + libellés + couleurs de badge).
 * Point d'extension unique : ajouter une valeur ici suffit à l'exposer dans l'interface.
 */
final class Lists
{
    public const GENRES = [
        'Action', 'Animation', 'Aventure', 'Biopic', 'Comédie', 'Documentaire', 'Drame',
        'Fantastique', 'Historique', 'Horreur', 'Musical', 'Policier', 'Romance', 'Science-fiction', 'Thriller',
    ];

    public const FILM_STATUTS = [
        'en_preparation'  => ['label' => 'En préparation', 'color' => 'info'],
        'en_tournage'     => ['label' => 'En tournage', 'color' => 'warning'],
        'post_production' => ['label' => 'Post-production', 'color' => 'secondary'],
        'sorti'           => ['label' => 'Sorti', 'color' => 'success'],
        'annule'          => ['label' => 'Annulé', 'color' => 'danger'],
    ];

    /** Type de production : un film, une série (saisons et épisodes) ou un documentaire. */
    public const TYPE_PRODUCTIONS = [
        'film'         => ['label' => 'Film', 'color' => 'primary'],
        'serie'        => ['label' => 'Série', 'color' => 'warning'],
        'documentaire' => ['label' => 'Documentaire', 'color' => 'info'],
    ];

    public const EPISODE_STATUTS = [
        'en_ecriture'     => ['label' => 'En écriture', 'color' => 'secondary'],
        'en_tournage'     => ['label' => 'En tournage', 'color' => 'warning'],
        'post_production' => ['label' => 'Post-production', 'color' => 'info'],
        'diffuse'         => ['label' => 'Diffusé', 'color' => 'success'],
    ];

    public const TYPE_ROLES = [
        'principal'  => ['label' => 'Rôle principal', 'color' => 'primary'],
        'secondaire' => ['label' => 'Second rôle', 'color' => 'info'],
        'figuration' => ['label' => 'Figuration', 'color' => 'secondary'],
        'cameo'      => ['label' => 'Caméo', 'color' => 'warning'],
        'voix'       => ['label' => 'Voix', 'color' => 'success'],
    ];

    public const SCENE_STATUTS = [
        'a_tourner' => ['label' => 'À tourner', 'color' => 'warning'],
        'tournee'   => ['label' => 'Tournée', 'color' => 'info'],
        'montee'    => ['label' => 'Montée', 'color' => 'success'],
    ];

    public const CONTRAT_TYPES = [
        'cachet'       => 'Cachet',
        'cdd_usage'    => "CDD d'usage",
        'intermittent' => 'Intermittent du spectacle',
        'prestation'   => 'Prestation de service',
        'cdi'          => 'CDI',
    ];

    public const CONTRAT_STATUTS = [
        'brouillon' => ['label' => 'Brouillon', 'color' => 'secondary'],
        'signe'     => ['label' => 'Signé', 'color' => 'info'],
        'en_cours'  => ['label' => 'En cours', 'color' => 'success'],
        'termine'   => ['label' => 'Terminé', 'color' => 'primary'],
        'resilie'   => ['label' => 'Résilié', 'color' => 'danger'],
    ];

    public const TYPE_LIEUX = [
        'studio'    => 'Studio',
        'exterieur' => 'Extérieur',
        'interieur' => 'Intérieur naturel',
        'urbain'    => 'Urbain',
        'nature'    => 'Nature',
        'monument'  => 'Monument',
    ];

    public const DEPARTEMENTS = [
        'Réalisation', 'Image', 'Son', 'Lumière', 'Décors', 'Costumes', 'Maquillage', 'Montage',
        'Effets spéciaux', 'Production', 'Régie', 'Machinerie',
    ];

    public const ROLE_COLORS = ['primary', 'secondary', 'success', 'info', 'warning', 'danger'];

    /** Libellés des modules de permissions (ordre d'affichage). */
    public const MODULES = [
        'dashboard'   => 'Tableau de bord',
        'films'       => 'Films',
        'scenes'      => 'Scènes',
        'acteurs'     => 'Acteurs',
        'lieux'       => 'Lieux de tournage',
        'equipes'     => 'Équipes techniques',
        'techniciens' => 'Techniciens',
        'contrats'    => 'Contrats',
        'users'       => 'Utilisateurs',
        'roles'       => 'Rôles & permissions',
        'logs'        => "Journal d'activité",
    ];

    public const ACTIONS = [
        'view'   => 'Consulter',
        'create' => 'Créer',
        'edit'   => 'Modifier',
        'delete' => 'Supprimer',
    ];

    public static function label(array $list, ?string $key): string
    {
        if ($key === null || !isset($list[$key])) {
            return (string) $key;
        }
        return is_array($list[$key]) ? $list[$key]['label'] : $list[$key];
    }

    public static function badge(array $list, ?string $key): string
    {
        $item = $list[$key ?? ''] ?? null;
        $label = is_array($item) ? $item['label'] : ($item ?? (string) $key);
        $color = is_array($item) ? $item['color'] : 'secondary';
        return '<span class="badge badge-' . $color . '">' . e($label) . '</span>';
    }

    /** Liste clé => libellé pour un <select>. */
    public static function options(array $list): array
    {
        $out = [];
        foreach ($list as $key => $value) {
            if (is_int($key)) {
                $out[$value] = $value;
            } else {
                $out[$key] = is_array($value) ? $value['label'] : $value;
            }
        }
        return $out;
    }
}
