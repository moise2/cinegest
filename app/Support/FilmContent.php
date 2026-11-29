<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Contenu éditorial des films de démonstration : synopsis complet, thèmes, personnages
 * (nom, type de rôle, description) et intitulé + description de chaque scène, dans l'ordre.
 *
 * Les personnages sont rattachés aux acteurs déjà distribués (« Prénoms NOM ») ; les scènes
 * sont mises à jour dans l'ordre de leur numéro. Appliqué par le seeder et par
 * « php bin/console content:films ».
 */
final class FilmContent
{
    public static function data(): array
    {
        return [
            'Les Lumières d\'Abidjan' => [
                'synopsis' => "Après dix ans à Montréal, Adjoua Koné, architecte de 32 ans, revient à Adjamé pour l'enterrement de son père. Elle découvre que le quartier de son enfance doit être rasé pour laisser place à un centre d'affaires, et que le projet est porté par un homme qui fut l'associé de son père.\n\nEntre son amie d'enfance restée sur place, la doyenne qui refuse de quitter sa cour et une journaliste qui documente les expulsions, Adjoua dessine un autre projet : rénover sans chasser. Mais plus elle avance, plus elle comprend que sa propre famille n'est pas étrangère à ce qui se trame.",
                'themes'   => 'Urbanisme, mémoire du quartier, retour au pays, amitié, héritage familial',
                'cast'     => [
                    'Aya Grâce KOUAMÉ' => ['Adjoua Koné', 'principal', "Architecte formée au Canada, revenue pour l'enterrement de son père. Brillante et têtue, elle se sent étrangère dans le quartier qui l'a vue grandir."],
                    'Prisca ADJOVI'    => ['Mariam', 'principal', "Amie d'enfance d'Adjoua, elle tient le maquis le plus animé d'Adjamé. Elle reproche à ceux qui sont partis de revenir donner des leçons."],
                    'Joëlle ATANGANA'  => ['Mamie Akissi', 'secondaire', "Doyenne du quartier, mémoire vivante des familles. Elle a promis de ne quitter sa cour « que les pieds devant »."],
                    'Salif TRAORÉ'     => ['Maître Boni', 'secondaire', "Promoteur immobilier charismatique, ancien associé du père d'Adjoua. Il croit sincèrement offrir un avenir à la ville."],
                    'Ndèye Khady SOW'  => ['Inès Dagnogo', 'secondaire', "Journaliste indépendante qui filme les expulsions. Elle devient l'alliée d'Adjoua, sans jamais lui faire entièrement confiance."],
                ],
                'scenes'   => [
                    ['Le retour à Adjamé', "Adjoua descend du taxi devant la maison familiale. Le quartier a changé, mais les voisins la reconnaissent avant qu'elle ne les reconnaisse."],
                    ['La cour de Mamie Akissi', "Sous le manguier, Mamie Akissi raconte l'histoire du quartier et montre la lettre d'expulsion reçue la veille."],
                    ['Les plans du promoteur', "Dans son bureau du Plateau, Maître Boni présente la maquette du futur centre d'affaires à Adjoua, en lui proposant un poste."],
                    ['Réunion de quartier', "Les habitants se divisent : vendre au prix proposé ou se battre. Mariam prend la parole contre Adjoua."],
                    ['Le maquis de Mariam', "Tard dans la nuit, les deux amies se disent enfin ce qu'elles ont sur le cœur depuis dix ans."],
                    ['L\'avis d\'expulsion', "Les huissiers passent de porte en porte. Inès filme, la tension monte, un voisin est arrêté."],
                    ['Révélation sous la pluie', "Dans les archives de son père, Adjoua découvre sa signature au bas du premier contrat du projet."],
                    ['Les bulldozers à l\'aube', "Le jour de la démolition, tout le quartier se rassemble. Adjoua doit choisir son camp devant tout le monde."],
                ],
            ],
            'Nuit Blanche à Treichville' => [
                'synopsis' => "Awa conduit son taxi de nuit dans les rues de Treichville pour payer les études de sa petite sœur. Une nuit, un client pressé oublie une sacoche sur la banquette arrière : à l'intérieur, des documents qui relient un trafic de médicaments contrefaits à la mairie.\n\nTraquée par ceux qui veulent récupérer la sacoche, Awa n'a que jusqu'au lever du jour pour comprendre à qui faire confiance. Un thriller tendu, tourné presque entièrement de nuit, au rythme des rues d'Abidjan.",
                'themes'   => 'Corruption, nuit urbaine, courage ordinaire, sororité',
                'cast'     => [
                    'Christelle N\'GUESSAN' => ['Awa Bamba', 'principal', "Chauffeuse de taxi de nuit, débrouillarde et discrète. Elle connaît chaque raccourci de Treichville et ne se mêle jamais des affaires des autres, jusqu'à cette nuit-là."],
                    'Jean-Patrick GBAGBO'   => ['Monsieur Yao', 'principal', "Le client à la sacoche. Homme d'affaires élégant et nerveux, il est à la fois victime et complice du réseau."],
                    'Aya Grâce KOUAMÉ'      => ['Madame Diallo', 'secondaire', "Adjointe au maire, populaire et souriante. Personne ne sait vraiment de quel côté elle se trouve."],
                    'Fatoumata TOURÉ'       => ['Nina Bamba', 'secondaire', "Petite sœur d'Awa, étudiante en pharmacie. Sans le savoir, elle détient la clé de l'affaire."],
                ],
                'scenes'   => [
                    ['Le dernier client', "Deux heures du matin. Monsieur Yao monte dans le taxi d'Awa et demande à être conduit au port, sans poser de question."],
                    ['La sacoche oubliée', "Le client disparaît dans la nuit. Awa découvre la sacoche et ce qu'elle contient."],
                    ['Poursuite dans Treichville', "Une voiture noire suit le taxi. Awa sème ses poursuivants dans les ruelles du marché fermé."],
                    ['Le rendez-vous du port', "Awa tente de rendre la sacoche à Monsieur Yao. Le rendez-vous tourne au piège."],
                    ['Nina disparaît', "Rentrée chez elle, Awa trouve l'appartement vide et un message sur le téléphone de sa sœur."],
                    ['Aube sur la lagune', "Au lever du jour, sur le pont, Awa joue sa dernière carte face à Madame Diallo."],
                ],
            ],
            'Le Dernier Griot' => [
                'synopsis' => "Au XIXᵉ siècle, dans un royaume akan, le vieux roi Nanan Amon s'éteint. Avec lui risque de disparaître la mémoire de tout un peuple, car son griot, Sékou Kouyaté, est le dernier à connaître l'histoire entière des lignées.\n\nAlors que des expéditions coloniales cartographient la région, Sékou entreprend un long voyage pour transmettre les récits à un apprenti et les faire entendre devant la cour du nouveau roi. Une fresque historique sur la transmission orale et le pouvoir de la parole.",
                'themes'   => 'Tradition orale, transmission, histoire précoloniale, pouvoir de la parole',
                'cast'     => [
                    'Ibrahim Sékou BAMBA' => ['Sékou Kouyaté', 'principal', "Le dernier griot du royaume. Voix grave, mémoire immense, il porte seul l'histoire de sept générations."],
                    'Serge MBALLA'        => ['Nanan Amon', 'principal', "Le vieux roi, sage et inquiet. Avant de mourir, il confie à Sékou la mission de sauver la mémoire du royaume."],
                    'Aya Grâce KOUAMÉ'    => ['Ama', 'secondaire', "Fille du roi, gardienne des chants des femmes. Elle conteste la règle qui réserve la parole aux hommes."],
                    'Camille LEROY'       => ['Lefèvre', 'secondaire', "Cartographe d'une expédition coloniale, fasciné par les récits de Sékou qu'il tente de consigner par écrit."],
                    'Ousmane NDIAYE'      => ['Kofi', 'secondaire', "Jeune apprenti impatient, choisi par Sékou pour recevoir les récits. Il préférerait devenir guerrier."],
                    'Moussa DIALLO'       => ['Garde royal', 'figuration', "Membre de la garde du palais."],
                ],
                'scenes'   => [
                    ['La mort du roi annoncée', "Les tambours se taisent. Dans la cour du palais, Nanan Amon fait appeler Sékou une dernière fois."],
                    ['Le tambour parleur', "Sékou transmet la nouvelle aux villages voisins par le langage des tambours."],
                    ['Le départ du griot', "À l'aube, Sékou quitte le palais avec Kofi, son jeune apprenti réticent."],
                    ['La traversée du fleuve', "Les deux voyageurs traversent le Comoé en pirogue. Kofi apprend son premier récit."],
                    ['Rencontre avec le cartographe', "Au campement de l'expédition, Lefèvre écoute Sékou et essaie d'écrire ce qui ne s'écrit pas."],
                    ['Le village brûlé', "Les voyageurs découvrent un village détruit. Sékou chante les noms de ceux qui y vivaient."],
                    ['La transmission', "Une nuit entière autour du feu : Sékou confie à Kofi les généalogies royales."],
                    ['Le chant devant la cour', "Devant le nouveau roi, Kofi récite pour la première fois. Ama ose prendre la parole à son tour."],
                    ['L\'aube du nouveau règne', "Sékou, épuisé, regarde le soleil se lever : la mémoire est sauvée."],
                ],
            ],
            'Horizon Lagune' => [
                'synopsis' => "Léa étudie la médecine et vit dans une villa de Cocody. Karim étudie les beaux-arts et vend des livres d'occasion au bord de la route. Un soir, sur le pont qui enjambe la lagune Ébrié, une averse les oblige à partager le même abri.\n\nIls se donnent rendez-vous le lendemain, puis tous les soirs, au même endroit, pour refaire le monde. Mais entre le père de Léa, ministre ambitieux, et la précarité de Karim, leur histoire devra résister à bien plus que la pluie.",
                'themes'   => 'Amour, différences sociales, jeunesse, ambitions',
                'cast'     => [
                    'Prisca ADJOVI' => ['Léa Ouattara', 'principal', "Étudiante en médecine, fille de ministre. Sérieuse et curieuse, elle étouffe sous les attentes de sa famille."],
                    'Lassina KONÉ'  => ['Karim', 'principal', "Étudiant aux beaux-arts, vendeur de livres d'occasion. Rêveur, drôle, il dessine la ville sur des carnets."],
                    'Aya Grâce KOUAMÉ' => ['Tantie Rose', 'secondaire', "Tante de Karim qui l'héberge à Yopougon. Franche et protectrice, elle voit d'un mauvais œil cette fille « de l'autre rive »."],
                    'Moussa DIALLO' => ['Le ministre Ouattara', 'secondaire', "Père de Léa, homme politique respecté. Il a déjà choisi l'avenir de sa fille."],
                    'Ousmane NDIAYE' => ['Djibril', 'secondaire', "Meilleur ami de Karim, chauffeur de gbaka et philosophe à ses heures."],
                ],
                'scenes'   => [
                    ['Le pont au coucher du soleil', "Une averse soudaine pousse Léa et Karim sous le même abri, au milieu du pont."],
                    ['La librairie de rue', "Léa revient acheter un livre qu'elle a déjà lu, juste pour revoir Karim."],
                    ['Dîner chez le ministre', "Léa présente un « camarade de promotion » à ses parents. Le mensonge ne tient pas longtemps."],
                    ['La dispute', "Sur le pont, Karim reproche à Léa d'avoir honte de lui. Elle part sans se retourner."],
                    ['Les examens', "Semaine d'examens : chacun de son côté, ils pensent à l'autre au lieu de réviser."],
                    ['Révélation sous la pluie', "Djibril révèle à Léa le sacrifice que Karim a fait pour elle."],
                    ['Le dernier soir sur le pont', "Le soir avant le départ de Léa pour l'étranger, Karim l'attend au même endroit."],
                ],
            ],
            'Kôrô' => [
                'synopsis' => "Estelle, cadre pressée dans une banque d'Abidjan, apprend qu'elle hérite de son oncle Kôrô, le patriarche du village. Une seule condition au testament : passer un mois au village, sans retourner en ville, avec toute la famille.\n\nEntre le réseau introuvable, un cousin prêt à tout pour récupérer l'héritage, une tante qui veille à chaque article du testament et les traditions qu'elle a oubliées, Estelle va découvrir que le vrai trésor de Kôrô n'est pas celui qu'elle croyait.",
                'themes'   => 'Famille, retour aux sources, ville et village, humour',
                'cast'     => [
                    'Prisca ADJOVI'      => ['Estelle Kouadio', 'principal', "Cadre bancaire ambitieuse, toujours au téléphone. Elle n'a pas mis les pieds au village depuis ses dix ans."],
                    'Aya Grâce KOUAMÉ'   => ['Tantie Rose', 'principal', "Sœur du défunt Kôrô et gardienne du testament. Inflexible, drôle malgré elle, elle connaît tous les secrets de la famille."],
                    'Jean-Patrick GBAGBO' => ['Yves', 'secondaire', "Cousin opportuniste qui s'estime le seul héritier légitime. Il multiplie les plans pour faire craquer Estelle."],
                    'Fatoumata TOURÉ'    => ['Mariétou', 'secondaire', "Cousine restée au village, qui tient le maquis. Elle devient la complice d'Estelle."],
                    'Ndèye Khady SOW'    => ['Clarisse', 'secondaire', "Assistante d'Estelle, débarquée au village avec des dossiers urgents et des talons hauts."],
                    'Lassina KONÉ'       => ['Bakary', 'figuration', "Joueur d'awalé imbattable, assis devant la boutique du village."],
                ],
                'scenes'   => [
                    ['La lecture du testament', "Chez le notaire, toute la famille découvre la condition imposée par Kôrô. Stupeur générale."],
                    ['L\'arrivée au village', "Estelle débarque avec trois valises et aucune idée de ce qui l'attend."],
                    ['Pas de réseau', "Perchée sur le toit du grenier, Estelle cherche une barre de réseau pour une réunion importante."],
                    ['Le marché du jeudi', "Tantie Rose envoie Estelle acheter les condiments : une épreuve en soi."],
                    ['Le concours de foutou', "Yves défie Estelle au concours de foutou du village, devant tout le monde."],
                    ['La visite de l\'assistante', "Clarisse arrive avec des dossiers urgents et découvre la vie du village."],
                    ['La fête des ignames', "Pendant la fête, Yves tente un dernier coup pour faire partir Estelle."],
                    ['Le vrai trésor de Kôrô', "Tantie Rose remet à Estelle la dernière lettre de son oncle."],
                ],
            ],
            'Saison des Pluies' => [
                'synopsis' => "Deux sœurs que tout sépare se retrouvent dans la maison familiale de Man, pendant la saison des pluies, pour régler la succession de leur mère. Salimata, l'aînée, n'est jamais partie. Aïcha, la cadette, vit à Paris depuis quinze ans.\n\nCoincées par les routes inondées, avec le mari de Salimata et un notaire pressé d'en finir, elles vont devoir ouvrir les tiroirs que leur mère avait fermés à clé. Un drame intime, porté par la pluie qui ne cesse jamais.",
                'themes'   => 'Famille, secrets, deuil, exil et retour',
                'cast'     => [
                    'Aminata COULIBALY' => ['Salimata', 'principal', "L'aînée, restée à Man pour s'occuper de leur mère. Généreuse, épuisée, elle garde une colère qu'elle n'a jamais dite."],
                    'Salif TRAORÉ'      => ['Moussa', 'principal', "Le mari de Salimata, instituteur. Il connaît le secret de la famille et se tait depuis des années."],
                    'Fatoumata TOURÉ'   => ['Aïcha', 'secondaire', "La cadette, revenue de Paris. Elle croit être venue signer des papiers et repartir aussitôt."],
                    'Antoine DUPONT'    => ['Maître Dupuis', 'secondaire', "Le notaire, bloqué par les pluies dans une maison où il n'a pas sa place."],
                ],
                'scenes'   => [
                    ['Le retour d\'Aïcha', "Aïcha arrive à Man sous une pluie battante. Salimata l'attend sur le seuil, sans un sourire."],
                    ['La maison sous la pluie', "La route est coupée. Les deux sœurs doivent partager la chambre de leur enfance."],
                    ['Le notaire', "Maître Dupuis lit le testament : une clause incompréhensible laisse tout le monde muet."],
                    ['Souvenirs d\'enfance', "Dans le grenier, Aïcha retrouve les cahiers de leur mère et des photos qu'elle n'a jamais vues."],
                    ['Le secret de la mère', "Moussa finit par parler. Ce qu'il révèle change le sens de toute leur enfance."],
                    ['Confrontation sur le pont de lianes', "Au-dessus de la rivière en crue, les deux sœurs se disent enfin la vérité."],
                    ['Après l\'orage', "Le soleil revient sur Man. Aïcha décide de rester quelques jours de plus."],
                ],
            ],
            'Marée Haute' => [
                'synopsis' => "Ancienne championne de surf, Ange Kassi a raccroché après un accident. Le commandant de la brigade maritime lui propose une mission : infiltrer le réseau de contrebande qui utilise les plages d'Assinie et les écoles de surf comme couverture.\n\nEntre les pirogues qui partent la nuit, un ancien coéquipier compromis et un chef de réseau qui ne pardonne rien, Ange devra affronter la plus grosse vague de sa vie. Un film d'action tourné en décors réels, sur l'eau et sur les plages.",
                'themes'   => 'Dépassement de soi, infiltration, océan, loyauté',
                'cast'     => [
                    'Prisca ADJOVI'       => ['Ange Kassi', 'principal', "Ancienne championne de surf, rapide et intrépide. Elle accepte la mission pour retrouver une raison de se battre."],
                    'Serge MBALLA'        => ['Commandant Lago', 'principal', "Chef de la brigade maritime, méthodique et secret. Il en sait plus sur l'accident d'Ange qu'il ne le dit."],
                    'Ibrahim Sékou BAMBA' => ['Le Baron', 'secondaire', "Chef du réseau de contrebande, homme d'affaires respecté sur la côte. Calme et redoutable."],
                    'Lassina KONÉ'        => ['Koffi', 'secondaire', "Ancien coéquipier d'Ange, devenu moniteur de surf. Il travaille pour le Baron par nécessité."],
                    'Bénédicte AKA'       => ['Adjoua', 'secondaire', "Gérante de l'hôtel de plage où se croisent touristes et trafiquants."],
                    'Aya Grâce KOUAMÉ'    => ['La présentatrice du journal', 'cameo', "Présentatrice télévisée qui annonce le retour d'Ange à la compétition."],
                    'Ousmane NDIAYE'      => ['Pêcheur d\'Assinie', 'figuration', "Pêcheur sur la plage, témoin des départs nocturnes."],
                ],
                'scenes'   => [
                    ['Le dernier championnat', "En ouverture, la finale où Ange chute violemment. Cinq ans plus tard, le commandant Lago frappe à sa porte."],
                    ['L\'infiltration', "Ange se fait engager à l'école de surf de Koffi et repère les allées et venues suspectes."],
                    ['Nuit sur les pirogues', "Cachée dans une pirogue, Ange assiste au chargement de la marchandise en pleine mer."],
                    ['Le piège de l\'hôtel', "Le Baron organise une fête à l'hôtel. Ange comprend qu'elle a été démasquée."],
                    ['La grande marée', "Poursuite finale sur l'eau, au moment de la plus grande marée de l'année."],
                ],
            ],
            'Le Silence des Collines' => [
                'synopsis' => "Mutée à Man après une erreur à Abidjan, l'inspectrice Hélène Lago découvre que trois jeunes femmes ont disparu en un an, sans qu'aucune enquête n'ait abouti. Le commissaire local lui conseille de « laisser les collines tranquilles ».\n\nAvec l'aide d'une sœur de disparue et d'un chauffeur de car qui en a trop vu, Hélène remonte une piste que tout le monde préfère ignorer. Un polar atmosphérique dans les brumes de l'Ouest montagneux.",
                'themes'   => 'Enquête, silence et complicité, justice, paysages de l\'Ouest',
                'cast'     => [
                    'Marie-Laure ESSIS'   => ['Inspectrice Hélène Lago', 'principal', "Enquêtrice obstinée, mutée par sanction. Elle refuse de fermer un dossier sans réponse."],
                    'Jean-Patrick GBAGBO' => ['Commissaire Gnahoré', 'principal', "Commissaire de Man depuis vingt ans. Affable, prudent, il protège un équilibre fragile."],
                    'Konan Désiré YAO'    => ['Ernest', 'secondaire', "Chauffeur du car Man–Danané. Il a vu les disparues monter dans un véhicule qu'il préfère oublier."],
                    'Ndèye Khady SOW'     => ['Nina Gueu', 'secondaire', "Sœur de l'une des disparues. Elle colle des avis de recherche dans toute la ville depuis des mois."],
                    'Abdoulaye SANOGO'    => ['Le chef de canton', 'secondaire', "Autorité coutumière respectée, au cœur des réseaux d'influence de la région."],
                    'Aya Grâce KOUAMÉ'    => ['L\'animatrice radio', 'cameo', "Voix de la radio locale qui diffuse chaque soir les avis de recherche."],
                    'Serge MBALLA'        => ['Villageois', 'figuration', "Habitant d'un village de montagne."],
                ],
                'scenes'   => [
                    ['L\'arrivée à Man', "Hélène descend du car dans la brume. Le commissariat l'accueille avec méfiance."],
                    ['Le dossier vide', "Les trois dossiers de disparition tiennent sur une seule page. Hélène décide de tout reprendre."],
                    ['La radio de minuit', "À la radio locale, Hélène lance un appel à témoins. Le standard reste muet, sauf un appel."],
                    ['Le témoin du car', "Ernest accepte de parler, à condition que personne ne le sache."],
                    ['La cascade', "Près de la cascade de Man, Hélène retrouve un objet appartenant à l'une des disparues."],
                    ['Nina parle', "Nina confie à Hélène ce que sa sœur lui avait dit la veille de sa disparition."],
                    ['Le silence du canton', "Hélène est reçue par le chef de canton. L'entretien, très poli, sonne comme une menace."],
                    ['Le brouillard se lève', "Confrontation finale avec le commissaire Gnahoré, au sommet de la Dent de Man."],
                ],
            ],
            'Les Enfants du Plateau' => [
                'synopsis' => "Ils livrent des repas et des colis à moto entre les tours du Plateau, le quartier des affaires d'Abidjan. Fatigués d'être invisibles, Fanta « Turbo » et sa bande de coursiers parient qu'ils peuvent organiser la plus grande fête jamais vue au pied des tours.\n\nSans argent ni autorisation, mais avec un DJ génial, une stagiaire infiltrée et beaucoup d'audace, ils ont dix jours pour réussir. Une comédie énergique sur la jeunesse d'Abidjan.",
                'themes'   => 'Jeunesse, débrouille, ville, solidarité, fête',
                'cast'     => [
                    'Aminata COULIBALY' => ['Fanta « Turbo »', 'principal', "Cheffe de la bande de coursiers, la plus rapide du Plateau. Grande gueule au grand cœur."],
                    'Emmanuel KOFFI'    => ['Nino', 'principal', "DJ de la bande, timide sauf derrière ses platines. Il rêve d'un vrai public."],
                    'Prisca ADJOVI'     => ['Grâce', 'secondaire', "Stagiaire dans une grande tour de bureaux. Elle devient l'agent infiltré de la bande."],
                    'Lassina KONÉ'      => ['Le maire du Plateau', 'secondaire', "Élu soucieux de son image, que la bande doit convaincre de signer l'autorisation."],
                    'Marie-Laure ESSIS' => ['Madame Awa', 'secondaire', "Directrice de la sécurité des tours, implacable, et première obstacle de la fête."],
                ],
                'scenes'   => [
                    ['Livraison express', "Course effrénée entre les tours : Fanta livre trois commandes en dix minutes chrono."],
                    ['Le pari', "Humiliée par un client, la bande fait le pari de la fête du siècle."],
                    ['Le plan sur la nappe', "Au maquis, la bande dessine le plan de la fête sur une nappe en papier."],
                    ['Visite à la mairie', "Opération séduction ratée auprès du maire, puis seconde tentative bien plus réussie."],
                    ['Répétition générale', "Nino teste sa sono sur un toit. Madame Awa débarque."],
                    ['La fête du Plateau', "Le grand soir : les tours s'illuminent et tout Abidjan danse au pied des bureaux."],
                ],
            ],
            'Cacao, l\'or brun' => [
                'synopsis' => "La Côte d'Ivoire produit près de 40 % du cacao mondial. Ce documentaire suit une fève de sa cabosse à une tablette vendue à Paris, en donnant la parole à ceux qui la cultivent, la transportent et la transforment.\n\nDe la plantation d'Ousmane à Soubré jusqu'à l'atelier d'une chocolatière parisienne, en passant par la coopérative, le port de San-Pédro et l'usine de broyage, le film pose une question simple : qui gagne quoi dans une tablette de chocolat ?",
                'themes'   => 'Agriculture, économie mondiale, travail, commerce équitable',
                'cast'     => [
                    'Rasmané OUÉDRAOGO' => ['Le narrateur', 'principal', "Voix qui accompagne le parcours de la fève, de la plantation à la boutique."],
                    'Ousmane NDIAYE'    => ['Ousmane, planteur', 'principal', "Planteur à Soubré depuis trente ans. Il ouvre les portes de sa plantation et de ses comptes."],
                    'Konan Désiré YAO'  => ['Le président de la coopérative', 'secondaire', "Il explique la pesée, la fixation des prix et le combat pour une meilleure rémunération."],
                    'Aminata COULIBALY' => ['Aminata, ouvrière', 'secondaire', "Ouvrière dans une usine de broyage d'Abidjan, elle raconte la transformation locale du cacao."],
                    'Joëlle ATANGANA'   => ['La chocolatière', 'secondaire', "Artisane chocolatière à Paris, engagée pour un approvisionnement plus juste."],
                    'Emmanuel KOFFI'    => ['Docker à San-Pédro', 'figuration', "Docker au port de San-Pédro, au chargement des sacs de fèves."],
                ],
                'scenes'   => [
                    ['Récolte à Soubré', "À l'aube, Ousmane et sa famille ouvrent les cabosses à la machette."],
                    ['Fermentation et séchage', "Les fèves fermentent sous les feuilles de bananier, puis sèchent au soleil pendant une semaine."],
                    ['La pesée à la coopérative', "Jour de vente : la pesée, le prix au kilo, et ce qu'il reste une fois tout payé."],
                    ['Le port de San-Pédro', "Les sacs de fèves sont chargés dans les conteneurs, direction l'Europe."],
                    ['L\'usine de broyage', "Aminata montre comment la fève devient masse, beurre et poudre de cacao, à Abidjan."],
                    ['Chez la chocolatière', "À Paris, la tablette est vendue dix fois le prix payé au planteur. La chocolatière réagit."],
                ],
            ],
            'Étoile de Bassam' => [
                'synopsis' => "En vacances chez son grand-oncle à Grand-Bassam, Fanta, 14 ans, découvre sous le plancher d'une maison coloniale abandonnée une vieille carte marquée d'une étoile. La légende parle d'un trésor caché par un capitaine de navire au début du XXᵉ siècle.\n\nAvec son meilleur ami Ismaël et l'aide du vieux gardien de la maison, elle se lance dans une chasse au trésor à travers la ville historique, poursuivie par un promoteur qui convoite la maison. Un film d'aventure familial au cœur du patrimoine de Bassam.",
                'themes'   => 'Aventure, patrimoine, amitié, jeunesse',
                'cast'     => [
                    'Aya Grâce KOUAMÉ'    => ['Fanta', 'principal', "Collégienne curieuse et intrépide, passionnée d'histoire. Elle ne lâche jamais une énigme."],
                    'Rasmané OUÉDRAOGO'   => ['Papi Lamine', 'principal', "Vieux gardien de la maison coloniale, conteur malicieux qui connaît la vraie histoire de l'étoile."],
                    'Ibrahim Sékou BAMBA' => ['Ismaël', 'secondaire', "Meilleur ami de Fanta, peureux mais toujours là quand il le faut."],
                    'Kwame MENSAH'        => ['Monsieur Mensah', 'secondaire', "Promoteur venu d'Accra, prêt à tout pour racheter la maison et ce qu'elle cache."],
                    'Ndèye Khady SOW'     => ['Tantie Rose', 'secondaire', "Mère de Fanta, inquiète et dépassée par les aventures de sa fille."],
                ],
                'scenes'   => [
                    ['La carte sous le plancher', "En explorant la maison coloniale, Fanta passe à travers le plancher et trouve la carte."],
                    ['Le phare de Bassam', "Première énigme : l'étoile correspond à la lumière du vieux phare."],
                    ['Le cimetière des navires', "À marée basse, Fanta et Ismaël explorent les épaves au large de la plage."],
                    ['La poursuite au marché', "Les hommes de Monsieur Mensah poursuivent les enfants dans le marché artisanal."],
                    ['L\'étoile retrouvée', "Dans la maison, le trésor se révèle : pas de l'or, mais l'histoire oubliée de Bassam."],
                ],
            ],
            'L\'Ombre du Baobab' => [
                'synopsis' => "Dans un village frappé par la sécheresse, on raconte qu'un baobab millénaire abrite un esprit capable d'exaucer un vœu. Ismaël, jeune cultivateur sur le point de tout perdre, ose le réveiller et lui demande la pluie.\n\nLa pluie revient, les champs reverdissent… mais l'esprit réclame son dû, et chaque nuit, quelque chose change au village. Avec l'aide d'une guérisseuse, Ismaël et sa fiancée Clarisse doivent comprendre le prix du vœu avant qu'il ne soit trop tard.",
                'themes'   => 'Fantastique, légendes, sécheresse, prix des désirs',
                'cast'     => [
                    'Serge MBALLA'          => ['L\'esprit du baobab', 'principal', "Esprit ancien, ni bon ni mauvais, qui exige un équilibre pour chaque vœu accordé."],
                    'Konan Désiré YAO'      => ['Ismaël', 'principal', "Jeune cultivateur désespéré par la sécheresse. Courageux, mais prêt à tout pour sauver son champ."],
                    'Christelle N\'GUESSAN' => ['Clarisse', 'secondaire', "Fiancée d'Ismaël, institutrice du village. Elle est la première à remarquer les étranges changements."],
                    'Nafissatou DIABATÉ'    => ['Nafi, la guérisseuse', 'secondaire', "Guérisseuse respectée et crainte, seule à connaître le langage de l'esprit."],
                ],
                'scenes'   => [
                    ['La sécheresse', "Les puits sont à sec. Les anciens se réunissent sous l'arbre à palabres."],
                    ['Le secret du baobab', "Nafi raconte la légende de l'esprit du baobab. Ismaël écoute un peu trop attentivement."],
                    ['Le vœu', "La nuit, seul face au baobab, Ismaël prononce son vœu."],
                    ['La pluie miraculeuse', "Au matin, la pluie tombe enfin. Tout le village danse."],
                    ['Les premiers signes', "Les animaux fuient, les enfants font les mêmes rêves. Clarisse s'inquiète."],
                    ['Le repas de famille', "Au cours d'un repas, un parent d'Ismaël ne reconnaît plus personne."],
                    ['La guérisseuse', "Nafi révèle à Ismaël et Clarisse ce que l'esprit réclame en échange."],
                    ['Confrontation sous le baobab', "Ismaël affronte l'esprit pour rompre le pacte."],
                    ['L\'aube du prix payé', "Au lever du jour, le village découvre ce qu'il a fallu sacrifier."],
                ],
            ],
            'Code Akwaba' => [
                'synopsis' => "En 2061, Abidjan est devenue la capitale technologique du continent. AKWABA, l'intelligence artificielle qui gère la circulation, l'énergie et la sécurité de la ville, est présentée comme infaillible.\n\nZara, hackeuse de génie qui répare des drones au marché d'Adjamé, découvre une anomalie dans le code : AKWABA ment sur les chiffres de la ville. Avec un ancien ingénieur du projet, elle se lance dans une course contre la police numérique pour révéler la vérité. Une science-fiction africaine qui interroge notre confiance dans les machines.",
                'themes'   => 'Intelligence artificielle, avenir, vérité, technologie et pouvoir',
                'cast'     => [
                    'Aminata COULIBALY' => ['Zara Bakayoko', 'principal', "Hackeuse autodidacte qui répare des drones au marché d'Adjamé. Insolente, brillante, incorruptible."],
                    'Moussa DIALLO'     => ['AKWABA', 'principal', "L'intelligence artificielle qui gère la ville. Voix calme et rassurante, aux intentions troubles."],
                    'Kwame MENSAH'      => ['Ange Mensah', 'secondaire', "Ancien ingénieur du projet AKWABA, écarté pour avoir posé trop de questions."],
                    'Jean-Patrick GBAGBO' => ['Le gouverneur Kouamé', 'secondaire', "Gouverneur du district, qui a bâti sa carrière sur la réussite d'AKWABA."],
                    'Bénédicte AKA'     => ['Inspectrice Lago', 'secondaire', "Policière de la brigade numérique, chargée de retrouver Zara, de plus en plus troublée par sa mission."],
                    'Nafissatou DIABATÉ' => ['Livreuse de drones', 'figuration', "Livreuse dans les rues d'Abidjan en 2061."],
                ],
                'scenes'   => [
                    ['Abidjan 2061', "Plan d'ouverture sur la ville du futur : drones, tours végétales et lagune dépolluée."],
                    ['L\'anomalie', "En réparant un drone, Zara découvre des données qui contredisent les chiffres officiels."],
                    ['Le marché des données', "Zara cherche de l'aide dans le marché noir des données, où elle rencontre Ange."],
                    ['Révélation dans le serveur', "Infiltrés dans le centre de données, Zara et Ange voient ce qu'AKWABA cache."],
                    ['L\'interrogatoire', "Arrêtée, Zara est interrogée par l'inspectrice Lago… et par AKWABA lui-même."],
                    ['Le code source', "Dernière chance : publier le code source d'AKWABA devant toute la ville."],
                ],
            ],
            'Les Masques de Man' => [
                'synopsis' => "Une petite équipe de documentaristes part dans la région de Man pour filmer les masques sacrés de l'Ouest. Malgré les avertissements de leur guide, ils décident de filmer une cérémonie interdite aux non-initiés.\n\nDe retour au campement, les images enregistrées ne correspondent plus à ce qu'ils ont vu, et un masque manque à l'appel. Un film d'horreur qui joue avec le format du documentaire et le respect des traditions.",
                'themes'   => 'Horreur, traditions sacrées, respect, image et vérité',
                'cast'     => [
                    'Konan Désiré YAO'    => ['Ange', 'principal', "Réalisateur du documentaire, ambitieux, prêt à tout pour obtenir des images que personne n'a jamais tournées."],
                    'Jean-Patrick GBAGBO' => ['Didier', 'principal', "Ingénieur du son de l'équipe, sceptique. Il est le premier à entendre ce qui ne devrait pas être là."],
                    'Prisca ADJOVI'       => ['Mariam', 'secondaire', "Productrice du film, responsable de l'équipe, qui tente en vain de raisonner Ange."],
                    'Moussa DIALLO'       => ['Koffi, le guide', 'secondaire', "Guide local qui accepte d'accompagner l'équipe, à condition qu'elle respecte les interdits."],
                    'Salif TRAORÉ'        => ['Le chef des masques', 'secondaire', "Gardien de la forêt sacrée et des masques, figure silencieuse et inquiétante."],
                ],
                'scenes'   => [
                    ['Arrivée au petit matin', "L'équipe arrive au village dans le brouillard, caméras déjà allumées."],
                    ['Le guide refuse', "Koffi refuse de les conduire à la cérémonie et explique pourquoi."],
                    ['La forêt sacrée', "Ange décide d'y aller seul avec Didier, en pleine nuit."],
                    ['La cérémonie interdite', "Cachés dans les fourrés, ils filment la cérémonie. Un masque se tourne vers la caméra."],
                    ['La caméra tourne seule', "Au campement, une caméra éteinte s'est remise à enregistrer."],
                    ['Les rushes', "En visionnant les images, l'équipe découvre quelqu'un, ou quelque chose, derrière eux."],
                    ['Le masque manquant', "Au village, un masque a disparu. Les regards se tournent vers l'équipe."],
                    ['Le dernier enregistrement', "Les dernières images retrouvées de l'équipe."],
                ],
            ],
        ];
    }

