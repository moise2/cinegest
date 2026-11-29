-- ==========================================================
--  Séries : type de production, saisons, épisodes et acteurs par épisode
--  (une série est une production de la table « films » dont le type vaut « serie » ;
--   elle partage le casting, les équipes, les scènes et les contrats des films)
-- ==========================================================

ALTER TABLE films ADD COLUMN type_production VARCHAR(20) NOT NULL DEFAULT 'film' AFTER genre;

UPDATE films SET type_production = 'documentaire' WHERE genre = 'Documentaire';

CREATE TABLE IF NOT EXISTS saisons (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    film_id     INT UNSIGNED NOT NULL,
    numero      SMALLINT UNSIGNED NOT NULL,
    titre       VARCHAR(190) NULL,
    synopsis    TEXT NULL,
    annee       SMALLINT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NULL,
    UNIQUE KEY uq_saison (film_id, numero),
    CONSTRAINT fk_saisons_film FOREIGN KEY (film_id) REFERENCES films (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS episodes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    saison_id       INT UNSIGNED NOT NULL,
    numero          SMALLINT UNSIGNED NOT NULL,
    titre           VARCHAR(190) NOT NULL,
    resume          TEXT NULL,
    duree           SMALLINT UNSIGNED NULL COMMENT 'minutes',
    date_diffusion  DATE NULL,
    realisateur     VARCHAR(150) NULL,
    statut          VARCHAR(20) NOT NULL DEFAULT 'en_ecriture',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NULL,
    UNIQUE KEY uq_episode (saison_id, numero),
    CONSTRAINT fk_episodes_saison FOREIGN KEY (saison_id) REFERENCES saisons (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS episode_acteur (
    episode_id  INT UNSIGNED NOT NULL,
    acteur_id   INT UNSIGNED NOT NULL,
    PRIMARY KEY (episode_id, acteur_id),
    CONSTRAINT fk_epac_episode FOREIGN KEY (episode_id) REFERENCES episodes (id) ON DELETE CASCADE,
    CONSTRAINT fk_epac_acteur FOREIGN KEY (acteur_id) REFERENCES acteurs (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
