<?php
/**
 * Departments - Delete
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';

$authUser = current_user();
$can_manage = is_array($authUser)
    && (in_array($authUser['level'], array('superadmin', 'admin'), true) || of_user_can('departments.manage'));
if (!$can_manage) {
    abort(403, lang('err_permission_denied'));
}

csrf_check();

$department_id = (int) input('department_id', 0);

if ($department_id <= 0) {
    flash('danger', lang('departments.not_found', 'Department not found.'));
    redirect(url('index.php?module=departments'));
}

try {
    $children = db_row('SELECT COUNT(*) AS cnt FROM ' . db_table('departments') . ' WHERE parent_id = ?', array($department_id));
    if ($children && (int) $children['cnt'] > 0) {
        flash('danger', lang('departments.has_children', 'Cannot delete a department that has sub-departments.'));
        redirect(url('index.php?module=departments'));
    }

    db_exec('DELETE FROM ' . db_table('department_members') . ' WHERE department_id = ?', array($department_id));
    db_exec('DELETE FROM ' . db_table('permission_assignments') . ' WHERE assignee_type = ? AND assignee_id = ?', array('department', $department_id));
    db_exec('DELETE FROM ' . db_table('departments') . ' WHERE id = ?', array($department_id));

    flash('success', lang('departments.deleted', 'Department deleted.'));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
}

redirect(url('index.php?module=departments'));
