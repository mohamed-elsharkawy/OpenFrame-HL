<?php
/**
 * OpenFrame — Business & Workflow Engine (bootstrap + installer)
 * --------------------------------------------------------------
 * Loads the reusable business management and workflow services and
 * installs the engine tables on first use (idempotent — CREATE TABLE
 * IF NOT EXISTS only, never alters or drops existing tables).
 *
 * Modules:    require_once OPENFRAME_PATH . '/includes/engine.php';
 * Cron:       include it, call of_engine_ensure(), then the cron tasks.
 *
 * Requires:   config.php, helpers.php, db.php (loaded by index.php/cron).
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

define('OF_ENGINE_VERSION', '1.0.0');

/* Engine component includes (plain-function services). Order matters only
 * for function availability; all cross-references are resolved at call time. */
require_once __DIR__ . '/rules.php';
require_once __DIR__ . '/events.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/business.php';
require_once __DIR__ . '/workflow.php';
require_once __DIR__ . '/workflow_runtime.php';
require_once __DIR__ . '/demo_data.php';

/* ------------------------------------------------------------------
 * Logical engine tables (DB_PREFIX is applied by the installer)
 * ------------------------------------------------------------------ */
function of_engine_tables()
{
    return array(
        'business_entity_types', 'business_entity_fields', 'business_statuses',
        'business_records', 'business_field_values', 'business_relationship_types',
        'business_relationships', 'business_attachments', 'business_comments',
        'business_tags', 'business_record_tags',
        'workflow_definitions', 'workflow_versions', 'workflow_triggers',
        'workflow_instances', 'workflow_step_executions', 'workflow_tasks',
        'workflow_task_actions', 'workflow_events', 'workflow_logs',
        'audit_logs', 'notification_queue',
        'module_builder_modules', 'module_builder_entities', 'module_builder_fields',
        'module_builder_forms', 'module_builder_form_fields', 'module_builder_lists',
        'module_builder_relationships', 'module_builder_generated',
        'departments', 'department_members', 'permission_profiles', 'permission_assignments',
        'settings', 'delegations',
    );
}

/**
 * CREATE TABLE statements for the whole engine (prefixed).
 * MySQL 5.7+ / MariaDB 10.3+ compatible: no CHECK constraints, no JSON
 * columns (LONGTEXT instead), no window functions at query time.
 *
 * @return array<string>
 */
