-- ==========================================================
--  Actualités du site déjà consultées, par utilisateur connecté
--  (les visiteurs non connectés sont suivis par un cookie)
-- ==========================================================

CREATE TABLE IF NOT EXISTS news_seen (
    user_id   INT UNSIGNED NOT NULL,
    item_key  VARCHAR(40)  NOT NULL,
    seen_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, item_key),
    CONSTRAINT fk_news_seen_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
