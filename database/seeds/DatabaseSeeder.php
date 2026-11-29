<?php

declare(strict_types=1);

use App\Core\Database;
use App\Support\Lists;

/**
 * Données initiales : permissions, rôles, comptes + jeu de démonstration réaliste.
 *
 * Deux modes :
 *  - base de données : les lignes sont insérées directement (php bin/console db:seed) ;
 *  - export SQL     : les lignes sont écrites sous forme d'INSERT (php bin/console db:export-sql),
 *                     pour un import via phpMyAdmin sans ligne de commande.
 * Les identifiants sont attribués par le seeder lui-même : les deux modes produisent les mêmes données.
 */
final class DatabaseSeeder
{
    public const DEMO_PASSWORD = 'Password@123';
    public const ADMIN_EMAIL = 'admin@cinegest.local';
    public const ADMIN_PASSWORD = 'Admin@12345';

    /** Tables d'association sans colonne id. */
    private const PIVOTS = ['jouer', 'apparaitre', 'travailler_sur', 'role_permission', 'user_role'];

    private array $ids = [];
    private int $contratCounter = 0;

    /**
     * @param Closure(string):void        $out  messages de progression
     * @param ?Closure(string):void       $sql  si fourni : mode export (reçoit chaque requête INSERT)
     */
    public function __construct(private Closure $out, private ?Closure $sql = null)
    {
    }

    public function run(bool $demo = true): void
    {
        if ($this->sql === null && (int) Database::scalar('SELECT COUNT(*) FROM users') > 0) {
            $this->say('  La base contient déjà des utilisateurs : insertion ignorée (utilisez migrate:fresh --seed pour repartir de zéro).');
            return;
        }
        mt_srand(2026);
        $this->security();
        if ($demo) {
            $this->demo();
            $this->notifications();
            // Fiches films complètes (synopsis, thèmes, personnages, scènes)
            foreach (array_merge(\App\Support\FilmContent::statements(), \App\Support\SeriesContent::statements(), \App\Support\RatingsContent::statements()) as $stmt) {
                $this->sql !== null ? ($this->sql)($stmt) : Database::execute($stmt);
            }
        }
    }

    private function say(string $message): void
    {
        ($this->out)($message);
    }

    /** Insère une ligne (ou l'écrit en SQL) et retourne son identifiant. */
    private function insert(string $table, array $row): int
    {
        $id = 0;
        if (!in_array($table, self::PIVOTS, true)) {
            $id = $this->ids[$table] = ($this->ids[$table] ?? 0) + 1;
            $row = ['id' => $id] + $row;
        }
        if ($this->sql !== null) {
            ($this->sql)(sprintf(
                'INSERT INTO `%s` (%s) VALUES (%s);',
                $table,
                implode(', ', array_map(static fn ($c) => "`$c`", array_keys($row))),
                implode(', ', array_map([self::class, 'literal'], $row))
            ));
        } else {
            Database::insert($table, $row);
        }
        return $id;
    }

    public static function literal(mixed $value): string
    {
        return match (true) {
            $value === null  => 'NULL',
            is_bool($value)  => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            default => "'" . str_replace(['\\', "'", "\0", "\n", "\r"], ['\\\\', "\\'", '\\0', '\\n', '\\r'], (string) $value) . "'",
        };
    }

