SET @db_name := DATABASE();

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='page_sections' AND COLUMN_NAME='icon_id'),
    'SELECT 1',
    'ALTER TABLE page_sections ADD COLUMN icon_id BIGINT UNSIGNED NULL AFTER icon_mobile'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='page_sections' AND COLUMN_NAME='icon_position'),
    'SELECT 1',
    "ALTER TABLE page_sections ADD COLUMN icon_position ENUM('before_title','after_title','divider','card_icon','background_accent') NOT NULL DEFAULT 'card_icon' AFTER icon_id"
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='page_sections' AND COLUMN_NAME='icon_size_desktop'),
    'SELECT 1',
    'ALTER TABLE page_sections ADD COLUMN icon_size_desktop VARCHAR(32) NULL AFTER icon_position'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='page_sections' AND COLUMN_NAME='icon_size_tablet'),
    'SELECT 1',
    'ALTER TABLE page_sections ADD COLUMN icon_size_tablet VARCHAR(32) NULL AFTER icon_size_desktop'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='page_sections' AND COLUMN_NAME='icon_size_mobile'),
    'SELECT 1',
    'ALTER TABLE page_sections ADD COLUMN icon_size_mobile VARCHAR(32) NULL AFTER icon_size_tablet'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='menu_categories' AND COLUMN_NAME='icon_id'),
    'SELECT 1',
    'ALTER TABLE menu_categories ADD COLUMN icon_id BIGINT UNSIGNED NULL AFTER image_mobile'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='menu_categories' AND COLUMN_NAME='icon_image'),
    'SELECT 1',
    'ALTER TABLE menu_categories ADD COLUMN icon_image VARCHAR(255) NULL AFTER icon_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='menu_categories' AND COLUMN_NAME='icon_size_desktop'),
    'SELECT 1',
    'ALTER TABLE menu_categories ADD COLUMN icon_size_desktop VARCHAR(32) NULL AFTER icon_image'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='menu_categories' AND COLUMN_NAME='icon_size_tablet'),
    'SELECT 1',
    'ALTER TABLE menu_categories ADD COLUMN icon_size_tablet VARCHAR(32) NULL AFTER icon_size_desktop'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='menu_categories' AND COLUMN_NAME='icon_size_mobile'),
    'SELECT 1',
    'ALTER TABLE menu_categories ADD COLUMN icon_size_mobile VARCHAR(32) NULL AFTER icon_size_tablet'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
