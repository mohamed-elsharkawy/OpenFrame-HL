-- ---------------------------------------------------------------------------
-- OpenFrame HL 2.1 - migration 2026-12-07
-- Aligns `opf_modules` and `opf_departments` with the current runtime schema.
--
-- The application upgrades these tables automatically at runtime
-- (includes/modules.php and of_departments_schema_ensure() in
-- includes/engine.php); this file applies the same changes to an existing
-- database in one step. It is additive and idempotent - nothing is dropped
-- and no data is lost. Run it with:
--
--     mysql -u root -p openframe_hl < migrations/2026-12-07_align_modules_departments.sql
-- ---------------------------------------------------------------------------

SET @db = DATABASE();

-- opf_modules.group_name_ar ------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_modules' AND COLUMN_NAME = 'group_name_ar') = 0,
              'ALTER TABLE `opf_modules` ADD COLUMN `group_name_ar` VARCHAR(120) NULL',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_modules.menu ---------------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_modules' AND COLUMN_NAME = 'menu') = 0,
              'ALTER TABLE `opf_modules` ADD COLUMN `menu` TINYINT(1) NULL',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_modules.submenu ------------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_modules' AND COLUMN_NAME = 'submenu') = 0,
              'ALTER TABLE `opf_modules` ADD COLUMN `submenu` TINYINT(1) NULL',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_modules.version ------------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_modules' AND COLUMN_NAME = 'version') = 0,
              'ALTER TABLE `opf_modules` ADD COLUMN `version` VARCHAR(20) NULL',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_modules.author -------------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_modules' AND COLUMN_NAME = 'author') = 0,
              'ALTER TABLE `opf_modules` ADD COLUMN `author` VARCHAR(255) NULL',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_modules.description_ar ----------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_modules' AND COLUMN_NAME = 'description_ar') = 0,
              'ALTER TABLE `opf_modules` ADD COLUMN `description_ar` TEXT NULL',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_departments.code -----------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_departments' AND COLUMN_NAME = 'code') = 0,
              'ALTER TABLE `opf_departments` ADD COLUMN `code` CHAR(3) NULL',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_departments.parent_id ------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_departments' AND COLUMN_NAME = 'parent_id') = 0,
              'ALTER TABLE `opf_departments` ADD COLUMN `parent_id` INT UNSIGNED NULL',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_departments.uq_code --------------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_departments' AND INDEX_NAME = 'uq_code') = 0,
              'ALTER TABLE `opf_departments` ADD UNIQUE KEY `uq_code` (`code`)',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- opf_departments.idx_parent ----------------------------------------------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'opf_departments' AND INDEX_NAME = 'idx_parent') = 0,
              'ALTER TABLE `opf_departments` ADD KEY `idx_parent` (`parent_id`)',
              'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
