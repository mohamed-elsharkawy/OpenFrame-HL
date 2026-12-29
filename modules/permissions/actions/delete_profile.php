<?php
/**
 * Permissions - Delete profile
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';

$authUser = current_user();
$can_manage = is_array($authUser)
    && (in_array($authUser['level'], array('superadmin', 'admin'), true) || of_user_can('permissions.manage'));
if (!$can_manage) {
    abort(403, lang('err_permission_denied'));
}

csrf_check();

$profile_id = (int) input('profile_id', 0);

if ($profile_id <= 0) {
    flash('danger', lang('permissions.not_found', 'Profile not found.'));
    redirect(url('index.php?module=permissions'));
}

try {
    db_exec('DELETE FROM ' . db_table('permission_assignments') . ' WHERE profile_id = ?', array($profile_id));
    db_exec('DELETE FROM ' . db_table('permission_profiles') . ' WHERE id = ?', array($profile_id));
    flash('success', lang('permissions.deleted', 'Profile deleted.'));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
}

redirect(url('index.php?module=permissions'));
