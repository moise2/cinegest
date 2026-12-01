=====================================================================
  CINÉGEST — Gestion de production cinématographique
  TI101 · Projet final · Sujet 11
  Films, séries, acteurs, scènes, lieux de tournage, équipes techniques
  et contrats.
=====================================================================

CONTENU DU ZIP
--------------
  database.sql              Création de la base, des tables, des clés et
                            des relations + données de démonstration.
  site/                     Le site complet (PHP, HTML, CSS, JS, images).
  manuel_utilisateur.pdf    Manuel destiné au client (version Word : .docx).
  README.txt                Ce fichier.

PRÉREQUIS
---------
  XAMPP avec PHP 8.0 ou plus récent (Apache + MySQL/MariaDB).
  Aucune bibliothèque ni aucun logiciel supplémentaire à installer.


LANCER LE PROJET (environ 5 minutes)
------------------------------------
1. Copier le dossier « site » dans C:\xampp\htdocs et le renommer
   « cinegest » :
       C:\xampp\htdocs\cinegest
   (Tout autre nom de dossier fonctionne aussi ; adapter alors l'adresse
   de l'étape 4.)

2. Ouvrir le XAMPP Control Panel et cliquer sur « Start » devant
   « Apache » et devant « MySQL ».

3. Créer la base de données avec database.sql :
   - MySQL Workbench : File > Open SQL Script > database.sql,
     puis cliquer sur l'éclair « Execute » (Ctrl+Maj+Entrée).
   - ou phpMyAdmin (http://localhost/phpmyadmin) : onglet « Importer »,
     choisir database.sql, puis « Importer ».
   La base « cinegest » est créée automatiquement avec ses 20 tables.
   Exécuter de nouveau le script remet la base à zéro.

4. Ouvrir le site :              http://localhost/cinegest/
   Espace de gestion (connexion) : http://localhost/cinegest/connexion

Au premier affichage, le fichier de configuration « site/.env » est créé
automatiquement à partir de « .env.example ».


PARAMÈTRES DE CONNEXION À MYSQL (fichier .env à la racine du site)
------------------------------------------------------------------
  DB_HOST=127.0.0.1        Serveur MySQL
  DB_PORT=3306             Port MySQL (changer si MySQL utilise un autre port)
  DB_DATABASE=cinegest     Nom de la base créée par database.sql
  DB_USERNAME=root         Utilisateur MySQL (XAMPP : root)
  DB_PASSWORD=             Mot de passe MySQL (XAMPP : vide par défaut)

  Si votre MySQL a un mot de passe pour « root », l'indiquer dans
  DB_PASSWORD. Pour régler ces paramètres avant le premier lancement,
  copier « .env.example » en « .env » et le modifier.

  Autres réglages utiles :
  APP_DEBUG=true           Mettre false en production
  APP_CURRENCY=FCFA        Devise des budgets et rémunérations
  SESSION_IDLE_TIMEOUT=1800  Déconnexion après 30 min d'inactivité


IDENTIFIANTS DE DÉMONSTRATION
-----------------------------
  Rôle                    E-mail                       Mot de passe
  ----------------------  ---------------------------  -------------
  Super administrateur    admin@cinegest.local         Admin@12345
  Producteur              producteur@cinegest.local    Password@123
  Régisseur               regisseur@cinegest.local     Password@123
  Chargé RH & casting     rh@cinegest.local            Password@123
  Membre du site          lecteur@cinegest.local       Password@123

  Le site public est consultable sans compte.


DONNÉES DE DÉMONSTRATION
------------------------
  14 films et documentaires, 3 séries (4 saisons, 19 épisodes),
  24 acteurs, 98 scènes, 12 lieux de tournage, 8 équipes techniques,
  24 techniciens et 78 contrats.
  Les photos des affiches et des lieux proviennent de Wikimedia Commons
  (licences libres, auteur indiqué sur chaque page). Les visages des
  acteurs sont des portraits de synthèse de personnes fictives.


EN CAS DE PROBLÈME
------------------
  - Page blanche ou erreur de connexion à la base : vérifier que MySQL est
    démarré et que les paramètres DB_ du fichier .env sont corrects.
  - Erreur 404 « Not Found » : vérifier que le module « mod_rewrite »
    d'Apache est actif (il l'est par défaut dans XAMPP).
  - Les guides sont aussi disponibles dans l'application, téléchargeables
    en Word et PDF : espace de gestion > menu du profil > Guide
    d'utilisation ; membres du site > Mon espace > Aide.
