<?php
/**
 * Module Builder - Generated Module Schema Sync
 *
 * Keeps the database tables of a generated module in step with its
 * schema descriptors (migrations/<entity>.php emitted by the builder):
 *
 *   - missing table      -> CREATE TABLE
 *   - missing column     -> ALTER TABLE ... ADD COLUMN
 *   - Auto Increment PK  -> converts an existing table when needed
 *
 * Additive only: columns are never dropped or renamed, so existing
 * data is preserved. Safe to run on every request.
 */

/**
 * TRUE when a column exists on a (logical) table.
 *
 * @param string $table
 * @param string $column
 * @return bool
 */
function of_generated_module_column_exists($table, $column)
{
    $row = db_row(
        'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        array(DB_NAME, DB_PREFIX . $table, $column)
    );

    return $row !== null && (int) $row['cnt'] > 0;
}

/**
 * Column currently marked AUTO_INCREMENT on a (logical) table, if any.
 *
 * @param string $table
 * @return string|null
 */
function of_generated_module_auto_column($table)
{
    $row = db_row(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND EXTRA LIKE ? LIMIT 1',
        array(DB_NAME, DB_PREFIX . $table, '%auto_increment%')
    );

    return $row ? $row['COLUMN_NAME'] : null;
}

/**
 * Create or upgrade the tables described in a migrations folder.
 *
 * Descriptors are PHP files returning:
 *   array('table' => '...', 'primary_key' => '...', 'columns' => array(col => definition))
 *
 * Legacy .sql migration files are still honoured when their table is missing.
 *
 * @param string $migrations_dir  absolute path to the module migrations folder
 * @return void
 */
function of_generated_module_sync_schema($migrations_dir)
{
    $migrations_dir = rtrim((string) $migrations_dir, '/\\');
    if (!is_dir($migrations_dir)) {
        return;
    }

    $engine = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    // Legacy SQL migrations: only for tables that do not exist yet.
    foreach (glob($migrations_dir . '/*.sql') as $file) {
        $table = basename($file, '.sql');
        if (!db_table_exists($table)) {
            db_exec(file_get_contents($file));
        }
    }

    // Schema descriptors: create missing tables, add missing columns.
    foreach (glob($migrations_dir . '/*.php') as $file) {
        $schema = include $file;
        if (!is_array($schema) || empty($schema['table']) || empty($schema['columns'])) {
            continue;
        }

        $table = (string) $schema['table'];
        $primary_key = !empty($schema['primary_key']) ? (string) $schema['primary_key'] : 'id';

        if (!db_table_exists($table)) {
            $defs = array();
            foreach ($schema['columns'] as $column => $definition) {
                $defs[] = '`' . $column . '` ' . $definition;
            }
            // Primary key is declared once, on the descriptor's key column.
            $defs[] = 'PRIMARY KEY (`' . $primary_key . '`)';
            db_exec('CREATE TABLE IF NOT EXISTS ' . db_table($table) . ' (' . implode(', ', $defs) . ')' . $engine);
            continue;
        }

        foreach ($schema['columns'] as $column => $definition) {
            if (of_generated_module_column_exists($table, $column)) {
                continue;
            }

            try {
                if (stripos($definition, 'AUTO_INCREMENT') !== false) {
                    // Becoming the AUTO_INCREMENT primary key of an existing
                    // table: release the old AUTO_INCREMENT column first.
                    $oldAuto = of_generated_module_auto_column($table);
                    if ($oldAuto !== null && $oldAuto !== $column) {
                        db_exec(
                            'ALTER TABLE ' . db_table($table)
                            . ' MODIFY `' . $oldAuto . '` INT NULL, DROP PRIMARY KEY,'
                            . ' ADD COLUMN `' . $column . '` ' . $definition . ', ADD PRIMARY KEY (`' . $column . '`)'
                        );
                    } elseif ($oldAuto === null) {
                        // No AUTO_INCREMENT yet: it needs its own unique key.
                        db_exec(
                            'ALTER TABLE ' . db_table($table)
                            . ' ADD COLUMN `' . $column . '` ' . $definition
                            . ', ADD UNIQUE KEY `uq_' . $column . '` (`' . $column . '`)'
                        );
                    } else {
                        // Another AUTO_INCREMENT column already owns the rule.
                        error_log('Module schema sync: ' . $table . ' already has AUTO_INCREMENT column ' . $oldAuto . '; skipped ' . $column);
                    }
                } else {
                    db_exec('ALTER TABLE ' . db_table($table) . ' ADD COLUMN `' . $column . '` ' . $definition);
                }
            } catch (Throwable $ex) {
                // Never break the page: log and keep going with the rest.
                error_log('Module schema sync (' . $table . '.' . $column . '): ' . $ex->getMessage());
            }
        }
    }
}
