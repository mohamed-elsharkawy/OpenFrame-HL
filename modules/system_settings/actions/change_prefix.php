<?php
/**
 * System Settings - change the database table prefix
 *
 * Renames every table using the old prefix, then writes the new prefix to
 * config.local.php. The current request keeps running with the old constant,
 * so the rename happens right before the redirect.
 */
require_framework();
require_login();

$authUser = current_user();
if (!is_array($authUser) || !in_array($authUser['level'], array('superadmin', 'admin'), true)) {
    abort(403, lang('err_permission_denied'));
}

csrf_check();

$newPrefix = strtolower(trim((string) input('new_prefix', '')));
$confirmed = input('confirm_prefix', 0);

$back = url('index.php?module=system_settings');

if (!preg_match('/^[a-z][a-z0-9_]{0,20}$/', $newPrefix)) {
    flash('danger', lang('system_settings.prefix_invalid', 'Prefix: start with a letter, then letters, digits or underscore (max 21).'));
    redirect($back);
}

if (!$confirmed) {
    flash('danger', lang('system_settings.prefix_confirm_required', 'Tick the confirmation box before changing the prefix.'));
    redirect($back);
}

$oldPrefix = DB_PREFIX;

if ($newPrefix === $oldPrefix) {
    flash('info', lang('system_settings.prefix_unchanged', 'The prefix is unchanged.'));
    redirect($back);
}

try {
    $renames = array();
    foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if (strpos($table, $oldPrefix) === 0) {
            $suffix = substr($table, strlen($oldPrefix));
            $renames[] = '`' . $table . '` TO `' . $newPrefix . $suffix . '`';
        }
    }

    if ($renames) {
        db_exec('RENAME TABLE ' . implode(', ', $renames));
    }

    // After the rename the old prefix no longer exists: no more DB calls here.
    if (!of_local_config_update(array('DB_PREFIX' => $newPrefix))) {
        error_log('System Settings: could not write the new DB prefix to config.local.php');
    }
} catch (Throwable $ex) {
    flash('danger', lang('err_save_failed') . ': ' . $ex->getMessage());
    redirect($back);
}

flash('success', lang('system_settings.prefix_changed', 'Database prefix changed to {prefix}.', array('{prefix}' => $newPrefix)));
redirect($back);
