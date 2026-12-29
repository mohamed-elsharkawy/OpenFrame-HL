<?php
/**
 * My Tasks / Action: task_reassign.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    $r = workflow_reassign((int) input('id'), (int) input('to_user'), input('comment'));
    flash('success', lang('tasks.reassigned_ok', 'Task reassigned.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=my_tasks&view=task&id=' . (int) input('id')));