function of_engine_schema_sql()
{
    $p = DB_PREFIX;

    return array(

        "CREATE TABLE IF NOT EXISTS `{$p}business_entity_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `description_en` TEXT NULL,
  `description_ar` TEXT NULL,
  `icon` VARCHAR(60) NOT NULL DEFAULT 'bi-folder',
  `ref_prefix` VARCHAR(20) NOT NULL DEFAULT 'REC',
  `last_ref_seq` INT UNSIGNED NOT NULL DEFAULT 0,
  `access_mode` ENUM('all','restricted') NOT NULL DEFAULT 'all',
  `allow_comments` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_attachments` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_tags` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_entity_fields` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type_id` INT UNSIGNED NOT NULL,
  `field_key` VARCHAR(60) NOT NULL,
  `label_en` VARCHAR(120) NOT NULL,
  `label_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `field_type` VARCHAR(30) NOT NULL DEFAULT 'text',
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `default_value` TEXT NULL,
  `placeholder_en` VARCHAR(200) NULL,
  `placeholder_ar` VARCHAR(200) NULL,
  `options` LONGTEXT NULL,
  `validation` LONGTEXT NULL,
  `min_value` DECIMAL(20,4) NULL,
  `max_value` DECIMAL(20,4) NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  `is_editable` TINYINT(1) NOT NULL DEFAULT 1,
  `is_searchable` TINYINT(1) NOT NULL DEFAULT 1,
  `conditional_visibility` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `entity_field` (`entity_type_id`,`field_key`),
  KEY `entity_type_id` (`entity_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_statuses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type_id` INT UNSIGNED NULL,
  `status_key` VARCHAR(40) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `badge_class` VARCHAR(40) NOT NULL DEFAULT 'secondary',
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `is_terminal` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `entity_status` (`entity_type_id`,`status_key`),
  KEY `entity_type_id` (`entity_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type_id` INT UNSIGNED NOT NULL,
  `ref_number` VARCHAR(40) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `status_key` VARCHAR(40) NOT NULL DEFAULT 'draft',
  `created_by` INT UNSIGNED NULL,
  `assigned_to` INT UNSIGNED NULL,
  `workflow_instance_id` INT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `archived_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `entity_ref` (`entity_type_id`,`ref_number`),
  KEY `entity_status` (`entity_type_id`,`status_key`),
  KEY `entity_created` (`entity_type_id`,`created_at`),
  KEY `assigned_to` (`assigned_to`),
  KEY `workflow_instance_id` (`workflow_instance_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_field_values` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `record_id` INT UNSIGNED NOT NULL,
  `field_id` INT UNSIGNED NOT NULL,
  `value` LONGTEXT NULL,
  `value_number` DECIMAL(20,4) NULL,
  `value_date` DATETIME NULL,
  `value_ref` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `record_field` (`record_id`,`field_id`),
  KEY `field_id` (`field_id`),
  KEY `value_number` (`value_number`),
  KEY `value_date` (`value_date`),
  KEY `value_ref` (`value_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_relationship_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `source_entity_type_id` INT UNSIGNED NOT NULL,
  `target_entity_type_id` INT UNSIGNED NOT NULL,
  `rel_type` ENUM('one_to_one','one_to_many','many_to_many') NOT NULL DEFAULT 'one_to_many',
  `label_en` VARCHAR(120) NULL,
  `label_ar` VARCHAR(120) NULL,
  `reverse_label_en` VARCHAR(120) NULL,
  `reverse_label_ar` VARCHAR(120) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `source_entity_type_id` (`source_entity_type_id`),
  KEY `target_entity_type_id` (`target_entity_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_relationships` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `relationship_type_id` INT UNSIGNED NOT NULL,
  `source_record_id` INT UNSIGNED NOT NULL,
  `target_record_id` INT UNSIGNED NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rel_src_tgt` (`relationship_type_id`,`source_record_id`,`target_record_id`),
  KEY `source_record_id` (`source_record_id`),
  KEY `target_record_id` (`target_record_id`),
  KEY `relationship_type_id` (`relationship_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_attachments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `record_id` INT UNSIGNED NOT NULL,
  `stored_name` VARCHAR(80) NOT NULL,
  `original_name` VARCHAR(200) NOT NULL,
  `mime` VARCHAR(120) NULL,
  `size` INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` INT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stored_name` (`stored_name`),
  KEY `record_id` (`record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `record_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `body` TEXT NOT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `record_id` (`record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_tags` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}business_record_tags` (
  `record_id` INT UNSIGNED NOT NULL,
  `tag_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`record_id`,`tag_id`),
  KEY `tag_id` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_definitions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `description_en` TEXT NULL,
  `description_ar` TEXT NULL,
  `module` VARCHAR(60) NULL,
  `entity_type_id` INT UNSIGNED NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `entity_type_id` (`entity_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_versions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `workflow_id` INT UNSIGNED NOT NULL,
  `version` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `definition` LONGTEXT NULL,
  `published_by` INT UNSIGNED NULL,
  `published_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `workflow_version` (`workflow_id`,`version`),
  KEY `workflow_id` (`workflow_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_triggers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `workflow_id` INT UNSIGNED NOT NULL,
  `event` VARCHAR(80) NOT NULL,
  `filters` LONGTEXT NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `workflow_id` (`workflow_id`),
  KEY `event` (`event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_instances` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `workflow_id` INT UNSIGNED NOT NULL,
  `version_id` INT UNSIGNED NOT NULL,
  `entity_type_id` INT UNSIGNED NULL,
  `record_id` INT UNSIGNED NULL,
  `status` ENUM('running','waiting','completed','rejected','cancelled','failed','suspended') NOT NULL DEFAULT 'running',
  `variables` LONGTEXT NULL,
  `started_by` INT UNSIGNED NULL,
  `started_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  `completed_at` DATETIME NULL,
  `cancelled_by` INT UNSIGNED NULL,
  `cancel_reason` TEXT NULL,
  PRIMARY KEY (`id`),
  KEY `workflow_id` (`workflow_id`),
  KEY `version_id` (`version_id`),
  KEY `record_id` (`record_id`),
  KEY `status` (`status`,`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_step_executions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id` INT UNSIGNED NOT NULL,
  `step_key` VARCHAR(60) NOT NULL,
  `step_type` VARCHAR(30) NOT NULL DEFAULT '',
  `status` ENUM('pending','active','completed','skipped','failed','waiting') NOT NULL DEFAULT 'pending',
  `entered_at` DATETIME NULL,
  `exited_at` DATETIME NULL,
  `data` LONGTEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `instance_step` (`instance_id`,`step_key`),
  KEY `instance_id` (`instance_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_tasks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id` INT UNSIGNED NOT NULL,
  `step_execution_id` INT UNSIGNED NULL,
  `task_type` ENUM('approval','review','assignment','input') NOT NULL DEFAULT 'approval',
  `title_en` VARCHAR(200) NOT NULL DEFAULT '',
  `title_ar` VARCHAR(200) NOT NULL DEFAULT '',
  `description` TEXT NULL,
  `assignee_type` VARCHAR(20) NOT NULL DEFAULT 'user',
  `assignee_value` VARCHAR(120) NULL,
  `assigned_user_id` INT UNSIGNED NULL,
  `assigned_by` INT UNSIGNED NULL,
  `status` ENUM('pending','approved','rejected','returned','completed','cancelled','delegated','expired') NOT NULL DEFAULT 'pending',
  `priority` TINYINT NOT NULL DEFAULT 0,
  `due_at` DATETIME NULL,
  `completed_at` DATETIME NULL,
  `completed_by` INT UNSIGNED NULL,
  `result` VARCHAR(40) NULL,
  `comment` TEXT NULL,
  `parent_task_id` INT UNSIGNED NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `assigned_user` (`assigned_user_id`,`status`),
  KEY `instance_id` (`instance_id`),
  KEY `step_execution_id` (`step_execution_id`),
  KEY `due_at` (`status`,`due_at`),
  KEY `parent_task_id` (`parent_task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_task_actions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `action` ENUM('approve','reject','return','info_request','delegate','reassign','escalate','cancel','skip','complete') NOT NULL,
  `comment` TEXT NULL,
  `data` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event` VARCHAR(80) NOT NULL,
  `payload` LONGTEXT NULL,
  `status` ENUM('pending','processed','failed') NOT NULL DEFAULT 'pending',
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `last_error` TEXT NULL,
  `processed_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `event` (`event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}workflow_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `instance_id` INT UNSIGNED NULL,
  `level` ENUM('debug','info','warning','error') NOT NULL DEFAULT 'info',
  `message` TEXT NULL,
  `data` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `instance_id` (`instance_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_type` VARCHAR(40) NOT NULL,
  `subject_id` INT UNSIGNED NULL,
  `entity_type_id` INT UNSIGNED NULL,
  `record_id` INT UNSIGNED NULL,
  `instance_id` INT UNSIGNED NULL,
  `task_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(40) NOT NULL,
  `message` TEXT NULL,
  `old_state` LONGTEXT NULL,
  `new_state` LONGTEXT NULL,
  `details` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `subject` (`subject_type`,`subject_id`),
  KEY `record_id` (`record_id`),
  KEY `instance_id` (`instance_id`),
  KEY `task_id` (`task_id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}notification_queue` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `channel` VARCHAR(20) NOT NULL DEFAULT 'in_app',
  `type` VARCHAR(60) NOT NULL DEFAULT '',
  `title_en` VARCHAR(200) NOT NULL DEFAULT '',
  `title_ar` VARCHAR(200) NOT NULL DEFAULT '',
  `message_en` TEXT NULL,
  `message_ar` TEXT NULL,
  `data` LONGTEXT NULL,
  `status` ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `read_at` DATETIME NULL,
  `sent_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `user_status` (`user_id`,`status`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}module_builder_modules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(100) NOT NULL,
  `name_en` VARCHAR(255) NOT NULL,
  `name_ar` VARCHAR(255) NOT NULL DEFAULT '',
  `description_en` TEXT NULL,
  `description_ar` TEXT NULL,
  `icon` VARCHAR(100) NOT NULL DEFAULT 'bi-build-square',
  `version` VARCHAR(20) NOT NULL DEFAULT '1.0.0',
  `author` VARCHAR(255) NOT NULL DEFAULT 'OpenFrame',
  `enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `group_en` VARCHAR(100) NOT NULL DEFAULT 'Development',
  `group_ar` VARCHAR(100) NOT NULL DEFAULT 'التطوير',
  `menu` TINYINT(1) NOT NULL DEFAULT 1,
  `submenu` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}module_builder_entities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module_slug` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `name_en` VARCHAR(255) NOT NULL,
  `name_ar` VARCHAR(255) NOT NULL DEFAULT '',
  `description_en` TEXT NULL,
  `description_ar` TEXT NULL,
  `icon` VARCHAR(100) NOT NULL DEFAULT 'bi-box',
  `color` VARCHAR(7) NOT NULL DEFAULT '#6c757d',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_module_slug` (`module_slug`, `slug`),
  KEY `idx_module` (`module_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}module_builder_fields` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_slug` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `name_en` VARCHAR(255) NOT NULL,
  `name_ar` VARCHAR(255) NOT NULL DEFAULT '',
  `field_type` VARCHAR(50) NOT NULL DEFAULT 'text',
  `db_column` VARCHAR(100) NOT NULL,
  `required` TINYINT(1) NOT NULL DEFAULT 0,
  `default_value` TEXT NULL,
  `validation` TEXT NULL,
  `options_json` TEXT NULL,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  `show_in_form` TINYINT(1) NOT NULL DEFAULT 1,
  `is_searchable` TINYINT(1) NOT NULL DEFAULT 1,
  `is_filterable` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `help_text_en` TEXT NULL,
  `help_text_ar` TEXT NULL,
  `placeholder_en` VARCHAR(255) NULL,
  `placeholder_ar` VARCHAR(255) NULL,
  `min_value` DECIMAL(20,4) NULL,
  `max_value` DECIMAL(20,4) NULL,
  `decimal_places` INT NOT NULL DEFAULT 2,
  `date_format` VARCHAR(50) NULL,
  `relation_entity` VARCHAR(200) NULL,
  `relation_field` VARCHAR(100) NULL,
  `formula_expression` TEXT NULL,
  `depends_on` VARCHAR(200) NULL,
  `show_conditions` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_entity_slug` (`entity_slug`, `slug`),
  KEY `idx_entity` (`entity_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}module_builder_forms` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_id` INT UNSIGNED NOT NULL,
  `form_type` ENUM('create','edit','view') NOT NULL DEFAULT 'create',
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_entity` (`entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}module_builder_form_fields` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `form_id` INT UNSIGNED NOT NULL,
  `field_slug` VARCHAR(100) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_form` (`form_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}module_builder_lists` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `column_order` LONGTEXT NULL,
  `visible_column_ids` LONGTEXT NULL,
  `default_sort` VARCHAR(100) NULL,
  `page_size` INT NOT NULL DEFAULT 20,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_entity` (`entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}module_builder_relationships` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_entity` VARCHAR(200) NOT NULL,
  `target_entity` VARCHAR(200) NOT NULL,
  `relationship_type` ENUM('one_to_one','one_to_many','many_to_one','many_to_many') NOT NULL DEFAULT 'one_to_many',
  `foreign_key` VARCHAR(100) NULL,
  `junction_table` VARCHAR(100) NULL,
  `delete_behavior` ENUM('cascade','set_null','restrict') NOT NULL DEFAULT 'cascade',
  `update_behavior` ENUM('cascade','set_null','restrict') NOT NULL DEFAULT 'cascade',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_source_target` (`source_entity`, `target_entity`),
  KEY `idx_source` (`source_entity`),
  KEY `idx_target` (`target_entity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}module_builder_generated` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module_slug` VARCHAR(60) NOT NULL,
  `metadata` LONGTEXT NOT NULL,
  `mode` ENUM('runtime','codegen') NOT NULL DEFAULT 'runtime',
  `generated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_module_slug` (`module_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `code` CHAR(3) NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `parent_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`),
  UNIQUE KEY `uq_code` (`code`),
  KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}department_members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member` (`department_id`, `user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}permission_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `description_en` TEXT NULL,
  `description_ar` TEXT NULL,
  `permissions` LONGTEXT NULL,
  `module_permissions` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}permission_assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `profile_id` INT UNSIGNED NOT NULL,
  `assignee_type` ENUM('user','department') NOT NULL DEFAULT 'user',
  `assignee_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_assignee` (`profile_id`, `assignee_type`, `assignee_id`),
  KEY `idx_profile` (`profile_id`),
  KEY `idx_assignee` (`assignee_type`, `assignee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` LONGTEXT NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}delegations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `delegator_id` INT UNSIGNED NOT NULL,
  `delegatee_id` INT UNSIGNED NOT NULL,
  `status` ENUM('active','ended') NOT NULL DEFAULT 'active',
  `reason` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ended_at` DATETIME NULL,
  `ended_by` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  KEY `idx_delegator` (`delegator_id`, `status`),
  KEY `idx_delegatee` (`delegatee_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    );
}

/**
 * TRUE when the engine tables are installed.
 *
 * The first and last entries of of_engine_tables() are checked: new
 * tables are appended to that list, so the last one marks the newest
 * schema. When it is missing, of_engine_ensure() re-runs the installer
 * (CREATE TABLE IF NOT EXISTS only - existing tables are never touched).
 *
 * @return bool
 */
function of_engine_installed()
{
    $tables = of_engine_tables();

    // All engine tables must exist for the schema to be "installed".
    // (Fast check first: first and last tables, then a full scan.)
    if (!db_table_exists($tables[0]) || !db_table_exists(end($tables))) {
        return false;
    }

    foreach ($tables as $table) {
        if (!db_table_exists($table)) {
            return false;
        }
    }

    return true;
}

/**
 * Install (or update) the engine schema. Idempotent and safe — only
 * CREATE TABLE IF NOT EXISTS is executed, so existing data is never touched.
 *
 * @return int  number of statements executed
 */
function of_engine_install()
{
    $count = 0;
    foreach (of_engine_schema_sql() as $sql) {
        db_exec($sql);
        $count++;
    }
    return $count;
}

/**
 * Ensure the engine schema exists (call before using any engine service).
 *
 * @return void
 */
function of_engine_ensure()
{
    if (!of_engine_installed()) {
        of_engine_install();
    }

    // Seed demo data on fresh installations (idempotent, runs once).
    of_demo_data_ensure();
}

/* ------------------------------------------------------------------
 * Module Builder schema upgrade (additive, idempotent)
 * ------------------------------------------------------------------ */

/**
 * TRUE when a column exists on a (logical, unprefixed) table.
 *
 * @param string $table
 * @param string $column
 * @return bool
 */
function of_db_column_exists($table, $column)
{
    $row = db_row(
        'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        array(DB_NAME, DB_PREFIX . $table, $column)
    );
    return $row !== null && (int) $row['cnt'] > 0;
}

/**
 * Add a column to a (logical, unprefixed) table when it is missing.
 *
 * @param string $table
 * @param string $column
 * @param string $definition  column definition (type + attributes)
 * @return void
 */
function of_db_add_column($table, $column, $definition)
{
    if (!of_db_column_exists($table, $column)) {
        db_exec('ALTER TABLE ' . db_table($table) . ' ADD COLUMN `' . $column . '` ' . $definition);
    }
}

/**
 * Bring the Module Builder tables up to the current schema.
 *
 * Older OpenFrame installs may hold an earlier shape of the Module
 * Builder tables, so CREATE TABLE IF NOT EXISTS alone is not enough.
 * This is additive and idempotent: missing tables are created, legacy
 * columns are renamed (data preserved) and new columns are added.
 * Nothing is dropped.
 *
 * @return void
 */
function of_module_builder_schema_ensure()
{
    // Newest columns are checked before the fast path so later additions
    // always apply to already-upgraded installs (one cheap query each).
    // show_in_form: hidden by default for computed/automated field types.
    if (db_table_exists('module_builder_fields') && !of_db_column_exists('module_builder_fields', 'show_in_form')) {
        of_db_add_column('module_builder_fields', 'show_in_form', 'TINYINT(1) NOT NULL DEFAULT 1');
        db_exec(
            'UPDATE ' . db_table('module_builder_fields')
            . " SET show_in_form = 0 WHERE field_type IN ('formula', 'auto_increment', 'computed')"
        );
    }

    // Fast path: the marker column of the latest schema is present.
    if (db_table_exists('module_builder_generated') && of_db_column_exists('module_builder_modules', 'group_en')) {
        return;
    }

    // 1) Create any missing Module Builder tables.
    foreach (of_engine_schema_sql() as $sql) {
        if (strpos($sql, 'module_builder_') !== false) {
            db_exec($sql);
        }
    }

    // 2) Rename legacy columns to their current names (keeps data).
    if (of_db_column_exists('module_builder_modules', 'description') && !of_db_column_exists('module_builder_modules', 'description_en')) {
        db_exec('ALTER TABLE ' . db_table('module_builder_modules') . ' CHANGE `description` `description_en` TEXT NULL');
    }
    if (of_db_column_exists('module_builder_entities', 'description') && !of_db_column_exists('module_builder_entities', 'description_en')) {
        db_exec('ALTER TABLE ' . db_table('module_builder_entities') . ' CHANGE `description` `description_en` TEXT NULL');
    }
    if (of_db_column_exists('module_builder_fields', 'is_required') && !of_db_column_exists('module_builder_fields', 'required')) {
        db_exec('ALTER TABLE ' . db_table('module_builder_fields') . ' CHANGE `is_required` `required` TINYINT(1) NOT NULL DEFAULT 0');
    }

    // 3) Add current columns when missing.
    $upgrades = array(
        'module_builder_modules' => array(
            'description_ar' => "TEXT NULL",
            'group_en'       => "VARCHAR(100) NOT NULL DEFAULT 'Development'",
            'group_ar'       => "VARCHAR(100) NOT NULL DEFAULT 'التطوير'",
            'menu'           => "TINYINT(1) NOT NULL DEFAULT 1",
            'submenu'        => "TINYINT(1) NOT NULL DEFAULT 1",
        ),
        'module_builder_entities' => array(
            'description_ar' => "TEXT NULL",
            'icon'           => "VARCHAR(100) NOT NULL DEFAULT 'bi-box'",
            'color'          => "VARCHAR(7) NOT NULL DEFAULT '#6c757d'",
        ),
        'module_builder_fields' => array(
            'options_json'      => "TEXT NULL",
            'is_filterable'     => "TINYINT(1) NOT NULL DEFAULT 0",
            'help_text_en'      => "TEXT NULL",
            'help_text_ar'      => "TEXT NULL",
            'decimal_places'    => "INT NOT NULL DEFAULT 2",
            'date_format'       => "VARCHAR(50) NULL",
            'relation_entity'   => "VARCHAR(200) NULL",
            'relation_field'    => "VARCHAR(100) NULL",
            'formula_expression' => "TEXT NULL",
            'depends_on'        => "VARCHAR(200) NULL",
            'show_conditions'   => "TEXT NULL",
        ),
    );

    foreach ($upgrades as $table => $columns) {
        foreach ($columns as $column => $definition) {
            of_db_add_column($table, $column, $definition);
        }
    }
}

/**
 * Bring the Departments table up to date: optional parent, 3-letter code.
 *
 * Additive and idempotent; existing rows get a code derived from their
 * English name. Called by the departments and permissions modules.
 *
 * @return void
 */
function of_departments_schema_ensure()
{
    static $done = false;

    if ($done) {
        return;
    }
    $done = true;

    if (!db_table_exists('departments')) {
        return;
    }

    if (!of_db_column_exists('departments', 'code')) {
        of_db_add_column('departments', 'code', 'CHAR(3) NULL');

        // Backfill codes for existing rows (unique within the table).
        $used = array();
        foreach (db_rows('SELECT id, name_en FROM ' . db_table('departments')) as $row) {
            $base = of_department_code($row['name_en']);
            $code = $base;
            $pool = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            for ($i = 0; isset($used[$code]) && $i < strlen($pool); $i++) {
                $code = substr($base, 0, 2) . $pool[$i];
            }
            $used[$code] = true;
            db_update('departments', array('code' => $code), 'id = ?', array((int) $row['id']));
        }
    }

    of_db_add_column('departments', 'parent_id', 'INT UNSIGNED NULL');

    // Supporting indexes (ignore if they already exist).
    try {
        db_exec('ALTER TABLE ' . db_table('departments') . ' ADD KEY `idx_parent` (`parent_id`)');
    } catch (Throwable $ex) {
        // index already exists
    }
    try {
        db_exec('ALTER TABLE ' . db_table('departments') . ' ADD UNIQUE KEY `uq_code` (`code`)');
    } catch (Throwable $ex) {
        // index already exists
    }
}

/* ------------------------------------------------------------------
 * Bilingual display helper
 * ------------------------------------------------------------------ */

/**
 * Pick the current-language variant of a bilingual row value.
 *
 *   of_localized($type)                         // name_en / name_ar
 *   of_localized($task, 'title_en', 'title_ar') // custom keys
 *   of_localized($field, 'label_en', 'label_ar')
 *
 * Falls back to the English value when the Arabic one is empty.
 *
 * @param array       $row
 * @param string      $enKey
 * @param string      $arKey
 * @param string|null $lang
 * @return string
 */
function of_localized(array $row, $enKey = 'name_en', $arKey = 'name_ar', $lang = null)
{
    $lang = $lang !== null ? $lang : app_session_get('lang', defined('OPENFRAME_DEFAULT_LANG') ? OPENFRAME_DEFAULT_LANG : 'en');
    if ($lang === 'ar' && isset($row[$arKey]) && (string) $row[$arKey] !== '') {
        return (string) $row[$arKey];
    }
    return isset($row[$enKey]) ? (string) $row[$enKey] : '';
}

/**
 * Human-readable label for a standard engine status value
 * (pending, active, completed, rejected, draft, ...).
 *
 * Falls back to a Title Cased version of the raw value when no translation
 * exists, so custom statuses are still readable.
 *
 * @param string $status
 * @return string
 */
function of_status_label($status)
{
    $status = (string) $status;
    if ($status === '') {
        return '';
    }
    $key = 'status.' . $status;
    $label = lang($key, '');
    if ($label !== '' && $label !== $key) {
        return $label;
    }
    return ucfirst(str_replace('_', ' ', $status));
}

/* ------------------------------------------------------------------
 * Permission helper
 * ------------------------------------------------------------------ */

/**
 * Whether a user holds an engine permission.
 *
 * Superadmin bypasses everything. Admin bypasses the standard engine
 * administration permissions. Regular users must hold the permission in
 * their existing `permissions` CSV column (e.g. 'workflow.start').
 *
 * Permission keys: workflow.manage, workflow.publish, workflow.instances.view,
 * workflow.start, workflow.approve, business.entities.manage,
 * business.records.manage, business.records.create, business.audit.view,
 * biz.records.<entity_slug> (restricted entities).
 *
 * @param string $permission
 * @param array|null $user
 * @return bool
 */
function of_user_can($permission, $user = null)
{
    $user = $user !== null ? $user : current_user();
    if (!is_array($user)) {
        return false;
    }
    $level = isset($user['level']) ? $user['level'] : '';

    if ($level === 'superadmin') {
        return true;
    }

    $adminDefaults = array(
        'workflow.manage', 'workflow.publish', 'workflow.instances.view',
        'workflow.start', 'workflow.approve',
        'business.entities.manage', 'business.records.manage',
        'business.records.create', 'business.audit.view',
        'module_builder.access',
    );
    if ($level === 'admin' && in_array($permission, $adminDefaults, true)) {
        return true;
    }

    $perms = array();
    if (!empty($user['permissions'])) {
        foreach (explode(',', (string) $user['permissions']) as $p) {
            $p = trim($p);
            if ($p !== '') {
                $perms[] = $p;
            }
        }
    }

    if (in_array($permission, $perms, true)) {
        return true;
    }

    // Permission profiles assigned to the user or their departments.
    if (function_exists('user_profile_grants')) {
        $grants = user_profile_grants($user);
        if (isset($grants['permissions'][$permission])) {
            return true;
        }
    }

    return false;
}

/**
 * Whether the current user may view/use a business entity type.
 * Restricted entities require the matching biz.records.<slug> permission.
 *
 * @param array $type  business_entity_types row
 * @param array|null $user
 * @return bool
 */
function of_entity_type_allowed(array $type, $user = null)
{
    $user = $user !== null ? $user : current_user();
    if (!is_array($user)) {
        return false;
    }
    if (($user['level'] ?? '') === 'superadmin') {
        return true;
    }
    if (($type['access_mode'] ?? 'all') === 'all') {
        return true;
    }
    return of_user_can('biz.records.' . $type['slug'], $user)
        || of_user_can('business.records.manage', $user);
}
