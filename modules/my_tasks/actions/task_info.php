<?php
/**
 * My Tasks / Action: task_info (request additional information).
 */

require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
csrf_check();

try {
    $r = workflow_request_info((int) input('id'), input('comment'));
    flash('success', lang('tasks.info_requested', 'Additional information requested.'));
} catch (Throwable $ex) {
    flash('danger', $ex->getMessage());
}
redirect(url('index.php?module=my_tasks&view=task&id=' . (int) input('id')));