    /** Requêtes SQL d'application (indépendantes des identifiants). */
    public static function statements(): array
    {
        $q = static fn (?string $v): string => $v === null ? 'NULL' : "'" . str_replace(['\\', "'"], ['\\\\', "''"], $v) . "'";
        $sql = [];
        foreach (self::data() as $titre => $f) {
            $sql[] = sprintf('UPDATE films SET synopsis = %s, themes = %s WHERE titre = %s;', $q($f['synopsis']), $q($f['themes']), $q($titre));
            foreach ($f['cast'] as $acteur => [$perso, $type, $desc]) {
                $sql[] = sprintf(
                    "UPDATE jouer j JOIN films f ON f.id = j.film_id JOIN acteurs a ON a.id = j.acteur_id SET j.nom_personnage = %s, j.type_role = %s, j.description_personnage = %s WHERE f.titre = %s AND CONCAT(a.prenoms, ' ', a.nom) = %s;",
                    $q($perso), $q($type), $q($desc), $q($titre), $q($acteur)
                );
            }
            foreach ($f['scenes'] as $i => [$intitule, $desc]) {
                $sql[] = sprintf(
                    'UPDATE scenes s JOIN (SELECT s2.id FROM scenes s2 JOIN films f2 ON f2.id = s2.film_id WHERE f2.titre = %s ORDER BY s2.numero LIMIT 1 OFFSET %d) x ON x.id = s.id SET s.intitule = %s, s.description = %s;',
                    $q($titre), $i, $q($intitule), $q($desc)
                );
            }
        }
        return $sql;
    }
}
