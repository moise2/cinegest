-- ==========================================================
--  Notes du public (1 à 5 étoiles) sur les productions sorties
--  Une note par utilisateur et par production, modifiable.
-- ==========================================================

CREATE TABLE IF NOT EXISTS notes (
    user_id     INT UNSIGNED     NOT NULL,
    film_id     INT UNSIGNED     NOT NULL,
    note        TINYINT UNSIGNED NOT NULL,
    created_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME         NULL,
    PRIMARY KEY (user_id, film_id),
    KEY idx_notes_film (film_id),
    CONSTRAINT fk_notes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_notes_film FOREIGN KEY (film_id) REFERENCES films (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
