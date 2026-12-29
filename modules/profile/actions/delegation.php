<?php
/**
 * Profile - Delegation handler (start / end)
 * Reached as ?module=profile&action=delegation; the sub-task is a separate
 * field ("task") so profile/index.php routing does not collide.
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

$task = input('task', '');
$currentUserId = (int) app_session_get('user_id', 0);
$user = db_find('users', $currentUserId);

if (!$user) {
    redirect(url('index.php?module=login'));
}

try {
    if ($task === 'start') {
        $delegateeId = (int) input('delegatee_id', 0);
        $reason = trim((string) input('reason', ''));

        if ($delegateeId <= 0) {
            throw new RuntimeException(lang('delegation.select_user', 'Choose the user who will act on your behalf.'));
        }

        $delegatee = db_find('users', $delegateeId);
        if (!$delegatee) {
            throw new RuntimeException(lang('delegation.user_not_found', 'The selected user does not exist.'));
        }
        if (!of_can_delegate_to($user, $delegatee)) {
            throw new RuntimeException(lang('delegation.incompatible', 'You can only delegate to a user with the same account level and permission profile.'));
        }

        // End any previous active delegation first (only one active at a time).
        db_exec(
            'UPDATE ' . db_table('delegations') . " SET status = 'ended', ended_at = ?, ended_by = ? WHERE delegator_id = ? AND status = 'active'",
            array(now(), $currentUserId, $currentUserId)
        );

        db_insert('delegations', array(
            'delegator_id' => $currentUserId,
            'delegatee_id' => $delegateeId,
            'status'       => 'active',
            'reason'       => $reason !== '' ? $reason : null,
            'created_at'   => now(),
        ));

        flash('success', lang('delegation.started', 'Delegation started. {name} can now act on your pending tasks.', array('{name}' => $delegatee['full_name'])));
    } elseif ($task === 'end') {
        $delegationId = (int) input('delegation_id', 0);
        if ($delegationId > 0) {
            db_exec(
                'UPDATE ' . db_table('delegations') . " SET status = 'ended', ended_at = ?, ended_by = ? WHERE id = ? AND delegator_id = ? AND status = 'active'",
                array(now(), $currentUserId, $delegationId, $currentUserId)
            );
        }
        flash('success', lang('delegation.ended', 'Delegation ended.'));
    } else {
        throw new RuntimeException(lang('delegation.unknown_task', 'Unknown delegation action.'));
    }
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}

redirect(url('index.php?module=profile'));
