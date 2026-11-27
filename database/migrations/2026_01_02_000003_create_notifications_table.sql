-- ==========================================================
--  Notifications internes du back-office
-- ==========================================================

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