    /**
     * Rôles par défaut et leurs permissions : [nom, slug, description, couleur, système, permissions].
     * Principe : chacun consulte ce dont il a besoin, ne crée/modifie que son périmètre,
     * et la suppression est réservée aux administrateurs. Le journal d'activité (historique
     * des utilisateurs) est réservé au super administrateur.
     */
    public static function roleDefinitions(array $all): array
    {
        $pick = static fn (array $mods, array $actions) => array_values(array_filter(
            $all,
            static fn ($p) => in_array(strstr($p, '.', true), $mods, true) && in_array(substr(strrchr($p, '.'), 1), $actions, true)
        ));
        $content = ['films', 'scenes', 'lieux', 'acteurs', 'techniciens', 'equipes', 'contrats'];

        return [
            ['Super administrateur', 'super-admin', 'Accès total à la plateforme, y compris la sécurité et l\'historique des utilisateurs.', 'danger', 1, []],
            ['Administrateur', 'administrateur', 'Gère les contenus et les comptes utilisateurs (sans les rôles ni l\'historique).', 'primary', 1,
                array_merge(['dashboard.view'], $pick($content, ['view', 'create', 'edit', 'delete']), $pick(['users'], ['view', 'create', 'edit']))],
            ['Producteur', 'producteur', 'Pilote les films, les scènes, le casting et les contrats (sans suppression).', 'secondary', 0,
                array_merge(['dashboard.view'], $pick($content, ['view']), $pick(['films', 'scenes', 'acteurs', 'contrats'], ['create', 'edit']))],
            ['Régisseur', 'regisseur', 'Organise les tournages : scènes et lieux (sans suppression).', 'warning', 0,
                array_merge(['dashboard.view'], $pick(['films', 'scenes', 'lieux', 'acteurs', 'techniciens', 'equipes'], ['view']), $pick(['scenes', 'lieux'], ['create', 'edit']))],
            ['Chargé RH & casting', 'rh-casting', 'Gère acteurs, techniciens, équipes et contrats (sans suppression).', 'success', 0,
                array_merge(['dashboard.view'], $pick(['films', 'acteurs', 'techniciens', 'equipes', 'contrats'], ['view']), $pick(['acteurs', 'techniciens', 'equipes', 'contrats'], ['create', 'edit']))],
            ['Lecteur', 'lecteur', 'Membre du site public : profil et favoris (pas d\'accès au back-office).', 'info', 0, []],
        ];
    }

