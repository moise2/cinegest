<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Séries de démonstration : fiche, casting (avec description des personnages), équipes,
 * saisons, épisodes et acteurs présents dans chaque épisode.
 *
 * Les requêtes produites sont indépendantes des identifiants et peuvent être rejouées sans doublon
 * (seeder, « php bin/console content:films »).
 */
final class SeriesContent
{
    public static function data(): array
    {
        return [
            [
                'titre' => 'Les Jardins de Cocody', 'slug' => 'les-jardins-de-cocody', 'genre' => 'Drame',
                'statut' => 'sorti', 'duree' => 52, 'budget' => 1200000000, 'debut' => '2024-02-10', 'sortie' => '2024-09-15', 'featured' => 1,
                'synopsis' => "Dans une grande maison de Cocody entourée d'un jardin légendaire, Mama Adèle Ehouman règne depuis quarante ans sur sa famille et sur l'entreprise de pépinières qu'elle a fondée. Le jour où elle annonce qu'elle se retire, chacun de ses enfants pense être l'héritier naturel.\n\nAlliances, rivalités, secrets de famille et grandes réconciliations : saison après saison, la série suit trois générations qui apprennent que ce qui pousse le mieux dans ce jardin, ce sont les racines.",
                'themes' => 'Famille, héritage, transmission, entreprise familiale',
                'cast' => [
                    'Joëlle ATANGANA'    => ['Mama Adèle Ehouman', 'principal', "Fondatrice des Pépinières Ehouman et matriarche de la famille. Elle a toujours eu le dernier mot, et n'a pas l'intention que cela change."],
                    'Serge MBALLA'       => ['Paul Ehouman', 'principal', "Fils aîné, directeur de l'entreprise depuis dix ans. Il se croit l'héritier désigné."],
                    'Bénédicte AKA'      => ['Sandrine Ehouman', 'principal', "Épouse de Paul, avocate brillante. Elle connaît les failles juridiques de la succession mieux que quiconque."],
                    'Emmanuel KOFFI'     => ['Junior Ehouman', 'secondaire', "Fils cadet, musicien, qui a quitté l'entreprise pour vivre de son art. Le préféré de sa mère."],
                    'Nafissatou DIABATÉ' => ['Rokia', 'secondaire', "Gouvernante de la maison depuis trente ans. Elle sait tout, ne dit rien, jusqu'au jour où elle parle."],
                    'Kwame MENSAH'       => ['Kwame Asante', 'secondaire', "Investisseur ghanéen intéressé par les Pépinières, et par Sandrine."],
                ],
                'equipes' => ['Équipe Image A', 'Équipe Son', 'Costumes & HMC', 'Post-production'],
                'saisons' => [
                    [1, 'L\'héritage', 2024, "Mama Adèle annonce son retrait. Paul, Sandrine et Junior se disputent la direction des Pépinières.", [
                        [1, 'Le jardin de Mama', "Pour ses 70 ans, Mama Adèle réunit toute la famille dans le jardin et annonce qu'elle se retire. Personne ne s'attendait au nom qu'elle prononce.", 54, '2024-09-15', 'Désirée Kouassi', ['Mama Adèle Ehouman', 'Paul Ehouman', 'Sandrine Ehouman', 'Junior Ehouman', 'Rokia']],
                        [2, 'La part de chacun', "Le notaire dévoile les parts de l'entreprise. Sandrine prépare une contre-attaque juridique pendant que Paul cherche des appuis.", 51, '2024-09-22', 'Désirée Kouassi', ['Paul Ehouman', 'Sandrine Ehouman', 'Mama Adèle Ehouman']],
                        [3, 'Le concert de Junior', "Junior donne son premier grand concert au Palais de la Culture. Toute la famille vient, chacun pour de mauvaises raisons.", 53, '2024-09-29', 'Yves Akessé', ['Junior Ehouman', 'Mama Adèle Ehouman', 'Paul Ehouman', 'Rokia']],
                        [4, 'Ce que Rokia savait', "Une lettre retrouvée dans la serre révèle un secret sur la naissance de Junior. Rokia doit choisir entre loyauté et vérité.", 56, '2024-10-06', 'Yves Akessé', ['Rokia', 'Mama Adèle Ehouman', 'Junior Ehouman', 'Sandrine Ehouman']],
                    ]],
                    [2, 'Les fondations', 2025, "Un investisseur venu d'Accra propose de racheter les Pépinières. La famille doit choisir entre l'argent et ce qu'elle a construit.", [
                        [1, 'Le retour d\'Accra', "Kwame Asante arrive avec une offre de rachat qui divise la famille dès le premier dîner.", 52, '2025-10-05', 'Désirée Kouassi', ['Kwame Asante', 'Paul Ehouman', 'Sandrine Ehouman', 'Mama Adèle Ehouman']],
                        [2, 'Le procès', "Paul attaque en justice la décision de sa mère. Sandrine plaide contre son propre mari.", 55, '2025-10-12', 'Désirée Kouassi', ['Paul Ehouman', 'Sandrine Ehouman', 'Mama Adèle Ehouman']],
                        [3, 'La nuit des Jardins', "Une tempête dévaste le jardin pendant la nuit. Toute la famille se retrouve pour sauver les arbres.", 50, '2025-10-19', 'Yves Akessé', ['Mama Adèle Ehouman', 'Paul Ehouman', 'Junior Ehouman', 'Rokia', 'Sandrine Ehouman']],
                        [4, 'Nouvelles racines', "Le jour de la signature, Mama Adèle fait un dernier geste qui change l'avenir des Pépinières.", 58, '2025-10-26', 'Yves Akessé', ['Mama Adèle Ehouman', 'Paul Ehouman', 'Sandrine Ehouman', 'Junior Ehouman', 'Rokia', 'Kwame Asante']],
                    ]],
                ],
            ],
            [
                'titre' => 'Brigade Lagune', 'slug' => 'brigade-lagune', 'genre' => 'Policier',
                'statut' => 'en_tournage', 'duree' => 48, 'budget' => 950000000, 'debut' => '2026-09-01', 'sortie' => '2027-03-01', 'featured' => 1,
                'synopsis' => "La brigade fluviale d'Abidjan est la plus petite unité de police de la ville, et la plus méprisée. Quand la capitaine Esther Koné en prend la tête, elle hérite de trois bateaux, d'un lieutenant désabusé et d'un premier corps repêché sur la lagune Ébrié.\n\nChaque épisode suit une enquête sur l'eau ou sur les rives, de Treichville à l'île Boulay, tandis qu'un fil rouge traverse la saison : une taupe renseigne les trafiquants de l'intérieur de la police.",
                'themes' => 'Enquête policière, lagune, corruption, équipe',
                'cast' => [
                    'Marie-Laure ESSIS'     => ['Capitaine Esther Koné', 'principal', "Nouvelle cheffe de la brigade fluviale, méthodique et inflexible. Elle a été mutée ici pour la faire taire."],
                    'Ibrahim Sékou BAMBA'   => ['Lieutenant Moussa Diomandé', 'principal', "Vingt ans sur la lagune, il connaît chaque pêcheur et chaque passe. Désabusé, mais incorruptible."],
                    'Christelle N\'GUESSAN' => ['Dr Awa Sylla', 'secondaire', "Médecin légiste, franc-parler et humour noir. Elle voit sur les corps ce que les autres ne veulent pas voir."],
                    'Abdoulaye SANOGO'      => ['Commissaire divisionnaire Tapé', 'secondaire', "Supérieur hiérarchique d'Esther, jovial en public, insaisissable en privé."],
                    'Rasmané OUÉDRAOGO'     => ['Papa Lagune', 'secondaire', "Vieux pêcheur et informateur de la brigade. Il entend tout ce qui se dit sur l'eau."],
                ],
                'equipes' => ['Équipe Image A', 'Équipe Lumière', 'Studio VFX', 'Régie générale'],
                'saisons' => [
                    [1, null, 2027, "Esther Koné prend la tête de la brigade fluviale et découvre qu'un informateur au sein de la police alimente les trafics sur la lagune.", [
                        [1, 'Corps sur la lagune', "Un corps est repêché au pied du pont Félix-Houphouët-Boigny. Pour sa première enquête, Esther doit composer avec un lieutenant qui ne veut pas d'elle.", 49, null, 'Owell Brown', ['Capitaine Esther Koné', 'Lieutenant Moussa Diomandé', 'Dr Awa Sylla']],
                        [2, 'Les pirogues fantômes', "Des pirogues disparaissent chaque nuit au large de Vridi. Papa Lagune accepte de parler, à ses conditions.", 47, null, 'Owell Brown', ['Capitaine Esther Koné', 'Lieutenant Moussa Diomandé', 'Papa Lagune']],
                        [3, 'Treichville, 4 h du matin', "Une course-poursuite en bateau se termine dans les ruelles de Treichville. Le suspect connaissait l'itinéraire de la brigade.", 48, null, 'Fanta Coulibaly', ['Capitaine Esther Koné', 'Lieutenant Moussa Diomandé', 'Commissaire divisionnaire Tapé']],
                        [4, 'L\'île Boulay', "La brigade débarque sur l'île Boulay pour retrouver un témoin. La marée les y retient toute la nuit.", 50, null, 'Fanta Coulibaly', ['Capitaine Esther Koné', 'Lieutenant Moussa Diomandé', 'Papa Lagune', 'Dr Awa Sylla']],
                        [5, 'La taupe', "Esther tend un piège pour démasquer l'informateur. Les soupçons se portent sur quelqu'un de très proche.", 48, null, 'Owell Brown', ['Capitaine Esther Koné', 'Commissaire divisionnaire Tapé', 'Lieutenant Moussa Diomandé']],
                        [6, 'Marée noire', "Une nappe de carburant envahit la lagune. Derrière la catastrophe, le réseau que la brigade traque depuis le début.", 52, null, 'Owell Brown', ['Capitaine Esther Koné', 'Lieutenant Moussa Diomandé', 'Dr Awa Sylla', 'Papa Lagune', 'Commissaire divisionnaire Tapé']],
                    ]],
                ],
                'episode_statuts' => [1 => 'post_production', 2 => 'post_production', 3 => 'en_tournage', 4 => 'en_tournage', 5 => 'en_ecriture', 6 => 'en_ecriture'],
            ],
            [
                'titre' => 'Akwaba Hôtel', 'slug' => 'akwaba-hotel', 'genre' => 'Comédie',
                'statut' => 'en_preparation', 'duree' => 26, 'budget' => 600000000, 'debut' => '2027-02-15', 'sortie' => '2027-10-01', 'featured' => 0,
                'synopsis' => "À Grand-Bassam, l'Akwaba Hôtel a connu des jours meilleurs. Djeneba, sa gérante, a une saison pour le remettre à flot avant que la banque ne le reprenne. Avec un réceptionniste trop bavard, une cuisinière de génie et un client français installé dans la chambre 12 depuis quinze ans, tout peut arriver.\n\nUne comédie en épisodes courts : chaque épisode, un nouveau client, une nouvelle catastrophe, et une équipe qui finit toujours par s'en sortir.",
                'themes' => 'Comédie de situation, hôtellerie, débrouille, Grand-Bassam',
                'cast' => [
                    'Fatoumata TOURÉ'   => ['Djeneba', 'principal', "Gérante de l'hôtel, énergique et pleine d'idées, toujours au bord de la crise de nerfs."],
                    'Lassina KONÉ'      => ['Maxime', 'principal', "Réceptionniste charmeur qui raconte trop de choses aux clients, et souvent les mauvaises."],
                    'Aminata COULIBALY' => ['Tata Pélagie', 'secondaire', "Cuisinière de l'hôtel. Son kédjénou attire les clients, son caractère les fait fuir."],
                    'Antoine DUPONT'    => ['Monsieur Bernard', 'secondaire', "Retraité français installé chambre 12 depuis quinze ans. Il considère l'hôtel comme sa maison."],
                ],
                'equipes' => ['Atelier Décors', 'Équipe Son'],
                'saisons' => [
                    [1, null, 2027, "Djeneba a une saison pour sauver l'Akwaba Hôtel de la faillite.", [
                        [1, 'Complet !', "Pour la première fois depuis des années, l'hôtel affiche complet. Problème : il n'y a de l'eau chaude que dans trois chambres.", 26, null, null, ['Djeneba', 'Maxime', 'Tata Pélagie', 'Monsieur Bernard']],
                        [2, 'Le mariage du siècle', "Un riche homme d'affaires réserve tout l'hôtel pour le mariage de sa fille. La mariée, elle, n'est pas au courant.", 26, null, null, ['Djeneba', 'Maxime', 'Tata Pélagie']],
                        [3, 'Coupure de courant', "Une coupure de courant plonge l'hôtel dans le noir le soir où un inspecteur des impôts séjourne chambre 7.", 25, null, null, ['Djeneba', 'Maxime', 'Monsieur Bernard']],
                        [4, 'Le critique gastronomique', "Un célèbre critique culinaire arrive incognito. Tata Pélagie est persuadée de l'avoir reconnu, et se trompe de client.", 27, null, null, ['Tata Pélagie', 'Djeneba', 'Maxime', 'Monsieur Bernard']],
                        [5, 'La fête de fin de saison', "Pour sauver l'hôtel, toute l'équipe organise une grande fête sur la plage. La banque a été invitée.", 28, null, null, ['Djeneba', 'Maxime', 'Tata Pélagie', 'Monsieur Bernard']],
                    ]],
                ],
                'episode_statuts' => [1 => 'en_ecriture', 2 => 'en_ecriture', 3 => 'en_ecriture', 4 => 'en_ecriture', 5 => 'en_ecriture'],
            ],
        ];
    }

