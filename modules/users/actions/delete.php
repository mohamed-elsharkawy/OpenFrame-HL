<?php
/**
 * OpenFrame — Module: Users / Action: delete
 * Delete a user (cannot delete yourself).
 */

require_framework();
require_any_level(['superadmin', 'admin']);

csrf_check();

$deleteId = (int) input('delete_id');
$actor = current_user();
$targetUser = $deleteId > 0 ? db_find('users', $deleteId) : null;

// Only a superadmin may delete a superadmin account.
if ($targetUser && $targetUser['level'] === 'superadmin'
    && (!is_array($actor) || ($actor['level'] ?? '') !== 'superadmin')) {
    flash('danger', lang('err_permission_denied'));
    redirect(url('index.php?module=users'));
}

if ($deleteId > 0 && $deleteId !== (int) app_session_get('user_id', 0)) {
    db_delete('users', 'id = ?', [$deleteId]);
    flash('success', lang('msg.deleted', 'User deleted.'));
} else {
    flash('danger', lang('msg.error', 'Cannot delete this user.'));
}

redirect(url('index.php?module=users'));
