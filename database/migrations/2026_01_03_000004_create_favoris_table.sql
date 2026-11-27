-- ==========================================================
--  Favoris des membres (films et acteurs) — espace utilisateur du site public
-- ==========================================================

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