    // ------------------------------------------------------------------
    //  Sécurité : permissions, rôles, comptes
    // ------------------------------------------------------------------
    private function security(): void
    {
        $now = date('Y-m-d H:i:s');
        $perms = [];
        foreach (Lists::MODULES as $module => $moduleLabel) {
            $actions = in_array($module, ['dashboard', 'logs'], true) ? ['view' => 'Consulter'] : Lists::ACTIONS;
            foreach ($actions as $action => $actionLabel) {
                $slug = "$module.$action";
                $perms[$slug] = $this->insert('permissions', [
                    'name' => $actionLabel . ' — ' . $moduleLabel, 'slug' => $slug, 'module' => $module, 'created_at' => $now,
                ]);
            }
        }

        $roles = self::roleDefinitions(array_keys($perms));

        $roleIds = [];
        foreach ($roles as [$name, $slug, $desc, $color, $system, $rolePerms]) {
            $roleIds[$slug] = $this->insert('roles', [
                'name' => $name, 'slug' => $slug, 'description' => $desc, 'color' => $color,
                'is_system' => $system, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach (array_unique($rolePerms) as $p) {
                $this->insert('role_permission', ['role_id' => $roleIds[$slug], 'permission_id' => $perms[$p]]);
            }
        }
        $this->say('  OK  ' . count($perms) . ' permissions et ' . count($roles) . ' rôles');

        $users = [
            ['Administrateur CinéGest', self::ADMIN_EMAIL, self::ADMIN_PASSWORD, 'super-admin'],
            ['Awa Koné', 'producteur@cinegest.local', self::DEMO_PASSWORD, 'producteur'],
            ['Yao Kouassi', 'regisseur@cinegest.local', self::DEMO_PASSWORD, 'regisseur'],
            ['Mariam Traoré', 'rh@cinegest.local', self::DEMO_PASSWORD, 'rh-casting'],
            ['Jean-Marc Lago', 'lecteur@cinegest.local', self::DEMO_PASSWORD, 'lecteur'],
        ];
        foreach ($users as [$name, $email, $password, $role]) {
            $id = $this->insert('users', [
                'name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT),
                'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->insert('user_role', ['user_id' => $id, 'role_id' => $roleIds[$role]]);
        }
        $this->say('  OK  ' . count($users) . ' comptes utilisateurs');
    }

    // ------------------------------------------------------------------
    //  Jeu de démonstration
    // ------------------------------------------------------------------
    private function demo(): void
    {
        $d = static fn (int $days) => date('Y-m-d', strtotime(($days >= 0 ? '+' : '') . $days . ' days'));
        $now = date('Y-m-d H:i:s');

        $lieux = [
            ['Tours du Plateau', 'Boulevard de la République', 'Abidjan', "Côte d'Ivoire", 'urbain', 'Quartier des affaires aux façades de verre, idéal pour les plans aériens et les scènes de bureau.'],
            ['Pont Henri-Konan-Bédié', 'Lagune Ébrié', 'Abidjan', "Côte d'Ivoire", 'monument', 'Pont à haubans emblématique : poursuites et plans de coucher de soleil sur la lagune.'],
            ['Quartier France', 'Rue du Commerce', 'Grand-Bassam', "Côte d'Ivoire", 'monument', "Architecture coloniale classée au patrimoine mondial, ambiance d'époque garantie."],
            ["Plage d'Assinie", "Route d'Assinie-Mafia", 'Assinie', "Côte d'Ivoire", 'nature', 'Longue plage de sable fin entre lagune et océan, lumière dorée en fin de journée.'],
            ['Basilique Notre-Dame-de-la-Paix', 'Boulevard Houphouët-Boigny', 'Yamoussoukro', "Côte d'Ivoire", 'monument', "Monumental édifice et esplanade, autorisations à prévoir trois mois à l'avance."],
            ['Cascades de Man', 'Route de Biankouma', 'Man', "Côte d'Ivoire", 'nature', "Chutes d'eau au cœur de la forêt tropicale de l'Ouest montagneux."],
            ['Studios Riviera', 'Riviera Palmeraie', 'Abidjan', "Côte d'Ivoire", 'studio', 'Deux plateaux insonorisés de 800 m², fond vert et loges.'],
            ['Marché de Treichville', 'Avenue 16', 'Abidjan', "Côte d'Ivoire", 'urbain', 'Marché vivant et coloré, tournage tôt le matin recommandé.'],
            ['Parc national du Banco', 'Autoroute du Nord', 'Abidjan', "Côte d'Ivoire", 'nature', 'Forêt primaire en pleine ville, sentiers et rivière.'],
            ['Île de Gorée', 'Embarcadère de Dakar', 'Dakar', 'Sénégal', 'exterieur', 'Ruelles ocre et maisons à balcons, accès par chaloupe.'],
            ['Villa Akwaba', 'Cocody Ambassades', 'Abidjan', "Côte d'Ivoire", 'interieur', 'Villa contemporaine avec piscine, décor de drame familial.'],
            ['Studio Lumière Saint-Denis', '12 rue des Studios', 'Saint-Denis', 'France', 'studio', 'Studio partenaire pour la post-synchronisation et les effets.'],
        ];
        $lieuIds = [];
        foreach ($lieux as [$nom, $adr, $ville, $pays, $type, $desc]) {
            $lieuIds[] = $this->insert('lieux_tournage', [
                'nom_lieu' => $nom, 'adresse' => $adr, 'ville' => $ville, 'pays' => $pays, 'type_lieu' => $type,
                'description' => $desc, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $acteurs = [
            ['KOUAMÉ', 'Aya Grâce', '1992-04-12', 'Ivoirienne'], ['DIALLO', 'Moussa', '1985-09-03', 'Sénégalaise'],
            ['TOURÉ', 'Fatoumata', '1997-01-22', 'Malienne'], ['BAMBA', 'Ibrahim Sékou', '1979-11-30', 'Ivoirienne'],
            ["N'GUESSAN", 'Christelle', '1994-06-18', 'Ivoirienne'], ['OUÉDRAOGO', 'Rasmané', '1988-02-07', 'Burkinabè'],
            ['MBALLA', 'Serge', '1983-08-25', 'Camerounaise'], ['LEROY', 'Camille', '1990-03-14', 'Française'],
            ['YAO', 'Konan Désiré', '1975-12-01', 'Ivoirienne'], ['ADJOVI', 'Prisca', '1999-07-09', 'Béninoise'],
            ['MENSAH', 'Kwame', '1986-05-27', 'Ghanéenne'], ['COULIBALY', 'Aminata', '1993-10-16', 'Ivoirienne'],
            ['GBAGBO', 'Jean-Patrick', '1981-04-04', 'Ivoirienne'], ['SOW', 'Ndèye Khady', '1996-09-21', 'Sénégalaise'],
            ['KONÉ', 'Lassina', '1970-06-10', 'Ivoirienne'], ['ESSIS', 'Marie-Laure', '1989-12-24', 'Ivoirienne'],
            ['DUPONT', 'Antoine', '1984-02-19', 'Française'], ['TRAORÉ', 'Salif', '1991-08-08', 'Malienne'],
            ['AKA', 'Bénédicte', '2001-03-02', 'Ivoirienne'], ['NDIAYE', 'Ousmane', '1977-11-11', 'Sénégalaise'],
            ['KOFFI', 'Emmanuel', '1995-01-30', 'Ivoirienne'], ['ATANGANA', 'Joëlle', '1987-07-15', 'Camerounaise'],
            ['SANOGO', 'Abdoulaye', '1982-05-05', 'Burkinabè'], ['DIABATÉ', 'Nafissatou', '1998-04-28', 'Ivoirienne'],
        ];
        $bios = [
            "Révélé·e par le théâtre avant de conquérir le grand écran, reconnu·e pour l'intensité de son jeu.",
            "Formé·e à l'INSAAC d'Abidjan, alterne cinéma d'auteur et séries à succès.",
            'Figure montante du cinéma ouest-africain, plusieurs fois primé·e au FESPACO.',
            'Passé·e par le stand-up, excelle dans les rôles comiques comme dramatiques.',
        ];
        $acteurIds = [];
        foreach ($acteurs as $i => [$nom, $prenoms, $naissance, $nat]) {
            $acteurIds[] = $this->insert('acteurs', [
                'nom' => $nom, 'prenoms' => $prenoms, 'date_naissance' => $naissance, 'nationalite' => $nat,
                'biographie' => $bios[$i % count($bios)], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $equipes = [
            ['Équipe Image A', 'Image', ['Chef opérateur', 'Cadreur', 'Assistant caméra']],
            ['Équipe Son', 'Son', ['Ingénieur du son', 'Perchiste', 'Mixeur']],
            ['Équipe Lumière', 'Lumière', ['Chef électricien', 'Électricien', 'Machiniste éclairage']],
            ['Atelier Décors', 'Décors', ['Chef décorateur', 'Accessoiriste', 'Constructeur']],
            ['Costumes & HMC', 'Costumes', ['Chef costumière', 'Habilleuse', 'Maquilleuse']],
            ['Post-production', 'Montage', ['Chef monteur', 'Étalonneur', 'Assistant monteur']],
            ['Régie générale', 'Régie', ['Régisseur général', 'Régisseur adjoint', 'Chauffeur de production']],
            ['Studio VFX', 'Effets spéciaux', ['Superviseur VFX', 'Compositing', 'Artiste 3D']],
        ];
        $noms = ['ASSI', 'BROU', 'DJÉ', 'EHUI', 'GNAHORÉ', 'KACOU', 'LOBA', 'MÉITÉ', "N'DRI", 'OKOU', 'SERY', 'TANOH', 'ZADI', 'AHOUA', 'BLÉ', 'DOGBO'];
        $prenoms = ['Arnaud', 'Bintou', 'Cédric', 'Daniella', 'Éric', 'Florence', 'Gildas', 'Hortense', 'Isaac', 'Josiane', 'Kader', 'Laetitia', 'Martial', 'Nadège', 'Olivier', 'Pélagie'];
        $equipeIds = [];
        $technicienIds = [];
        $n = 0;
        foreach ($equipes as [$nom, $dep, $specialites]) {
            $eid = $this->insert('equipes_techniques', [
                'nom_equipe' => $nom, 'departement' => $dep,
                'description' => "Équipe {$dep} mobilisable sur plusieurs tournages simultanés.",
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $equipeIds[] = $eid;
            foreach ($specialites as $spec) {
                $p = $prenoms[$n % count($prenoms)];
                $nm = $noms[($n * 7) % count($noms)];
                $technicienIds[] = $this->insert('techniciens', [
                    'equipe_id' => $eid, 'nom' => $nm, 'prenoms' => $p, 'specialite' => $spec,
                    'telephone' => sprintf('+225 07 %02d %02d %02d %02d', mt_rand(10, 99), mt_rand(10, 99), mt_rand(10, 99), mt_rand(10, 99)),
                    'email' => str_slug($p) . '.' . str_slug($nm) . '@crew.cinegest.local',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $n++;
            }
        }

        $films = [
            ["Les Lumières d'Abidjan", 'Drame', 'sorti', -420, -150, 118, 450000000, true,
                'Dans une Abidjan en pleine mutation, une jeune architecte revient au quartier de son enfance et se heurte aux promoteurs qui veulent le raser.'],
            ['Nuit Blanche à Treichville', 'Thriller', 'en_tournage', -25, 210, 104, 380000000, true,
                "Un chauffeur de taxi de nuit devient le témoin malgré lui d'un trafic qui remonte jusqu'aux plus hautes sphères de la ville."],
            ['Le Dernier Griot', 'Historique', 'sorti', -900, -560, 142, 820000000, true,
                "Au XIXᵉ siècle, le dernier griot d'un royaume akan entreprend un voyage pour sauver la mémoire de son peuple."],
            ['Horizon Lagune', 'Romance', 'sorti', -700, -400, 97, 210000000, false,
                'Deux étudiants que tout oppose se retrouvent chaque soir sur le pont de la lagune pour refaire le monde.'],
            ['Kôrô', 'Comédie', 'sorti', -380, -120, 95, 160000000, false,
                'Pour hériter de son oncle, un jeune cadre pressé doit passer un mois au village… avec toute la famille.'],
            ['Saison des Pluies', 'Drame', 'post_production', -160, 95, 126, 300000000, false,
                'Trois sœurs se retrouvent dans la maison familiale de Man pendant la saison des pluies et doivent affronter un secret enfoui.'],
            ['Marée Haute', 'Action', 'sorti', -600, -330, 112, 650000000, false,
                "Une ancienne championne de surf infiltre un réseau de contrebande opérant depuis les plages d'Assinie."],
            ['Le Silence des Collines', 'Policier', 'sorti', -1000, -720, 109, 240000000, false,
                "Une inspectrice mutée dans l'Ouest enquête sur une série de disparitions que personne ne veut voir."],
            ['Les Enfants du Plateau', 'Comédie', 'sorti', -300, -40, 99, 190000000, false,
                'Une bande de coursiers à moto décide de monter la plus grande fête jamais organisée au cœur du quartier des affaires.'],
            ["Cacao, l'or brun", 'Documentaire', 'sorti', -500, -210, 88, 75000000, false,
                'Des plantations de Soubré aux chocolatiers parisiens, enquête sur une filière qui fait vivre six millions de personnes.'],
            ['Étoile de Bassam', 'Aventure', 'en_tournage', -10, 300, 115, 520000000, false,
                'Une adolescente découvre une carte au trésor dans une maison coloniale de Grand-Bassam.'],
            ["L'Ombre du Baobab", 'Fantastique', 'en_preparation', 60, 480, 120, 700000000, false,
                "Un baobab millénaire abrite un esprit capable d'exaucer un vœu, mais à quel prix ?"],
            ['Code Akwaba', 'Science-fiction', 'en_preparation', 120, 620, 128, 1200000000, false,
                "En 2061, Abidjan est devenue la capitale technologique du continent. Une hackeuse découvre que l'IA qui gère la ville ment."],
            ['Les Masques de Man', 'Horreur', 'post_production', -200, 60, 101, 180000000, false,
                "Une équipe de documentaristes filme une cérémonie interdite. Ils n'auraient jamais dû allumer la caméra."],
        ];

        $roleTypes = ['principal', 'principal', 'secondaire', 'secondaire', 'secondaire', 'figuration', 'cameo', 'voix'];
        $personnages = ['Adjoua', 'Koffi', 'le Commissaire', 'Mamie Akissi', 'Le Chauffeur', 'Nina', 'Le Maire', 'Sékou', 'Awa', 'Dr Kouadio',
            'Le Griot', 'Fanta', 'Le Promoteur', 'Tantie Rose', 'Ismaël', 'Clarisse', 'Le Pêcheur', 'Bakary', 'Inspectrice Lago', 'Ange'];
        $intitules = ['Arrivée au petit matin', 'Confrontation sur le pont', "Le marché s'éveille", 'Course-poursuite', 'Dîner de famille',
            'Révélation sous la pluie', 'Le départ', 'Rencontre fortuite', "L'interrogatoire", 'Fête au quartier', 'Plan-séquence final',
            "Souvenirs d'enfance", 'Le piège', 'Aube sur la lagune', 'Le secret', 'La traversée'];

        $sceneCount = 0;
        $castCount = 0;
        $contratCount = 0;
        foreach ($films as $i => [$titre, $genre, $statut, $debut, $sortie, $duree, $budget, $featured, $synopsis]) {
            $filmId = $this->insert('films', [
                'titre' => $titre, 'slug' => str_slug($titre), 'genre' => $genre, 'synopsis' => $synopsis,
                'duree' => $duree, 'budget' => $budget, 'date_debut_tournage' => $d($debut), 'date_sortie' => $d($sortie),
                'statut' => $statut, 'affiche' => null, 'bande_annonce_url' => null,
                'is_published' => 1, 'is_featured' => $featured ? 1 : 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . (count($films) - $i) . ' days')), 'updated_at' => $now,
            ]);

            // Casting (jouer)
            $cast = array_slice($this->shuffle($acteurIds), 0, mt_rand(4, 7));
            foreach ($cast as $k => $aid) {
                $this->insert('jouer', [
                    'film_id' => $filmId, 'acteur_id' => $aid,
                    'nom_personnage' => $personnages[($i * 3 + $k) % count($personnages)],
                    'type_role' => $roleTypes[min($k, count($roleTypes) - 1)],
                ]);
                $castCount++;
            }

            // Équipes (travailler_sur)
            foreach (array_slice($this->shuffle($equipeIds), 0, mt_rand(3, 6)) as $eid) {
                $this->insert('travailler_sur', ['equipe_id' => $eid, 'film_id' => $filmId]);
            }

            // Scènes (composer / se_derouler) + apparaitre
            $filmLieux = array_slice($this->shuffle($lieuIds), 0, mt_rand(2, 4));
            $nbScenes = mt_rand(5, 9);
            for ($s = 1; $s <= $nbScenes; $s++) {
                $dateTournage = $debut + ($s - 1) * mt_rand(2, 5);
                $sceneStatut = match ($statut) {
                    'sorti', 'post_production' => 'montee',
                    'en_tournage' => $dateTournage < 0 ? 'tournee' : 'a_tourner',
                    default => 'a_tourner',
                };
                $sid = $this->insert('scenes', [
                    'film_id' => $filmId, 'lieu_tournage_id' => $filmLieux[mt_rand(0, count($filmLieux) - 1)], 'numero' => $s,
                    'intitule' => $intitules[($i + $s * 3) % count($intitules)],
                    'description' => 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.',
                    'duree_prevue' => mt_rand(2, 12), 'date_tournage' => $d($dateTournage), 'statut' => $sceneStatut,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                foreach (array_slice($this->shuffle($cast), 0, mt_rand(1, min(4, count($cast)))) as $aid) {
                    $this->insert('apparaitre', ['scene_id' => $sid, 'acteur_id' => $aid]);
                }
                $sceneCount++;
            }

            // Contrats : 3 acteurs + 3 techniciens par film (sauf certains films en préparation)
            if ($statut !== 'en_preparation' || $i % 2 === 0) {
                $signataires = [];
                foreach (array_slice($cast, 0, 3) as $aid) {
                    $signataires[] = ['acteur_id' => $aid, 'type' => 'cachet', 'montant' => mt_rand(15, 120) * 100000];
                }
                foreach (array_slice($this->shuffle($technicienIds), 0, 3) as $tid) {
                    $signataires[] = ['technicien_id' => $tid, 'type' => ['intermittent', 'cdd_usage', 'prestation'][mt_rand(0, 2)], 'montant' => mt_rand(8, 45) * 100000];
                }
                foreach ($signataires as $sig) {
                    $start = -mt_rand(0, 340);
                    $length = mt_rand(20, 90);
                    $end = $start + $length;
                    $cStatut = match (true) {
                        $end < 0    => 'termine',
                        $start <= 0 => 'en_cours',
                        default     => 'signe',
                    };
                    if (mt_rand(1, 12) === 1) {
                        $cStatut = 'brouillon';
                    }
                    $this->insert('contrats', [
                        'reference' => 'CTR-' . date('Y') . '-' . str_pad((string) ++$this->contratCounter, 4, '0', STR_PAD_LEFT),
                        'film_id' => $filmId,
                        'acteur_id' => $sig['acteur_id'] ?? null, 'technicien_id' => $sig['technicien_id'] ?? null,
                        'type_contrat' => $sig['type'], 'date_debut' => $d($start), 'date_fin' => $d($end),
                        'duree_jours' => $length + 1, 'remuneration' => $sig['montant'], 'statut' => $cStatut,
                        'notes' => "Droits d'exploitation cinéma, TV et plateformes pour une durée de 10 ans.",
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $contratCount++;
                }
            }
        }

        // Journal d'activité de démonstration (compte super-admin = id 1)
        foreach ([
            ['login', 'Connexion réussie', 300], ['create', 'Le film « Code Akwaba » a été créé', 260],
            ['update', 'Casting de « Nuit Blanche à Treichville » mis à jour', 180], ['security', 'Double authentification activée', 90],
            ['create', 'Le contrat « CTR-' . date('Y') . '-0001 » a été créé', 40],
        ] as [$action, $desc, $minutes]) {
            $this->insert('activity_logs', [
                'user_id' => 1, 'action' => $action, 'subject_type' => null, 'subject_id' => null, 'description' => $desc,
                'ip' => '127.0.0.1', 'user_agent' => null, 'created_at' => date('Y-m-d H:i:s', time() - $minutes * 60),
            ]);
        }

        $this->say(sprintf(
            '  OK  Démo : %d films, %d scènes, %d acteurs (%d rôles), %d lieux, %d équipes, %d techniciens, %d contrats',
            count($films), $sceneCount, count($acteurIds), $castCount, count($lieuIds), count($equipeIds), count($technicienIds), $contratCount
        ));
    }

    /** Notifications d'exemple (compte super-admin = 1, producteur = 2, régisseur = 3, RH = 4). */
    public function notifications(): void
    {
        $t = static fn (int $minutes) => date('Y-m-d H:i:s', time() - $minutes * 60);
        $rows = [
            [1, 2, 'contrat', 'Le contrat « CTR-' . date('Y') . '-0004 » a été modifié', 'Statut : Signé → En cours · par Awa Koné', '/admin/contrats/4', 'file-text', 'success', null, 12],
            [1, 2, 'casting', 'Casting de « Nuit Blanche à Treichville » : Prisca ADJOVI rejoint la distribution', 'Rôle : Nina (Second rôle) · par Awa Koné', '/admin/films/2?tab=casting', 'star', 'warning', null, 45],
            [1, 3, 'scene', 'La scène « Scène 3 — Le marché s\'éveille » a été ajoutée', 'par Yao Kouassi', '/admin/scenes', 'video', 'info', null, 140],
            [1, null, 'securite', 'Nouvelle connexion à votre compte', 'Depuis l\'adresse 192.168.1.24 (précédente : 127.0.0.1). Si ce n\'était pas vous, changez votre mot de passe.', '/admin/profil?tab=securite', 'shield', 'danger', 60, 300],
            [1, 4, 'personne', 'Le technicien « Kader TANOH » a été ajouté', 'par Mariam Traoré', '/admin/techniciens', 'users', 'info', 1400, 1500],
            [1, 2, 'film', 'Le film « Code Akwaba » a été ajouté', 'par Awa Koné', '/admin/films/13', 'film', 'primary', 2800, 2900],
            [2, 1, 'compte', 'Bienvenue sur CinéGest', 'Votre compte a été créé. Pensez à changer votre mot de passe et à activer la double authentification.', '/admin/profil?tab=securite', 'user', 'primary', null, 4000],
            [2, 4, 'contrat', 'Le contrat « CTR-' . date('Y') . '-0021 » a été ajouté', 'Signataire : Moussa DIALLO · par Mariam Traoré', '/admin/contrats/21', 'file-text', 'success', null, 90],
            [3, 2, 'film', 'Le film « Étoile de Bassam » a été modifié', 'par Awa Koné', '/admin/films/11', 'film', 'primary', null, 200],
            [4, 2, 'contrat', 'Le contrat « CTR-' . date('Y') . '-0004 » a été modifié', 'Statut : Signé → En cours · par Awa Koné', '/admin/contrats/4', 'file-text', 'success', null, 12],
        ];
        foreach ($rows as [$user, $actor, $type, $title, $body, $url, $icon, $color, $readAgo, $ago]) {
            $this->insert('notifications', [
                'user_id' => $user, 'actor_id' => $actor, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url,
                'icon' => $icon, 'color' => $color, 'read_at' => $readAgo !== null ? $t($readAgo) : null, 'created_at' => $t($ago),
            ]);
        }
        $this->say('  OK  ' . count($rows) . ' notifications d\'exemple');
    }

    /** Mélange déterministe (graine fixée) pour des données reproductibles. */
    private function shuffle(array $items): array
    {
        $items = array_values($items);
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
        return $items;
    }
}
