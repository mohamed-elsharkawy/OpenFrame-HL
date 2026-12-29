<?php
/**
 * My Tasks / Action: task_delegate.
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    $r = workflow_delegate((int) input('id'), (int) input('to_user'), input('comment'));
    flash('success', lang('tasks.delegated_ok', 'Task delegated.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=my_tasks&view=task&id=' . (int) input('id')));
