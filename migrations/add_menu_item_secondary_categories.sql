-- Add secondary menu placements without changing an item's main category.

SET @db_name := DATABASE();

SET @column_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'menu_items'
      AND COLUMN_NAME = 'include_in_recommended'
);
SET @sql := IF(
    @column_exists = 0,
    'ALTER TABLE menu_items ADD COLUMN include_in_recommended TINYINT(1) NOT NULL DEFAULT 0 AFTER is_spicy',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @column_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'menu_items'
      AND COLUMN_NAME = 'include_in_special_offers'
);
SET @sql := IF(
    @column_exists = 0,
    'ALTER TABLE menu_items ADD COLUMN include_in_special_offers TINYINT(1) NOT NULL DEFAULT 0 AFTER include_in_recommended',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @index_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = @db_name
      AND TABLE_NAME = 'menu_items'
      AND INDEX_NAME = 'idx_menu_items_secondary_placements'
);
SET @sql := IF(
    @index_exists = 0,
    'ALTER TABLE menu_items ADD INDEX idx_menu_items_secondary_placements (include_in_recommended, include_in_special_offers, status, sort_order)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
