# CinéGest

**Plateforme de gestion de production cinématographique** : un site public rapide et élégant pour découvrir films, acteurs et lieux de tournage, et un back-office complet pour piloter les productions (films, scènes, casting, équipes techniques, contrats) avec gestion fine des **rôles et permissions** et **double authentification (2FA)**.

> PHP 8.1+ · MySQL / MariaDB · sans framework ni dépendance Composer obligatoire · responsive · thème clair / sombre · PWA

---

## Fonctionnalités

### Site public (rapide, mobile-first)
- Accueil avec bandeau plein écran (films à la une en boucle), rangées défilantes par thème et par genre, distribution, lieux
- Catalogue de films : recherche, filtres (genre, statut), tri, pagination
- Fiche film : synopsis, bande-annonce (YouTube / Vimeo), distribution, découpage en scènes, lieux, équipes
- Fiches acteurs (filmographie) et lieux de tournage (scènes tournées sur place)
- Recherche globale (films, acteurs, lieux)
- Thème sombre « salle de cinéma », affiches typographiques générées quand aucune image n’est fournie, barre d’onglets sur mobile, **PWA** (installable, cache hors ligne)
- Aucune librairie JS/CSS externe : une feuille de style, ~4 Ko de JS, icônes en sprite SVG unique

### Back-office (tableau de bord type CRM)
- Tableau de bord : indicateurs clés, graphiques (contrats/mois, genres, budgets, avancement), tournages à venir, activité
- CRUD complets : **films, scènes, lieux, acteurs, techniciens, équipes techniques, contrats**
- Gestion des associations du MCD : casting (*jouer*), acteurs par scène (*apparaitre*), équipes par film (*travailler_sur*)
- Contrats signés par un acteur **ou** un technicien, référence et durée calculées automatiquement, vue imprimable
- Téléversement sécurisé d'affiches et de photos avec aperçu
- Utilisateurs, **rôles & matrice de permissions** (module × action), journal d'activité
- Sidebar repliable, mode sombre, modales de confirmation, notifications
- **Guides d'utilisation intégrés** adaptés à chaque profil (administrateur, producteur, régisseur, RH, membre), avec captures d'écran, téléchargeables en **Word (.docx)** et **PDF** générés sans bibliothèque externe

### Espace membre
- Accueil personnalisé : favoris, prochaines sorties avec compte à rebours, avancement des tournages, suggestions par genre
- Profil, mot de passe (indicateur de solidité), guide de l'utilisateur

### Sécurité
| Mesure | Détail |
|---|---|
| RBAC | Rôles → permissions `module.action` vérifiées sur chaque route (middleware `can:`) et dans les vues |
| 2FA TOTP | Compatible Google/Microsoft Authenticator, Authy… QR code, 8 codes de secours à usage unique (hachés), anti-rejeu |
| Secrets 2FA | Chiffrés en base (AES-256-GCM avec `APP_KEY`) |
| Mots de passe | `password_hash` (bcrypt), politique de complexité, re-hash automatique |
| Brute-force | Limitation des tentatives par e-mail et par IP, temps de réponse constant |
| Sessions | Cookies `HttpOnly` + `SameSite`, ID régénéré à la connexion puis toutes les 15 min, session liée au navigateur, expiration après 30 min d'inactivité et au plus 8 h (`SESSION_IDLE_TIMEOUT`, `SESSION_MAX_LIFETIME`), avertissement une minute avant ; les requêtes automatiques ne prolongent pas la session |
| CSRF | Jeton obligatoire sur toute requête non-GET |
| XSS / injection | Échappement systématique, requêtes préparées uniquement, CSP avec nonce, SRI sur les CDN |
| En-têtes | CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS (HTTPS) |
| Uploads | Vérification du contenu réel de l'image, nom aléatoire, exécution PHP interdite dans `/uploads` |
| Anti-verrouillage | Impossible de supprimer/désactiver le dernier super-administrateur ou son propre compte |
| Option | `FORCE_2FA=true` impose la 2FA à tous les comptes du back-office |

---

## Installation

### Prérequis
- PHP **8.1+** avec `pdo_mysql`, `openssl`, `mbstring`
- MySQL **8** ou MariaDB **10.4+**
- Apache (mod_rewrite) ou Nginx — ou le serveur PHP intégré pour le développement

### En 3 commandes
```bash
git clone https://github.com/<votre-compte>/cinegest.git
cd cinegest
cp .env.example .env          # puis renseignez DB_HOST, DB_USERNAME, DB_PASSWORD…
php bin/console install       # clé, base, tables, rôles, comptes + données de démo
php bin/console serve         # http://localhost:8000
```
`php bin/console install --no-demo` installe sans les données de démonstration.

### XAMPP / WAMP / Laragon
1. Placez le dossier dans `htdocs` (ou `www`).
2. Configurez `.env`, puis lancez `php bin/console install`.
3. Ouvrez `http://localhost/cinegest/` (le `.htaccess` racine redirige vers `public/`).
   En production, faites pointer la racine du virtual host directement sur `public/`.

