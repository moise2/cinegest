-- ==========================================================
--  Domaine métier — traduction du MCD « Gestion cinématographique »
--
--  FILM (1,n) composer (1,1) SCENE
--  SCENE (1,1) se_derouler (0,n) LIEU_TOURNAGE
--  FILM (0,n) jouer (1,n) ACTEUR          [nom_personnage, type_role]
--  SCENE (0,n) apparaitre (0,n) ACTEUR
--  TECHNICIEN (1,1) appartenir (1,n) EQUIPE_TECHNIQUE
--  EQUIPE_TECHNIQUE (0,n) travailler_sur (1,n) FILM
--  CONTRAT (1,1) concerner FILM ; signé par un ACTEUR (0,1) OU engagé par un TECHNICIEN (0,1)
-- ==========================================================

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

-- Association « jouer » (FILM ⟷ ACTEUR)
CREATE TABLE IF NOT EXISTS jouer (
    film_id         INT UNSIGNED NOT NULL,
    acteur_id       INT UNSIGNED NOT NULL,
    nom_personnage  VARCHAR(150) NOT NULL,
    type_role       ENUM('principal','secondaire','figuration','cameo','voix') NOT NULL DEFAULT 'secondaire',
    PRIMARY KEY (film_id, acteur_id),
    CONSTRAINT fk_jouer_film FOREIGN KEY (film_id) REFERENCES films (id) ON DELETE CASCADE,
    CONSTRAINT fk_jouer_acteur FOREIGN KEY (acteur_id) REFERENCES acteurs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Association « apparaitre » (SCENE ⟷ ACTEUR)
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

-- Association « travailler_sur » (EQUIPE_TECHNIQUE ⟷ FILM)
CREATE TABLE IF NOT EXISTS travailler_sur (
    equipe_id  INT UNSIGNED NOT NULL,
    film_id    INT UNSIGNED NOT NULL,
    PRIMARY KEY (equipe_id, film_id),
    CONSTRAINT fk_ts_equipe FOREIGN KEY (equipe_id) REFERENCES equipes_techniques (id) ON DELETE CASCADE,
    CONSTRAINT fk_ts_film FOREIGN KEY (film_id) REFERENCES films (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contrat : concerne un film ; signé soit par un acteur, soit par un technicien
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
