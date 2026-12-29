<?php
/**
 * My Tasks / Action: task_return (return for correction).
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    $r = workflow_return((int) input('id'), input('comment'));
    flash('success', lang('tasks.returned', 'Task returned for correction.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=my_tasks&view=task&id=' . (int) input('id')));
