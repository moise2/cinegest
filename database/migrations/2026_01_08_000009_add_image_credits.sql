-- ==========================================================
--  Crédits des images (photos libres utilisées pour les affiches et les lieux)
-- ==========================================================

ALTER TABLE films ADD COLUMN affiche_credit VARCHAR(255) NULL AFTER affiche;
ALTER TABLE films ADD COLUMN accroche VARCHAR(190) NULL AFTER themes;
ALTER TABLE lieux_tournage ADD COLUMN image_credit VARCHAR(255) NULL AFTER image;
