-- ==========================================================
--  Gestion des utilisateurs simplifiée : 7 tables → 3
--  (users, roles, activity_logs), mêmes fonctionnalités.
--
--  - user_role       → users.role_id       (un rôle par compte, clé étrangère)
--  - permissions     → catalogue défini dans le code (modules × actions)
--  - role_permission → roles.permissions   (liste JSON des droits du rôle)
--  - login_attempts  → activity_logs        (les échecs y sont déjà journalisés)
--  - news_seen       → users.news_seen      (actualités déjà consultées)
-- ==========================================================

ALTER TABLE users
    ADD COLUMN role_id INT UNSIGNED NULL AFTER email,
    ADD COLUMN news_seen TEXT NULL AFTER last_login_ip,
    ADD KEY idx_users_role (role_id),
    ADD CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE SET NULL;

ALTER TABLE roles
    ADD COLUMN permissions JSON NULL AFTER color;

-- Reprise des données existantes
UPDATE users u
   SET u.role_id = (SELECT MIN(ur.role_id) FROM user_role ur WHERE ur.user_id = u.id);

UPDATE roles r
   SET r.permissions = (SELECT JSON_ARRAYAGG(p.slug)
                          FROM role_permission rp JOIN permissions p ON p.id = rp.permission_id
                         WHERE rp.role_id = r.id);

UPDATE roles SET permissions = JSON_ARRAY() WHERE permissions IS NULL;

UPDATE users u
   SET u.news_seen = (SELECT GROUP_CONCAT(ns.item_key ORDER BY ns.seen_at SEPARATOR '.')
                        FROM news_seen ns WHERE ns.user_id = u.id);

-- Tables devenues inutiles
DROP TABLE IF EXISTS role_permission;
DROP TABLE IF EXISTS user_role;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS news_seen;