    /** Requêtes SQL d'insertion (idempotentes, indépendantes des identifiants). */
    public static function statements(): array
    {
        $q = static fn (mixed $v): string => $v === null ? 'NULL' : (is_int($v) ? (string) $v : "'" . str_replace(['\\', "'"], ['\\\\', "''"], (string) $v) . "'");
        $sql = [];
        foreach (self::data() as $s) {
            $slug = $q($s['slug']);
            $sql[] = sprintf(
                'INSERT INTO films (titre, slug, genre, type_production, synopsis, themes, duree, budget, date_debut_tournage, date_sortie, statut, is_published, is_featured, created_at)
                 SELECT %s, %s, %s, \'serie\', %s, %s, %s, %s, %s, %s, %s, 1, %s, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM films WHERE slug = %s);',
                $q($s['titre']), $slug, $q($s['genre']), $q($s['synopsis']), $q($s['themes']), $q($s['duree']), $q($s['budget']),
                $q($s['debut']), $q($s['sortie']), $q($s['statut']), $q($s['featured']), $slug
            );
            foreach ($s['cast'] as $acteur => [$perso, $type, $desc]) {
                $sql[] = sprintf(
                    "INSERT IGNORE INTO jouer (film_id, acteur_id, nom_personnage, type_role, description_personnage)
                     SELECT f.id, a.id, %s, %s, %s FROM films f, acteurs a WHERE f.slug = %s AND CONCAT(a.prenoms, ' ', a.nom) = %s;",
                    $q($perso), $q($type), $q($desc), $slug, $q($acteur)
                );
            }
            $sql[] = sprintf(
                'INSERT IGNORE INTO travailler_sur (equipe_id, film_id) SELECT e.id, f.id FROM equipes_techniques e, films f WHERE f.slug = %s AND e.nom_equipe IN (%s);',
                $slug, implode(', ', array_map($q, $s['equipes']))
            );
            foreach ($s['saisons'] as [$num, $titre, $annee, $synopsis, $episodes]) {
                $sql[] = sprintf(
                    'INSERT IGNORE INTO saisons (film_id, numero, titre, synopsis, annee) SELECT id, %d, %s, %s, %s FROM films WHERE slug = %s;',
                    $num, $q($titre), $q($synopsis), $q($annee), $slug
                );
                foreach ($episodes as [$en, $et, $resume, $duree, $date, $real, $persos]) {
                    $statut = $s['episode_statuts'][$en] ?? ($date !== null ? 'diffuse' : 'en_ecriture');
                    $sql[] = sprintf(
                        'INSERT IGNORE INTO episodes (saison_id, numero, titre, resume, duree, date_diffusion, realisateur, statut)
                         SELECT s.id, %d, %s, %s, %s, %s, %s, %s FROM saisons s JOIN films f ON f.id = s.film_id WHERE f.slug = %s AND s.numero = %d;',
                        $en, $q($et), $q($resume), $q($duree), $q($date), $q($real), $q($statut), $slug, $num
                    );
                    $sql[] = sprintf(
                        'INSERT IGNORE INTO episode_acteur (episode_id, acteur_id)
                         SELECT e.id, j.acteur_id FROM episodes e JOIN saisons s ON s.id = e.saison_id JOIN films f ON f.id = s.film_id
                         JOIN jouer j ON j.film_id = f.id WHERE f.slug = %s AND s.numero = %d AND e.numero = %d AND j.nom_personnage IN (%s);',
                        $slug, $num, $en, implode(', ', array_map($q, $persos))
                    );
                }
            }
        }
        return $sql;
    }
}