### Comptes créés
| Rôle | E-mail | Mot de passe |
|---|---|---|
| Super administrateur | `admin@cinegest.local` | `Admin@12345` |
| Producteur | `producteur@cinegest.local` | `Password@123` |
| Régisseur | `regisseur@cinegest.local` | `Password@123` |
| Chargé RH & casting | `rh@cinegest.local` | `Password@123` |
| Lecteur | `lecteur@cinegest.local` | `Password@123` |

> Changez ces mots de passe et activez la 2FA avant toute mise en ligne.

---

## Commandes

```bash
php bin/console install [--no-demo]          # installation complète
php bin/console migrate                      # applique les nouvelles migrations
php bin/console migrate:fresh --seed         # repart de zéro (supprime les données)
php bin/console db:seed [--no-demo]          # rôles, permissions, comptes (+ démo)
php bin/console permissions:sync             # retire des rôles les permissions qui n'existent plus
php bin/console key:generate                 # nouvelle APP_KEY (invalide les secrets 2FA existants)
php bin/console serve [port]                 # serveur de développement
```

---

## Architecture

```
cinegest/
├── app/
│   ├── Core/            # Micro-framework : App, Router, Request, Response, View, Model,
│   │                    # Database (PDO), Auth (RBAC), Session, Csrf, Validator, Paginator
│   ├── Controllers/
│   │   ├── Front/       # Site public
│   │   ├── Admin/       # Back-office (ResourceController = CRUD générique)
│   │   └── Auth/        # Connexion + 2FA
│   ├── Middleware/      # auth, guest, can:permission, csrf
│   ├── Models/          # Un modèle par table (requêtes SQL explicites)
│   ├── Support/         # Totp, Crypt, Upload, Form, Lists (référentiels), Migrator
│   └── Views/           # Gabarits PHP (front/, admin/, auth/, errors/)
├── config/              # app, database, security
├── database/
│   ├── migrations/      # Scripts SQL versionnés
│   └── seeds/           # Rôles, permissions, comptes, démo
├── public/              # Seul dossier exposé : index.php, assets, uploads, PWA
├── routes/              # web.php (public) et admin.php (back-office)
└── bin/console          # CLI
```

### Du MCD au schéma relationnel
| MCD | Implémentation |
|---|---|
| FILM (1,n) **composer** (1,1) SCENE | `scenes.film_id` → `films` |
| SCENE (1,1) **se_derouler** (0,n) LIEU DE TOURNAGE | `scenes.lieu_tournage_id` → `lieux_tournage` |
| FILM (0,n) **jouer** (1,n) ACTEUR + `nom_personnage`, `type_role` | table `jouer` |
| SCENE (0,n) **apparaitre** (0,n) ACTEUR | table `apparaitre` |
| TECHNICIEN (1,1) **appartenir** (1,n) EQUIPE_TECHNIQUE | `techniciens.equipe_id` |
| EQUIPE_TECHNIQUE (0,n) **travailler_sur** (1,n) FILM | table `travailler_sur` |
| CONTRAT (1,1) **concerner** FILM | `contrats.film_id` |
| ACTEUR (0,n) **signer** CONTRAT / TECHNICIEN (0,n) **engager** CONTRAT | `contrats.acteur_id` **XOR** `contrats.technicien_id` (contrainte `CHECK`) |

> Le MCD prévoyait à la fois `id_contrat` dans TECHNICIEN et `id_technicien` dans CONTRAT : la clé n'est conservée que côté CONTRAT (relation 1,n), ce qui évite la redondance et permet plusieurs contrats par technicien.

---

## Faire évoluer le projet

**Ajouter un module** (ex. « Festivals ») :
1. Migration `database/migrations/2026_xx_xx_000003_create_festivals.sql`, puis `php bin/console migrate`
2. Modèle `app/Models/Festival.php` (étend `Model`, déclare `$table`, `$fillable`, `$searchable`)
3. Contrôleur `app/Controllers/Admin/FestivalController.php` (étend `ResourceController`, déclare `rules()`)
4. Vues `app/Views/admin/festivals/index.php` et `form.php` (copier un module existant)
5. Route : `$router->resource('/festivals', FestivalController::class, 'festivals');`
6. Permissions : ajouter `'festivals' => 'Festivals'` dans `Lists::MODULES` puis `php bin/console permissions:sync`
7. Lien dans le menu : tableau `$menu` de `app/Views/admin/layout.php`

**Ajouter une valeur métier** (genre, type de contrat, statut…) : un seul endroit, `app/Support/Lists.php`.

**Pistes d'évolution** : API REST JSON (le routeur et `Response::json` sont prêts), réinitialisation de mot de passe par e-mail, export PDF/Excel, planning de tournage (calendrier), gestion budgétaire par poste, multilingue, tests PHPUnit.

---

## Licence
MIT — voir [LICENSE](LICENSE).
