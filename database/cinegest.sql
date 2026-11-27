-- ==========================================================
--  CinéGest — base de données complète (structure + données)
--  Généré le 26/11/2026 à 12:58 par « php bin/console db:export-sql »
--  Import : phpMyAdmin > onglet « Importer » > choisir ce fichier > « Importer ».
--  La base « cinegest » est créée automatiquement (ré-import = remise à zéro).
-- ==========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
CREATE DATABASE IF NOT EXISTS `cinegest` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cinegest`;

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `contrats`;
DROP TABLE IF EXISTS `travailler_sur`;
DROP TABLE IF EXISTS `techniciens`;
DROP TABLE IF EXISTS `equipes_techniques`;
DROP TABLE IF EXISTS `apparaitre`;
DROP TABLE IF EXISTS `jouer`;
DROP TABLE IF EXISTS `acteurs`;
DROP TABLE IF EXISTS `scenes`;
DROP TABLE IF EXISTS `lieux_tournage`;
DROP TABLE IF EXISTS `films`;
DROP TABLE IF EXISTS `user_role`;
DROP TABLE IF EXISTS `role_permission`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `migrations`;

CREATE TABLE IF NOT EXISTS users (
    id                         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                       VARCHAR(120)  NOT NULL,
    email                      VARCHAR(190)  NOT NULL,
    password                   VARCHAR(255)  NOT NULL,
    phone                      VARCHAR(40)   NULL,
    avatar                     VARCHAR(255)  NULL,
    is_active                  TINYINT(1)    NOT NULL DEFAULT 1,
    two_factor_enabled         TINYINT(1)    NOT NULL DEFAULT 0,
    two_factor_secret          TEXT          NULL,
    two_factor_recovery_codes  TEXT          NULL,
    two_factor_last_slice      BIGINT        NULL,
    two_factor_confirmed_at    DATETIME      NULL,
    last_login_at              DATETIME      NULL,
    last_login_ip              VARCHAR(45)   NULL,
    created_at                 DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                 DATETIME      NULL,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(80)   NOT NULL,
    slug         VARCHAR(80)   NOT NULL,
    description  VARCHAR(255)  NULL,
    color        VARCHAR(20)   NOT NULL DEFAULT 'primary',
    is_system    TINYINT(1)    NOT NULL DEFAULT 0,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME      NULL,
    UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120)  NOT NULL,
    slug        VARCHAR(120)  NOT NULL,
    module      VARCHAR(60)   NOT NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_permissions_slug (slug),
    KEY idx_permissions_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permission (
    role_id        INT UNSIGNED NOT NULL,
    permission_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_role (
    user_id  INT UNSIGNED NOT NULL,
    role_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED  NULL,
    action        VARCHAR(40)   NOT NULL,
    subject_type  VARCHAR(60)   NULL,
    subject_id    INT UNSIGNED  NULL,
    description   VARCHAR(255)  NOT NULL,
    ip            VARCHAR(45)   NULL,
    user_agent    VARCHAR(255)  NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_logs_created (created_at),
    KEY idx_logs_action (action),
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(190) NOT NULL,
    ip          VARCHAR(45)  NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempts_email (email, created_at),
    KEY idx_attempts_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS films (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre                VARCHAR(190)  NOT NULL,
    slug                 VARCHAR(210)  NOT NULL,
    genre                VARCHAR(60)   NOT NULL,
    synopsis             TEXT          NULL,
    duree                SMALLINT UNSIGNED NULL COMMENT 'minutes',
    budget               DECIMAL(15,2) NULL,
    date_debut_tournage  DATE          NULL,
    date_sortie          DATE          NULL,
    statut               ENUM('en_preparation','en_tournage','post_production','sorti','annule') NOT NULL DEFAULT 'en_preparation',
    affiche              VARCHAR(255)  NULL,
    bande_annonce_url    VARCHAR(255)  NULL,
    is_published         TINYINT(1)    NOT NULL DEFAULT 1,
    is_featured          TINYINT(1)    NOT NULL DEFAULT 0,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME      NULL,
    UNIQUE KEY uq_films_slug (slug),
    KEY idx_films_genre (genre),
    KEY idx_films_statut (statut),
    KEY idx_films_sortie (date_sortie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lieux_tournage (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_lieu     VARCHAR(150)  NOT NULL,
    adresse      VARCHAR(255)  NULL,
    ville        VARCHAR(100)  NOT NULL,
    pays         VARCHAR(100)  NOT NULL,
    type_lieu    VARCHAR(40)   NOT NULL,
    description  TEXT          NULL,
    image        VARCHAR(255)  NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME      NULL,
    KEY idx_lieux_ville (ville)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scenes (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    film_id           INT UNSIGNED  NOT NULL,
    lieu_tournage_id  INT UNSIGNED  NOT NULL,
    numero            SMALLINT UNSIGNED NOT NULL,
    intitule          VARCHAR(190)  NOT NULL,
    description       TEXT          NULL,
    duree_prevue      SMALLINT UNSIGNED NULL COMMENT 'minutes',
    date_tournage     DATE          NULL,
    statut            ENUM('a_tourner','tournee','montee') NOT NULL DEFAULT 'a_tourner',
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME      NULL,
    UNIQUE KEY uq_scene_numero (film_id, numero),
    CONSTRAINT fk_scenes_film FOREIGN KEY (film_id) REFERENCES films (id) ON DELETE CASCADE,
    CONSTRAINT fk_scenes_lieu FOREIGN KEY (lieu_tournage_id) REFERENCES lieux_tournage (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acteurs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100)  NOT NULL,
    prenoms         VARCHAR(150)  NOT NULL,
    date_naissance  DATE          NULL,
    nationalite     VARCHAR(80)   NULL,
    biographie      TEXT          NULL,
    photo           VARCHAR(255)  NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NULL,
    KEY idx_acteurs_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jouer (
    film_id         INT UNSIGNED NOT NULL,
    acteur_id       INT UNSIGNED NOT NULL,
    nom_personnage  VARCHAR(150) NOT NULL,
    type_role       ENUM('principal','secondaire','figuration','cameo','voix') NOT NULL DEFAULT 'secondaire',
    PRIMARY KEY (film_id, acteur_id),
    CONSTRAINT fk_jouer_film FOREIGN KEY (film_id) REFERENCES films (id) ON DELETE CASCADE,
    CONSTRAINT fk_jouer_acteur FOREIGN KEY (acteur_id) REFERENCES acteurs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS apparaitre (
    scene_id   INT UNSIGNED NOT NULL,
    acteur_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (scene_id, acteur_id),
    CONSTRAINT fk_app_scene FOREIGN KEY (scene_id) REFERENCES scenes (id) ON DELETE CASCADE,
    CONSTRAINT fk_app_acteur FOREIGN KEY (acteur_id) REFERENCES acteurs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS equipes_techniques (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_equipe   VARCHAR(120)  NOT NULL,
    departement  VARCHAR(80)   NOT NULL,
    description  TEXT          NULL,
    created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME      NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS techniciens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipe_id   INT UNSIGNED  NOT NULL,
    nom         VARCHAR(100)  NOT NULL,
    prenoms     VARCHAR(150)  NOT NULL,
    specialite  VARCHAR(120)  NULL,
    telephone   VARCHAR(40)   NULL,
    email       VARCHAR(190)  NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME      NULL,
    CONSTRAINT fk_tech_equipe FOREIGN KEY (equipe_id) REFERENCES equipes_techniques (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS travailler_sur (
    equipe_id  INT UNSIGNED NOT NULL,
    film_id    INT UNSIGNED NOT NULL,
    PRIMARY KEY (equipe_id, film_id),
    CONSTRAINT fk_ts_equipe FOREIGN KEY (equipe_id) REFERENCES equipes_techniques (id) ON DELETE CASCADE,
    CONSTRAINT fk_ts_film FOREIGN KEY (film_id) REFERENCES films (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contrats (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference      VARCHAR(30)   NOT NULL,
    film_id        INT UNSIGNED  NOT NULL,
    acteur_id      INT UNSIGNED  NULL,
    technicien_id  INT UNSIGNED  NULL,
    type_contrat   VARCHAR(40)   NOT NULL,
    date_debut     DATE          NOT NULL,
    date_fin       DATE          NULL,
    duree_jours    INT UNSIGNED  NULL,
    remuneration   DECIMAL(15,2) NULL,
    statut         ENUM('brouillon','signe','en_cours','termine','resilie') NOT NULL DEFAULT 'brouillon',
    notes          TEXT          NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME      NULL,
    UNIQUE KEY uq_contrats_reference (reference),
    KEY idx_contrats_statut (statut),
    CONSTRAINT fk_contrats_film FOREIGN KEY (film_id) REFERENCES films (id) ON DELETE RESTRICT,
    CONSTRAINT fk_contrats_acteur FOREIGN KEY (acteur_id) REFERENCES acteurs (id) ON DELETE RESTRICT,
    CONSTRAINT fk_contrats_technicien FOREIGN KEY (technicien_id) REFERENCES techniciens (id) ON DELETE RESTRICT,
    CONSTRAINT chk_contrats_signataire CHECK ((acteur_id IS NULL) <> (technicien_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED  NOT NULL,
    actor_id    INT UNSIGNED  NULL,
    type        VARCHAR(40)   NOT NULL,
    title       VARCHAR(190)  NOT NULL,
    body        VARCHAR(255)  NULL,
    url         VARCHAR(255)  NULL,
    icon        VARCHAR(40)   NOT NULL DEFAULT 'bell',
    color       VARCHAR(20)   NOT NULL DEFAULT 'primary',
    read_at     DATETIME      NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notif_user (user_id, read_at, created_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favoris (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    type        VARCHAR(20)  NOT NULL,
    item_id     INT UNSIGNED NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_favori (user_id, type, item_id),
    KEY idx_favoris_item (type, item_id),
    CONSTRAINT fk_favoris_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS migrations (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, migration VARCHAR(190) NOT NULL UNIQUE, batch INT NOT NULL, ran_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO migrations (migration, batch) VALUES ('2026_01_01_000001_create_security_tables', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_01_01_000002_create_cinema_tables', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_01_02_000003_create_notifications_table', 1);
INSERT INTO migrations (migration, batch) VALUES ('2026_01_03_000004_create_favoris_table', 1);

-- Données : rôles, permissions, comptes et démonstration
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (1, 'Consulter — Tableau de bord', 'dashboard.view', 'dashboard', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (2, 'Consulter — Films', 'films.view', 'films', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (3, 'Créer — Films', 'films.create', 'films', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (4, 'Modifier — Films', 'films.edit', 'films', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (5, 'Supprimer — Films', 'films.delete', 'films', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (6, 'Consulter — Scènes', 'scenes.view', 'scenes', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (7, 'Créer — Scènes', 'scenes.create', 'scenes', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (8, 'Modifier — Scènes', 'scenes.edit', 'scenes', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (9, 'Supprimer — Scènes', 'scenes.delete', 'scenes', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (10, 'Consulter — Acteurs', 'acteurs.view', 'acteurs', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (11, 'Créer — Acteurs', 'acteurs.create', 'acteurs', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (12, 'Modifier — Acteurs', 'acteurs.edit', 'acteurs', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (13, 'Supprimer — Acteurs', 'acteurs.delete', 'acteurs', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (14, 'Consulter — Lieux de tournage', 'lieux.view', 'lieux', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (15, 'Créer — Lieux de tournage', 'lieux.create', 'lieux', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (16, 'Modifier — Lieux de tournage', 'lieux.edit', 'lieux', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (17, 'Supprimer — Lieux de tournage', 'lieux.delete', 'lieux', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (18, 'Consulter — Équipes techniques', 'equipes.view', 'equipes', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (19, 'Créer — Équipes techniques', 'equipes.create', 'equipes', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (20, 'Modifier — Équipes techniques', 'equipes.edit', 'equipes', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (21, 'Supprimer — Équipes techniques', 'equipes.delete', 'equipes', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (22, 'Consulter — Techniciens', 'techniciens.view', 'techniciens', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (23, 'Créer — Techniciens', 'techniciens.create', 'techniciens', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (24, 'Modifier — Techniciens', 'techniciens.edit', 'techniciens', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (25, 'Supprimer — Techniciens', 'techniciens.delete', 'techniciens', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (26, 'Consulter — Contrats', 'contrats.view', 'contrats', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (27, 'Créer — Contrats', 'contrats.create', 'contrats', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (28, 'Modifier — Contrats', 'contrats.edit', 'contrats', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (29, 'Supprimer — Contrats', 'contrats.delete', 'contrats', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (30, 'Consulter — Utilisateurs', 'users.view', 'users', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (31, 'Créer — Utilisateurs', 'users.create', 'users', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (32, 'Modifier — Utilisateurs', 'users.edit', 'users', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (33, 'Supprimer — Utilisateurs', 'users.delete', 'users', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (34, 'Consulter — Rôles & permissions', 'roles.view', 'roles', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (35, 'Créer — Rôles & permissions', 'roles.create', 'roles', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (36, 'Modifier — Rôles & permissions', 'roles.edit', 'roles', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (37, 'Supprimer — Rôles & permissions', 'roles.delete', 'roles', '2026-11-26 12:58:42');
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `created_at`) VALUES (38, 'Consulter — Journal d\'activité', 'logs.view', 'logs', '2026-11-26 12:58:42');
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `color`, `is_system`, `created_at`, `updated_at`) VALUES (1, 'Super administrateur', 'super-admin', 'Accès total à la plateforme, y compris la sécurité et l\'historique des utilisateurs.', 'danger', 1, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `color`, `is_system`, `created_at`, `updated_at`) VALUES (2, 'Administrateur', 'administrateur', 'Gère les contenus et les comptes utilisateurs (sans les rôles ni l\'historique).', 'primary', 1, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 1);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 2);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 3);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 4);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 5);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 6);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 7);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 8);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 9);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 10);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 11);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 12);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 13);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 14);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 15);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 16);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 17);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 18);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 19);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 20);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 21);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 22);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 23);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 24);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 25);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 26);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 27);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 28);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 29);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 30);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 31);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (2, 32);
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `color`, `is_system`, `created_at`, `updated_at`) VALUES (3, 'Producteur', 'producteur', 'Pilote les films, les scènes, le casting et les contrats (sans suppression).', 'secondary', 0, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 1);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 2);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 6);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 10);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 14);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 18);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 22);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 26);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 3);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 4);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 7);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 8);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 11);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 12);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 27);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (3, 28);
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `color`, `is_system`, `created_at`, `updated_at`) VALUES (4, 'Régisseur', 'regisseur', 'Organise les tournages : scènes et lieux (sans suppression).', 'warning', 0, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 1);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 2);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 6);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 10);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 14);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 18);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 22);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 7);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 8);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 15);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (4, 16);
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `color`, `is_system`, `created_at`, `updated_at`) VALUES (5, 'Chargé RH & casting', 'rh-casting', 'Gère acteurs, techniciens, équipes et contrats (sans suppression).', 'success', 0, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 1);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 2);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 10);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 18);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 22);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 26);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 11);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 12);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 19);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 20);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 23);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 24);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 27);
INSERT INTO `role_permission` (`role_id`, `permission_id`) VALUES (5, 28);
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `color`, `is_system`, `created_at`, `updated_at`) VALUES (6, 'Lecteur', 'lecteur', 'Membre du site public : profil et favoris (pas d\'accès au back-office).', 'info', 0, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_active`, `created_at`, `updated_at`) VALUES (1, 'Administrateur CinéGest', 'admin@cinegest.local', '$2y$10$QLKthi3o14oUsnUUZhCF2O/bB7IXUKAHJMDgPtpu4Ajh./S4iuNMu', 1, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `user_role` (`user_id`, `role_id`) VALUES (1, 1);
INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_active`, `created_at`, `updated_at`) VALUES (2, 'Awa Koné', 'producteur@cinegest.local', '$2y$10$obZ/NOC/D7Pd9APnV4.9rug5wwCIaY0qKhtZ/Dq69EiT9tz.iV/qa', 1, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `user_role` (`user_id`, `role_id`) VALUES (2, 3);
INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_active`, `created_at`, `updated_at`) VALUES (3, 'Yao Kouassi', 'regisseur@cinegest.local', '$2y$10$YB22XxEP7GUaNyO06vgskOGasL55gPUHYDZWyydQKUFuOlsEHvvN.', 1, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `user_role` (`user_id`, `role_id`) VALUES (3, 4);
INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_active`, `created_at`, `updated_at`) VALUES (4, 'Mariam Traoré', 'rh@cinegest.local', '$2y$10$px5M.vGXIj.I14k5XYji.OJhbKQAm4bEA7D1.0s8LjqYgfJvHIMqK', 1, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `user_role` (`user_id`, `role_id`) VALUES (4, 5);
INSERT INTO `users` (`id`, `name`, `email`, `password`, `is_active`, `created_at`, `updated_at`) VALUES (5, 'Jean-Marc Lago', 'lecteur@cinegest.local', '$2y$10$tGliSsWTjFxfsZa4zW0w1.Lr8PJvkFLSTi9bfU5geo3m5HD77YYyi', 1, '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `user_role` (`user_id`, `role_id`) VALUES (5, 6);
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (1, 'Tours du Plateau', 'Boulevard de la République', 'Abidjan', 'Côte d\'Ivoire', 'urbain', 'Quartier des affaires aux façades de verre, idéal pour les plans aériens et les scènes de bureau.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (2, 'Pont Henri-Konan-Bédié', 'Lagune Ébrié', 'Abidjan', 'Côte d\'Ivoire', 'monument', 'Pont à haubans emblématique : poursuites et plans de coucher de soleil sur la lagune.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (3, 'Quartier France', 'Rue du Commerce', 'Grand-Bassam', 'Côte d\'Ivoire', 'monument', 'Architecture coloniale classée au patrimoine mondial, ambiance d\'époque garantie.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (4, 'Plage d\'Assinie', 'Route d\'Assinie-Mafia', 'Assinie', 'Côte d\'Ivoire', 'nature', 'Longue plage de sable fin entre lagune et océan, lumière dorée en fin de journée.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (5, 'Basilique Notre-Dame-de-la-Paix', 'Boulevard Houphouët-Boigny', 'Yamoussoukro', 'Côte d\'Ivoire', 'monument', 'Monumental édifice et esplanade, autorisations à prévoir trois mois à l\'avance.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (6, 'Cascades de Man', 'Route de Biankouma', 'Man', 'Côte d\'Ivoire', 'nature', 'Chutes d\'eau au cœur de la forêt tropicale de l\'Ouest montagneux.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (7, 'Studios Riviera', 'Riviera Palmeraie', 'Abidjan', 'Côte d\'Ivoire', 'studio', 'Deux plateaux insonorisés de 800 m², fond vert et loges.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (8, 'Marché de Treichville', 'Avenue 16', 'Abidjan', 'Côte d\'Ivoire', 'urbain', 'Marché vivant et coloré, tournage tôt le matin recommandé.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (9, 'Parc national du Banco', 'Autoroute du Nord', 'Abidjan', 'Côte d\'Ivoire', 'nature', 'Forêt primaire en pleine ville, sentiers et rivière.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (10, 'Île de Gorée', 'Embarcadère de Dakar', 'Dakar', 'Sénégal', 'exterieur', 'Ruelles ocre et maisons à balcons, accès par chaloupe.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (11, 'Villa Akwaba', 'Cocody Ambassades', 'Abidjan', 'Côte d\'Ivoire', 'interieur', 'Villa contemporaine avec piscine, décor de drame familial.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `lieux_tournage` (`id`, `nom_lieu`, `adresse`, `ville`, `pays`, `type_lieu`, `description`, `created_at`, `updated_at`) VALUES (12, 'Studio Lumière Saint-Denis', '12 rue des Studios', 'Saint-Denis', 'France', 'studio', 'Studio partenaire pour la post-synchronisation et les effets.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (1, 'KOUAMÉ', 'Aya Grâce', '1992-04-12', 'Ivoirienne', 'Révélé·e par le théâtre avant de conquérir le grand écran, reconnu·e pour l\'intensité de son jeu.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (2, 'DIALLO', 'Moussa', '1985-09-03', 'Sénégalaise', 'Formé·e à l\'INSAAC d\'Abidjan, alterne cinéma d\'auteur et séries à succès.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (3, 'TOURÉ', 'Fatoumata', '1997-01-22', 'Malienne', 'Figure montante du cinéma ouest-africain, plusieurs fois primé·e au FESPACO.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (4, 'BAMBA', 'Ibrahim Sékou', '1979-11-30', 'Ivoirienne', 'Passé·e par le stand-up, excelle dans les rôles comiques comme dramatiques.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (5, 'N\'GUESSAN', 'Christelle', '1994-06-18', 'Ivoirienne', 'Révélé·e par le théâtre avant de conquérir le grand écran, reconnu·e pour l\'intensité de son jeu.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (6, 'OUÉDRAOGO', 'Rasmané', '1988-02-07', 'Burkinabè', 'Formé·e à l\'INSAAC d\'Abidjan, alterne cinéma d\'auteur et séries à succès.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (7, 'MBALLA', 'Serge', '1983-08-25', 'Camerounaise', 'Figure montante du cinéma ouest-africain, plusieurs fois primé·e au FESPACO.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (8, 'LEROY', 'Camille', '1990-03-14', 'Française', 'Passé·e par le stand-up, excelle dans les rôles comiques comme dramatiques.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (9, 'YAO', 'Konan Désiré', '1975-12-01', 'Ivoirienne', 'Révélé·e par le théâtre avant de conquérir le grand écran, reconnu·e pour l\'intensité de son jeu.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (10, 'ADJOVI', 'Prisca', '1999-07-09', 'Béninoise', 'Formé·e à l\'INSAAC d\'Abidjan, alterne cinéma d\'auteur et séries à succès.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (11, 'MENSAH', 'Kwame', '1986-05-27', 'Ghanéenne', 'Figure montante du cinéma ouest-africain, plusieurs fois primé·e au FESPACO.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (12, 'COULIBALY', 'Aminata', '1993-10-16', 'Ivoirienne', 'Passé·e par le stand-up, excelle dans les rôles comiques comme dramatiques.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (13, 'GBAGBO', 'Jean-Patrick', '1981-04-04', 'Ivoirienne', 'Révélé·e par le théâtre avant de conquérir le grand écran, reconnu·e pour l\'intensité de son jeu.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (14, 'SOW', 'Ndèye Khady', '1996-09-21', 'Sénégalaise', 'Formé·e à l\'INSAAC d\'Abidjan, alterne cinéma d\'auteur et séries à succès.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (15, 'KONÉ', 'Lassina', '1970-06-10', 'Ivoirienne', 'Figure montante du cinéma ouest-africain, plusieurs fois primé·e au FESPACO.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (16, 'ESSIS', 'Marie-Laure', '1989-12-24', 'Ivoirienne', 'Passé·e par le stand-up, excelle dans les rôles comiques comme dramatiques.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (17, 'DUPONT', 'Antoine', '1984-02-19', 'Française', 'Révélé·e par le théâtre avant de conquérir le grand écran, reconnu·e pour l\'intensité de son jeu.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (18, 'TRAORÉ', 'Salif', '1991-08-08', 'Malienne', 'Formé·e à l\'INSAAC d\'Abidjan, alterne cinéma d\'auteur et séries à succès.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (19, 'AKA', 'Bénédicte', '2001-03-02', 'Ivoirienne', 'Figure montante du cinéma ouest-africain, plusieurs fois primé·e au FESPACO.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (20, 'NDIAYE', 'Ousmane', '1977-11-11', 'Sénégalaise', 'Passé·e par le stand-up, excelle dans les rôles comiques comme dramatiques.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (21, 'KOFFI', 'Emmanuel', '1995-01-30', 'Ivoirienne', 'Révélé·e par le théâtre avant de conquérir le grand écran, reconnu·e pour l\'intensité de son jeu.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (22, 'ATANGANA', 'Joëlle', '1987-07-15', 'Camerounaise', 'Formé·e à l\'INSAAC d\'Abidjan, alterne cinéma d\'auteur et séries à succès.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (23, 'SANOGO', 'Abdoulaye', '1982-05-05', 'Burkinabè', 'Figure montante du cinéma ouest-africain, plusieurs fois primé·e au FESPACO.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `acteurs` (`id`, `nom`, `prenoms`, `date_naissance`, `nationalite`, `biographie`, `created_at`, `updated_at`) VALUES (24, 'DIABATÉ', 'Nafissatou', '1998-04-28', 'Ivoirienne', 'Passé·e par le stand-up, excelle dans les rôles comiques comme dramatiques.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `equipes_techniques` (`id`, `nom_equipe`, `departement`, `description`, `created_at`, `updated_at`) VALUES (1, 'Équipe Image A', 'Image', 'Équipe Image mobilisable sur plusieurs tournages simultanés.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (1, 1, 'ASSI', 'Arnaud', 'Chef opérateur', '+225 07 25 64 78 76', 'arnaud.assi@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (2, 1, 'MÉITÉ', 'Bintou', 'Cadreur', '+225 07 31 27 67 80', 'bintou.meite@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (3, 1, 'BLÉ', 'Cédric', 'Assistant caméra', '+225 07 40 89 47 33', 'cedric.ble@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `equipes_techniques` (`id`, `nom_equipe`, `departement`, `description`, `created_at`, `updated_at`) VALUES (2, 'Équipe Son', 'Son', 'Équipe Son mobilisable sur plusieurs tournages simultanés.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (4, 2, 'KACOU', 'Daniella', 'Ingénieur du son', '+225 07 94 74 22 58', 'daniella.kacou@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (5, 2, 'ZADI', 'Éric', 'Perchiste', '+225 07 37 63 88 69', 'eric.zadi@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (6, 2, 'EHUI', 'Florence', 'Mixeur', '+225 07 97 96 79 21', 'florence.ehui@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `equipes_techniques` (`id`, `nom_equipe`, `departement`, `description`, `created_at`, `updated_at`) VALUES (3, 'Équipe Lumière', 'Lumière', 'Équipe Lumière mobilisable sur plusieurs tournages simultanés.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (7, 3, 'SERY', 'Gildas', 'Chef électricien', '+225 07 50 73 28 58', 'gildas.sery@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (8, 3, 'BROU', 'Hortense', 'Électricien', '+225 07 49 60 23 74', 'hortense.brou@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (9, 3, 'N\'DRI', 'Isaac', 'Machiniste éclairage', '+225 07 20 57 48 81', 'isaac.n-dri@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `equipes_techniques` (`id`, `nom_equipe`, `departement`, `description`, `created_at`, `updated_at`) VALUES (4, 'Atelier Décors', 'Décors', 'Équipe Décors mobilisable sur plusieurs tournages simultanés.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (10, 4, 'DOGBO', 'Josiane', 'Chef décorateur', '+225 07 86 29 47 11', 'josiane.dogbo@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (11, 4, 'LOBA', 'Kader', 'Accessoiriste', '+225 07 34 33 55 45', 'kader.loba@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (12, 4, 'AHOUA', 'Laetitia', 'Constructeur', '+225 07 18 50 49 18', 'laetitia.ahoua@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `equipes_techniques` (`id`, `nom_equipe`, `departement`, `description`, `created_at`, `updated_at`) VALUES (5, 'Costumes & HMC', 'Costumes', 'Équipe Costumes mobilisable sur plusieurs tournages simultanés.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (13, 5, 'GNAHORÉ', 'Martial', 'Chef costumière', '+225 07 93 86 67 93', 'martial.gnahore@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (14, 5, 'TANOH', 'Nadège', 'Habilleuse', '+225 07 70 59 21 37', 'nadege.tanoh@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (15, 5, 'DJÉ', 'Olivier', 'Maquilleuse', '+225 07 52 31 25 84', 'olivier.dje@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `equipes_techniques` (`id`, `nom_equipe`, `departement`, `description`, `created_at`, `updated_at`) VALUES (6, 'Post-production', 'Montage', 'Équipe Montage mobilisable sur plusieurs tournages simultanés.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (16, 6, 'OKOU', 'Pélagie', 'Chef monteur', '+225 07 81 78 71 35', 'pelagie.okou@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (17, 6, 'ASSI', 'Arnaud', 'Étalonneur', '+225 07 69 61 46 78', 'arnaud.assi@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (18, 6, 'MÉITÉ', 'Bintou', 'Assistant monteur', '+225 07 99 77 98 48', 'bintou.meite@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `equipes_techniques` (`id`, `nom_equipe`, `departement`, `description`, `created_at`, `updated_at`) VALUES (7, 'Régie générale', 'Régie', 'Équipe Régie mobilisable sur plusieurs tournages simultanés.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (19, 7, 'BLÉ', 'Cédric', 'Régisseur général', '+225 07 54 73 91 59', 'cedric.ble@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (20, 7, 'KACOU', 'Daniella', 'Régisseur adjoint', '+225 07 75 82 91 26', 'daniella.kacou@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (21, 7, 'ZADI', 'Éric', 'Chauffeur de production', '+225 07 49 88 19 50', 'eric.zadi@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `equipes_techniques` (`id`, `nom_equipe`, `departement`, `description`, `created_at`, `updated_at`) VALUES (8, 'Studio VFX', 'Effets spéciaux', 'Équipe Effets spéciaux mobilisable sur plusieurs tournages simultanés.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (22, 8, 'EHUI', 'Florence', 'Superviseur VFX', '+225 07 44 95 38 66', 'florence.ehui@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (23, 8, 'SERY', 'Gildas', 'Compositing', '+225 07 26 31 78 49', 'gildas.sery@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `techniciens` (`id`, `equipe_id`, `nom`, `prenoms`, `specialite`, `telephone`, `email`, `created_at`, `updated_at`) VALUES (24, 8, 'BROU', 'Hortense', 'Artiste 3D', '+225 07 26 44 45 53', 'hortense.brou@crew.cinegest.local', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (1, 'Les Lumières d\'Abidjan', 'les-lumieres-d-abidjan', 'Drame', 'Dans une Abidjan en pleine mutation, une jeune architecte revient au quartier de son enfance et se heurte aux promoteurs qui veulent le raser.', 118, 450000000, '2025-10-02', '2026-06-29', 'sorti', NULL, NULL, 1, 1, '2026-11-12 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (1, 1, 'Adjoua', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (1, 10, 'Koffi', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (1, 18, 'le Commissaire', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (1, 22, 'Mamie Akissi', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (1, 14, 'Le Chauffeur', 'secondaire');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 1);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (5, 1);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (1, 1);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (6, 1);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (7, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (1, 1, 2, 1, 'Course-poursuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2025-10-02', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (1, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (2, 1, 2, 2, 'Le départ', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 2, '2025-10-07', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (2, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (2, 14);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (3, 1, 7, 3, 'Fête au quartier', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2025-10-06', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (3, 22);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (3, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (3, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (3, 14);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (4, 1, 2, 4, 'Le piège', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2025-10-14', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (4, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (4, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (5, 1, 2, 5, 'La traversée', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 5, '2025-10-22', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (5, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (5, 22);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (5, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (5, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (6, 1, 7, 6, 'Le marché s\'éveille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2025-10-27', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (6, 22);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (6, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (6, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (6, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (7, 1, 2, 7, 'Révélation sous la pluie', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 5, '2025-10-26', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (7, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (7, 22);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (7, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (7, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (8, 1, 7, 8, 'L\'interrogatoire', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2025-10-23', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (8, 22);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (8, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (8, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (8, 10);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (1, 'CTR-2026-0001', 1, 1, NULL, 'cachet', '2026-01-26', '2026-03-10', 44, 2700000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (2, 'CTR-2026-0002', 1, 10, NULL, 'cachet', '2026-08-17', '2026-10-21', 66, 9800000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (3, 'CTR-2026-0003', 1, 18, NULL, 'cachet', '2026-07-29', '2026-09-24', 58, 4600000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (4, 'CTR-2026-0004', 1, NULL, 9, 'cdd_usage', '2026-03-18', '2026-05-19', 63, 3500000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (5, 'CTR-2026-0005', 1, NULL, 20, 'prestation', '2025-12-30', '2026-01-21', 23, 900000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (6, 'CTR-2026-0006', 1, NULL, 6, 'cdd_usage', '2026-06-20', '2026-09-04', 77, 1300000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (2, 'Nuit Blanche à Treichville', 'nuit-blanche-a-treichville', 'Thriller', 'Un chauffeur de taxi de nuit devient le témoin malgré lui d\'un trafic qui remonte jusqu\'aux plus hautes sphères de la ville.', 104, 380000000, '2026-11-01', '2027-06-24', 'en_tournage', NULL, NULL, 1, 1, '2026-11-13 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (2, 13, 'Mamie Akissi', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (2, 5, 'Le Chauffeur', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (2, 3, 'Nina', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (2, 1, 'Le Maire', 'secondaire');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 2);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (6, 2);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (5, 2);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (7, 2);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 2);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (9, 2, 6, 1, 'Dîner de famille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2026-11-01', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (9, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (10, 2, 6, 2, 'Rencontre fortuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2026-11-04', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (10, 3);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (10, 5);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (11, 2, 11, 3, 'Plan-séquence final', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2026-11-07', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (11, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (11, 5);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (11, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (12, 2, 6, 4, 'Aube sur la lagune', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2026-11-13', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (12, 3);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (12, 5);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (13, 2, 6, 5, 'Arrivée au petit matin', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2026-11-13', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (13, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (13, 13);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (14, 2, 11, 6, 'Course-poursuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2026-11-11', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (14, 3);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (14, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (14, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (14, 5);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (7, 'CTR-2026-0007', 2, 13, NULL, 'cachet', '2026-10-02', '2026-11-09', 39, 8600000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (8, 'CTR-2026-0008', 2, 5, NULL, 'cachet', '2026-11-24', '2027-01-30', 68, 4500000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (9, 'CTR-2026-0009', 2, 3, NULL, 'cachet', '2026-05-08', '2026-06-11', 35, 8600000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (10, 'CTR-2026-0010', 2, NULL, 2, 'intermittent', '2026-07-10', '2026-08-04', 26, 2500000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (11, 'CTR-2026-0011', 2, NULL, 4, 'cdd_usage', '2026-06-02', '2026-07-05', 34, 2600000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (12, 'CTR-2026-0012', 2, NULL, 8, 'cdd_usage', '2026-09-13', '2026-10-30', 48, 1800000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (3, 'Le Dernier Griot', 'le-dernier-griot', 'Historique', 'Au XIXᵉ siècle, le dernier griot d\'un royaume akan entreprend un voyage pour sauver la mémoire de son peuple.', 142, 820000000, '2024-06-09', '2025-05-15', 'sorti', NULL, NULL, 1, 1, '2026-11-14 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (3, 7, 'Le Maire', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (3, 4, 'Sékou', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (3, 20, 'Awa', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (3, 8, 'Dr Kouadio', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (3, 1, 'Le Griot', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (3, 2, 'Fanta', 'figuration');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (1, 3);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 3);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 3);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 3);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (7, 3);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (15, 3, 5, 1, 'Révélation sous la pluie', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2024-06-09', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (15, 7);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (16, 3, 2, 2, 'L\'interrogatoire', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2024-06-12', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (16, 20);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (17, 3, 8, 3, 'Souvenirs d\'enfance', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2024-06-19', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (17, 2);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (17, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (17, 7);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (18, 3, 2, 4, 'Le secret', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2024-06-18', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (18, 8);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (19, 3, 5, 5, 'Confrontation sur le pont', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2024-06-29', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (19, 20);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (19, 2);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (19, 4);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (20, 3, 5, 6, 'Dîner de famille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2024-06-19', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (20, 2);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (21, 3, 8, 7, 'Rencontre fortuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 4, '2024-06-27', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (21, 7);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (21, 8);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (21, 20);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (22, 3, 7, 8, 'Plan-séquence final', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 4, '2024-06-30', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (22, 8);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (22, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (22, 4);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (22, 20);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (23, 3, 5, 9, 'Aube sur la lagune', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2024-06-25', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (23, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (23, 4);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (23, 2);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (13, 'CTR-2026-0013', 3, 7, NULL, 'cachet', '2026-09-29', '2026-11-08', 41, 7900000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (14, 'CTR-2026-0014', 3, 4, NULL, 'cachet', '2026-01-13', '2026-04-03', 81, 1500000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (15, 'CTR-2026-0015', 3, 20, NULL, 'cachet', '2026-09-29', '2026-12-20', 83, 4500000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (16, 'CTR-2026-0016', 3, NULL, 16, 'prestation', '2026-06-26', '2026-08-01', 37, 1100000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (17, 'CTR-2026-0017', 3, NULL, 9, 'prestation', '2026-04-28', '2026-06-11', 45, 1400000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (18, 'CTR-2026-0018', 3, NULL, 20, 'prestation', '2026-07-21', '2026-08-24', 35, 2200000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (4, 'Horizon Lagune', 'horizon-lagune', 'Romance', 'Deux étudiants que tout oppose se retrouvent chaque soir sur le pont de la lagune pour refaire le monde.', 97, 210000000, '2024-12-26', '2025-10-22', 'sorti', NULL, NULL, 1, 0, '2026-11-15 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (4, 15, 'Dr Kouadio', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (4, 10, 'Le Griot', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (4, 20, 'Fanta', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (4, 2, 'Le Promoteur', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (4, 1, 'Tantie Rose', 'secondaire');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (1, 4);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 4);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 4);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (5, 4);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (24, 4, 4, 1, 'Le départ', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2024-12-26', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (24, 15);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (24, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (24, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (25, 4, 11, 2, 'Fête au quartier', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 4, '2024-12-31', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (25, 20);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (25, 15);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (26, 4, 11, 3, 'Le piège', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 4, '2024-12-30', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (26, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (26, 20);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (27, 4, 11, 4, 'La traversée', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 2, '2025-01-04', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (27, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (28, 4, 4, 5, 'Le marché s\'éveille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2025-01-15', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (28, 20);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (28, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (28, 15);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (29, 4, 11, 6, 'Révélation sous la pluie', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2025-01-15', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (29, 2);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (29, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (29, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (30, 4, 4, 7, 'L\'interrogatoire', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 8, '2025-01-19', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (30, 20);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (30, 2);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (19, 'CTR-2026-0019', 4, 15, NULL, 'cachet', '2026-02-06', '2026-04-09', 63, 2300000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (20, 'CTR-2026-0020', 4, 10, NULL, 'cachet', '2026-02-03', '2026-03-26', 52, 10200000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (21, 'CTR-2026-0021', 4, 20, NULL, 'cachet', '2026-03-20', '2026-04-12', 24, 9600000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (22, 'CTR-2026-0022', 4, NULL, 19, 'cdd_usage', '2026-06-26', '2026-09-24', 91, 4500000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (23, 'CTR-2026-0023', 4, NULL, 17, 'prestation', '2026-08-22', '2026-09-21', 31, 1400000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (24, 'CTR-2026-0024', 4, NULL, 15, 'intermittent', '2026-06-25', '2026-09-23', 91, 3400000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (5, 'Kôrô', 'koro', 'Comédie', 'Pour hériter de son oncle, un jeune cadre pressé doit passer un mois au village… avec toute la famille.', 95, 160000000, '2025-11-11', '2026-07-29', 'sorti', NULL, NULL, 1, 0, '2026-11-16 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (5, 10, 'Le Promoteur', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (5, 1, 'Tantie Rose', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (5, 14, 'Ismaël', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (5, 13, 'Clarisse', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (5, 3, 'Le Pêcheur', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (5, 15, 'Bakary', 'figuration');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (6, 5);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 5);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 5);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (7, 5);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (31, 5, 12, 1, 'Rencontre fortuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2025-11-11', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (31, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (32, 5, 6, 2, 'Plan-séquence final', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 10, '2025-11-15', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (32, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (32, 3);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (32, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (32, 14);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (33, 5, 12, 3, 'Aube sur la lagune', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 10, '2025-11-21', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (33, 15);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (33, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (34, 5, 4, 4, 'Arrivée au petit matin', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2025-11-17', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (34, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (34, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (34, 14);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (35, 5, 6, 5, 'Course-poursuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 4, '2025-11-23', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (35, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (35, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (35, 3);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (36, 5, 12, 6, 'Le départ', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2025-11-21', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (36, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (37, 5, 4, 7, 'Fête au quartier', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2025-11-23', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (37, 13);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (38, 5, 6, 8, 'Le piège', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2025-12-02', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (38, 1);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (25, 'CTR-2026-0025', 5, 10, NULL, 'cachet', '2026-08-11', '2026-09-03', 24, 6200000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (26, 'CTR-2026-0026', 5, 1, NULL, 'cachet', '2026-11-24', '2026-12-19', 26, 10600000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (27, 'CTR-2026-0027', 5, 14, NULL, 'cachet', '2026-01-16', '2026-03-03', 47, 6200000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (28, 'CTR-2026-0028', 5, NULL, 7, 'prestation', '2026-03-13', '2026-06-02', 82, 3400000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (29, 'CTR-2026-0029', 5, NULL, 5, 'cdd_usage', '2026-11-18', '2027-02-15', 90, 3900000, 'brouillon', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (30, 'CTR-2026-0030', 5, NULL, 15, 'intermittent', '2026-10-25', '2026-12-16', 53, 2400000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (6, 'Saison des Pluies', 'saison-des-pluies', 'Drame', 'Trois sœurs se retrouvent dans la maison familiale de Man pendant la saison des pluies et doivent affronter un secret enfoui.', 126, 300000000, '2026-06-19', '2027-03-01', 'post_production', NULL, NULL, 1, 0, '2026-11-17 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (6, 18, 'Clarisse', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (6, 12, 'Le Pêcheur', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (6, 17, 'Bakary', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (6, 3, 'Inspectrice Lago', 'secondaire');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 6);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (6, 6);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 6);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 6);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (4, 6);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (39, 6, 7, 1, 'L\'interrogatoire', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2026-06-19', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (39, 3);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (40, 6, 7, 2, 'Souvenirs d\'enfance', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2026-06-23', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (40, 3);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (40, 12);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (41, 6, 1, 3, 'Le secret', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2026-06-27', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (41, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (41, 3);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (42, 6, 1, 4, 'Confrontation sur le pont', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2026-07-04', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (42, 17);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (43, 6, 1, 5, 'Dîner de famille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 8, '2026-07-01', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (43, 3);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (44, 6, 7, 6, 'Rencontre fortuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 8, '2026-07-14', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (44, 17);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (44, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (44, 3);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (45, 6, 7, 7, 'Plan-séquence final', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 4, '2026-07-19', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (45, 3);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (45, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (45, 17);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (31, 'CTR-2026-0031', 6, 18, NULL, 'cachet', '2026-01-08', '2026-03-05', 57, 3800000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (32, 'CTR-2026-0032', 6, 12, NULL, 'cachet', '2026-04-02', '2026-06-15', 75, 7400000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (33, 'CTR-2026-0033', 6, 17, NULL, 'cachet', '2026-02-28', '2026-03-30', 31, 4000000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (34, 'CTR-2026-0034', 6, NULL, 21, 'cdd_usage', '2026-08-27', '2026-11-13', 79, 1000000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (35, 'CTR-2026-0035', 6, NULL, 4, 'intermittent', '2026-06-25', '2026-09-03', 71, 3700000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (36, 'CTR-2026-0036', 6, NULL, 16, 'cdd_usage', '2026-08-26', '2026-10-06', 42, 800000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (7, 'Marée Haute', 'maree-haute', 'Action', 'Une ancienne championne de surf infiltre un réseau de contrebande opérant depuis les plages d\'Assinie.', 112, 650000000, '2025-04-05', '2025-12-31', 'sorti', NULL, NULL, 1, 0, '2026-11-18 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (7, 7, 'Inspectrice Lago', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (7, 10, 'Ange', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (7, 19, 'Adjoua', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (7, 15, 'Koffi', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (7, 4, 'le Commissaire', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (7, 20, 'Mamie Akissi', 'figuration');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (7, 1, 'Le Chauffeur', 'cameo');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 7);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (1, 7);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (7, 7);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 7);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (6, 7);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (46, 7, 5, 1, 'Fête au quartier', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2025-04-05', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (46, 7);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (46, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (46, 15);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (46, 4);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (47, 7, 9, 2, 'Le piège', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 10, '2025-04-09', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (47, 7);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (47, 19);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (47, 20);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (48, 7, 9, 3, 'La traversée', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2025-04-15', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (48, 19);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (49, 7, 8, 4, 'Le marché s\'éveille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2025-04-17', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (49, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (49, 20);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (50, 7, 8, 5, 'Révélation sous la pluie', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2025-04-21', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (50, 20);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (37, 'CTR-2026-0037', 7, 7, NULL, 'cachet', '2026-11-15', '2026-12-29', 45, 8900000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (38, 'CTR-2026-0038', 7, 10, NULL, 'cachet', '2026-10-10', '2026-12-31', 83, 2100000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (39, 'CTR-2026-0039', 7, 19, NULL, 'cachet', '2026-11-15', '2027-02-01', 79, 2600000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (40, 'CTR-2026-0040', 7, NULL, 17, 'cdd_usage', '2026-10-19', '2026-12-30', 73, 2300000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (41, 'CTR-2026-0041', 7, NULL, 24, 'cdd_usage', '2026-07-17', '2026-10-08', 84, 2300000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (42, 'CTR-2026-0042', 7, NULL, 16, 'cdd_usage', '2026-05-22', '2026-08-09', 80, 3600000, 'brouillon', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (8, 'Le Silence des Collines', 'le-silence-des-collines', 'Policier', 'Une inspectrice mutée dans l\'Ouest enquête sur une série de disparitions que personne ne veut voir.', 109, 240000000, '2024-03-01', '2024-12-06', 'sorti', NULL, NULL, 1, 0, '2026-11-19 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (8, 16, 'Koffi', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (8, 13, 'le Commissaire', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (8, 23, 'Mamie Akissi', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (8, 9, 'Le Chauffeur', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (8, 14, 'Nina', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (8, 7, 'Le Maire', 'figuration');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (8, 1, 'Sékou', 'cameo');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 8);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 8);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (7, 8);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (1, 8);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (5, 8);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 8);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (51, 8, 8, 1, 'Plan-séquence final', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2024-03-01', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (51, 9);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (51, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (51, 13);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (52, 8, 8, 2, 'Aube sur la lagune', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 8, '2024-03-03', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (52, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (52, 23);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (52, 16);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (53, 8, 8, 3, 'Arrivée au petit matin', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2024-03-07', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (53, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (53, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (53, 1);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (54, 8, 8, 4, 'Course-poursuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 5, '2024-03-10', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (54, 13);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (55, 8, 12, 5, 'Le départ', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 5, '2024-03-17', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (55, 16);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (56, 8, 8, 6, 'Fête au quartier', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2024-03-11', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (56, 14);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (57, 8, 12, 7, 'Le piège', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2024-03-25', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (57, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (57, 23);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (57, 7);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (58, 8, 12, 8, 'La traversée', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2024-03-22', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (58, 7);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (58, 16);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (58, 13);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (43, 'CTR-2026-0043', 8, 16, NULL, 'cachet', '2026-03-18', '2026-04-11', 25, 9400000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (44, 'CTR-2026-0044', 8, 13, NULL, 'cachet', '2026-04-19', '2026-06-22', 65, 3900000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (45, 'CTR-2026-0045', 8, 23, NULL, 'cachet', '2026-09-24', '2026-11-08', 46, 2800000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (46, 'CTR-2026-0046', 8, NULL, 11, 'cdd_usage', '2026-07-31', '2026-09-27', 59, 2300000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (47, 'CTR-2026-0047', 8, NULL, 21, 'cdd_usage', '2026-07-01', '2026-09-10', 72, 3100000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (48, 'CTR-2026-0048', 8, NULL, 15, 'cdd_usage', '2025-12-23', '2026-03-18', 86, 2600000, 'brouillon', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (9, 'Les Enfants du Plateau', 'les-enfants-du-plateau', 'Comédie', 'Une bande de coursiers à moto décide de monter la plus grande fête jamais organisée au cœur du quartier des affaires.', 99, 190000000, '2026-01-30', '2026-10-17', 'sorti', NULL, NULL, 1, 0, '2026-11-20 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (9, 12, 'Le Chauffeur', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (9, 21, 'Nina', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (9, 15, 'Le Maire', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (9, 10, 'Sékou', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (9, 16, 'Awa', 'secondaire');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (6, 9);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (1, 9);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 9);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (5, 9);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (4, 9);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 9);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (59, 9, 9, 1, 'Souvenirs d\'enfance', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2026-01-30', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (59, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (60, 9, 9, 2, 'Le secret', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2026-02-01', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (60, 12);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (60, 16);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (61, 9, 9, 3, 'Confrontation sur le pont', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 2, '2026-02-07', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (61, 15);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (62, 9, 8, 4, 'Dîner de famille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2026-02-14', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (62, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (62, 15);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (62, 21);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (62, 12);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (63, 9, 3, 5, 'Rencontre fortuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2026-02-19', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (63, 12);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (63, 15);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (63, 16);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (63, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (64, 9, 8, 6, 'Plan-séquence final', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 5, '2026-02-24', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (64, 16);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (49, 'CTR-2026-0049', 9, 12, NULL, 'cachet', '2026-11-09', '2027-01-21', 74, 9100000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (50, 'CTR-2026-0050', 9, 21, NULL, 'cachet', '2026-01-04', '2026-01-25', 22, 8900000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (51, 'CTR-2026-0051', 9, 15, NULL, 'cachet', '2026-04-07', '2026-05-11', 35, 6000000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (52, 'CTR-2026-0052', 9, NULL, 8, 'cdd_usage', '2026-05-21', '2026-07-25', 66, 2000000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (53, 'CTR-2026-0053', 9, NULL, 10, 'prestation', '2026-04-01', '2026-04-22', 22, 1100000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (54, 'CTR-2026-0054', 9, NULL, 22, 'intermittent', '2026-04-02', '2026-06-07', 67, 2900000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (10, 'Cacao, l\'or brun', 'cacao-l-or-brun', 'Documentaire', 'Des plantations de Soubré aux chocolatiers parisiens, enquête sur une filière qui fait vivre six millions de personnes.', 88, 75000000, '2025-07-14', '2026-04-30', 'sorti', NULL, NULL, 1, 0, '2026-11-21 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (10, 20, 'Sékou', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (10, 6, 'Awa', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (10, 22, 'Dr Kouadio', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (10, 9, 'Le Griot', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (10, 12, 'Fanta', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (10, 21, 'Le Promoteur', 'figuration');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 10);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (7, 10);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (6, 10);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (65, 10, 3, 1, 'Le piège', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 4, '2025-07-14', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (65, 22);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (65, 21);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (66, 10, 12, 2, 'La traversée', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2025-07-19', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (66, 20);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (66, 6);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (66, 22);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (66, 12);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (67, 10, 12, 3, 'Le marché s\'éveille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 5, '2025-07-22', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (67, 21);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (67, 22);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (67, 12);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (68, 10, 12, 4, 'Révélation sous la pluie', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2025-07-23', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (68, 6);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (68, 22);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (69, 10, 3, 5, 'L\'interrogatoire', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2025-07-30', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (69, 21);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (69, 20);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (69, 12);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (70, 10, 5, 6, 'Souvenirs d\'enfance', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2025-08-03', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (70, 20);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (70, 12);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (70, 9);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (55, 'CTR-2026-0055', 10, 20, NULL, 'cachet', '2026-06-28', '2026-09-15', 80, 7200000, 'brouillon', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (56, 'CTR-2026-0056', 10, 6, NULL, 'cachet', '2026-04-08', '2026-05-31', 54, 11600000, 'brouillon', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (57, 'CTR-2026-0057', 10, 22, NULL, 'cachet', '2026-05-28', '2026-07-06', 40, 9400000, 'brouillon', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (58, 'CTR-2026-0058', 10, NULL, 20, 'intermittent', '2026-09-02', '2026-10-14', 43, 2300000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (59, 'CTR-2026-0059', 10, NULL, 5, 'intermittent', '2026-07-02', '2026-08-11', 41, 2400000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (60, 'CTR-2026-0060', 10, NULL, 2, 'intermittent', '2026-07-22', '2026-08-28', 38, 2100000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (11, 'Étoile de Bassam', 'etoile-de-bassam', 'Aventure', 'Une adolescente découvre une carte au trésor dans une maison coloniale de Grand-Bassam.', 115, 520000000, '2026-11-16', '2027-09-22', 'en_tournage', NULL, NULL, 1, 0, '2026-11-22 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (11, 6, 'Le Griot', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (11, 1, 'Fanta', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (11, 11, 'Le Promoteur', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (11, 4, 'Tantie Rose', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (11, 14, 'Ismaël', 'secondaire');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 11);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (6, 11);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 11);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (71, 11, 6, 1, 'Aube sur la lagune', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 8, '2026-11-16', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (71, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (71, 4);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (71, 6);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (72, 11, 10, 2, 'Arrivée au petit matin', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2026-11-21', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (72, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (72, 1);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (72, 11);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (72, 6);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (73, 11, 11, 3, 'Course-poursuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2026-11-24', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (73, 4);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (73, 14);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (73, 6);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (73, 11);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (74, 11, 3, 4, 'Le départ', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 12, '2026-11-22', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (74, 4);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (74, 11);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (75, 11, 10, 5, 'Fête au quartier', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2026-11-24', 'tournee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (75, 11);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (75, 14);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (61, 'CTR-2026-0061', 11, 6, NULL, 'cachet', '2026-03-29', '2026-05-13', 46, 10300000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (62, 'CTR-2026-0062', 11, 1, NULL, 'cachet', '2026-02-09', '2026-05-05', 86, 9000000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (63, 'CTR-2026-0063', 11, 11, NULL, 'cachet', '2025-12-29', '2026-03-04', 66, 4800000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (64, 'CTR-2026-0064', 11, NULL, 6, 'intermittent', '2026-11-24', '2026-12-26', 33, 1600000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (65, 'CTR-2026-0065', 11, NULL, 21, 'intermittent', '2026-03-26', '2026-06-20', 87, 3300000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (66, 'CTR-2026-0066', 11, NULL, 19, 'cdd_usage', '2026-08-04', '2026-09-10', 38, 3800000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (12, 'L\'Ombre du Baobab', 'l-ombre-du-baobab', 'Fantastique', 'Un baobab millénaire abrite un esprit capable d\'exaucer un vœu, mais à quel prix ?', 120, 700000000, '2027-01-25', '2028-03-20', 'en_preparation', NULL, NULL, 1, 0, '2026-11-23 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (12, 7, 'Tantie Rose', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (12, 9, 'Ismaël', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (12, 5, 'Clarisse', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (12, 24, 'Le Pêcheur', 'secondaire');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (5, 12);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 12);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 12);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (76, 12, 9, 1, 'Le secret', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2027-01-25', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (76, 9);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (76, 5);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (77, 12, 9, 2, 'Confrontation sur le pont', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2027-01-27', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (77, 9);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (77, 7);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (78, 12, 9, 3, 'Dîner de famille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2027-01-29', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (78, 7);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (78, 5);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (78, 24);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (79, 12, 9, 4, 'Rencontre fortuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2027-01-31', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (79, 24);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (79, 7);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (80, 12, 9, 5, 'Plan-séquence final', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2027-02-14', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (80, 24);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (80, 5);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (80, 9);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (81, 12, 9, 6, 'Aube sur la lagune', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 8, '2027-02-04', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (81, 5);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (82, 12, 10, 7, 'Arrivée au petit matin', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2027-02-24', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (82, 5);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (82, 7);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (83, 12, 9, 8, 'Course-poursuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2027-02-22', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (83, 24);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (83, 7);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (83, 5);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (84, 12, 9, 9, 'Le départ', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 8, '2027-03-06', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (84, 5);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (84, 24);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (84, 7);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (84, 9);
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (13, 'Code Akwaba', 'code-akwaba', 'Science-fiction', 'En 2061, Abidjan est devenue la capitale technologique du continent. Une hackeuse découvre que l\'IA qui gère la ville ment.', 128, 1200000000, '2027-03-26', '2028-08-07', 'en_preparation', NULL, NULL, 1, 0, '2026-11-24 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (13, 2, 'Le Pêcheur', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (13, 12, 'Bakary', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (13, 19, 'Inspectrice Lago', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (13, 11, 'Ange', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (13, 13, 'Adjoua', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (13, 24, 'Koffi', 'figuration');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (4, 13);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 13);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (7, 13);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 13);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 13);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (1, 13);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (85, 13, 4, 1, 'La traversée', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2027-03-26', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (85, 19);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (85, 24);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (86, 13, 4, 2, 'Le marché s\'éveille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2027-03-31', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (86, 2);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (87, 13, 11, 3, 'Révélation sous la pluie', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2027-04-05', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (87, 12);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (87, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (87, 24);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (87, 2);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (88, 13, 4, 4, 'L\'interrogatoire', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2027-04-10', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (88, 11);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (88, 19);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (89, 13, 4, 5, 'Souvenirs d\'enfance', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2027-04-11', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (89, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (89, 19);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (89, 24);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (90, 13, 11, 6, 'Le secret', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 8, '2027-04-15', 'a_tourner', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (90, 12);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (90, 2);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (90, 24);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (67, 'CTR-2026-0067', 13, 2, NULL, 'cachet', '2026-08-31', '2026-11-28', 90, 7000000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (68, 'CTR-2026-0068', 13, 12, NULL, 'cachet', '2026-06-06', '2026-07-28', 53, 7600000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (69, 'CTR-2026-0069', 13, 19, NULL, 'cachet', '2026-08-29', '2026-11-04', 68, 10000000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (70, 'CTR-2026-0070', 13, NULL, 16, 'cdd_usage', '2026-10-06', '2026-12-24', 80, 4100000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (71, 'CTR-2026-0071', 13, NULL, 19, 'prestation', '2025-12-24', '2026-02-22', 61, 3900000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (72, 'CTR-2026-0072', 13, NULL, 22, 'intermittent', '2026-05-03', '2026-06-14', 43, 4200000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `films` (`id`, `titre`, `slug`, `genre`, `synopsis`, `duree`, `budget`, `date_debut_tournage`, `date_sortie`, `statut`, `affiche`, `bande_annonce_url`, `is_published`, `is_featured`, `created_at`, `updated_at`) VALUES (14, 'Les Masques de Man', 'les-masques-de-man', 'Horreur', 'Une équipe de documentaristes filme une cérémonie interdite. Ils n\'auraient jamais dû allumer la caméra.', 101, 180000000, '2026-05-10', '2027-01-25', 'post_production', NULL, NULL, 1, 0, '2026-11-25 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (14, 9, 'Ange', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (14, 13, 'Adjoua', 'principal');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (14, 2, 'Koffi', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (14, 18, 'le Commissaire', 'secondaire');
INSERT INTO `jouer` (`film_id`, `acteur_id`, `nom_personnage`, `type_role`) VALUES (14, 10, 'Mamie Akissi', 'secondaire');
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (1, 14);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (4, 14);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (2, 14);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (3, 14);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (5, 14);
INSERT INTO `travailler_sur` (`equipe_id`, `film_id`) VALUES (8, 14);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (91, 14, 4, 1, 'Arrivée au petit matin', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 9, '2026-05-10', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (91, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (92, 14, 3, 2, 'Course-poursuite', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 3, '2026-05-15', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (92, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (92, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (92, 9);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (92, 2);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (93, 14, 3, 3, 'Le départ', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 6, '2026-05-14', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (93, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (93, 2);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (93, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (94, 14, 3, 4, 'Fête au quartier', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2026-05-19', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (94, 9);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (94, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (94, 13);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (94, 2);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (95, 14, 3, 5, 'Le piège', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 10, '2026-05-30', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (95, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (95, 2);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (95, 9);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (95, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (96, 14, 9, 6, 'La traversée', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 5, '2026-05-25', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (96, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (96, 9);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (96, 13);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (97, 14, 3, 7, 'Le marché s\'éveille', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 11, '2026-06-03', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (97, 10);
INSERT INTO `scenes` (`id`, `film_id`, `lieu_tournage_id`, `numero`, `intitule`, `description`, `duree_prevue`, `date_tournage`, `statut`, `created_at`, `updated_at`) VALUES (98, 14, 3, 8, 'Révélation sous la pluie', 'Découpage technique, plan de travail et intentions de mise en scène de la séquence.', 7, '2026-06-14', 'montee', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (98, 10);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (98, 18);
INSERT INTO `apparaitre` (`scene_id`, `acteur_id`) VALUES (98, 13);
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (73, 'CTR-2026-0073', 14, 9, NULL, 'cachet', '2026-05-10', '2026-07-22', 74, 3000000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (74, 'CTR-2026-0074', 14, 13, NULL, 'cachet', '2026-09-09', '2026-11-30', 83, 10300000, 'en_cours', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (75, 'CTR-2026-0075', 14, 2, NULL, 'cachet', '2026-08-17', '2026-09-25', 40, 7600000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (76, 'CTR-2026-0076', 14, NULL, 5, 'intermittent', '2026-01-07', '2026-04-06', 90, 800000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (77, 'CTR-2026-0077', 14, NULL, 4, 'prestation', '2026-09-13', '2026-11-25', 74, 3100000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `contrats` (`id`, `reference`, `film_id`, `acteur_id`, `technicien_id`, `type_contrat`, `date_debut`, `date_fin`, `duree_jours`, `remuneration`, `statut`, `notes`, `created_at`, `updated_at`) VALUES (78, 'CTR-2026-0078', 14, NULL, 9, 'cdd_usage', '2026-05-25', '2026-07-06', 43, 2700000, 'termine', 'Droits d\'exploitation cinéma, TV et plateformes pour une durée de 10 ans.', '2026-11-26 12:58:42', '2026-11-26 12:58:42');
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `subject_type`, `subject_id`, `description`, `ip`, `user_agent`, `created_at`) VALUES (1, 1, 'login', NULL, NULL, 'Connexion réussie', '127.0.0.1', NULL, '2026-11-26 07:58:42');
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `subject_type`, `subject_id`, `description`, `ip`, `user_agent`, `created_at`) VALUES (2, 1, 'create', NULL, NULL, 'Le film « Code Akwaba » a été créé', '127.0.0.1', NULL, '2026-11-26 08:38:42');
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `subject_type`, `subject_id`, `description`, `ip`, `user_agent`, `created_at`) VALUES (3, 1, 'update', NULL, NULL, 'Casting de « Nuit Blanche à Treichville » mis à jour', '127.0.0.1', NULL, '2026-11-26 09:58:42');
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `subject_type`, `subject_id`, `description`, `ip`, `user_agent`, `created_at`) VALUES (4, 1, 'security', NULL, NULL, 'Double authentification activée', '127.0.0.1', NULL, '2026-11-26 11:28:42');
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `subject_type`, `subject_id`, `description`, `ip`, `user_agent`, `created_at`) VALUES (5, 1, 'create', NULL, NULL, 'Le contrat « CTR-2026-0001 » a été créé', '127.0.0.1', NULL, '2026-11-26 12:18:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (1, 1, 2, 'contrat', 'Le contrat « CTR-2026-0004 » a été modifié', 'Statut : Signé → En cours · par Awa Koné', '/admin/contrats/4', 'file-text', 'success', NULL, '2026-11-26 12:46:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (2, 1, 2, 'casting', 'Casting de « Nuit Blanche à Treichville » : Prisca ADJOVI rejoint la distribution', 'Rôle : Nina (Second rôle) · par Awa Koné', '/admin/films/2?tab=casting', 'star', 'warning', NULL, '2026-11-26 12:13:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (3, 1, 3, 'scene', 'La scène « Scène 3 — Le marché s\'éveille » a été ajoutée', 'par Yao Kouassi', '/admin/scenes', 'video', 'info', NULL, '2026-11-26 10:38:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (4, 1, NULL, 'securite', 'Nouvelle connexion à votre compte', 'Depuis l\'adresse 192.168.1.24 (précédente : 127.0.0.1). Si ce n\'était pas vous, changez votre mot de passe.', '/admin/profil?tab=securite', 'shield', 'danger', '2026-11-26 11:58:42', '2026-11-26 07:58:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (5, 1, 4, 'personne', 'Le technicien « Kader TANOH » a été ajouté', 'par Mariam Traoré', '/admin/techniciens', 'users', 'info', '2026-11-25 13:38:42', '2026-11-25 11:58:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (6, 1, 2, 'film', 'Le film « Code Akwaba » a été ajouté', 'par Awa Koné', '/admin/films/13', 'film', 'primary', '2026-11-24 14:18:42', '2026-11-24 12:38:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (7, 2, 1, 'compte', 'Bienvenue sur CinéGest', 'Votre compte a été créé. Pensez à changer votre mot de passe et à activer la double authentification.', '/admin/profil?tab=securite', 'user', 'primary', NULL, '2026-11-23 18:18:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (8, 2, 4, 'contrat', 'Le contrat « CTR-2026-0021 » a été ajouté', 'Signataire : Moussa DIALLO · par Mariam Traoré', '/admin/contrats/21', 'file-text', 'success', NULL, '2026-11-26 11:28:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (9, 3, 2, 'film', 'Le film « Étoile de Bassam » a été modifié', 'par Awa Koné', '/admin/films/11', 'film', 'primary', NULL, '2026-11-26 09:38:42');
INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `type`, `title`, `body`, `url`, `icon`, `color`, `read_at`, `created_at`) VALUES (10, 4, 2, 'contrat', 'Le contrat « CTR-2026-0004 » a été modifié', 'Statut : Signé → En cours · par Awa Koné', '/admin/contrats/4', 'file-text', 'success', NULL, '2026-11-26 12:46:42');

SET FOREIGN_KEY_CHECKS = 1;
