<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Contenu des guides d'utilisation.
 *
 * Chaque section indique la permission nécessaire (`perm`) : le guide d'un profil ne contient que
 * les sections correspondant à ses droits. Valeurs spéciales : null (tous les membres de l'équipe),
 * « super » (super administrateur uniquement).
 *
 * Clés d'une section : title, lead (résumé pour le sommaire), icon, perm, intro, steps[], table
 * [head[], rows[][]], shots[[fichier, légende, ?'super'|'other']], tips[], warn[], faq[question => réponse].
 * Les textes acceptent **gras** et `code` ; les captures se trouvent dans public/assets/img/guide.
 */
final class Guide
{
    public const VERSION = '2.1';

    /** Guide de l'espace professionnel (équipe de production). */
    public static function staff(): array
    {
        return [
            'demarrer' => [
                'title' => 'Se connecter à l\'espace pro', 'icon' => 'log-in', 'perm' => null,
                'lead'  => 'Connexion, double authentification, verrouillage et déconnexion.',
                'intro' => 'L\'espace pro est la partie de Cinégest réservée à l\'équipe de production. Tout le monde se connecte au même endroit : selon les identifiants saisis, chacun est dirigé vers le contenu qui correspond à son profil. Un membre de l\'équipe garde par ailleurs un accès complet au site public.',
                'steps' => [
                    'Depuis n\'importe quelle page du site, cliquez sur **Espace pro** en haut à droite (ou rendez-vous directement sur la page `/connexion`).',
                    'Saisissez votre **adresse e-mail** et votre **mot de passe**, puis cliquez sur **Se connecter**. L\'icône en forme d\'œil affiche le mot de passe pour vérifier la saisie.',
                    'Si la **double authentification** est activée sur votre compte, un second écran demande le code à 6 chiffres affiché par votre application (Google Authenticator, Microsoft Authenticator, 2FAS…). Vous pouvez aussi saisir l\'un de vos **codes de secours**.',
                    'Vous arrivez sur votre **tableau de bord**. Si votre profil n\'y a pas accès, vous êtes dirigé vers **Mon profil**.',
                    'Pour quitter l\'application, ouvrez le menu de votre profil (en haut à droite) et cliquez sur **Se déconnecter**. Pensez-y toujours sur un poste partagé.',
                ],
                'shots' => [['login', 'Écran de connexion de l\'espace pro']],
                'tips'  => [
                    'Après **5 tentatives infructueuses**, la connexion est suspendue pendant **15 minutes** pour ce compte et cette adresse IP.',
                    'Sans activité pendant **30 minutes**, la session se ferme automatiquement ; une connexion dure au plus **8 heures**. Une minute avant, une fenêtre vous propose de **rester connecté**. Tant que vous travaillez sur la page (saisie, clics), la session est prolongée d\'elle-même.',
                ],
                'warn'  => ['Mot de passe oublié : pour des raisons de sécurité, il n\'existe pas de réinitialisation automatique. Contactez un administrateur, qui vous attribuera un mot de passe provisoire.'],
            ],
            'interface' => [
                'title' => 'Se repérer dans l\'interface', 'icon' => 'grid', 'perm' => null,
                'lead'  => 'Menu latéral, barre d\'outils, fil d\'Ariane, listes et formulaires.',
                'intro' => 'Toutes les pages de l\'espace pro partagent la même organisation : un menu latéral, une barre d\'outils en haut, un titre accompagné de son fil d\'Ariane, puis le contenu de la page.',
                'steps' => [
                    '**Menu latéral** : il regroupe les modules par rubrique (Principal, Production, Casting & équipes, Administration, Compte) et n\'affiche que ceux auxquels vous avez accès. Le bouton menu (trois traits) le réduit pour gagner de la place ; sur téléphone, il s\'ouvre par-dessus la page.',
                    '**Barre d\'outils** : recherche rapide d\'un film, bascule **mode clair / mode sombre**, **plein écran**, cloche des **notifications** et menu de votre profil (Mon profil, Notifications, Sécurité & 2FA, Guide d\'utilisation, Voir le site, Se déconnecter).',
                    '**Fil d\'Ariane** : sous le titre de chaque page, il indique où vous vous trouvez (par exemple Accueil › Films › Modifier) ; chaque élément est cliquable.',
                    '**Listes** : un champ de recherche et des filtres en haut, une pagination en bas. Les icônes de chaque ligne permettent de **consulter** (œil), **modifier** (crayon) ou **supprimer** (corbeille) selon vos droits.',
                    '**Formulaires** : les champs obligatoires sont signalés par un astérisque. En cas d\'erreur, le message s\'affiche sous le champ concerné et vos saisies sont conservées.',
                    '**Messages** : une confirmation verte apparaît en haut à droite après chaque enregistrement ; toute suppression demande une confirmation préalable.',
                ],
                'shots' => [['dashboard', 'Vue d\'ensemble de l\'interface', 'super'], ['dashboard-prod', 'Interface d\'un producteur : seuls ses modules apparaissent', 'other']],
                'tips'  => ['Le mode sombre et l\'état du menu sont mémorisés sur votre navigateur.', 'La touche **Échap** ferme les menus déroulants et les fenêtres ouvertes.'],
            ],
            'tableau' => [
                'title' => 'Le tableau de bord', 'icon' => 'home', 'perm' => 'dashboard.view',
                'lead'  => 'Votre espace, actions rapides, indicateurs et graphiques.',
                'intro' => 'Le tableau de bord est la page d\'accueil de l\'espace pro. Il donne en un coup d\'œil l\'état des productions, adapté à votre profil.',
                'steps' => [
                    '**Votre espace** : un message d\'accueil, votre rôle et sa description, puis vos **actions rapides** (Nouveau film, Planifier une scène, Rédiger un contrat…). Seules les actions que vos droits autorisent sont proposées.',
                    '**Indicateurs** : nombre de films, d\'acteurs, de techniciens et de contrats actifs, chacun avec un lien « Voir tout ».',
                    '**Graphiques** : contrats signés sur les 12 derniers mois, films par genre, budgets de production (les 7 plus importants) et avancement des productions.',
                    '**Finances** : budget total engagé et masse salariale des contrats actifs.',
                    '**Derniers films**, **prochains tournages**, **acteurs les plus castés** et **activité récente** complètent la page.',
                ],
                'shots' => [['dashboard', 'Tableau de bord complet', 'super'], ['dashboard-prod', 'Tableau de bord d\'un producteur', 'other']],
            ],
            'films' => [
                'title' => 'Gérer les films et les séries', 'icon' => 'film', 'perm' => 'films.view',
                'lead'  => 'Fiches, statuts, publication, casting, équipes, saisons et épisodes.',
                'intro' => 'Le module Films rassemble toutes les productions. Chaque fiche centralise les informations du film, son statut, sa publication sur le site, son casting, ses scènes, ses équipes et ses contrats.',
                'steps' => [
                    'Ouvrez **Films & séries** dans le menu. Recherchez un titre et filtrez par **statut**, par **genre** ou par **type de production** (film, série, documentaire).',
                    'Cliquez sur l\'**œil** pour ouvrir la fiche, sur le **crayon** pour la modifier.',
                    '**Créer un film** (droit « Créer — Films ») : bouton **Nouveau film**. Renseignez le **titre**, le **genre**, le **statut**, le **synopsis**, la **durée** (minutes), le **budget** (FCFA), les dates de **début de tournage** et de **sortie**, et le lien de la **bande-annonce** (YouTube ou Vimeo).',
                    '**Affiche** : glissez une image dans la zone prévue ou cliquez sur **Choisir** (JPG, PNG ou WEBP, 4 Mo maximum). L\'aperçu s\'affiche aussitôt. Une affiche au format portrait (2:3) s\'affiche en entier sur le site, sans être recadrée.',
                    '**Visibilité** : « Publié sur le site » rend le film visible du public ; « Mettre à la une » le fait défiler dans le grand carrousel de l\'accueil.',
                    'La fiche du film présente ses onglets **Casting**, **Scènes**, **Équipes** et **Contrats** (plus **Saisons** pour une série). Pour un film sorti, elle indique aussi la **note du public** (moyenne des étoiles et nombre d\'avis).',
                    '**Casting** (droit « Modifier — Films ») : choisissez un acteur, saisissez le **personnage** et le **type de rôle**, puis cliquez sur **+**. La croix rouge retire l\'acteur du casting.',
                    '**Équipes** (droit « Modifier — Films ») : sélectionnez une équipe technique et rattachez-la au film ; la croix la détache.',
                    '**Séries** : choisissez le **type de production** « Série » dans la fiche. Un onglet **Saisons** apparaît : ajoutez les saisons (numéro, titre, année, résumé), puis les épisodes (numéro, titre, résumé, durée, date de diffusion, réalisation, statut) en cochant les personnages présents.',
                    '**Contenu de la fiche publique** : le synopsis (paragraphes séparés par une ligne vide), les **thèmes** et la **description de chaque personnage** au casting apparaissent sur le site.',
                    '**Aperçu** : le site compose automatiquement un court aperçu animé de chaque production (photo, accroche, personnages, scènes, titre) à partir de sa fiche ; plus la fiche est complète, plus l\'aperçu est riche.',
                    '**Note du public** : une fois le film **sorti**, les membres connectés peuvent lui attribuer de 1 à 5 étoiles. Les notes ne sont pas ouvertes tant que le film n\'est pas sorti.',
                ],
                'table' => ['head' => ['Statut du film', 'Signification'], 'rows' => [
                    ['En préparation', 'Développement, écriture, financement, repérages.'],
                    ['En tournage', 'Les prises de vue sont en cours.'],
                    ['Post-production', 'Montage, étalonnage, mixage, effets spéciaux.'],
                    ['Sorti', 'Le film est diffusé en salle ou en ligne.'],
                    ['Annulé', 'La production est arrêtée.'],
                ]],
                'shots' => [['films', 'Liste des films et séries avec recherche et filtres'], ['film-form', 'Formulaire d\'un film'], ['film-casting', 'Onglet Casting d\'un film'], ['film-saisons', 'Onglet Saisons d\'une série']],
                'tips'  => [
                    'Types de rôle disponibles : **Rôle principal**, **Second rôle**, **Figuration**, **Caméo** et **Voix**. Types de production : **Film**, **Série** et **Documentaire**.',
                    'Statuts d\'un épisode : **En écriture**, **En tournage**, **Post-production** et **Diffusé**.',
                    'Genres proposés : Action, Animation, Aventure, Biopic, Comédie, Documentaire, Drame, Fantastique, Historique, Horreur, Musical, Policier, Romance, Science-fiction, Thriller.',
                    'La date de sortie ne peut pas précéder le début du tournage. Un film non publié reste visible dans l\'espace pro, mais pas sur le site.',
                ],
                'warn'  => ['La suppression d\'un film est réservée aux administrateurs. Elle est refusée tant que des scènes ou des contrats y sont rattachés.'],
            ],
            'scenes' => [
                'title' => 'Planifier les scènes', 'icon' => 'video', 'perm' => 'scenes.view',
                'lead'  => 'Découpage, lieux, dates, statuts et acteurs présents.',
                'intro' => 'Les scènes découpent chaque film : numéro, intitulé, lieu de tournage, date, durée prévue, statut et acteurs présents. Elles alimentent le planning des tournages et l\'avancement affiché sur le site.',
                'steps' => [
                    'Ouvrez **Scènes** : filtrez par **film**, par **lieu** ou par **statut**, ou recherchez un intitulé.',
                    '**Planifier une scène** (droit « Créer — Scènes ») : choisissez le **film** et le **lieu de tournage**, puis indiquez le **numéro**, l\'**intitulé**, la **description**, la **date de tournage** et la **durée prévue** (minutes).',
                    'Cochez les **acteurs** présents dans la scène ; seuls les acteurs du casting du film sont proposés.',
                    'Faites évoluer le **statut** au fil de la production.',
                ],
                'table' => ['head' => ['Statut de la scène', 'Signification'], 'rows' => [
                    ['À tourner', 'La scène est planifiée mais pas encore filmée.'],
                    ['Tournée', 'Les prises sont faites.'],
                    ['Montée', 'La scène est intégrée au montage.'],
                ]],
                'shots' => [['scenes', 'Liste des scènes'], ['scene-form', 'Planification d\'une scène']],
                'tips'  => ['Un même numéro ne peut être utilisé qu\'une fois par film.', 'L\'avancement des scènes alimente les indicateurs du tableau de bord et la fiche publique du film.'],
            ],
            'lieux' => [
                'title' => 'Gérer les lieux de tournage', 'icon' => 'map-pin', 'perm' => 'lieux.view',
                'lead'  => 'Studios et décors, types de lieux, photos.',
                'intro' => 'Studios, décors naturels, sites urbains : chaque lieu est décrit et relié aux scènes qui y sont tournées.',
                'steps' => [
                    'Ouvrez **Lieux de tournage** : la liste indique la ville, le type et le nombre de scènes par lieu.',
                    '**Ajouter un lieu** (droit « Créer — Lieux ») : **nom**, **type de lieu**, **adresse**, **ville**, **pays** et **description** (accès, contraintes, autorisations).',
                    '**Photo** : téléversez une photo du lieu. Sans photo, le site affiche automatiquement une image du lieu ou de sa ville provenant de Wikimédia.',
                ],
                'table' => ['head' => ['Type de lieu', 'Exemples'], 'rows' => [
                    ['Studio', 'Plateau équipé, fond vert.'],
                    ['Extérieur', 'Rue, cour, parking.'],
                    ['Intérieur naturel', 'Appartement, bureau, restaurant réel.'],
                    ['Urbain', 'Quartier, marché, gare.'],
                    ['Nature', 'Plage, forêt, lagune.'],
                    ['Monument', 'Bâtiment historique, édifice remarquable.'],
                ]],
                'shots' => [['lieux', 'Liste des lieux de tournage'], ['lieu-form', 'Création d\'un lieu']],
                'warn'  => ['Un lieu utilisé par des scènes ne peut pas être supprimé.'],
            ],
            'acteurs' => [
                'title' => 'Gérer les acteurs', 'icon' => 'star', 'perm' => 'acteurs.view',
                'lead'  => 'Identité, biographie, photo et filmographie.',
                'intro' => 'La fiche acteur réunit l\'identité, la biographie, la photo et la filmographie au sein de vos productions.',
                'steps' => [
                    'Ouvrez **Acteurs** : recherchez par nom et filtrez par **nationalité**.',
                    '**Ajouter un acteur** (droit « Créer — Acteurs ») : **nom**, **prénoms**, **date de naissance**, **nationalité**, **biographie** et **photo**.',
                    'La fiche détaillée affiche ses **films et rôles** ainsi que ses **contrats**.',
                    'Pour faire jouer un acteur dans un film, passez par la fiche du film (onglet **Casting**).',
                ],
                'shots' => [['acteurs', 'Liste des acteurs'], ['acteur-form', 'Création d\'une fiche acteur']],
                'warn'  => ['Un acteur lié à un contrat ne peut pas être supprimé.'],
            ],
            'equipes' => [
                'title' => 'Équipes techniques', 'icon' => 'layers', 'perm' => 'equipes.view',
                'lead'  => 'Départements, composition et affectation aux films.',
                'intro' => 'Les techniciens sont regroupés en équipes par département. Une équipe peut être affectée à plusieurs films.',
                'steps' => [
                    'Ouvrez **Équipes techniques** : chaque carte présente le département, le nombre de techniciens et les films suivis.',
                    '**Créer une équipe** (droit « Créer — Équipes ») : **nom**, **département** et **description**.',
                    'Affectez l\'équipe à un film depuis la fiche du film (onglet **Équipes**).',
                ],
                'table' => ['head' => ['Départements disponibles'], 'rows' => [
                    ['Réalisation · Image · Son · Lumière · Décors · Costumes'],
                    ['Maquillage · Montage · Effets spéciaux · Production · Régie · Machinerie'],
                ]],
                'shots' => [['equipes', 'Équipes techniques'], ['equipe-form', 'Création d\'une équipe']],
                'warn'  => ['Une équipe qui compte encore des techniciens ne peut pas être supprimée.'],
            ],
            'techniciens' => [
                'title' => 'Techniciens', 'icon' => 'users', 'perm' => 'techniciens.view',
                'lead'  => 'Fiches, spécialités, coordonnées et rattachement.',
                'intro' => 'Chaque technicien appartient à une équipe et peut être engagé par contrat sur les films.',
                'steps' => [
                    'Ouvrez **Techniciens** : recherchez par nom et filtrez par équipe.',
                    '**Ajouter un technicien** (droit « Créer — Techniciens ») : **nom**, **prénoms**, **équipe**, **spécialité** (chef opérateur, perchiste…), **téléphone** et **e-mail**.',
                    'La fiche affiche son équipe et ses contrats.',
                ],
                'shots' => [['techniciens', 'Liste des techniciens'], ['technicien-form', 'Création d\'un technicien']],
            ],
            'contrats' => [
                'title' => 'Rédiger et imprimer les contrats', 'icon' => 'file-text', 'perm' => 'contrats.view',
                'lead'  => 'Types, statuts, rémunération et impression A4.',
                'intro' => 'Chaque engagement d\'un acteur ou d\'un technicien sur un film fait l\'objet d\'un contrat, numéroté automatiquement (CTR-AAAA-NNNN).',
                'steps' => [
                    'Ouvrez **Contrats** : filtrez par **statut**, par **film** ou par **type de contrat**.',
                    '**Rédiger un contrat** (droit « Créer — Contrats ») : choisissez le **film**, le **signataire** (un acteur ou un technicien), le **type de contrat**, les **dates de début et de fin**, la **rémunération** et les **clauses particulières**.',
                    'Faites évoluer le **statut** du contrat au fil de sa vie (voir le tableau ci-dessous).',
                    'Sur la fiche du contrat, cliquez sur **Imprimer le contrat** : un document A4 prêt à signer s\'ouvre (parties, articles, rémunération, signatures). Choisissez votre imprimante ou **Enregistrer en PDF**.',
                ],
                'table' => ['head' => ['Statut', 'Signification'], 'rows' => [
                    ['Brouillon', 'En cours de rédaction, modifiable librement.'],
                    ['Signé', 'Signé par les deux parties, pas encore commencé.'],
                    ['En cours', 'La prestation est en cours d\'exécution.'],
                    ['Terminé', 'Arrivé à son terme.'],
                    ['Résilié', 'Interrompu avant son terme.'],
                ]],
                'shots' => [['contrats', 'Liste des contrats'], ['contrat-form', 'Rédaction d\'un contrat'], ['contrat', 'Fiche d\'un contrat'], ['contrat-print', 'Document imprimable (A4)']],
                'tips'  => [
                    'Types de contrat : **Cachet**, **CDD d\'usage**, **Intermittent du spectacle**, **Prestation de service** et **CDI**.',
                    'Pour un acteur, le rôle tenu dans le film est repris automatiquement dans l\'article « Objet ». La durée en jours est calculée à partir des dates.',
                    'Chaque impression est enregistrée dans l\'historique.',
                ],
                'warn'  => ['La date de fin ne peut pas précéder la date de début.'],
            ],
            'notifications' => [
                'title' => 'Suivre les notifications', 'icon' => 'bell', 'perm' => null,
                'lead'  => 'Cloche, centre de notifications et filtres.',
                'intro' => 'Vous êtes prévenu des événements qui concernent vos modules : nouveau film, scène planifiée, casting mis à jour, contrat modifié, nouvel acteur ou technicien, comptes et sécurité.',
                'steps' => [
                    'La **cloche** en haut à droite affiche le nombre de notifications non lues et les dernières reçues ; elle se met à jour toute seule, sans recharger la page.',
                    'Cliquez sur une notification pour ouvrir l\'élément concerné ; elle est alors marquée comme lue.',
                    'La page **Notifications** permet de filtrer par **catégorie** (Films, Scènes, Casting, Contrats, Équipes, Acteurs & techniciens, Lieux, Comptes, Sécurité) et par état (lues / non lues).',
                    '**Tout marquer comme lu** ou **Supprimer les notifications lues** pour garder une liste claire.',
                ],
                'shots' => [['notifications', 'Centre de notifications']],
            ],
            'profil' => [
                'title' => 'Mon profil et la sécurité du compte', 'icon' => 'shield', 'perm' => null,
                'lead'  => 'Informations, mot de passe, double authentification.',
                'intro' => 'Votre profil regroupe vos informations, votre mot de passe et la double authentification (2FA).',
                'steps' => [
                    'Menu **Mon profil** → onglet **Informations** : nom, e-mail, téléphone et photo, puis **Enregistrer**.',
                    'Onglet **Sécurité & 2FA** → **Changer le mot de passe** : saisissez le mot de passe actuel puis le nouveau, deux fois.',
                    '**Activer la double authentification** : cliquez sur **Configurer**, scannez le QR code avec votre application d\'authentification (ou saisissez la clé affichée), puis entrez le code à 6 chiffres pour confirmer.',
                    'Notez ou imprimez les **codes de secours** : chacun permet une seule connexion si vous n\'avez plus votre téléphone. Vous pouvez en **régénérer** à tout moment.',
                    'Pour **désactiver** la 2FA, votre mot de passe vous est demandé.',
                ],
                'shots' => [['profil', 'Mon profil'], ['profil-securite', 'Onglet Sécurité & 2FA']],
                'tips'  => ['Un mot de passe valide compte au moins **8 caractères**, dont une **majuscule**, une **minuscule** et un **chiffre**.', 'La double authentification est fortement recommandée : même si votre mot de passe était découvert, votre compte resterait protégé.'],
            ],
            'utilisateurs' => [
                'title' => 'Gérer les utilisateurs', 'icon' => 'user', 'perm' => 'users.view',
                'lead'  => 'Comptes, rôles, activation et réinitialisation 2FA.',
                'intro' => 'Un compte donne accès soit à l\'espace pro (équipe de production), soit à l\'espace membre du site (rôle Lecteur).',
                'steps' => [
                    'Ouvrez **Utilisateurs** : recherchez un compte, filtrez par **rôle** ou par **statut** (actif / désactivé).',
                    '**Créer un compte** (droit « Créer — Utilisateurs ») : nom, e-mail, téléphone, **mot de passe provisoire**, puis choisissez son **rôle** (un rôle par compte). Communiquez ensuite ses identifiants à la personne et invitez-la à changer son mot de passe dès sa première connexion.',
                    '**Désactiver** un compte (décocher « Compte actif ») bloque immédiatement sa connexion sans perdre ses données.',
                    '**Réinitialiser la 2FA** d\'un utilisateur qui a perdu son téléphone : il pourra la reconfigurer depuis son profil.',
                    'Un compte qui n\'a que le rôle **Lecteur** n\'accède pas à l\'espace pro : il dispose de son espace membre sur le site (profil, favoris).',
                ],
                'shots' => [['users', 'Liste des utilisateurs'], ['user-form', 'Création d\'un compte']],
                'warn'  => ['Seul un super administrateur peut modifier ou supprimer un autre super administrateur. Vous ne pouvez ni désactiver ni supprimer votre propre compte.'],
            ],
            'roles' => [
                'title' => 'Rôles et permissions', 'icon' => 'key', 'perm' => 'roles.view',
                'lead'  => 'Matrice des droits et rôles par défaut.',
                'intro' => 'Un rôle est un ensemble de permissions (consulter, créer, modifier, supprimer) par module. Chaque compte a un rôle, dont il reçoit les droits. Le super administrateur dispose de tous les droits, sans exception.',
                'steps' => [
                    'Ouvrez **Rôles & permissions** et cliquez sur un rôle, ou sur **Nouveau rôle**.',
                    'Renseignez le **nom**, la **description** et la **couleur** du badge.',
                    'Cochez les cases de la **matrice des permissions** : une ligne par module, une colonne par action. Les raccourcis « Tout cocher » et « Ligne » accélèrent la saisie.',
                    'Enregistrez : les droits s\'appliquent dès la page suivante pour tous les utilisateurs du rôle.',
                ],
                'table' => ['head' => ['Rôle', 'Droits par défaut'], 'rows' => [
                    ['Super administrateur', 'Tous les droits, y compris rôles, journal et historique des utilisateurs.'],
                    ['Administrateur', 'Tous les contenus (consulter, créer, modifier, supprimer) et les comptes (sans suppression).'],
                    ['Producteur', 'Consulte tout ; crée et modifie films, scènes, acteurs et contrats.'],
                    ['Régisseur', 'Consulte la production ; crée et modifie scènes et lieux.'],
                    ['Chargé RH & casting', 'Crée et modifie acteurs, techniciens, équipes et contrats.'],
                    ['Lecteur', 'Membre du site : profil et favoris, sans accès à l\'espace pro.'],
                ]],
                'shots' => [['roles', 'Matrice des permissions d\'un rôle']],
                'tips'  => ['Principe conseillé : réserver la **suppression** aux administrateurs. La commande `php bin/console roles:reset` rétablit les droits par défaut des rôles standards.'],
            ],
            'historique' => [
                'title' => 'Journal et historique des utilisateurs', 'icon' => 'activity', 'perm' => 'super',
                'lead'  => 'Traçabilité complète, réservée au super administrateur.',
                'intro' => 'Toutes les actions sont tracées avec la date, l\'heure, l\'adresse IP et le navigateur. Cette traçabilité est réservée au super administrateur.',
                'steps' => [
                    '**Journal d\'activité** (menu Administration) : vue globale de toutes les actions, filtrable par action, par utilisateur et par recherche.',
                    '**Historique d\'un utilisateur** : icône d\'activité dans la liste des utilisateurs, ou clic sur un nom dans le journal.',
                    'La page présente une **synthèse** (statut, 2FA, dernière connexion, adresses IP), la **répartition des actions** et une **chronologie** jour par jour.',
                    'Filtrez par **type d\'action** et par **période** : 7 jours, 30 jours, 3 mois ou 12 mois.',
                ],
                'table' => ['head' => ['Action tracée', 'Exemples'], 'rows' => [
                    ['Connexion / Déconnexion', 'Ouverture et fermeture de session.'],
                    ['Échec de connexion', 'Mot de passe ou code 2FA erroné.'],
                    ['Création · Modification · Suppression', 'Films, scènes, contrats, comptes, rôles…'],
                    ['Sécurité', 'Mot de passe changé, 2FA activée, désactivée ou réinitialisée.'],
                    ['Consultation / impression', 'Impression d\'un contrat.'],
                ]],
                'shots' => [['logs', 'Journal d\'activité'], ['historique', 'Historique détaillé d\'un utilisateur']],
            ],
            'site' => [
                'title' => 'Le site public', 'icon' => 'globe', 'perm' => null,
                'lead'  => 'Ce que vos saisies publient sur le site.',
                'intro' => 'Ce que vous enregistrez dans l\'espace pro alimente directement le site public : films publiés, distribution, scènes, lieux et actualités des tournages. Connecté, vous continuez à naviguer librement sur le site.',
                'steps' => [
                    'Cliquez sur **Voir le site public** dans le menu pour vérifier le rendu d\'une fiche.',
                    'Seuls les films **publiés** apparaissent sur le site ; les films **à la une** défilent dans le carrousel de l\'accueil.',
                    'Sur le site, le bouton **Espace pro** vous ramène à tout moment à votre tableau de bord.',
                    'Les nouveautés (films, tournages, sorties) apparaissent dans les **actualités** (cloche) du site. Chaque actualité disparaît de la liste d\'un visiteur dès qu\'il l\'a consultée.',
                    'Chaque fiche publique propose un **aperçu** animé et, pour les films sortis, la **note du public** en étoiles.',
                ],
                'shots' => [['site-home', 'Page d\'accueil du site public'], ['site-film-apercu', 'L\'aperçu d\'une production']],
            ],
            'technique' => [
                'title' => 'Administration technique', 'icon' => 'key', 'perm' => 'super',
                'lead'  => 'Paramètres, commandes, maintenance et sauvegarde.',
                'intro' => 'Ces opérations s\'effectuent sur le serveur, dans le dossier de l\'application, par le super administrateur ou la personne chargée de l\'hébergement.',
                'steps' => [
                    'Les réglages se trouvent dans le fichier `.env` : base de données, inactivité tolérée (`SESSION_IDLE_TIMEOUT`, en secondes), durée maximale d\'une connexion (`SESSION_MAX_LIFETIME`), tentatives de connexion (`LOGIN_MAX_ATTEMPTS`, `LOGIN_DECAY_MINUTES`), 2FA obligatoire (`FORCE_2FA`) et traduction (`TRANSLATE_PROVIDER`, `TRANSLATE_KEY`).',
                    'Avant une intervention, passez le site en **maintenance** avec `php bin/console down` : les visiteurs voient une page d\'attente. Rétablissez-le avec `php bin/console up`.',
                    'Sauvegardez régulièrement la base de données (`php bin/console db:export-sql`) et le dossier `public/uploads` (affiches, photos).',
                ],
                'table' => ['head' => ['Commande', 'Effet'], 'rows' => [
                    ['php bin/console install', 'Installation complète : clé, tables et données de démonstration.'],
                    ['php bin/console migrate', 'Applique les nouvelles migrations de la base.'],
                    ['php bin/console permissions:sync', 'Retire des rôles les permissions qui n\'existent plus (le catalogue est défini dans le code).'],
                    ['php bin/console roles:reset', 'Rétablit les droits par défaut des rôles standards.'],
                    ['php bin/console places:images', 'Recherche les photos des lieux de tournage.'],
                    ['php bin/console content:films', 'Charge les contenus de démonstration (fiches complètes, séries, notes).'],
                    ['php bin/console db:export-sql', 'Exporte la base au format SQL.'],
                    ['php bin/console down / up', 'Active / désactive le mode maintenance.'],
                ]],
                'warn'  => ['`migrate:fresh` efface toutes les données : ne l\'utilisez jamais en production.'],
            ],
            'tech-tables' => [
                'title' => 'La base de données : création des tables', 'icon' => 'grid', 'perm' => 'super',
                'lead'  => '20 tables reliées par des clés étrangères, créées par des scripts SQL (migrations).',
                'intro' => 'La base « cinegest » est créée par les fichiers SQL du dossier `database/migrations`, exécutés dans l\'ordre par la commande `php bin/console migrate` (et regroupés dans `database.sql` pour la livraison). Les captures ci-dessous montrent quelques-unes des instructions `CREATE TABLE` réellement utilisées, avec leurs numéros de ligne.',
                'steps' => [
                    '**roles** : chaque rôle porte un identifiant unique (`slug`) ; sa colonne `permissions` (ajoutée par la migration de simplification) contient la liste de ses droits au format JSON.',
                    '**Simplification de la gestion des utilisateurs** : la migration `000010` remplace 5 tables (user_role, permissions, role_permission, login_attempts, news_seen) par 3 colonnes (`users.role_id`, `users.news_seen`, `roles.permissions`), reprend les données existantes puis supprime les tables devenues inutiles. Les fonctionnalités restent les mêmes.',
                    '**films** : clé primaire `id`, `slug` unique pour les adresses du site, `ENUM` pour le statut de production, index sur les colonnes les plus filtrées (genre, statut, date de sortie).',
                    '**jouer** : table d\'association entre films et acteurs (relation plusieurs-à-plusieurs). Sa clé primaire est composée des deux clés étrangères ; `ON DELETE CASCADE` supprime la participation si le film ou l\'acteur est supprimé.',
                    '**contrats** : un contrat concerne un film et **soit** un acteur **soit** un technicien. La contrainte `CHECK` l\'impose ; `ON DELETE RESTRICT` empêche de supprimer un film ou une personne qui a encore un contrat.',
                ],
                'table' => ['head' => ['Domaine', 'Tables'], 'rows' => [
                    ['Production', 'films, scenes, lieux_tournage, saisons, episodes'],
                    ['Personnes et équipes', 'acteurs, techniciens, equipes_techniques'],
                    ['Associations', 'jouer (film et acteur), apparaitre (scène et acteur), travailler_sur (équipe et film), episode_acteur'],
                    ['Contrats', 'contrats'],
                    ['Utilisateurs et sécurité', 'users, roles, activity_logs'],
                    ['Espace membre', 'favoris, notes, notifications'],
                    ['Technique', 'migrations (suivi des scripts déjà appliqués)'],
                ]],
                'shots' => [
                    ['code-sql-roles', 'Table roles (migration 000001)'],
                    ['code-sql-simplify', 'Simplification : 7 tables d\'utilisateurs ramenées à 3 (migration 000010)'],
                    ['code-sql-films', 'Table films'],
                    ['code-sql-jouer', 'Table d\'association jouer (film et acteur)'],
                    ['code-sql-contrats', 'Table contrats : clés étrangères et contrainte CHECK'],
                ],
                'tips'  => ['Le modèle conceptuel (MCD) de la base est fourni dans `docs/MCD-Cinegest.png`.'],
            ],
            'tech-requetes' => [
                'title' => 'Les requêtes qui affichent les données', 'icon' => 'search', 'perm' => 'super',
                'lead'  => 'Jointures, sous-requêtes et agrégats utilisés par les pages du site.',
                'intro' => 'Chaque page lit la base avec des requêtes SQL préparées (les valeurs saisies passent par des paramètres `?`, jamais directement dans la requête, ce qui protège des injections SQL). Voici quelques requêtes réellement utilisées par le site.',
                'steps' => [
                    '**Liste et fiche des films** : la requête de base compte les scènes et les acteurs et calcule la note moyenne du public grâce à des **sous-requêtes** (`COUNT`, `AVG`, `ROUND`).',
                    '**Filmographie d\'un acteur** : **jointure** entre la table d\'association `jouer` et `films`, triée par date de sortie.',
                    '**Liste des contrats** : jointure avec le film, **jointures externes** (`LEFT JOIN`) vers l\'acteur ou le technicien, `CASE` pour le type de signataire et `COALESCE` pour son nom.',
                    '**Note du public** : répartition des notes de 1 à 5 avec `GROUP BY`.',
                    '**Droits de l\'utilisateur connecté** : une jointure entre `users` et `roles` suffit à lire la liste JSON de ses permissions.',
                ],
                'shots' => [
                    ['code-q-films', 'Requête de base des films (Film.php)'],
                    ['code-q-filmographie', 'Filmographie d\'un acteur (Acteur.php)'],
                    ['code-q-contrats', 'Liste des contrats avec leur signataire (Contrat.php)'],
                    ['code-q-notes', 'Répartition des notes du public (Film.php)'],
                    ['code-q-droits', 'Permissions de l\'utilisateur connecté (Auth.php)'],
                ],
            ],
            'tech-code' => [
                'title' => 'Le code du site : comment une page est construite', 'icon' => 'layers', 'perm' => 'super',
                'lead'  => 'Architecture MVC : route, contrôleur, modèle, vue.',
                'intro' => 'Cinégest est écrit en PHP 8 sans bibliothèque externe, selon le modèle **MVC** (Modèle – Vue – Contrôleur). Quand on ouvre une adresse, le **routeur** choisit le **contrôleur**, qui demande les données aux **modèles** (requêtes SQL), puis les transmet à une **vue** (gabarit HTML).',
                'steps' => [
                    '**Les routes** (`routes/web.php`) associent chaque adresse du site à une méthode de contrôleur, par exemple `/films/{slug}` à `FilmController::show`.',
                    '**Le routeur** crée en une ligne les 7 routes d\'un module de gestion (liste, création, fiche, modification, suppression), chacune protégée par une permission `module.action`.',
                    '**Le contrôle des droits** : le middleware `can:` vérifie la permission avant d\'exécuter le contrôleur ; sinon, il renvoie l\'erreur 403 (accès refusé).',
                    '**Le contrôleur** de la fiche d\'un film rassemble le film, son casting, ses scènes, ses lieux et ses notes, puis affiche la vue.',
                    '**Le modèle** `User` lit le compte avec son rôle (jointure) et attribue le rôle choisi dans le formulaire.',
                    '**La vue** `film-card.php` produit la carte d\'un film ; toutes les valeurs affichées passent par la fonction `e()` qui les protège (échappement HTML contre les failles XSS).',
                ],
                'shots' => [
                    ['code-routes', 'Les routes du site public (routes/web.php)'],
                    ['code-router', 'Routes de gestion protégées par permissions (Router.php)'],
                    ['code-middleware', 'Vérification des droits (PermissionMiddleware.php)'],
                    ['code-controller', 'Contrôleur de la fiche film (FilmController.php)'],
                    ['code-model', 'Modèle des utilisateurs (User.php)'],
                    ['code-vue', 'Vue d\'une carte de film (film-card.php)'],
                ],
            ],
            'faq' => [
                'title' => 'Questions fréquentes', 'icon' => 'info', 'perm' => null,
                'lead'  => 'Les réponses aux situations les plus courantes.',
                'intro' => '',
                'faq' => [
                    'Je ne vois pas un menu ou un bouton.' => 'Votre profil n\'a pas la permission correspondante. Demandez à un administrateur de l\'ajouter à votre rôle.',
                    'Le message « Accès refusé » s\'affiche.' => 'La page demande un droit que votre profil n\'a pas. Revenez au tableau de bord ou contactez un administrateur.',
                    'Le message « Suppression impossible » s\'affiche.' => 'L\'élément est encore utilisé ailleurs (scènes, contrats, techniciens…). Retirez d\'abord ces liens, ou faites appel à un administrateur.',
                    'Mon formulaire revient avec des messages en rouge.' => 'Un champ est manquant ou incorrect : le message sous le champ explique quoi corriger. Vos saisies sont conservées.',
                    'Mon image n\'est pas acceptée.' => 'Seuls les formats JPG, PNG et WEBP de 4 Mo maximum sont acceptés. Réduisez la taille de l\'image si nécessaire.',
                    'Je suis déconnecté automatiquement.' => 'Par sécurité, la session se ferme après 30 minutes d\'inactivité et au plus tard 8 heures après la connexion. Une minute avant, une fenêtre vous permet de rester connecté. Reconnectez-vous simplement.',
                    'Mon compte est bloqué après plusieurs essais.' => 'Patientez 15 minutes, puis réessayez avec le bon mot de passe ; en cas d\'oubli, contactez un administrateur.',
                    'J\'ai perdu mon téléphone (double authentification).' => 'Utilisez un code de secours, ou demandez à un administrateur de réinitialiser votre double authentification.',
                    'Comment obtenir ce guide en Word ou en PDF ?' => 'Utilisez les boutons **Word** et **PDF** en haut de la page du guide.',
                ],
            ],
        ];
    }

    /** Guide de l'utilisateur du site (membre). */
    public static function member(): array
    {
        return [
            'm-bienvenue' => [
                'title' => 'Bienvenue sur Cinégest', 'icon' => 'home', 'perm' => null,
                'lead'  => 'Ce que vous trouverez sur le site.',
                'intro' => 'Cinégest présente l\'ensemble de nos productions : les films sortis, ceux en tournage et ceux à venir, avec leur distribution, leurs scènes et leurs lieux de tournage. Le site est accessible librement ; un compte membre vous permet en plus d\'enregistrer vos favoris.',
                'steps' => [
                    'Le site fonctionne sur ordinateur, tablette et téléphone, dans tous les navigateurs récents.',
                    'Aucune inscription n\'est nécessaire pour consulter les films, les acteurs et les lieux.',
                    'Avec un **compte membre**, vous disposez de **Mon espace** : vos films et acteurs favoris, vos informations et votre mot de passe. Vous pouvez aussi **noter** les films sortis.',
                ],
                'shots' => [['site-home', 'La page d\'accueil']],
            ],
            'm-navigation' => [
                'title' => 'Naviguer sur le site', 'icon' => 'grid', 'perm' => null,
                'lead'  => 'Menu, fil d\'Ariane, pied de page et téléphone.',
                'intro' => 'Quelques repères suffisent pour circuler partout sur le site.',
                'steps' => [
                    'Le **menu** du haut donne accès aux pages **Accueil**, **Films**, **Séries**, **Acteurs**, **Lieux de tournage** et **À propos**. Le bouton menu (trois traits) ouvre le menu complet, notamment sur téléphone.',
                    'À droite : la **loupe** (recherche), le choix de la **langue**, la **cloche** des actualités et le bouton de connexion. Une fois connecté, ce bouton laisse place à vos **initiales** : elles ouvrent le menu de votre compte (Mon espace, Mes films, Mes acteurs, Se déconnecter).',
                    'Le **fil d\'Ariane**, en haut de chaque page, indique où vous vous trouvez (Accueil › Films › titre du film) et permet de revenir en arrière en un clic.',
                    'Le **pied de page** reprend les liens utiles, les catégories et la présentation de Cinégest.',
                ],
                'shots' => [['site-mobile', 'Le site sur téléphone']],
            ],
            'm-accueil' => [
                'title' => 'La page d\'accueil en détail', 'icon' => 'film', 'perm' => null,
                'lead'  => 'À la une, à l\'affiche, genres, productions et distribution.',
                'intro' => 'L\'accueil rassemble l\'essentiel de l\'actualité de nos productions, section par section.',
                'steps' => [
                    '**À la une** : le grand carrousel fait défiler les films et séries mis en avant. Utilisez les vignettes ou les touches ← et → du clavier ; **Découvrir** ouvre la fiche.',
                    '**Barre des catégories** : choisissez un ou plusieurs genres et lancez la recherche directement depuis l\'accueil.',
                    '**À l\'affiche** : les films récents, avec leur affiche, leur statut et la note du public (★), et un lien **Voir plus** vers le catalogue complet.',
                    '**Rire et émotion** : nos deux grands genres, la comédie et le drame, avec leurs films phares.',
                    '**Où en sont nos films ?** : le point sur les productions, statut par statut.',
                    '**Des films en train de prendre vie** : les films actuellement en production et leur avancement.',
                    '**Distribution** et **Lieux de tournage** : les visages et les décors de nos films.',
                ],
                'shots' => [['site-home-affiche', 'À l\'affiche'], ['site-home-genres', 'Rire et émotion'], ['site-home-pulse', 'Où en sont nos films ?'], ['site-home-prod', 'Des films en train de prendre vie']],
            ],
            'm-recherche' => [
                'title' => 'Rechercher et filtrer', 'icon' => 'search', 'perm' => null,
                'lead'  => 'Recherche par mots et par catégories.',
                'intro' => 'Retrouvez un film, un acteur ou un lieu en quelques secondes, et combinez plusieurs catégories.',
                'steps' => [
                    'Cliquez sur la **loupe** en haut à droite, ou appuyez sur la touche **/** : la barre de recherche s\'ouvre.',
                    'Saisissez un mot (titre, nom, ville…) et/ou ouvrez **Catégories** pour cocher un ou plusieurs genres. Un champ permet de filtrer la liste des catégories.',
                    'Les catégories choisies s\'affichent en **pastilles** dans la barre ; la petite croix en retire une.',
                    'Validez avec **Entrée** ou le bouton **Rechercher** : les résultats sont regroupés en Films, Acteurs et Lieux.',
                    'La touche **Échap** referme la recherche.',
                ],
                'shots' => [['site-search', 'Recherche avec catégories']],
            ],
            'm-films' => [
                'title' => 'Les films et les séries', 'icon' => 'film', 'perm' => null,
                'lead'  => 'Catalogues, fiche complète, aperçu, saisons et épisodes.',
                'intro' => 'La page **Films** présente nos longs métrages et documentaires, la page **Séries** nos séries. Chaque production dispose d\'une fiche complète.',
                'steps' => [
                    'Filtrez par **statut** à l\'aide des onglets : Tous, En préparation, En tournage, Post-production, Sorti.',
                    'Choisissez une ou plusieurs **catégories** et **triez** la liste (plus récents, titre de A à Z, budget, durée).',
                    'Le statut d\'une production (Prochainement, En tournage…) est indiqué **sous son affiche**, à côté du titre.',
                    'Cliquez sur une affiche pour ouvrir la **fiche** : une barre de rubriques en haut (**Aperçu**, **L\'histoire**, **Note du public**, **Distribution**, **Scènes**, **Équipe technique**) mène directement à chaque partie.',
                    '**Aperçu** : cliquez sur **Voir l\'aperçu** pour lancer une courte présentation animée de la production (ambiance, accroche, personnages, scènes). Les boutons permettent de la mettre en pause ou de la relancer.',
                    '**L\'histoire** : le synopsis complet et les **thèmes** abordés ; **En bref** (à droite) récapitule le type, le statut, le genre, les dates, la durée et le budget.',
                    'La fiche détaille aussi chaque **personnage** (qui il est, qui le joue, dans combien de scènes il apparaît), les **thèmes** du film et l\'**équipe technique**.',
                    'La rubrique **Séries** du menu présente les séries. Sur la fiche d\'une série, choisissez une **saison** pour voir ses épisodes : résumé, date de diffusion, durée, réalisation et personnages présents.',
                    'Connecté, le bouton **Ajouter aux favoris** enregistre le film ou la série dans votre espace.',
                ],
                'shots' => [['site-films', 'Catalogue des films'], ['site-film', 'Fiche d\'un film'], ['site-film-apercu', 'L\'aperçu animé'], ['site-film-distribution', 'La distribution : acteurs et personnages'], ['site-series', 'Le catalogue des séries'], ['site-serie-saisons', 'Saisons et épisodes d\'une série']],
            ],
            'm-notes' => [
                'title' => 'Noter un film', 'icon' => 'star', 'perm' => null,
                'lead'  => 'Donner votre avis en étoiles sur les films sortis.',
                'intro' => 'Une fois un film sorti, chaque membre peut lui donner une note de 1 à 5 étoiles. La moyenne et le nombre d\'avis s\'affichent sur sa fiche et sur son affiche dans les catalogues.',
                'steps' => [
                    'Ouvrez la fiche d\'un film **sorti** et rendez-vous dans la rubrique **Note du public** (colonne de droite).',
                    'Connecté, survolez les étoiles puis cliquez sur celle de votre choix : votre note est enregistrée aussitôt et la moyenne se met à jour.',
                    'Pour changer d\'avis, cliquez sur une autre étoile ; **Retirer ma note** l\'annule.',
                    'Sans compte, la moyenne reste visible ; un lien vous invite à vous connecter pour noter.',
                ],
                'shots' => [['site-film-note', 'La note du public sur la fiche d\'un film']],
                'tips'  => ['Les films en préparation, en tournage ou en post-production ne peuvent pas encore être notés : la fiche indique la date à partir de laquelle les notes seront ouvertes.', 'Une seule note par membre et par film.'],
            ],
            'm-acteurs' => [
                'title' => 'Les acteurs', 'icon' => 'star', 'perm' => null,
                'lead'  => 'Distribution, nationalités et filmographie.',
                'intro' => 'Découvrez les comédiennes et comédiens de nos films.',
                'steps' => [
                    'La page **Acteurs** se filtre par **nationalité** et par nom.',
                    'La fiche d\'un acteur présente sa **biographie**, sa **nationalité** et sa **filmographie** avec les personnages interprétés.',
                    'Connecté, ajoutez l\'acteur à vos **favoris**.',
                ],
                'shots' => [['site-acteurs', 'Les acteurs'], ['site-acteur', 'Fiche d\'un acteur']],
            ],
            'm-lieux' => [
                'title' => 'Les lieux de tournage', 'icon' => 'map-pin', 'perm' => null,
                'lead'  => 'Décors, villes et films tournés sur place.',
                'intro' => 'Studios, plages, quartiers, monuments : explorez les décors de nos films.',
                'steps' => [
                    'La page **Lieux de tournage** se filtre par **types de lieux** (studio, extérieur, urbain, nature, monument…) ; la recherche porte sur le nom, la ville et le pays.',
                    'La fiche d\'un lieu présente sa **photo**, sa **description** et les **films** qui y ont été tournés.',
                ],
                'shots' => [['site-lieux', 'Les lieux de tournage'], ['site-lieu', 'Fiche d\'un lieu']],
            ],
            'm-connexion' => [
                'title' => 'Se connecter à votre compte', 'icon' => 'log-in', 'perm' => null,
                'lead'  => 'Obtenir un compte, se connecter, se déconnecter.',
                'intro' => 'Votre compte membre vous est remis par l\'équipe Cinégest. Il vous donne accès à votre espace personnel, tout en continuant à profiter librement du site.',
                'steps' => [
                    'Cliquez sur **Espace pro** en haut à droite.',
                    'Saisissez votre **adresse e-mail** et votre **mot de passe**, puis **Se connecter** : vous revenez sur le site, connecté.',
                    'Une fois connecté, vos initiales apparaissent en haut à droite : cliquez dessus pour ouvrir le menu de votre compte, puis **Mon espace**.',
                    'Pour vous déconnecter, ouvrez le même menu et cliquez sur **Se déconnecter**.',
                ],
                'shots' => [['login', 'Écran de connexion']],
                'tips'  => ['Après 5 essais infructueux, la connexion est suspendue 15 minutes par sécurité.', 'Sans activité pendant 30 minutes, vous êtes déconnecté ; une fenêtre vous prévient une minute avant et vous propose de rester connecté.'],
            ],
            'm-compte' => [
                'title' => 'Mon espace', 'icon' => 'user', 'perm' => null,
                'lead'  => 'L\'aperçu de votre espace personnel.',
                'intro' => 'Mon espace rassemble tout ce qui vous concerne, réparti en onglets : Accueil, Mes films, Mes acteurs, Mes informations, Mot de passe et Aide.',
                'steps' => [
                    '**Accueil** : un mot de bienvenue, vos compteurs de favoris, vos derniers films et acteurs enregistrés et des **suggestions** de films à découvrir.',
                    'Cliquez sur un compteur pour ouvrir la liste correspondante (**Mes films**, **Mes acteurs**).',
                    'L\'onglet **Aide** contient ce manuel, téléchargeable en Word et en PDF.',
                ],
                'shots' => [['compte', 'Mon espace — accueil']],
            ],
            'm-favoris' => [
                'title' => 'Vos favoris', 'icon' => 'heart', 'perm' => null,
                'lead'  => 'Ajouter, retrouver et retirer des favoris.',
                'intro' => 'Gardez sous la main les films et les acteurs qui vous intéressent.',
                'steps' => [
                    'Sur la fiche d\'un film ou d\'un acteur, cliquez sur **Ajouter aux favoris** : le cœur se remplit.',
                    'Retrouvez-les dans **Mon espace** → **Mes films** ou **Mes acteurs**.',
                    'Pour retirer un favori, cliquez de nouveau sur le cœur, sur la fiche ou dans votre liste.',
                ],
                'shots' => [['site-film-membre', 'Le bouton « Ajouter aux favoris »'], ['compte-favoris', 'Vos films favoris']],
            ],
            'm-profil' => [
                'title' => 'Profil et mot de passe', 'icon' => 'shield', 'perm' => null,
                'lead'  => 'Mettre à jour vos informations et protéger votre compte.',
                'intro' => 'Tenez vos informations à jour et choisissez un mot de passe solide.',
                'steps' => [
                    '**Mon espace** → **Mes informations** : modifiez votre nom, votre e-mail, votre téléphone et votre photo, puis **Enregistrer**.',
                    '**Mon espace** → **Mot de passe** : saisissez votre mot de passe actuel, puis le nouveau deux fois, et cliquez sur **Mettre à jour**.',
                ],
                'shots' => [['compte-profil', 'Modifier son profil']],
                'tips'  => ['Un mot de passe valide compte au moins **8 caractères**, avec une **majuscule**, une **minuscule** et un **chiffre**. N\'utilisez pas le même mot de passe que sur d\'autres sites.'],
            ],
            'm-langue' => [
                'title' => 'Langue, actualités et application', 'icon' => 'globe', 'perm' => null,
                'lead'  => 'Traduire le site, suivre les nouveautés, l\'installer.',
                'intro' => 'Le site s\'adapte à vous.',
                'steps' => [
                    '**Langue** : le bouton du globe, en haut, traduit automatiquement le site en anglais, espagnol, portugais, allemand, italien, arabe ou chinois. « Français » rétablit le texte d\'origine.',
                    '**Actualités** : la cloche signale les nouveautés des tournages (nouveau film, début de tournage, sortie). Une actualité consultée — en cliquant dessus ou en ouvrant la fiche concernée — **disparaît de votre liste**, que vous soyez connecté ou non ; **Tout lu** vide la liste d\'un coup. Connecté, ce suivi vous accompagne sur tous vos appareils.',
                    '**Application** : sur téléphone, utilisez « Ajouter à l\'écran d\'accueil » dans le menu de votre navigateur pour ouvrir Cinégest comme une application. Sans connexion internet, une page vous en informe.',
                ],
                'shots' => [['site-news', 'Les actualités'], ['site-about', 'La page À propos']],
            ],
            'm-faq' => [
                'title' => 'Questions fréquentes', 'icon' => 'info', 'perm' => null,
                'lead'  => 'Les réponses aux questions les plus courantes.',
                'intro' => '',
                'faq' => [
                    'Comment obtenir un compte ?' => 'Les comptes membres sont créés par l\'équipe Cinégest. Contactez-la pour en obtenir un.',
                    'J\'ai oublié mon mot de passe.' => 'Contactez l\'équipe Cinégest, qui vous attribuera un mot de passe provisoire à changer dès votre connexion.',
                    'Où se connecter ?' => 'Le bouton de connexion, en haut à droite, est la porte d\'entrée commune de tous les comptes. Selon vos identifiants, vous êtes dirigé vers votre espace membre ou, pour l\'équipe de production, vers l\'espace de gestion.',
                    'Je ne peux pas noter un film.' => 'Seuls les films sortis peuvent être notés, et il faut être connecté. Pour un film à venir, la fiche indique la date d\'ouverture des notes.',
                    'Une actualité a disparu de la cloche.' => 'C\'est normal : une actualité que vous avez déjà consultée n\'est plus affichée.',
                    'Un film n\'apparaît pas sur le site.' => 'Seuls les films publiés par l\'équipe sont visibles. Il sera affiché dès sa publication.',
                    'La bande-annonce ne se lance pas.' => 'Elle est hébergée sur YouTube ou Vimeo : vérifiez votre connexion et que ces sites ne sont pas bloqués sur votre réseau.',
                    'La traduction ne s\'applique pas.' => 'Rechargez la page après avoir choisi la langue et vérifiez que votre navigateur ne bloque pas les traductions.',
                    'Pourquoi suis-je déconnecté ?' => 'Par sécurité, la session se ferme après 30 minutes sans activité. Une minute avant, une fenêtre vous propose de rester connecté.',
                    'Mes favoris ont disparu.' => 'Ils sont liés à votre compte : vérifiez que vous êtes bien connecté avec la même adresse e-mail.',
                ],
            ],
        ];
    }

    /**
     * Manuel utilisateur complet remis au client : installation, site public, espace de gestion
     * et questions fréquentes réunies en un seul document.
     */
    public static function complete(): array
    {
        $install = [
            'installer' => [
                'title' => 'Installer et ouvrir Cinégest', 'icon' => 'download', 'perm' => null,
                'lead'  => 'Mise en route sur un poste équipé de XAMPP, comptes de démonstration.',
                'intro' => 'Cinégest fonctionne dans un environnement XAMPP standard (Apache, PHP 8 et MySQL/MariaDB), sans aucune bibliothèque ni logiciel supplémentaire. L\'installation prend quelques minutes.',
                'steps' => [
                    'Copiez le dossier **site** dans le dossier web de XAMPP et renommez-le **cinegest** : `C:\xampp\htdocs\cinegest`.',
                    'Ouvrez le **XAMPP Control Panel** et démarrez **Apache** et **MySQL**.',
                    'Créez la base de données : dans **MySQL Workbench**, ouvrez le fichier `database.sql` (File › Open SQL Script) puis cliquez sur l\'éclair **Execute** ; ou, dans **phpMyAdmin** (`http://localhost/phpmyadmin`), onglet **Importer**, choisissez `database.sql` puis **Importer**. La base « cinegest » est créée avec toutes ses tables et les données de démonstration.',
                    'Ouvrez le site : `http://localhost/cinegest/`. L\'espace de gestion se trouve à l\'adresse `http://localhost/cinegest/connexion`.',
                    'Au premier affichage, le fichier de configuration `.env` est créé automatiquement. Si votre MySQL utilise un autre mot de passe ou un autre port, modifiez les lignes `DB_PASSWORD` et `DB_PORT` de ce fichier.',
                ],
                'table' => ['head' => ['Compte de démonstration', 'E-mail', 'Mot de passe'], 'rows' => [
                    ['Super administrateur', 'admin@cinegest.local', 'Admin@12345'],
                    ['Producteur', 'producteur@cinegest.local', 'Password@123'],
                    ['Régisseur', 'regisseur@cinegest.local', 'Password@123'],
                    ['Chargé RH & casting', 'rh@cinegest.local', 'Password@123'],
                    ['Membre du site (lecteur)', 'lecteur@cinegest.local', 'Password@123'],
                ]],
                'shots' => [['login', 'Écran de connexion']],
                'warn'  => ['Changez les mots de passe de démonstration avant toute utilisation réelle (Mon profil › Sécurité & 2FA).'],
            ],
        ];
        $member = self::member();
        $staff = self::staff();
        $faq = array_merge($member['m-faq']['faq'] ?? [], $staff['faq']['faq'] ?? []);
        unset($member['m-faq'], $staff['faq'], $staff['site']);
        $staff['faq'] = ['title' => 'Questions fréquentes', 'icon' => 'info', 'perm' => null, 'lead' => 'Les réponses aux situations les plus courantes, sur le site et dans l\'espace de gestion.', 'intro' => '', 'faq' => $faq];
        return $install + $member + $staff;
    }

    /** Filtre les sections selon un ensemble de permissions. */
    public static function forPermissions(array $sections, array $perms, bool $super): array
    {
        return array_filter($sections, static function (array $s) use ($perms, $super): bool {
            $p = $s['perm'] ?? null;
            if ($p === null) {
                return true;
            }
            if ($p === 'super') {
                return $super;
            }
            if ($super) {
                return true;
            }
            foreach (explode('|', $p) as $one) {
                if (in_array($one, $perms, true)) {
                    return true;
                }
            }
            return false;
        });
    }

    /** Captures retenues pour une section selon le profil. */
    public static function shots(array $section, bool $super): array
    {
        return array_values(array_filter($section['shots'] ?? [], static fn ($s) =>
            !isset($s[2]) || ($s[2] === 'super') === $super));
    }

    /** Mise en forme légère : **gras** et `code`. */
    public static function md(string $text): string
    {
        $html = e($text);
        $html = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $html);
        return (string) preg_replace('/`(.+?)`/u', '<code>$1</code>', (string) $html);
    }

    /** Découpe un texte en segments [texte, gras, code] pour les exports. */
    public static function runs(string $text): array
    {
        $out = [];
        foreach (preg_split('/(\*\*.+?\*\*|`.+?`)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
            if (str_starts_with($part, '**') && str_ends_with($part, '**') && strlen($part) > 4) {
                $out[] = [substr($part, 2, -2), true, false];
            } elseif (str_starts_with($part, '`') && str_ends_with($part, '`') && strlen($part) > 2) {
                $out[] = [substr($part, 1, -1), false, true];
            } else {
                $out[] = [$part, false, false];
            }
        }
        return $out;
    }

    /** Texte brut (sans balises de mise en forme). */
    public static function plain(string $text): string
    {
        return str_replace(['**', '`'], '', $text);
    }
}
