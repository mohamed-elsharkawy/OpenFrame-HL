<?php
/**
 * My Tasks / Action: task_complete (for assignment/input tasks).
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    $r = workflow_complete((int) input('id'), input('comment'));
    flash('success', lang('tasks.completed_ok', 'Task completed.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=my_tasks&view=task&id=' . (int) input('id')));
