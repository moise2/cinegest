<?php

declare(strict_types=1);

namespace App\Support;

/** Notes de démonstration (1 à 5 étoiles) sur les productions sorties. Requêtes rejouables sans doublon. */
final class RatingsContent
{
    /** slug => [e-mail => note] */
    public static function data(): array
    {
        $a = 'admin@cinegest.local'; $p = 'producteur@cinegest.local'; $r = 'regisseur@cinegest.local'; $h = 'rh@cinegest.local'; $l = 'lecteur@cinegest.local';
        return [
            'les-lumieres-d-abidjan'  => [$a => 5, $p => 5, $r => 4, $h => 5, $l => 4],
            'le-dernier-griot'        => [$a => 5, $p => 4, $r => 5, $h => 4],
            'horizon-lagune'          => [$a => 4, $p => 3, $r => 4, $h => 4],
            'koro'                    => [$a => 4, $p => 5, $r => 4, $h => 3, $l => 5],
            'maree-haute'             => [$a => 3, $p => 4, $r => 3],
            'le-silence-des-collines' => [$a => 5, $p => 4, $r => 4, $h => 5],
            'les-enfants-du-plateau'  => [$a => 4, $p => 4, $r => 5],
            'cacao-l-or-brun'         => [$a => 5, $p => 4, $h => 5],
            'les-jardins-de-cocody'   => [$a => 5, $p => 5, $r => 4, $h => 4],
        ];
    }

    public static function statements(): array
    {
        $sql = [];
        foreach (self::data() as $slug => $notes) {
            foreach ($notes as $email => $note) {
                $sql[] = sprintf(
                    "INSERT IGNORE INTO notes (user_id, film_id, note) SELECT u.id, f.id, %d FROM users u, films f WHERE u.email = '%s' AND f.slug = '%s';",
                    $note, $email, $slug
                );
            }
        }
        return $sql;
    }
}