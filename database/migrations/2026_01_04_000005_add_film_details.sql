-- ==========================================================
--  Fiches films complètes : thèmes du film et description de chaque personnage
-- ==========================================================

ALTER TABLE films ADD COLUMN themes VARCHAR(255) NULL AFTER synopsis;
ALTER TABLE jouer ADD COLUMN description_personnage TEXT NULL AFTER type_role;
