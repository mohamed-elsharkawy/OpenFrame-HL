<?php
/**
 * OpenFrame - Data Export & Import
 *
 * Generic table transfer: export any table to CSV/XLSX/DOCX/PDF and
 * import CSV/XLSX/DOCX into any table. Administrators only.
 *
 * Screens: ?module=data_export
 *          &action=download&table=<t>&format=<f>
 *          &action=import&table=<t>
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
require_once OPENFRAME_PATH . '/includes/export.php';
require_once OPENFRAME_PATH . '/includes/import.php';
of_engine_ensure();

$user = current_user();
if (!is_array($user) || !in_array($user['level'], array('superadmin', 'admin'), true)) {
    abort(403, lang('err_permission_denied'));
}

/**
 * TRUE when the name is a safe table name that exists.
 */
function data_export_valid_table($table)
{
    return is_string($table)
        && preg_match('/^[A-Za-z0-9_]+$/', $table)
        && db_table_exists($table);
}

/**
 * Column name => type of a table.
 */
function data_export_column_types($table)
{
    $types = array();
    foreach (db_rows(
        'SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
        array(DB_NAME, DB_PREFIX . $table)
    ) as $row) {
        $types[$row['COLUMN_NAME']] = $row['COLUMN_TYPE'];
    }
    return $types;
}

$action = input('action', 'list');
$table  = input('table', '');

// User rows carry password material and levels: superadmin only.
if ($table === 'users' && in_array($action, array('download', 'import'), true) && $user['level'] !== 'superadmin') {
    abort(403, lang('err_permission_denied'));
}

/* ---------------- export ---------------- */
if ($action === 'download') {
    if (!data_export_valid_table($table)) {
        abort(404);
    }

    $format = strtolower(input('format', 'csv'));
    if (!in_array($format, of_export_formats(), true)) {
        $format = 'csv';
    }

    $columns = array();
    foreach (array_keys(data_export_column_types($table)) as $column) {
        $columns[$column] = $column;
    }

    $rows = db_rows('SELECT * FROM ' . db_table($table) . ' LIMIT 50000');

    of_export_send($format, $table . '_' . date('Ymd_His'), $columns, $rows, $table);
}

/* ---------------- import ---------------- */
$importErrors = array();
$preview = null;
$summary = null;

if ($action === 'import') {
    if (!data_export_valid_table($table)) {
        flash('danger', lang('import.table_missing', 'Table not found.'));
        redirect(url('index.php?module=data_export'));
    }

    $columnTypes = data_export_column_types($table);
    $sessionKey = 'of_import_table_' . $table;
    $importUrl = url('index.php?module=data_export&action=import&table=' . $table);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $do = input('do', 'preview');

        if ($do === 'preview') {
            $file = $_FILES['import_file'] ?? null;
            $ext = $file ? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) : '';

            if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                $importErrors[] = lang('import.no_file', 'Choose a file to import.');
            } elseif (!in_array($ext, of_import_formats(), true)) {
                $importErrors[] = lang('import.bad_type', 'Supported files: CSV, XLSX, DOCX.');
            } else {
                try {
                    $rows = of_import_read($file['tmp_name'], $ext);
                    $mapped = of_import_map($rows, array_keys($columnTypes));

                    if (empty($mapped['mapped'])) {
                        $importErrors[] = lang('import.no_match', 'No column of the file matches this entity. Check the header row.');
                    } elseif (empty($mapped['records'])) {
                        $importErrors[] = lang('import.no_rows', 'The file contains no data rows.');
                    } else {
                        $records = array_slice($mapped['records'], 0, 5000);
                        $_SESSION[$sessionKey] = array('records' => $records);
                        $preview = array(
                            'file'    => $file['name'],
                            'mapped'  => $mapped['mapped'],
                            'ignored' => $mapped['ignored'],
                            'records' => $records,
                        );
                    }
                } catch (Throwable $ex) {
                    $importErrors[] = $ex->getMessage();
                }
            }
        } elseif ($do === 'confirm') {
            $records = $_SESSION[$sessionKey]['records'] ?? array();
            unset($_SESSION[$sessionKey]);

            if (empty($records)) {
                $importErrors[] = lang('import.expired', 'Nothing to import (the upload expired). Try again.');
            } else {
                $inserted = 0;
                $failed = 0;
                foreach ($records as $record) {
                    $data = array();
                    foreach ($record as $column => $value) {
                        if (isset($columnTypes[$column])) {
                            $data[$column] = of_import_coerce($value, $columnTypes[$column]);
                        }
                    }
                    if (empty($data)) {
                        continue;
                    }
                    try {
                        db_insert($table, $data);
                        $inserted++;
                    } catch (Throwable $ex) {
                        $failed++;
                    }
                }
                $summary = array('inserted' => $inserted, 'failed' => $failed);
            }
        }
    }

    $page_title = lang('export_import.title', 'Data Export & Import') . ' - ' . $table;
    $columns = data_export_column_types($table);
    include __DIR__ . '/views/import.php';
    return;
}

/* ---------------- list ---------------- */
$page_title = lang('export_import.title', 'Data Export & Import');
$tables = array();
foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $fullName) {
    $short = preg_replace('/^' . preg_quote(DB_PREFIX, '/') . '/', '', $fullName);
    $count = (int) db_column('SELECT COUNT(*) FROM `' . $fullName . '`');
    $tables[$short] = $count;
}
ksort($tables);
include __DIR__ . '/views/list.php';
