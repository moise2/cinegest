=====================================================================
  CinéGest — Gestion de production cinématographique
  Lancement rapide avec XAMPP (Apache + MySQL/MariaDB + phpMyAdmin)
=====================================================================

PRÉREQUIS
---------
- XAMPP avec PHP 8.0 ou plus récent (https://www.apachefriends.org).
- Aucune autre installation n'est nécessaire (pas de Composer, pas de Node).


LANCER LE PROJET (5 minutes)
----------------------------
1. Copier le dossier « cinegest » dans le dossier web de XAMPP :
       C:\xampp\htdocs\cinegest

2. Ouvrir le « XAMPP Control Panel » et cliquer sur « Start »
   devant « Apache » puis devant « MySQL ».

3. Créer la base de données avec phpMyAdmin :
   a. Ouvrir http://localhost/phpmyadmin
   b. Cliquer sur l'onglet « Importer » (sans sélectionner de base à gauche).
   c. « Choisir un fichier » : C:\xampp\htdocs\cinegest\database\cinegest.sql
   d. Cliquer sur « Importer » en bas de la page.
   -> La base « cinegest » est créée avec ses tables, les comptes
      et les données de démonstration (14 films, 24 acteurs, 98 scènes...).
   (Ré-importer ce fichier remet la base à zéro.)

4. Ouvrir le site :           http://localhost/cinegest/
   Espace de gestion :        http://localhost/cinegest/connexion

Au premier affichage, le fichier de configuration « .env » est créé
automatiquement à partir de « .env.example », avec une clé de sécurité.


IDENTIFIANTS DE DÉMONSTRATION
-----------------------------
  Rôle                   E-mail                       Mot de passe
  ---------------------  ---------------------------  -------------
  Super administrateur   admin@cinegest.local         Admin@12345
  Producteur             producteur@cinegest.local    Password@123
  Régisseur              regisseur@cinegest.local     Password@123
  Chargé RH & casting    rh@cinegest.local            Password@123
  Lecteur                lecteur@cinegest.local       Password@123

Changez ces mots de passe avant toute utilisation réelle
(Mon profil > Sécurité & 2FA).


PARAMÈTRES À ADAPTER (fichier .env à la racine du projet)
---------------------------------------------------------
  DB_HOST=127.0.0.1        Serveur MySQL (XAMPP : laisser tel quel)
  DB_PORT=3306             Port MySQL (à changer si XAMPP utilise un autre port)
  DB_DATABASE=cinegest     Nom de la base importée
  DB_USERNAME=root         Utilisateur MySQL (XAMPP : root)
  DB_PASSWORD=             Mot de passe MySQL (XAMPP : vide par défaut)
  APP_DEBUG=true           Mettre false en production (masque les détails d'erreur)
  APP_CURRENCY=FCFA        Devise affichée pour budgets et rémunérations
  APP_TIMEZONE=Africa/Abidjan
  FORCE_2FA=false          true = double authentification obligatoire pour tous

Ne jamais supprimer ni modifier APP_KEY après la mise en service :
elle chiffre les secrets de double authentification.


EN CAS DE PROBLÈME
------------------
- Page blanche ou « erreur de connexion à la base » :
  vérifier que MySQL est démarré dans XAMPP et les valeurs DB_* du .env.
- Les pages autres que l'accueil renvoient « Not Found » :
  le module Apache mod_rewrite doit être actif (il l'est par défaut dans XAMPP).
- Port 3306 déjà utilisé : changer le port dans XAMPP et reporter DB_PORT.
- Le fichier .env n'est pas créé : copier « .env.example » en « .env » à la main.


ALTERNATIVE EN LIGNE DE COMMANDE (facultatif)
---------------------------------------------
  cd C:\xampp\htdocs\cinegest
  C:\xampp\php\php.exe bin\console install       (crée base + données)
  C:\xampp\php\php.exe bin\console serve         (http://localhost:8000)


DOCUMENTATION
-------------
- manuel_utilisateur.pdf / .docx : guide complet destiné au client.
- README.md : documentation technique (architecture, sécurité, évolution).
