-- ThaiFoon Page Content Manager migration
-- Safe for existing MySQL / MariaDB installations. Existing rows are preserved.

DELIMITER $$

DROP PROCEDURE IF EXISTS thaifoon_update_page_sections_shopify_style$$
CREATE PROCEDURE thaifoon_update_page_sections_shopify_style()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'page_sections' AND COLUMN_NAME = 'admin_label') THEN
        ALTER TABLE page_sections ADD COLUMN admin_label VARCHAR(190) NULL AFTER section_key;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'page_sections' AND COLUMN_NAME = 'desktop_image') THEN
        ALTER TABLE page_sections ADD COLUMN desktop_image VARCHAR(255) NULL AFTER image;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'page_sections' AND COLUMN_NAME = 'mobile_image') THEN
        ALTER TABLE page_sections ADD COLUMN mobile_image VARCHAR(255) NULL AFTER desktop_image;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'page_sections' AND COLUMN_NAME = 'image_alt_en') THEN
        ALTER TABLE page_sections ADD COLUMN image_alt_en VARCHAR(255) NULL AFTER mobile_image;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'page_sections' AND COLUMN_NAME = 'image_alt_ar') THEN
        ALTER TABLE page_sections ADD COLUMN image_alt_ar VARCHAR(255) NULL AFTER image_alt_en;
    END IF;

    UPDATE page_sections
       SET desktop_image = image
     WHERE (desktop_image IS NULL OR desktop_image = '')
       AND image IS NOT NULL AND image <> '';

    IF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'page_sections' AND COLUMN_NAME = 'image_mobile') THEN
        UPDATE page_sections
           SET mobile_image = image_mobile
         WHERE (mobile_image IS NULL OR mobile_image = '')
           AND image_mobile IS NOT NULL AND image_mobile <> '';
    END IF;

    UPDATE page_sections
       SET admin_label = CONCAT(UPPER(LEFT(REPLACE(section_key, '_', ' '), 1)), SUBSTRING(REPLACE(section_key, '_', ' '), 2), ' Section')
     WHERE admin_label IS NULL OR admin_label = '';
END$$

CALL thaifoon_update_page_sections_shopify_style()$$
DROP PROCEDURE thaifoon_update_page_sections_shopify_style$$

DELIMITER ;
