-- Add an admin-controlled homepage feature flag for menu categories.
-- Existing categories default to visible so current homepage layout is preserved.

SET @db_name := DATABASE();

SET @has_show_on_homepage := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'menu_categories'
      AND COLUMN_NAME = 'show_on_homepage'
);

SET @add_show_on_homepage := IF(
    @has_show_on_homepage = 0,
    'ALTER TABLE menu_categories ADD COLUMN show_on_homepage TINYINT(1) NOT NULL DEFAULT 1 AFTER sort_order',
    'SELECT 1'
);
PREPARE stmt FROM @add_show_on_homepage;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE menu_categories
SET show_on_homepage = 1
WHERE show_on_homepage IS NULL;

SET @has_homepage_index := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'menu_categories'
      AND INDEX_NAME = 'idx_menu_categories_homepage'
);

SET @add_homepage_index := IF(
    @has_homepage_index = 0,
    'ALTER TABLE menu_categories ADD INDEX idx_menu_categories_homepage (status, show_on_homepage, sort_order)',
    'SELECT 1'
);
PREPARE stmt FROM @add_homepage_index;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
